@extends('layouts.admin')

@php
    $clients        = $clients        ?? collect();
    $perPage        = $perPage        ?? 25;
    $perPageOptions = $perPageOptions ?? [10, 25, 50, 100];

    // Keep the current search/status filters attached to every pagination link
    // (page and per_page are handled separately below, so exclude them here).
    if ($clients instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator) {
        $clients = $clients->appends(request()->except(['page', 'per_page']));
    }
@endphp

@section('title', 'Clients')

@section('content')
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a em{font-style:normal;margin-left:5px;color:var(--subtle)}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xbar form{justify-content:flex-end}
  .xtbl tbody tr{cursor:pointer}
  .xtbl .cc{display:block;font-size:11px;color:var(--subtle);margin-top:1px;font-weight:500}
  .xtbl .mu{color:var(--muted)}
  .xtbl td.n{font-weight:600;font-variant-numeric:tabular-nums}
  .xempty h4{font:700 16px var(--font-display);color:var(--ink);margin:0 0 4px}
</style>

@php
    $status = request('status', 'active');
    $hasFilter = request()->filled('q');
    $tabUrl = fn ($s) => route('admin.clients.index', array_filter(['status' => $s === 'active' ? null : $s, 'q' => request('q'), 'per_page' => request('per_page')]));
@endphp
<div class="xph">
  <div class="xph-t">
    <h1>{{ term_cap('client', 'plural') }}</h1>
    <div class="xsub">
      <b>{{ number_format($counts['active']) }}</b> active &middot;
      <b>{{ number_format($counts['sites']) }}</b> sites
      @if ($counts['with_contract'] !== null) &middot; <b>{{ number_format($counts['with_contract']) }}</b> with a contract @endif
    </div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.clients.import.show') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg><span>Import</span>
    </a>
    <a href="{{ route('admin.clients.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg><span>Add {{ mb_strtolower(term('client')) }}</span>
    </a>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl('all') }}" class="{{ $status === 'all' ? 'on' : '' }}">All<em>{{ $counts['all'] }}</em></a>
    <a href="{{ $tabUrl('active') }}" class="{{ $status === 'active' ? 'on' : '' }}">Active<em>{{ $counts['active'] }}</em></a>
    <a href="{{ $tabUrl('inactive') }}" class="{{ $status === 'inactive' ? 'on' : '' }}">Inactive<em>{{ $counts['inactive'] }}</em></a>
  </div>
  <form method="GET" id="filter-form">
    @if ($hasFilter)<a href="{{ route('admin.clients.index', array_filter(['status' => $status === 'active' ? null : $status])) }}" class="xclear">× Clear</a>@endif
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="cli-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by code, name, contact, email or phone" autocomplete="off" id="cli-search" aria-label="Search">
    </label>
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="hidden" name="per_page" value="{{ $perPage }}">
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>{{ term_cap('client') }}</th>
        <th>Contact</th>
        <th>Phone</th>
        <th class="r">Sites</th>
        <th class="r">Open requests</th>
        @if ($contractsOn)<th>Contract</th>@endif
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($clients as $client)
        <tr onclick="window.location='{{ route('admin.clients.edit', $client) }}'">
          <td class="b">{{ $client->name }}<span class="cc">{{ $client->client_code }}</span></td>
          <td class="mu">{{ $client->contact_person ?? '—' }}</td>
          <td class="mu">{{ $client->phone ?? '—' }}</td>
          <td class="n r">{{ $client->sites_count ?? 0 }}</td>
          <td class="n r">{{ $client->open_requests_count ?? 0 }}</td>
          @if ($contractsOn)
            @php $ct = $contractOf[$client->id] ?? null; @endphp
            <td>@if ($ct){{ \App\Models\Contract::TYPES[$ct->contract_type] ?? $ct->contract_type }}<span class="cc">{{ $ct->contract_number }}</span>@else<span class="mu">—</span>@endif</td>
          @endif
          <td>
            <span class="xsd {{ $client->is_active ? 't-ok' : 't-mu' }}"><i></i>{{ $client->is_active ? 'Active' : 'Inactive' }}</span>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="{{ $contractsOn ? 7 : 6 }}" class="xempty">
            <h4>No clients yet</h4>
            <p><a href="{{ route('admin.clients.create') }}">Add your first client</a> to start logging service requests.</p>
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<div class="xpg">
  <div>
    @if ($clients->total() > 0)
      Showing <strong>{{ $clients->firstItem() }}</strong>–<strong>{{ $clients->lastItem() }}</strong>
      of <strong>{{ number_format($clients->total()) }}</strong> {{ Str::plural('client', $clients->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $clients->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($clients->hasPages())
      <nav class="xpn">
        @if ($clients->onFirstPage()) <span class="off">‹</span>
        @else <a href="{{ $clients->previousPageUrl() }}">‹</a> @endif

        @php
          $cur=$clients->currentPage(); $last=$clients->lastPage();
          $show=collect(range(1,$last))->filter(fn($p)=>$p===1||$p===$last||abs($p-$cur)<=1)->values();
        @endphp
        @foreach ($show as $i => $p)
          @if ($i>0 && $p-$show[$i-1]>1) <span class="dots">…</span> @endif
          @if ($p===$cur) <span class="on">{{ $p }}</span>
          @else <a href="{{ $clients->url($p) }}">{{ $p }}</a> @endif
        @endforeach

        @if ($clients->hasMorePages()) <a href="{{ $clients->nextPageUrl() }}">›</a>
        @else <span class="off">›</span> @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form=document.getElementById('filter-form');
  const search=document.getElementById('cli-search');
  const spin=document.getElementById('cli-spin');
  let timer=null;
  search.addEventListener('input',()=>{clearTimeout(timer);spin.style.display='block';timer=setTimeout(()=>form.submit(),400)});
  search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();clearTimeout(timer);form.submit()}});
})();
</script>
@endsection
