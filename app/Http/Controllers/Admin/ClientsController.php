<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClientRequest;
use App\Models\Client;
use App\Models\Tenant;
use Illuminate\Http\Request;

class ClientsController extends Controller
{
    /** Allowed per-page sizes */
    protected array $perPageOptions = [10, 25, 50, 100];

    private const PORTAL_ROLES = ['client_user', 'client_admin', 'client_viewer'];

    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, $this->perPageOptions, true)) $perPage = 10;

        $status = $request->input('status', 'active');

        $clients = Client::query()
            ->withCount([
                'sites',
                'serviceRequests as open_requests_count' => fn($q) =>
                $q->whereNotIn('status', ['completed', 'cancelled']),
            ])
            ->search($request->input('q'))
            ->when($status !== 'all', fn($q) =>
            $q->where('is_active', $status === 'active'))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $contractsOn = (bool) Tenant::current()?->hasFeature('contracts');
        $contractOf  = collect();
        if ($contractsOn && $clients->count()) {
            $contractOf = \App\Models\Contract::whereIn('client_id', $clients->pluck('id'))->whereIn('status', ['active', 'expiring_soon'])
                ->orderByDesc('id')->get(['id', 'client_id', 'contract_number', 'contract_type'])->unique('client_id')->keyBy('client_id');
        }

        return view('admin.clients.index', [
            'contractsOn'    => $contractsOn,
            'contractOf'     => $contractOf,
            'counts'         => [
                'all'      => Client::count(),
                'active'   => Client::where('is_active', true)->count(),
                'inactive' => Client::where('is_active', false)->count(),
                'sites'    => \App\Models\ProjectSite::count(),
                'with_contract' => $contractsOn ? \App\Models\Contract::whereIn('status', ['active', 'expiring_soon'])->distinct()->count('client_id') : null,
            ],
            'clients'        => $clients,
            'perPage'        => $perPage,
            'perPageOptions' => $this->perPageOptions,
        ]);
    }
    public function create()
    {
        return view('admin.clients.form', [
            'client' => new Client(),
            'mode'   => 'create',
        ]);
    }

    public function store(ClientRequest $request)
    {
        $data = $request->validated();
        unset($data['client_code']); // code is always system-generated, never user input

        $client = $this->createWithUniqueCode($data);
        $this->syncPrimaryContact($client);

        return redirect()->route('admin.clients.index')
            ->with('success', "Client {$client->name} created.");
    }

    /**
     * Create a client with a guaranteed-unique client_code.
     * Locks the last-code row inside a transaction (closes the common race),
     * and retries on a duplicate-key error as a fallback (closes the edge case
     * where this is the tenant's very first client and no row exists to lock yet).
     */
    protected function createWithUniqueCode(array $data, int $attempts = 3): Client
    {
        for ($i = 0; $i < $attempts; $i++) {
            try {
                return \DB::transaction(function () use ($data) {
                    $data['client_code'] = $this->nextClientCode();
                    return Client::create($data);
                });
            } catch (\Illuminate\Database\QueryException $e) {
                if ($e->getCode() !== '23000' || $i === $attempts - 1) {
                    throw $e;
                }
                // duplicate client_code — loop again and generate a fresh one
            }
        }
    }

    /** Contact person and email on the client form make the primary contact when the client has none (never changes an existing one). */
    protected function syncPrimaryContact(Client $client): void
    {
        $person = trim((string) $client->contact_person);
        $email  = trim((string) $client->email);
        if ($person === '' && $email === '') return;
        if ($client->contacts()->exists()) return;

        $client->contacts()->create([
            'tenant_id'  => $client->tenant_id,
            'name'       => $person !== '' ? $person : $client->name,
            'email'      => $email !== '' ? $email : null,
            'phone'      => $client->phone,
            'is_primary' => true,
            'is_active'  => true,
        ]);
    }

    protected function nextClientCode(): string
    {
        $tenantId = Tenant::current()?->id;

        $last = Client::withTrashed()
            ->when($tenantId, fn($q) => $q->where('tenant_id', $tenantId))
            ->where('client_code', 'like', 'CL-%')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('client_code');

        $next = $last && preg_match('/CL-(\d+)/', $last, $m)
            ? ((int) $m[1]) + 1
            : 1;

        return 'CL-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function edit(Client $client)
    {
        $actor = \App\Services\Users\UserAdminScope::for(auth()->user());
        $portalUsers = \App\Models\User::where('tenant_id', Tenant::current()->id)->where('client_id', $client->id)
            ->whereHas('role', fn ($q) => $q->whereIn('code', self::PORTAL_ROLES))->with('role:id,code,name')->orderBy('name')->get()
            ->each(fn ($u) => $u->setAttribute('can_share_link', ! $u->deactivated_at && $actor->canManage($u)));

        return view('admin.clients.form', [
            'client' => $client,
            'mode'   => 'edit',
            'portalUsers' => $portalUsers,
        ]);
    }

    /** A one-time portal sign-in link for one of this client's portal users, shown once on screen for the admin to pass on (nothing is emailed). */
    public function portalLink(Client $client, \App\Models\User $user, \App\Services\Auth\SecureLinkService $links)
    {
        $tenant = Tenant::current();
        abort_unless((int) $user->tenant_id === (int) $tenant->id && (int) $user->client_id === (int) $client->id
            && in_array($user->role?->code, self::PORTAL_ROLES, true), 404);
        abort_unless(\App\Services\Users\UserAdminScope::for(auth()->user())->canManage($user), 403);
        abort_unless(in_array($tenant->plan?->code, ['professional', 'enterprise'], true), 403);

        if ($user->deactivated_at) {
            return back()->with('error', 'Turn this user on before creating a sign-in link.');
        }

        $token = $links->create($user, 'client_sign_in', 60);   // a new link cancels this user's earlier unused ones

        app(\App\Services\Audit\AuditLogger::class)->log('client.portal_link_created', [   // who and for whom only, never the link
            'tenant_id' => $tenant->id, 'item_type' => \App\Models\User::class, 'item_id' => $user->id,
            'new' => ['client_id' => $client->id, 'channel' => 'shared_by_admin', 'valid_minutes' => 60],
        ]);

        return redirect()->to(route('admin.clients.edit', $client) . '#portal')
            ->with('portal_link', ['user' => $user->name, 'url' => \App\Support\TenantUrl::for($tenant, "/client/sign-in/{$token}")]);
    }

    public function update(ClientRequest $request, Client $client)
    {
        $data = $request->validated();
        unset($data['client_code']);   // never overwrite the system-generated code

        $client->update($data);
        $this->syncPrimaryContact($client);

        return redirect()->route('admin.clients.index')
            ->with('success', "Client {$client->name} updated.");
    }

    public function suspend(Client $client)
    {
        $client->update(['is_active' => false]);
        return back()->with('success', "{$client->name} suspended.");
    }

    public function reactivate(Client $client)
    {
        $client->update(['is_active' => true]);
        return back()->with('success', "{$client->name} reactivated.");
    }

    public function destroy(Client $client)
    {
        $name = $client->name;
        $client->delete();   // soft delete (uses SoftDeletes trait)

        return redirect()->route('admin.clients.index')
            ->with('success', "Client {$name} deleted.");
    }
}
