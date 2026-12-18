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
        return view('admin.clients.form', [
            'client' => $client,
            'mode'   => 'edit',
        ]);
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
