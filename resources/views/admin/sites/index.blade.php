@extends('layouts.admin')

@php
    $sites          = $sites          ?? collect();
    $clients        = $clients        ?? collect();
    $perPage        = $perPage        ?? 25;
    $perPageOptions = $perPageOptions ?? [10, 25, 50, 100];
@endphp

@section('title', 'Sites')

@section('content')
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a em{font-style:normal;margin-left:5px;color:var(--subtle)}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xbar form{justify-content:flex-end}
  .xbar form select.xin{width:auto;height:36px;min-width:140px}
  .xtbl tbody tr{cursor:pointer}
  .xtbl .cc{display:block;font-size:11px;color:var(--subtle);margin-top:1px;font-weight:500}
  .xtbl .mu{color:var(--muted)}
  .xtbl td.n{font-weight:600;font-variant-numeric:tabular-nums}
  .xempty h4{font:700 16px var(--font-display);color:var(--ink);margin:0 0 4px}
</style>

@php
    $status = request('status', '');
    $hasFilter = request()->filled('q') || request()->filled('client_id') || request()->filled('location');
    $tabUrl = fn ($s) => route('admin.sites.index', array_filter(['status' => $s, 'q' => request('q'), 'client_id' => request('client_id'), 'location' => request('location'), 'per_page' => request('per_page')]));
@endphp
<div class="xph">
  <div class="xph-t">
    <h1>Sites</h1>
    <div class="xsub"><b>{{ number_format($counts['all']) }}</b> {{ $counts['all'] === 1 ? 'site' : 'sites' }} &middot; <b>{{ number_format($counts['assets']) }}</b> {{ $counts['assets'] === 1 ? 'asset' : 'assets' }} tracked</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.sites.import.show') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg><span>Import</span>
    </a>
    <a href="{{ route('admin.sites.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg><span>Add site</span>
    </a>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl(null) }}" class="{{ $status === '' ? 'on' : '' }}">All<em>{{ $counts['all'] }}</em></a>
    <a href="{{ $tabUrl('active') }}" class="{{ $status === 'active' ? 'on' : '' }}">Active<em>{{ $counts['active'] }}</em></a>
    <a href="{{ $tabUrl('inactive') }}" class="{{ $status === 'inactive' ? 'on' : '' }}">Inactive<em>{{ $counts['inactive'] }}</em></a>
  </div>
  <form method="GET" id="site-filter">
    @if ($hasFilter)<a href="{{ route('admin.sites.index', array_filter(['status' => $status])) }}" class="xclear">× Clear</a>@endif
    <select name="client_id" class="xin auto-submit" aria-label="Client">
      <option value="">All {{ mb_strtolower(term('client', 'plural')) }}</option>
      @foreach ($clients as $c)
        <option value="{{ $c->id }}" @selected((string) request('client_id') === (string) $c->id)>{{ $c->name }}</option>
      @endforeach
    </select>
    <select name="location" class="xin auto-submit" aria-label="Location">
      <option value="">Any location</option>
      <option value="set"   @selected(request('location')==='set')>Location set</option>
      <option value="unset" @selected(request('location')==='unset')>Not set</option>
    </select>
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="site-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by code, name, address or city" autocomplete="off" id="site-search" aria-label="Search">
    </label>
    @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
    <input type="hidden" name="per_page" value="{{ $perPage }}">
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Site</th>
        <th>{{ term_cap('client') }}</th>
        <th>City</th>
        <th class="r">Assets</th>
        <th>Contact</th>
        <th>Location</th>
        <th class="r">Radius</th>
        <th>Always enforce</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($sites as $site)
        <tr onclick="window.location='{{ route('admin.sites.edit', $site) }}'">
          <td class="b">{{ $site->name }}<span class="cc">{{ $site->site_code }}</span></td>
          <td class="mu">{{ $site->client?->name ?? '—' }}</td>
          <td class="mu">{{ $site->city ?? '—' }}</td>
          <td class="n r">{{ $assetCount[$site->id] ?? 0 }}</td>
          <td class="mu">{{ $site->contact_name ?: '—' }}</td>
          <td>
            @if ($site->lat && $site->lng)
              <span class="xsd t-ok"><i></i>Saved</span>
            @else
              <span class="xsd t-amb"><i></i>Not set</span>
            @endif
          </td>
          <td class="n r">
            @if ($site->geofence_radius_meters)
              {{ $site->geofence_radius_meters }} m
            @else
              <span class="mu">—</span>
            @endif
          </td>
          <td class="mu">{{ ($site->always_enforce_geofence ?? false) ? 'Yes' : 'No' }}</td>
          <td>
            <span class="xsd {{ $site->is_active ? 't-ok' : 't-mu' }}"><i></i>{{ $site->is_active ? 'Active' : 'Inactive' }}</span>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="9" class="xempty">
            <h4>No sites yet</h4>
            <p><a href="{{ route('admin.sites.create') }}">Add your first site</a> to start logging service requests.</p>
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<div class="xpg">
  <div>
    @if ($sites->total() > 0)
      Showing <strong>{{ $sites->firstItem() }}</strong>–<strong>{{ $sites->lastItem() }}</strong>
      of <strong>{{ number_format($sites->total()) }}</strong> {{ Str::plural('site', $sites->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $sites->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($sites->hasPages())
      <nav class="xpn">
        @if ($sites->onFirstPage()) <span class="off">‹</span>
        @else <a href="{{ $sites->previousPageUrl() }}">‹</a> @endif

        @php
          $cur=$sites->currentPage(); $last=$sites->lastPage();
          $show=collect(range(1,$last))->filter(fn($p)=>$p===1||$p===$last||abs($p-$cur)<=1)->values();
        @endphp
        @foreach ($show as $i => $p)
          @if ($i>0 && $p-$show[$i-1]>1) <span class="dots">…</span> @endif
          @if ($p===$cur) <span class="on">{{ $p }}</span>
          @else <a href="{{ $sites->url($p) }}">{{ $p }}</a> @endif
        @endforeach

        @if ($sites->hasMorePages()) <a href="{{ $sites->nextPageUrl() }}">›</a>
        @else <span class="off">›</span> @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form=document.getElementById('site-filter');
  const search=document.getElementById('site-search');
  const spin=document.getElementById('site-spin');
  let timer=null;
  search.addEventListener('input',()=>{clearTimeout(timer);spin.style.display='block';timer=setTimeout(()=>form.submit(),400)});
  search.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();clearTimeout(timer);form.submit()}});
  document.querySelectorAll('.auto-submit').forEach(s=>s.addEventListener('change',()=>form.submit()));
})();
</script>
@endsection
