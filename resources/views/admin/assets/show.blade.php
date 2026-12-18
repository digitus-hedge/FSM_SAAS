@extends('layouts.admin')
@section('title', $asset->asset_code . ' · ' . $asset->name)

@section('content')
@include('layouts._page_ui')
@php
    $statusLabels = ['active' => 'Active', 'under_repair' => 'Under repair', 'inactive' => 'Inactive', 'decommissioned' => 'Decommissioned'];
    $statusClass  = ['active' => 't-ok', 'under_repair' => 't-amb', 'inactive' => 't-mu', 'decommissioned' => 't-mu'];
    $money = fn ($v) => number_format((float) $v, 2) . ' ' . $currency;
    $srStatus = \App\Models\ServiceRequest::STATUSES;
    $covLabels = ['in_contract' => 'In contract', 'in_warranty' => 'In warranty', 'out_of_coverage' => 'Out of coverage'];
    $ctStatusClass = ['active' => 't-ok', 'expiring_soon' => 't-amb', 'draft' => 't-mu', 'expired' => 't-cor', 'renewed' => 't-mu', 'cancelled' => 't-mu'];
@endphp
<style>
  .xpill{display:inline-block;font:600 11.5px var(--font-body);color:var(--ink);background:var(--field);padding:3px 9px;border-radius:7px}
  .xtabs{display:inline-flex;margin-bottom:16px;max-width:100%;overflow-x:auto}
  .xtabs .tab{border:0;background:none;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);cursor:pointer;white-space:nowrap}
  .xtabs .tab.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xtabs .tab .n{font-weight:500;color:var(--subtle);margin-left:5px}
  .pane{display:none}.pane.on{display:block}
  .xpad{padding:20px;margin-bottom:16px}
  .xpad h3{font:700 14px var(--font-display);margin:0 0 12px;color:var(--ink)}
  .xc-t{margin-bottom:16px}
  .kv{display:grid;grid-template-columns:170px 1fr;gap:10px 16px;font-size:13px}
  .kv dt{color:var(--muted)}.kv dd{margin:0;color:var(--ink);font-weight:600}
  a.lnk{color:var(--ink);font-weight:700;text-decoration:none}a.lnk:hover{text-decoration:underline}
  .muted{color:var(--muted)}
  .xtbl td{vertical-align:middle}
  .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:16px}
  .stat{padding:14px 18px}
  .stat .v{font:800 22px var(--font-display);color:var(--ink)}
  .stat .l{font:500 12px var(--font-body);color:var(--muted);margin-top:2px}
  .photos{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}
  .photos a{display:block;border:1px solid var(--ln);border-radius:10px;overflow:hidden;text-decoration:none;color:var(--muted);font-size:12px;background:var(--surface)}
  .photos img{width:100%;height:120px;object-fit:cover;display:block}
  .photos span{display:block;padding:6px 8px}
  @media(max-width:700px){.kv{grid-template-columns:1fr 1fr}.stats{grid-template-columns:1fr}}
</style>


<div class="xph">
  <div class="xph-t">
    <h1>{{ $asset->name }}</h1>
    <div class="xsub" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <span class="xpill">{{ $asset->asset_code }}</span>
      <span class="xsd {{ $statusClass[$asset->status] ?? 't-mu' }}"><i></i>{{ $statusLabels[$asset->status] ?? $asset->status }}</span>
      @if ($atWorkshop)<span class="xsd t-amb"><i></i>{{ $atWorkshop }}</span>@endif
    </div>
  </div>
  <div class="xacts">
    <a class="xb" href="{{ route('admin.assets.index') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Assets</span>
    </a>
    <a class="xb" href="{{ route('admin.assets.label', $asset) }}" target="_blank">Print label</a>
    @if ($canManage && ! $asset->is_decommissioned)
      <a class="xb pri" href="{{ route('admin.assets.edit', $asset) }}">Edit</a>
    @endif
  </div>
</div>

@if ($asset->is_decommissioned)
  <div class="xnote t-amb">This asset is decommissioned. It can no longer be chosen for new requests, but its history is kept here.</div>
@endif

