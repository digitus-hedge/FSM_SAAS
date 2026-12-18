@extends('layouts.admin')
@section('title', $asset->asset_code . ' · ' . $asset->name)

@section('content')
@php
    $statusLabels = ['active' => 'Active', 'under_repair' => 'Under repair', 'inactive' => 'Inactive', 'decommissioned' => 'Decommissioned'];
    $statusClass  = ['active' => 'status-ok', 'under_repair' => 'status-warn', 'inactive' => 'status-off', 'decommissioned' => 'status-off'];
    $money = fn ($v) => number_format((float) $v, 2) . ' ' . $currency;
    $srStatus = \App\Models\ServiceRequest::STATUSES;
    $covLabels = ['in_contract' => 'In contract', 'in_warranty' => 'In warranty', 'out_of_coverage' => 'Out of coverage'];
    $ctStatusClass = ['active' => 'status-ok', 'expiring_soon' => 'status-warn', 'draft' => 'status-off', 'expired' => 'status-bad', 'renewed' => 'status-off', 'cancelled' => 'status-off'];
@endphp
<style>
  .crumb{font-size:13px;color:var(--muted);margin-bottom:12px}
  .crumb a{color:var(--ink);text-decoration:underline;text-underline-offset:3px}
  .head{display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-start;margin-bottom:18px}
  .head h1{font-family:var(--font-display),sans-serif;font-size:32px;font-weight:800;letter-spacing:-.02em;margin:8px 0 0;color:var(--ink)}
  .code-pill{display:inline-block;font-size:12.5px;font-weight:600;color:var(--amber);background:var(--yellow-soft);padding:5px 11px;border-radius:7px}
  .status{display:inline-flex;align-items:center;font-size:12.5px;font-weight:700;padding:5px 12px;border-radius:999px;white-space:nowrap}
  .status-ok{background:var(--green-soft);color:var(--green)}.status-warn{background:var(--pop-amb-b);color:var(--pop-amb)}
  .status-off{background:var(--soft);color:var(--muted)}.status-bad{background:var(--red-soft);color:var(--red)}
  .btn{display:inline-flex;align-items:center;gap:8px;border-radius:12px;padding:10px 18px;font-size:14px;font-weight:700;border:1px solid var(--ln);background:var(--surface);color:var(--ink);text-decoration:none;cursor:pointer}
  .btn:hover{border-color:#0F0F17}
  .actions{display:flex;gap:10px;flex-wrap:wrap}
  .tabs{display:flex;gap:4px;border-bottom:1px solid var(--ln);margin-bottom:18px;overflow-x:auto}
  .tab{padding:12px 16px;font-size:14px;font-weight:700;color:var(--muted);border:0;background:none;cursor:pointer;border-bottom:3px solid transparent;white-space:nowrap}
  .tab.on{color:var(--ink);border-bottom-color:var(--amber)}
  .tab .n{font-weight:600;color:var(--subtle);margin-left:4px}
  .pane{display:none}.pane.on{display:block}
  .card{background:var(--surface);border:1px solid var(--ln);border-radius:14px;padding:22px;margin-bottom:16px}
  .card h3{font-family:var(--font-display);font-size:15px;font-weight:700;margin:0 0 12px}
  .kv{display:grid;grid-template-columns:170px 1fr;gap:10px 16px;font-size:14px}
  .kv dt{color:var(--muted)}.kv dd{margin:0;color:var(--ink);font-weight:600}
  table{width:100%;border-collapse:collapse;font-size:14px}
  th{text-align:left;padding:12px 14px;font-size:12.5px;font-weight:600;color:var(--muted);background:var(--fill2);border-bottom:1px solid var(--ln);white-space:nowrap}
  td{padding:12px 14px;border-bottom:1px solid var(--ln);vertical-align:middle}
  tr:last-child td{border-bottom:0}
  .tw{overflow-x:auto}
  a.lnk{color:var(--ink);font-weight:700;text-decoration:none}a.lnk:hover{text-decoration:underline}
  .muted{color:var(--muted)}
  .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
  .stat{background:var(--surface);border:1px solid var(--ln);border-radius:14px;padding:16px 18px}
  .stat .v{font-family:var(--font-display);font-size:24px;font-weight:800}
  .stat .l{font-size:12.5px;color:var(--muted);margin-top:2px}
  .photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}
  .photos a{display:block;border:1px solid var(--ln);border-radius:10px;overflow:hidden;text-decoration:none;color:var(--muted);font-size:12px}
  .photos img{width:100%;height:120px;object-fit:cover;display:block}
  .photos span{display:block;padding:6px 8px}
  .alert-info{background:#F0F4FE;border:1px solid #D7E0FA;color:var(--amber);padding:12px 14px;border-radius:10px;margin-bottom:14px;font-size:13.5px}
  .soon{padding:40px 20px;text-align:center;color:var(--muted)}
  @media(max-width:700px){.kv{grid-template-columns:1fr 1fr}.stats{grid-template-columns:1fr}}
</style>

<div class="crumb"><a href="{{ route('admin.assets.index') }}">Assets</a> / {{ $asset->asset_code }}</div>

<div class="head">
  <div>
    <span class="code-pill">{{ $asset->asset_code }}</span>
    <span class="status {{ $statusClass[$asset->status] ?? 'status-off' }}" style="margin-left:6px">{{ $statusLabels[$asset->status] ?? $asset->status }}</span>
    <h1>{{ $asset->name }}</h1>
    @if ($atWorkshop)<span class="status status-warn">{{ $atWorkshop }}</span>@endif
  </div>
  <div class="actions">
    <a class="btn" href="{{ route('admin.assets.label', $asset) }}" target="_blank">Print label</a>
    @if ($canManage && ! $asset->is_decommissioned)
      <a class="btn" href="{{ route('admin.assets.edit', $asset) }}">Edit</a>
    @endif
  </div>
</div>

@if ($asset->is_decommissioned)
  <div class="alert-info">This asset is decommissioned. It can no longer be chosen for new requests, but its history is kept here.</div>
@endif

<div class="tabs" id="tabs">
  <button class="tab on" data-p="overview">Overview</button>
  <button class="tab" data-p="requests">Requests<span class="n">{{ $requests->count() }}</span></button>
  <button class="tab" data-p="cost">Cost</button>
  @if ($contractsOn)<button class="tab" data-p="contracts">Contracts<span class="n">{{ $assetContracts->count() }}</span></button>@endif
  <button class="tab" data-p="photos">Photos<span class="n">{{ $photos->count() }}</span></button>
  <button class="tab" data-p="checklists">Checklists</button>
  <button class="tab" data-p="maintenance">Maintenance</button>
</div>

{{-- OVERVIEW --}}
<div class="pane on" id="p-overview">
  <div class="card">
    <h3>Identity</h3>
    <dl class="kv">
      <dt>Client</dt><dd>{{ $asset->client?->name ?? '—' }}</dd>
      <dt>Site</dt><dd>{{ $asset->site?->name ?? '—' }}</dd>
      <dt>Category</dt><dd>{{ $asset->category?->name ?? '—' }}</dd>
      <dt>Location within site</dt><dd>{{ $asset->location_within_site ?: '—' }}</dd>
      <dt>Manufacturer</dt><dd>{{ $asset->manufacturer ?: '—' }}</dd>
      <dt>Model</dt><dd>{{ $asset->model ?: '—' }}</dd>
      <dt>Serial number</dt><dd>{{ $asset->serial_number ?: '—' }}</dd>
      <dt>Installed</dt><dd>{{ $asset->installation_date?->format('d M Y') ?? '—' }}</dd>
      <dt>Parent</dt>
      <dd>@if ($asset->parent)<a class="lnk" href="{{ route('admin.assets.show', $asset->parent) }}">{{ $asset->parent->asset_code }} — {{ $asset->parent->name }}</a>@else — @endif</dd>
      <dt>Child assets</dt>
      <dd>
        @forelse ($asset->children as $c)
          <div><a class="lnk" href="{{ route('admin.assets.show', $c) }}">{{ $c->asset_code }} — {{ $c->name }}</a></div>
        @empty — @endforelse
      </dd>
      @if ($asset->notes)<dt>Notes</dt><dd style="font-weight:400">{{ $asset->notes }}</dd>@endif
    </dl>
  </div>

  <div class="card">
    <h3>Warranty and cover</h3>
    <dl class="kv">
      <dt>Warranty</dt>
      <dd>
        @if ($asset->is_decommissioned) —
        @elseif ($asset->warranty_status === 'in_warranty')<span class="status status-ok">In warranty · {{ $asset->warranty_expiry_date->format('d M Y') }}</span>
        @elseif ($asset->warranty_status === 'expired')<span class="status status-bad">Expired · {{ $asset->warranty_expiry_date->format('d M Y') }}</span>
        @else No warranty date @endif
      </dd>
      @if ($contractsOn)
      <dt>Contract cover</dt>
      <dd>
        @if ($asset->is_decommissioned) —
        @elseif ($covering->isEmpty())<span class="muted" style="font-weight:400">No contract covers this asset today.</span>
        @else
          @foreach ($covering as $ct)
            <div>
              <a class="lnk" href="{{ route('admin.contracts.show', $ct) }}">{{ $ct->contract_number }}</a>
              <span class="muted" style="font-weight:400">· {{ $ct->type_label }} · ends {{ $ct->end_date->format('d M Y') }}</span>
              @if ($pinned && $pinned->id === $ct->id)<span class="status status-ok" style="margin-left:4px;padding:2px 9px;font-size:11.5px">Default</span>@endif
            </div>
          @endforeach
          @if ($covering->count() > 1)
            <div class="muted" style="font-weight:400;font-size:12.5px;margin-top:4px">{{ $covering->count() }} contracts match. {{ $pinned && $covering->contains('id', $pinned->id) ? 'The default one is used first.' : 'The manager chooses on each request.' }}</div>
          @endif
        @endif
      </dd>
      <dt>Default contract</dt>
      <dd>
        @if ($pinned)
          <a class="lnk" href="{{ route('admin.contracts.show', $pinned) }}">{{ $pinned->contract_number }}</a>
          @if (! $covering->contains('id', $pinned->id))<span class="muted" style="font-weight:400">· not covering today ({{ $pinned->status_label }})</span>@endif
        @else <span class="muted" style="font-weight:400">None set.</span>@endif
      </dd>
      @endif
    </dl>
  </div>
</div>

{{-- REQUESTS --}}
<div class="pane" id="p-requests">
  <div class="card" style="padding:0">
    <div class="tw">
      <table>
        <thead><tr><th>Request</th><th>Title</th><th>Status</th><th>Priority</th><th>Raised</th><th>Completed</th></tr></thead>
        <tbody>
        @forelse ($requests as $r)
          <tr>
            <td><a class="lnk" href="{{ route('service-requests.show', $r) }}">{{ $r->sr_number }}</a></td>
            <td>{{ $r->title }}</td>
            <td>{{ $srStatus[$r->status] ?? $r->status }}</td>
            <td>{{ ucfirst($r->priority) }}</td>
            <td>{{ $r->created_at?->format('d M Y') }}</td>
            <td>{{ $r->completed_at?->format('d M Y') ?? '—' }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="soon">No requests have been raised for this asset yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- COST --}}
