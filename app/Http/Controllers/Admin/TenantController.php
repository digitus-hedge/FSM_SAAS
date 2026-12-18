<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProvisionCompany;
use App\Models\Plan;
use App\Models\Tenant;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Mail\InvitationMail;
use App\Services\Auth\SecureLinkService;
use Illuminate\Support\Facades\Mail;

class TenantController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index()
    {
        $tenants = Tenant::with('plan')->orderByDesc('created_at')->get();

        // Active (not turned off) users of each company, for the "Users / plan limit" column.
        $userCounts = \Illuminate\Support\Facades\DB::table('users')->whereNull('deactivated_at')
            ->selectRaw('tenant_id, count(*) as c')->groupBy('tenant_id')->pluck('c', 'tenant_id');

        // What the list shows: suspended, on trial (a trial end date that has not passed) or active.
        foreach ($tenants as $t) {
            $t->list_state = $t->status === 'suspended' ? 'suspended'
                : (($t->trial_ends_on && $t->trial_ends_on->gte(now()->startOfDay())) ? 'trial' : 'active');
            $t->list_users = (int) ($userCounts[$t->id] ?? 0);
        }

        $stats = [
            'total'     => $tenants->count(),
            'active'    => $tenants->where('list_state', 'active')->count(),
            'trial'     => $tenants->where('list_state', 'trial')->count(),
            'suspended' => $tenants->where('list_state', 'suspended')->count(),
        ];

        return view('admin.workspaces', compact('tenants', 'stats'));
    }

    public function create()
    {
        return view('admin.tenants-create', [
            'plans' => Plan::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'              => ['required', 'string', 'min:2', 'max:160'],
            // Format, reserved addresses and "already taken" in one rule (shown under the address field).
            'slug'              => ['required', 'string', new \App\Rules\CompanyAddress()],
            'plan_id'           => ['required', 'exists:plans,id'],
            'country'           => ['nullable', 'string', 'size:2'],
            'timezone'          => ['nullable', 'timezone'],
            'base_currency'     => ['nullable', 'string', 'size:3'],
            'start_as'          => ['required', 'in:trial,active'],
            'trial_ends_on'     => ['nullable', 'date', 'after:today', 'required_if:start_as,trial'],
            'contact_email'     => ['nullable', 'email', 'max:120'],
            'primary_color'     => ['nullable', 'string', 'size:7'],
            'first_admin_name'  => ['required', 'string', 'min:2', 'max:150'],
            'first_admin_email' => ['required', 'email', 'max:190'],
        ]);

        $job = new ProvisionCompany($data + ['source' => 'platform_admin']);
        $job->handle(
            app(\App\Services\Tenants\SeedStandardRoles::class),
            app(\App\Services\Auth\SecureLinkService::class),
            app(AuditLogger::class),
        );

        $flash = $job->invitation
            ? ['invitation_link' => $job->invitation]
            : [];

        return redirect()
            ->route('admin.workspaces')
            ->with('success', "Company '{$data['name']}' created. An invitation was sent to {$data['first_admin_email']}.")
            ->with($flash);
    }

    public function suspend(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'reason.required' => 'Enter a reason (5 to 255 characters).',
        ]);

        $old = ['status' => $tenant->status];

        $tenant->update([
            'status'           => 'suspended',
            'suspended_at'     => now(),
            'suspended_reason' => $data['reason'],
        ]);

        $this->audit->log('company.status_changed', [
            'tenant_id' => $tenant->id,
            'item_type' => Tenant::class,
            'item_id'   => $tenant->id,
            'old'       => $old,
            'new'       => ['status' => 'suspended', 'reason' => $data['reason']],
        ]);

        return back()->with('success', "{$tenant->name} suspended.");
    }

    public function reactivate(Tenant $tenant)
    {
        $old = ['status' => $tenant->status];

        $tenant->update([
            'status'           => 'active',
            'suspended_at'     => null,
            'suspended_reason' => null,
            'activated_at'     => $tenant->activated_at ?? now(),
        ]);

        $this->audit->log('company.status_changed', [
            'tenant_id' => $tenant->id,
            'item_type' => Tenant::class,
            'item_id'   => $tenant->id,
            'old'       => $old,
            'new'       => ['status' => 'active'],
        ]);

        return back()->with('success', "{$tenant->name} reactivated.");
    }

    public function resendInvitation(Tenant $tenant, SecureLinkService $links)
    {
        // Find the first admin for this tenant (role_id=1 is Company Admin from your seeder).
        $admin = $tenant->users()
            ->whereNull('deactivated_at')
            ->orderBy('id')
            ->first();

        abort_unless($admin, 404, 'No admin user exists for this tenant.');

        $token = $links->create($admin, 'user_invite', 60 * 24 * 7);

        // Build URL against the tenant's own subdomain, not APP_URL.
        $host   = parse_url(config('app.url'), PHP_URL_HOST);
        $port   = parse_url(config('app.url'), PHP_URL_PORT);
        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'http';
        $portPart = $port ? ":{$port}" : '';
        $url = "{$scheme}://{$tenant->slug}.{$host}{$portPart}/invitation/{$token}";

        // Send the email via configured mailer (Mailtrap in dev).
        try {
            app(\App\Services\Messaging\MessageLogger::class)->send($admin->email, new InvitationMail($admin, $tenant, $url), 'user.invitation', ['tenant_id' => $tenant->id, 'user_id' => $admin->id]);
            $flashKey = 'success';
            $msg = "Invitation re-sent to {$admin->email}.";
        } catch (\Throwable $e) {
            $flashKey = 'warning';
            $msg = "Link regenerated, but email failed: {$e->getMessage()}";
        }

        // Also flash the URL so the admin can copy it immediately.
        $this->audit->log('tenant.invitation_resent', [
            'tenant_id' => $tenant->id,
            'item_type' => Tenant::class,
            'item_id'   => $tenant->id,
            'new'       => ['email' => $admin->email],
        ]);

        return back()
            ->with($flashKey, $msg)
            ->with('invitation_link', [
                'user'  => $admin->name,
                'email' => $admin->email,
                'url'   => $url,
            ]);
    }
}