<div class="xtabs" id="tabs">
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
  <div class="xc xpad">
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

  <div class="xc xpad">
    <h3>Warranty and cover</h3>
    <dl class="kv">
      <dt>Warranty</dt>
      <dd>
        @if ($asset->is_decommissioned) —
        @elseif ($asset->warranty_status === 'in_warranty')<span class="xsd t-ok"><i></i>In warranty · {{ $asset->warranty_expiry_date->format('d M Y') }}</span>
        @elseif ($asset->warranty_status === 'expired')<span class="xsd t-cor"><i></i>Expired · {{ $asset->warranty_expiry_date->format('d M Y') }}</span>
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
              @if ($pinned && $pinned->id === $ct->id)<span class="xsd t-ok" style="margin-left:6px"><i></i>Default</span>@endif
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
  <div class="xc xc-t">
    <div>
      <table class="xtbl">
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
          <tr><td colspan="6" class="xempty">No requests have been raised for this asset yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

{{-- COST --}}
<div class="pane" id="p-cost">
  <div class="stats">
    <div class="xc stat"><div class="v">{{ $money($expenseTotal) }}</div><div class="l">Approved expenses ({{ $expenseCount }})</div></div>
    <div class="xc stat"><div class="v">{{ $money($invoicedTotal) }}</div><div class="l">Invoiced ({{ $invoiceCount }} {{ $invoiceCount === 1 ? 'invoice' : 'invoices' }})</div></div>
    <div class="xc stat"><div class="v">{{ $requests->count() }}</div><div class="l">Requests</div></div>
  </div>
  <div class="xc xc-t">
    <div>
      <table class="xtbl">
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
          <tr><td colspan="4" class="xempty">No approved expenses or invoices for this asset yet.</td></tr>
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
  <div class="xc xc-t">
    <div>
      <table class="xtbl">
        <thead><tr><th>Contract</th><th>Type</th><th>Status</th><th>Dates</th><th>Covers today</th><th>Calls used</th></tr></thead>
        <tbody>
        @forelse ($assetContracts as $ct)
          <tr>
            <td>
              <a class="lnk" href="{{ route('admin.contracts.show', $ct) }}">{{ $ct->contract_number }}</a>
              @if ($pinned && $pinned->id === $ct->id)<span class="xsd t-ok" style="margin-left:6px"><i></i>Default</span>@endif
            </td>
            <td>{{ $ct->type_label }}</td>
            <td><span class="xsd {{ $ctStatusClass[$ct->status] ?? 't-mu' }}"><i></i>{{ $ct->status_label }}</span></td>
            <td>{{ $ct->start_date->format('d M Y') }} – {{ $ct->end_date->format('d M Y') }}</td>
            <td>{{ $covering->contains('id', $ct->id) ? 'Yes' : 'No' }}</td>
            <td>{{ $ct->max_calls ? $ct->calls_used_current_period . ' of ' . $ct->max_calls : $ct->calls_used_current_period . ' (no cap)' }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="xempty">No contract applies to this asset's client, site and category.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="xc xc-t">
    <div>
      <table class="xtbl">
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
          <tr><td colspan="5" class="xempty">No request for this asset has a coverage decision yet.</td></tr>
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
    <div class="xc xempty">No photos yet.</div>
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
  <div class="xc xc-t">
    @if ($checklists->isEmpty())
      <div class="xempty">No checklists have been filled in for this asset yet.</div>
    @else
      <table class="xtbl">
        <thead><tr><th>Date</th><th>Checklist</th><th>Result</th><th>Request</th></tr></thead>
        <tbody>
        @foreach ($checklists as $c)
          <tr>
            <td>{{ $c['at']?->format('j M Y') }}</td>
            <td>{{ $c['version']?->template?->name }}{{ $c['version'] ? ', version ' . $c['version']->version_no : '' }}</td>
            <td>{{ $c['result'] === 'ok' ? 'All good' : 'Issues found' }}</td>
            <td><a href="{{ route('service-requests.show', $c['sr']) }}">{{ $c['sr']?->sr_number }}</a></td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </div>
</div>
<div class="pane" id="p-maintenance">
  <div class="xc xc-t">
    @if ($pmSchedules->isEmpty())
      <div class="xempty">This asset is not on a maintenance schedule.</div>
    @else
      <table class="xtbl">
        <thead><tr><th>Schedule</th><th>Frequency</th><th>Next due</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($pmSchedules as $p)
          <tr>
            <td>{{ $p->name }}</td><td>{{ $p->frequency_label }}</td>
            <td>{{ $p->next_due_date?->format('j M Y') }}</td><td>{{ ucfirst($p->status) }}</td>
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
