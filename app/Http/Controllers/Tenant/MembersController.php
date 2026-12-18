<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Audit\AuditLogger;          // ← added
use App\Services\Users\UserAdminScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MembersController extends Controller
{
    /** Role codes that represent a login for someone at a customer company, not your own staff. */
    private const CLIENT_ROLE_CODES = ['client_user', 'client_admin', 'client_viewer'];

    /** The four overridable permission keys shown as checkboxes on the user form. */
    private const EXTRA_PERMS = ['sr.approve', 'sr.qc', 'expense.approve', 'sr.assign'];

    public function __construct(private AuditLogger $audit) {}   // ← added

    public function index(Request $request)
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $scope = $this->scope();

        $users = $scope->scope(User::where('tenant_id', $tenant->id))
            ->with('role')
            ->when($request->filled('role'), fn ($q) =>
                $q->whereHas('role', fn ($r) => $r->where('code', $request->input('role'))))
            ->when($request->filled('status'), function ($q) use ($request) {
                return match ($request->input('status')) {
                    'active'      => $q->whereNull('deactivated_at'),
                    'deactivated' => $q->whereNotNull('deactivated_at'),
                    'invited'     => $q->where('must_change_password', true)->whereNull('last_sign_in_at'),
                    default       => $q,
                };
            })
            ->when($request->filled('q'), fn ($q) =>
                $q->where(fn ($w) => $w->where('name', 'like', "%{$request->input('q')}%")
                                       ->orWhere('email', 'like', "%{$request->input('q')}%")
                                       ->orWhere('phone', 'like', "%{$request->input('q')}%")))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $roles = $scope->roles($tenant);
        $activeAdminCount = $this->activeAdminCount($tenant);

        // Counts for the stats line and the status tabs: the same people the list can show, before the filters.
        $mine = fn () => $scope->scope(User::where('tenant_id', $tenant->id));
        $counts = [
            'all'         => $mine()->count(),
            'active'      => $mine()->whereNull('deactivated_at')->count(),
            'invited'     => $mine()->where('must_change_password', true)->whereNull('last_sign_in_at')->count(),
            'deactivated' => $mine()->whereNotNull('deactivated_at')->count(),
            'technicians' => $mine()->whereNull('deactivated_at')->whereHas('role', fn ($r) => $r->where('code', 'field_technician'))->count(),
        ];

        return view('tenant.users.index', compact('users', 'roles', 'activeAdminCount', 'counts'));
    }

    public function create()
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $scope = $this->scope();
        $roles = $scope->roles($tenant);
        $roleDefaults = $this->roleDefaultsFor($tenant, self::EXTRA_PERMS);

        return view('tenant.users.form', [
            'user'            => null,
            'roles'           => $roles,
            'clients'         => $scope->clients($tenant),
            'clientRoleCodes' => self::CLIENT_ROLE_CODES,
            'teamLeads'       => $this->teamLeadOptions($tenant),
            'tenant'          => $tenant,
            'roleDefaults'    => $roleDefaults,
            'effectivePerms'  => collect($roles->first()?->id ? ($roleDefaults[$roles->first()->id] ?? []) : [])->all(),
        ]);
    }

    public function store(Request $request)
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $scope = $this->scope();

        $data = $this->validatedPayload($request, $tenant);

        $role = Role::find($data['role_id']);
        $isClientRole = in_array($role?->code, self::CLIENT_ROLE_CODES, true);

        // Only the Company Admin creates staff users or gives the Company Admin role. A Front Desk or Client Admin adds client users only,
        // and only for a client company they may add to.
        abort_unless($scope->canAssignRole($role), 403);
        if ($isClientRole) {
            abort_unless($scope->canAddForClient((int) ($data['client_id'] ?? 0)), 403);
        }

        do {
            $employeeCode = 'EMP-' . $tenant->id . '-' . strtoupper(Str::random(6));
        } while (
            User::where('tenant_id', $tenant->id)
                ->where('employee_code', $employeeCode)
                ->exists()
        );

        $user = User::create([
            'tenant_id'            => $tenant->id,
            'role_id'              => $data['role_id'],
            'name'                 => $data['name'],
            'email'                => $data['email'],
            'phone'                => $data['phone'],
            'employee_code'        => $employeeCode,
            'client_id'            => $data['client_id'] ?? null,
            'team_lead_id'         => $data['team_lead_id'] ?? null,
            'password'             => Hash::make(Str::random(32)),
            'must_change_password' => ! $isClientRole,
        ]);

        $this->audit->log('user.created', [
            'item_type' => User::class,
            'item_id'   => $user->id,
            'new'       => $user->only(['name', 'email', 'phone', 'role_id', 'employee_code', 'client_id', 'team_lead_id']),
        ]);
        $this->saveDispatchFields($user->load('role'), $data);
        app(\App\Services\Trades\VendorTechnicians::class)->apply($user, $request, auth()->user());   // VND-02
        if ($scope->isAdmin()) {
            $this->syncExtraPermissionOverrides($user, $data); // personal extra permissions are the Company Admin's to give
        }
        if ($isClientRole) {
            $signInUrl = $this->buildClientSignInUrl($tenant);
            return redirect()->route('tenant.users.index')
                ->with('success', "{$user->name} was created.")
                ->with('client_info', [
                    'user'  => $user->name,
                    'email' => $user->email,
                    'url'   => $signInUrl,
                ]);
        }

        $token = app(\App\Services\Auth\SecureLinkService::class)
                    ->create($user, 'user_invite', 7 * 24 * 60);

        $url = \App\Support\TenantUrl::for($tenant, '/invitation/' . $token);   // the company's own address

        app(\App\Services\Messaging\MessageLogger::class)->send($user->email, (new \App\Mail\InvitationMail($user, $tenant, $url))->afterCommit(), 'user.invitation', [
            'tenant_id' => $tenant->id, 'user_id' => $user->id,
        ]);

        return redirect()->route('tenant.users.index')
            ->with('success', "{$user->name} was created.")
            ->with('invitation_link', ['user' => $user->name, 'url' => $url]);
    }

    public function edit(User $user)
    {
        $this->ensureManageable($user);

        $applicable = self::EXTRA_PERMS;
        $effectivePerms = collect($applicable)->mapWithKeys(fn ($key) => [$key => $user->canDo($key)]);
        $roleDefaults = $this->roleDefaultsFor($user->tenant, $applicable);

        return view('tenant.users.form', [
            'user'            => $user,
            'roles'           => $this->scope()->roles($user->tenant)->when($user->role, fn ($c) => $c->prepend($user->role))->unique('id')->values(),
            'clients'         => $this->scope()->clients($user->tenant)->when($user->client, fn ($c) => $c->prepend($user->client))->unique('id')->values(),
            'clientRoleCodes' => self::CLIENT_ROLE_CODES,
            'teamLeads'       => $this->teamLeadOptions($user->tenant, $user->id),
            'tenant'          => $user->tenant,
            'effectivePerms'  => $effectivePerms,
            'roleDefaults'    => $roleDefaults,
            'activeOverrides' => \App\Models\UserPermissionOverride::where('user_id', $user->id)
                ->whereHas('permission', fn ($q) => $q->whereIn('key', $applicable))
                ->get()
                ->keyBy(fn ($o) => $o->permission->key),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureManageable($user);
        $data = $this->validatedPayload($request, $user->tenant, $user);
        $scope = $this->scope();

        if ((int) $data['role_id'] !== (int) $user->role_id) {
            if ((int) $user->id === (int) auth()->id()) {
                throw ValidationException::withMessages(['role_id' => 'You cannot change your own role.']);
            }
            abort_unless($scope->canAssignRole(Role::find($data['role_id'])), 403); // staff roles and Company Admin: Company Admin only
        }
        if ((int) ($data['client_id'] ?? 0) !== (int) $user->client_id) {
            abort_unless($scope->canAddForClient((int) ($data['client_id'] ?? 0)), 403);
        }

        if ($this->isLastActiveAdmin($user)
            && Role::find($data['role_id'])->code !== 'company_admin') {
            throw ValidationException::withMessages([
                'role_id' => 'A company needs at least one active admin.',
            ]);
        }

        // ↓ snapshot BEFORE the update so we can diff
        $before = $user->only(['name', 'email', 'phone', 'employee_code', 'role_id', 'client_id', 'team_lead_id']);

        $user->update([
            'role_id'      => $data['role_id'],
            'name'         => $data['name'],
            'email'        => $data['email'],
            'phone'        => $data['phone'],
            'client_id'    => $data['client_id'] ?? null,
            'team_lead_id' => $data['team_lead_id'] ?? null,
        ]);

        // ↓ audit — only the keys that actually changed
        $after   = $user->only(['name', 'email', 'phone', 'employee_code', 'role_id', 'client_id', 'team_lead_id']);
        $changed = array_keys(array_diff_assoc($after, $before));
        if ($changed) {
            // role change is logged separately so the trail shows role_changed, not just updated
            $isRoleChange = in_array('role_id', $changed, true);
            $this->audit->log($isRoleChange ? 'user.role_changed' : 'user.updated', [
                'item_type' => User::class,
                'item_id'   => $user->id,
                'old'       => array_intersect_key($before, array_flip($changed)),
                'new'       => array_intersect_key($after,  array_flip($changed)),
            ]);
        }
        $this->saveDispatchFields($user->load('role'), $data);
        app(\App\Services\Trades\VendorTechnicians::class)->apply($user, $request, auth()->user());   // VND-02
        if ($scope->isAdmin()) {
            $this->syncExtraPermissionOverrides($user, $data);
        }
        return redirect()
            ->route('tenant.users.index')
            ->with('success', "{$user->name} was updated.");
    }

    public function deactivate(User $user)
    {
        $this->ensureManageable($user);

        if (Auth::id() === $user->id) {
            return back()->withErrors(['user' => 'You cannot turn off your own account.']);
        }
        if ($this->isLastActiveAdmin($user)) {
            return back()->withErrors(['user' => 'A company needs at least one active admin.']);
        }

        $user->update(['deactivated_at' => now()]);
        $user->setRememberToken(Str::random(60));
        $user->save();

        // ↓ audit
        $this->audit->log('user.deactivated', [
            'item_type' => User::class,
            'item_id'   => $user->id,
        ]);

        // return back()->with('success', "{$user->name} was turned off.");
        return redirect()->route('tenant.users.index')->with('success', "{$user->name} was turned off.");
    }

    public function reactivate(User $user)
    {
        $this->ensureManageable($user);
        $user->update(['deactivated_at' => null]);

        // ↓ audit
        $this->audit->log('user.reactivated', [
            'item_type' => User::class,
            'item_id'   => $user->id,
        ]);

        // return back()->with('success', "{$user->name} was turned on.");
        return redirect()->route('tenant.users.index')->with('success', "{$user->name} was turned on.");
    }

    public function temporaryPassword(User $user)
    {
        $this->ensureManageable($user);
        $temp = Str::random(12);
        $user->update([
            'password'             => Hash::make($temp),
            'must_change_password' => true,
            'failed_login_count'   => 0,
            'locked_until'         => null,
        ]);

        // ↓ audit — never log the password itself (sanitize strips it anyway, but don't pass it)
        $this->audit->log('user.access_reset', [
            'item_type' => User::class,
            'item_id'   => $user->id,
            'new'       => ['reason' => 'temporary_password_set'],
        ]);

        // return back()->with('temp_password', ['user' => $user->name, 'password' => $temp]);
        return redirect()->route('tenant.users.index')
            ->with('temp_password', ['user' => $user->name, 'password' => $temp]);
    }

    public function unlock(User $user)
    {
        $this->ensureManageable($user);
        $user->update(['failed_login_count' => 0, 'locked_until' => null]);

        // ↓ audit
        $this->audit->log('user.unlocked', [
            'item_type' => User::class,
            'item_id'   => $user->id,
        ]);

        // return back()->with('success', "{$user->name} was unlocked.");
        return redirect()->route('tenant.users.index')->with('success', "{$user->name} was unlocked.");
    }

    // ───────────────────────── helpers ─────────────────────────

    /**
     * Team leads this company has, for the "Team lead" dropdown on the user form.
     * $excludeId drops the user being edited, so a team lead can't be set as their own lead.
     */
    private function teamLeadOptions(Tenant $tenant, ?int $excludeId = null)
    {
        return User::where('tenant_id', $tenant->id)
            ->whereHas('role', fn ($q) => $q->where('code', 'team_lead'))
            ->whereNull('deactivated_at')
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Per-role default on/off state for each overridable permission key, straight
     * from role_permissions (level != 'none'). Used both to seed the Add-user form
     * before a $user exists, and to hand the Edit-user form's JS the same table so
     * it can re-check the right boxes if the admin changes the role mid-edit.
     */
    private function roleDefaultsFor(Tenant $tenant, array $applicable): array
    {
        $permissionIds = \App\Models\Permission::whereIn('key', $applicable)->pluck('id', 'key');
        $roles = Role::where('tenant_id', $tenant->id)->get();

        $roleDefaults = [];
        foreach ($roles as $role) {
            foreach ($applicable as $key) {
                $level = \App\Models\RolePermission::where('tenant_id', $tenant->id)
                    ->where('role_id', $role->id)
                    ->where('permission_id', $permissionIds[$key] ?? null)
                    ->value('level');
                $roleDefaults[$role->id][$key] = ($level ?? 'none') !== 'none';
            }
        }

        return $roleDefaults;
    }

    /**
     * Email and phone are both required (not just unique-if-present).
     * client_id is required when (and only when) the chosen role is a client
     * role (client_user / client_admin / client_viewer) — that's what ties a
     * client login to one company from the master Clients list.
     * team_lead_id is only meaningful for a field_technician — it's how a
     * technician becomes a member of a team lead's crew (TeamController reads
     * this column directly).
     */
    private function validatedPayload(Request $request, Tenant $tenant, ?User $editingUser = null): array
    {
        $ignoreId = $editingUser?->id;

        $data = $request->validate([
            'name'          => ['required', 'string', 'min:2', 'max:150'],
            'email'         => ['required', 'email', 'max:190',
                                Rule::unique('users', 'email')
                                    ->where('tenant_id', $tenant->id)
                                    ->ignore($ignoreId)],
            'phone'         => ['required', 'string', 'max:30',
                                Rule::unique('users', 'phone')
                                    ->where('tenant_id', $tenant->id)
                                    ->ignore($ignoreId)],
            'employee_code' => ['nullable', 'string', 'max:40',
                                Rule::unique('users', 'employee_code')
                                    ->where('tenant_id', $tenant->id)
                                    ->ignore($ignoreId)],
            'role_id'       => ['required',
                                Rule::exists('roles', 'id')->where('tenant_id', $tenant->id)],
            'client_id'     => ['nullable',
                                Rule::exists('clients', 'id')->where('tenant_id', $tenant->id)],
            'team_lead_id'  => ['nullable',
                                Rule::exists('users', 'id')->where('tenant_id', $tenant->id)],
            'home_base_lat'          => ['nullable', 'numeric', 'between:-90,90'],
            'home_base_lng'          => ['nullable', 'numeric', 'between:-180,180'],
            'daily_capacity_minutes' => ['nullable', 'integer', 'between:60,1440'],
            'extra_perms'           => ['sometimes', 'array'],
            'extra_perms.*'         => [Rule::in(self::EXTRA_PERMS)],
            'extra_perms_ends_at'   => ['sometimes', 'array'],
            'extra_perms_ends_at.*' => ['nullable', 'date', 'after_or_equal:today'],
        ], [
            'name.required'      => 'Enter a name of 2 to 150 characters.',
            'email.required'     => 'Email is required.',
            'email.email'        => 'Enter a valid email address.',
            'email.unique'       => 'That email is already used in this company.',
            'phone.required'     => 'Phone number is required.',
            'phone.unique'       => 'That phone number is already used in this company.',
            'role_id.required'   => 'Choose a role.',
            'client_id.exists'   => 'Choose a valid client company.',
            'team_lead_id.exists' => 'Choose a valid team lead.',
            'home_base_lat.between'          => 'Latitude must be between -90 and 90.',
            'home_base_lng.between'          => 'Longitude must be between -180 and 180.',
            'daily_capacity_minutes.between' => 'Enter between 60 and 1440 minutes.',
        ]);

        $role = Role::find($data['role_id']);
        $isClientRole = in_array($role?->code, self::CLIENT_ROLE_CODES, true);
        $isFieldTechnician = $role?->code === 'field_technician';

        if ($isClientRole) {
            // Re-validate client_id as required now that we know the role needs it.
            $request->validate([
                'client_id' => ['required',
                                Rule::exists('clients', 'id')->where('tenant_id', $tenant->id)],
            ], [
                'client_id.required' => 'Choose which client company this user belongs to.',
            ]);
        } else {
            // Staff roles never carry a client_id, whatever the form posted.
            $data['client_id'] = null;
        }

        // A team lead is only meaningful for a field technician — every other role
        // (including a team lead themselves) never carries one, whatever the form posted.
        if (! $isFieldTechnician) {
            $data['team_lead_id'] = null;
        }

        return $data;
    }

        private function saveDispatchFields(User $user, array $data): void
    {
        if (! in_array($user->role?->code, ['field_technician', 'team_lead'], true)) {
            return;
        }
        $user->forceFill([
            'home_base_lat'          => ($data['home_base_lat'] ?? null) !== null && $data['home_base_lat'] !== '' ? $data['home_base_lat'] : null,
            'home_base_lng'          => ($data['home_base_lng'] ?? null) !== null && $data['home_base_lng'] !== '' ? $data['home_base_lng'] : null,
            'daily_capacity_minutes' => $data['daily_capacity_minutes'] ?? $user->daily_capacity_minutes ?? 480,
        ])->save();
    }

    /** Who this person is for user management (blueprint section 4): Company Admin, Front Desk, Client Admin, or nobody (403). */
    private function scope(): UserAdminScope
    {
        $scope = UserAdminScope::for(auth()->user());
        abort_unless($scope->allowed(), 403);

        return $scope;
    }

    /** Same company, and this person is allowed to manage this particular user (403 otherwise). */
    private function ensureManageable(User $user): void
    {
        $this->ensureSameTenant($user);
        abort_unless($this->scope()->canManage($user), 403);
    }

    private function ensureSameTenant(User $user): void
    {
        abort_unless($user->tenant_id === Tenant::current()?->id, 404);
    }

    private function activeAdminCount(Tenant $tenant): int
    {
        return User::where('tenant_id', $tenant->id)
            ->whereNull('deactivated_at')
            ->whereHas('role', fn ($q) => $q->where('code', 'company_admin'))
            ->count();
    }

    private function isLastActiveAdmin(User $user): bool
    {
        return $user->role?->code === 'company_admin'
            && $user->deactivated_at === null
            && $this->activeAdminCount($user->tenant) === 1;
    }

    private function buildClientSignInUrl(Tenant $tenant): string
    {
        $host     = parse_url(config('app.url'), PHP_URL_HOST);
        $port     = parse_url(config('app.url'), PHP_URL_PORT);
        $scheme   = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'http';
        $portPart = $port ? ":{$port}" : '';
        return "{$scheme}://{$tenant->slug}.{$host}{$portPart}/client/sign-in";
    }

    public function devices(User $user)
    {
        $this->ensureManageable($user);
        $devices = \App\Models\UserDevice::where('user_type', 'user')
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->orderByDesc('last_used_at')
            ->get();

        return view('tenant.users.devices', [
            'targetUser' => $user,
            'devices'    => $devices,
        ]);
    }

    private function syncExtraPermissionOverrides(User $user, array $data): void
    {
        $applicable = self::EXTRA_PERMS;
        $ticked     = $data['extra_perms'] ?? [];
        $endsAtMap  = $data['extra_perms_ends_at'] ?? [];

        foreach ($applicable as $key) {
            $permission = \App\Models\Permission::where('key', $key)->first();
            if (! $permission) continue;

            $defaultLevel = \App\Models\RolePermission::where('tenant_id', $user->tenant_id)
                ->where('role_id', $user->role_id)
                ->where('permission_id', $permission->id)
                ->value('level');
            $defaultOn = ($defaultLevel ?? 'none') !== 'none';
            $wantsOn   = in_array($key, $ticked, true);

            if ($wantsOn === $defaultOn) {
                // Ticked state matches the role's own default — no personal override needed.
                \App\Models\UserPermissionOverride::where('user_id', $user->id)
                    ->where('permission_id', $permission->id)
                    ->delete();
                continue;
            }

            // Ticked state differs from the role default — grant or deny for this person only.
            \App\Models\UserPermissionOverride::updateOrCreate(
                ['user_id' => $user->id, 'permission_id' => $permission->id],
                [
                    'tenant_id' => $user->tenant_id,
                    'level'     => $wantsOn ? 'full' : 'none',
                    'reason'    => $wantsOn
                        ? 'Extra permission granted at user creation/edit'
                        : 'Role permission switched off for this person',
                    'ends_at'   => $endsAtMap[$key] ?? null,
                ]
            );
        }
    }
}