<div class="pane" id="p-cost">
  <div class="stats">
    <div class="stat"><div class="v">{{ $money($expenseTotal) }}</div><div class="l">Approved expenses ({{ $expenseCount }})</div></div>
    <div class="stat"><div class="v">{{ $money($invoicedTotal) }}</div><div class="l">Invoiced ({{ $invoiceCount }} {{ $invoiceCount === 1 ? 'invoice' : 'invoices' }})</div></div>
    <div class="stat"><div class="v">{{ $requests->count() }}</div><div class="l">Requests</div></div>
  </div>
  <div class="card" style="padding:0">
    <div class="tw">
      <table>
        <thead><tr><th>Request</th><th>Title</th><th style="text-align:right">Approved expenses</th><th style="text-align:right">Invoiced</th></tr></thead>
        <tbody>
        @forelse ($requests as $r)
          @php $e = (float) ($expenseBySr[$r->id] ?? 0); $i = (float) ($invoicedBySr[$r->id] ?? 0); @endphp
          @if ($e > 0 || $i > 0)
          <tr>
            <td><a class="lnk" href="{{ route('service-requests.show', $r) }}">{{ $r->sr_number }}</a></td>
            <td>{{ $r->title }}</td>
            <td style="text-align:right">{{ $e > 0 ? $money($e) : '—' }}</td>
            <td style="text-align:right">{{ $i > 0 ? $money($i) : '—' }}</td>
          </tr>
          @endif
        @empty
        @endforelse
        @if ($expenseTotal == 0 && $invoicedTotal == 0)
          <tr><td colspan="4" class="soon">No approved expenses or invoices for this asset yet.</td></tr>
        @endif
        </tbody>
      </table>
    </div>
  </div>
  <p class="muted" style="font-size:12.5px">Expenses are approved expenses on this asset's requests. Invoiced counts approved, sent and paid invoices, in {{ $currency }}.</p>
</div>

{{-- CONTRACTS --}}
@if ($contractsOn)
<div class="pane" id="p-contracts">
  <div class="card" style="padding:0">
    <div class="tw">
      <table>
        <thead><tr><th>Contract</th><th>Type</th><th>Status</th><th>Dates</th><th>Covers today</th><th>Calls used</th></tr></thead>
        <tbody>
        @forelse ($assetContracts as $ct)
          <tr>
            <td>
              <a class="lnk" href="{{ route('admin.contracts.show', $ct) }}">{{ $ct->contract_number }}</a>
              @if ($pinned && $pinned->id === $ct->id)<span class="status status-ok" style="margin-left:4px;padding:2px 9px;font-size:11.5px">Default</span>@endif
            </td>
            <td>{{ $ct->type_label }}</td>
            <td><span class="status {{ $ctStatusClass[$ct->status] ?? 'status-off' }}">{{ $ct->status_label }}</span></td>
            <td>{{ $ct->start_date->format('d M Y') }} – {{ $ct->end_date->format('d M Y') }}</td>
            <td>{{ $covering->contains('id', $ct->id) ? 'Yes' : 'No' }}</td>
            <td>{{ $ct->max_calls ? $ct->calls_used_current_period . ' of ' . $ct->max_calls : $ct->calls_used_current_period . ' (no cap)' }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="soon">No contract applies to this asset's client, site and category.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card" style="padding:0">
    <div class="tw">
      <table>
        <thead><tr><th>Request</th><th>Title</th><th>Coverage</th><th>Contract</th><th>Raised</th></tr></thead>
        <tbody>
        @php $covered = $requests->filter(fn ($r) => $r->coverage_type); @endphp
        @forelse ($covered as $r)
          <tr>
            <td><a class="lnk" href="{{ route('service-requests.show', $r) }}">{{ $r->sr_number }}</a></td>
            <td>{{ $r->title }}</td>
            <td>{{ $covLabels[$r->coverage_type] ?? $r->coverage_type }}</td>
            <td>
              @if ($r->contract_id && isset($contractNumbers[$r->contract_id]))
                <a class="lnk" href="{{ route('admin.contracts.show', $r->contract_id) }}">{{ $contractNumbers[$r->contract_id] }}</a>
              @else — @endif
            </td>
            <td>{{ $r->created_at?->format('d M Y') }}</td>
          </tr>
        @empty
          <tr><td colspan="5" class="soon">No request for this asset has a coverage decision yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endif

{{-- PHOTOS --}}
<div class="pane" id="p-photos">
  @if ($photos->isEmpty())
    <div class="card soon">No photos yet.</div>
  @else
    <div class="photos">
      @foreach ($photos as $p)
        <a href="{{ $p->url }}" target="_blank" rel="noopener">
          <img src="{{ $p->url }}" alt="" loading="lazy">
          <span>
            {{ ['before_photo' => 'Before', 'after_photo' => 'After', 'asset_photo' => 'Asset photo'][$p->kind] ?? 'Attachment' }}
            @if ($p->attachable_type === \App\Models\ServiceRequest::class && isset($srNumbers[$p->attachable_id])) · {{ $srNumbers[$p->attachable_id] }}@endif
          </span>
        </a>
      @endforeach
    </div>
  @endif
</div>

{{-- COMING WITH LATER SLICES --}}
<div class="pane" id="p-checklists">
  <div class="card" style="padding:0;overflow:auto">
    @if ($checklists->isEmpty())
      <div style="padding:28px;text-align:center;color:var(--muted)">No checklists have been filled in for this asset yet.</div>
    @else
      <table style="width:100%;border-collapse:collapse;font-size:13px">
        <thead><tr><th style="text-align:left;padding:10px 14px">Date</th><th style="text-align:left;padding:10px 14px">Checklist</th><th style="text-align:left;padding:10px 14px">Result</th><th style="text-align:left;padding:10px 14px">Request</th></tr></thead>
        <tbody>
        @foreach ($checklists as $c)
          <tr style="border-top:1px solid var(--line)">
            <td style="padding:10px 14px">{{ $c['at']?->format('j M Y') }}</td>
            <td style="padding:10px 14px">{{ $c['version']?->template?->name }}{{ $c['version'] ? ', version ' . $c['version']->version_no : '' }}</td>
            <td style="padding:10px 14px">{{ $c['result'] === 'ok' ? 'All good' : 'Issues found' }}</td>
            <td style="padding:10px 14px"><a href="{{ route('service-requests.show', $c['sr']) }}">{{ $c['sr']?->sr_number }}</a></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </div>
</div>
<div class="pane" id="p-maintenance">
  <div class="card" style="padding:0;overflow:auto">
    @if ($pmSchedules->isEmpty())
      <div style="padding:28px;text-align:center;color:var(--muted)">This asset is not on a maintenance schedule.</div>
    @else
      <table style="width:100%;border-collapse:collapse;font-size:13px">
        <thead><tr><th style="text-align:left;padding:10px 14px">Schedule</th><th style="text-align:left;padding:10px 14px">Frequency</th><th style="text-align:left;padding:10px 14px">Next due</th><th style="text-align:left;padding:10px 14px">Status</th></tr></thead>
        <tbody>
        @foreach ($pmSchedules as $p)
          <tr style="border-top:1px solid var(--line)">
            <td style="padding:10px 14px">{{ $p->name }}</td><td style="padding:10px 14px">{{ $p->frequency_label }}</td>
            <td style="padding:10px 14px">{{ $p->next_due_date?->format('j M Y') }}</td><td style="padding:10px 14px">{{ ucfirst($p->status) }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </div>
</div>

<script>
(function () {
  const tabs = document.querySelectorAll('#tabs .tab');
  function open(name) {
    tabs.forEach(t => t.classList.toggle('on', t.dataset.p === name));
    document.querySelectorAll('.pane').forEach(p => p.classList.toggle('on', p.id === 'p-' + name));
    try { history.replaceState(null, '', '#' + name); } catch (e) {}
  }
  tabs.forEach(t => t.addEventListener('click', () => open(t.dataset.p)));
  const h = location.hash.replace('#', '');
  if (h && document.getElementById('p-' + h)) open(h);
})();
</script>
@endsection
