@extends('layouts.admin')

@php
    $sites          = $sites          ?? collect();
    $clients        = $clients        ?? collect();
    $perPage        = $perPage        ?? 25;
    $perPageOptions = $perPageOptions ?? [10, 25, 50, 100];
@endphp

@section('title', 'Sites')

@section('content')
<style>

  .st-head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .st-head h1{font-family:var(--font-display),sans-serif;font-size:26px;font-weight:700;letter-spacing:-.3px;line-height:1.15;margin:0;color:var(--ink)}
  .st-stats{display:flex;gap:16px;flex-wrap:wrap;margin-top:8px;font-size:12.5px;color:var(--muted)}
  .st-stats b{color:var(--ink);font-weight:700;margin-right:3px}
  .st-acts{display:flex;gap:10px}
  .st-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
  .st-tabs{display:flex;gap:2px;background:var(--soft);border-radius:11px;padding:3px}
  .st-tabs a{height:30px;display:inline-flex;align-items:center;padding:0 11px;border-radius:8px;font-size:12px;font-weight:600;color:var(--muted);text-decoration:none;white-space:nowrap}
  .st-tabs a em{font-style:normal;margin-left:5px;color:var(--subtle)}
  .st-tabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .st-srch{position:relative;display:flex;align-items:center;min-width:260px}
  .st-srch svg{position:absolute;left:12px;color:var(--subtle);pointer-events:none}
  .st-srch input{width:100%;height:38px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);font:500 13px var(--font-body);color:var(--ink);padding:0 36px 0 34px;outline:none}
  .st-srch input:focus{border-color:var(--acc,var(--brand))}
  .tb-spin{position:absolute;right:12px;width:12px;height:12px;border:2px solid var(--ln);border-top-color:var(--acc,var(--brand));border-radius:50%;display:none;animation:sspin .8s linear infinite}
  @keyframes sspin{to{transform:rotate(360deg)}}
  .st-clear{font-size:12.5px;font-weight:700;color:#D64545;text-decoration:none;margin-left:10px}
  .card{background:var(--surface);border:1px solid var(--ln);border-radius:14px;box-shadow:var(--shadow);overflow:hidden}
  .tblwrap{overflow-x:auto}
  table{width:100%;border-collapse:collapse;min-width:900px;font-size:12.5px}
  thead th{text-align:left;padding:10px 14px 8px;font-weight:600;font-size:9.5px;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);background:transparent;border-bottom:0;white-space:nowrap}
  thead th.r,tbody td.r{text-align:right}
  tbody td{padding:10px 14px;border-top:1px solid var(--ln);vertical-align:middle;color:var(--ink)}
  tbody tr{cursor:pointer;transition:background .1s}
  tbody tr:hover{background:var(--soft)}
  .cell-name{font-weight:600;color:var(--ink);display:block;font-size:13px}
  .cell-code{display:block;font-size:11px;color:var(--subtle);margin-top:1px}
  .cell-muted{color:var(--muted)}
  .cell-num{font-weight:600;font-variant-numeric:tabular-nums}
  .sd{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;white-space:nowrap}
  .sd i{width:7px;height:7px;border-radius:50%;background:#4CAF7A}.sd.off i{background:#9AA0AA}
  .ctr{font-size:12.5px;color:var(--ink)}.ctr small{display:block;font-size:11px;color:var(--subtle)}
  .sd.st-amber i{background:#F2B33D}
  .st-sel{height:34px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);font:600 12px var(--font-body);color:var(--ink);padding:0 28px 0 10px;outline:none;cursor:pointer}
  .empty{padding:70px 20px;text-align:center;color:var(--muted);font-size:14px}
  .empty h4{font-family:var(--font-display);font-size:18px;font-weight:700;color:var(--ink);margin:0 0 4px}
  .empty a{color:var(--amber);text-decoration:none;font-weight:700}

  .foot{padding:16px 20px;background:var(--fill2);border-top:1px solid var(--ln);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;font-size:13px;color:var(--muted)}
  .foot strong{color:var(--ink)}

  .per-page{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--muted)}
  .per-page select{font-family:var(--font-body);font-size:12.5px;padding:7px 24px 7px 12px;border-radius:999px;border:1px solid var(--ln);background:var(--surface);color:var(--ink);outline:none;cursor:pointer;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='5' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%235F5D6E' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 10px center}
  .pg-nav{display:flex;gap:4px}
  .pg-nav a,.pg-nav span{display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;font-size:12.5px;font-weight:700;color:var(--ink);background:var(--surface);border:1px solid var(--ln);border-radius:8px;text-decoration:none}
  .pg-nav a:hover{background:var(--soft)}
  .pg-nav .on{background:var(--amber);border-color:var(--amber);color:#fff}
  .pg-nav .off{color:var(--subtle);background:var(--soft);cursor:not-allowed;pointer-events:none}
</style>

@php
    $status = request('status', '');
    $hasFilter = request()->filled('q') || request()->filled('client_id') || request()->filled('location');
    $tabUrl = fn ($s) => route('admin.sites.index', array_filter(['status' => $s, 'q' => request('q'), 'client_id' => request('client_id'), 'location' => request('location'), 'per_page' => request('per_page')]));
@endphp
<div class="st-head">
  <div>
    <h1>Sites</h1>
    <div class="st-stats"><span><b>{{ number_format($counts['all']) }}</b>{{ $counts['all'] === 1 ? 'site' : 'sites' }}</span><span><b>{{ number_format($counts['assets']) }}</b>{{ $counts['assets'] === 1 ? 'asset' : 'assets' }} tracked</span></div>
  </div>
  <div class="st-acts">
    <a href="{{ route('admin.sites.import.show') }}" class="btn btn-ghost">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>Import
    </a>
    <a href="{{ route('admin.sites.create') }}" class="btn btn-primary">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>Add site
    </a>
  </div>
</div>

<form method="GET" class="st-bar" id="site-filter">
  <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
    <div class="st-tabs">
      <a href="{{ $tabUrl(null) }}" class="{{ $status === '' ? 'on' : '' }}">All<em>{{ $counts['all'] }}</em></a>
      <a href="{{ $tabUrl('active') }}" class="{{ $status === 'active' ? 'on' : '' }}">Active<em>{{ $counts['active'] }}</em></a>
      <a href="{{ $tabUrl('inactive') }}" class="{{ $status === 'inactive' ? 'on' : '' }}">Inactive<em>{{ $counts['inactive'] }}</em></a>
    </div>
    <select name="client_id" class="st-sel auto-submit" aria-label="Client">
      <option value="">All {{ mb_strtolower(term('client', 'plural')) }}</option>
      @foreach ($clients as $c)
        <option value="{{ $c->id }}" @selected((string) request('client_id') === (string) $c->id)>{{ $c->name }}</option>
      @endforeach
    </select>
    <select name="location" class="st-sel auto-submit" aria-label="Location">
      <option value="">Any location</option>
      <option value="set"   @selected(request('location')==='set')>Location set</option>
      <option value="unset" @selected(request('location')==='unset')>Not set</option>
    </select>
    @if ($hasFilter)<a href="{{ route('admin.sites.index', array_filter(['status' => $status])) }}" class="st-clear">× Clear</a>@endif
  </div>
  <label class="st-srch">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by code, name, address or city" autocomplete="off" id="site-search" aria-label="Search">
    <span class="tb-spin" id="site-spin"></span>
  </label>
  @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
  <input type="hidden" name="per_page" value="{{ $perPage }}">
</form>

<div class="card">
  <div class="tblwrap">
    <table>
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
            <td><span class="cell-name">{{ $site->name }}</span><span class="cell-code">{{ $site->site_code }}</span></td>
            <td class="cell-muted">{{ $site->client?->name ?? '—' }}</td>
            <td class="cell-muted">{{ $site->city ?? '—' }}</td>
            <td class="cell-num r">{{ $assetCount[$site->id] ?? 0 }}</td>
            <td class="cell-muted">{{ $site->contact_name ?: '—' }}</td>
            <td>
              @if ($site->lat && $site->lng)
                <span class="sd st-green"><i></i>Saved</span>
              @else
                <span class="sd st-amber"><i></i>Not set</span>
              @endif
            </td>
            <td class="cell-num r">
              @if ($site->geofence_radius_meters)
                {{ $site->geofence_radius_meters }} m
              @else
                <span class="cell-muted">—</span>
              @endif
            </td>
            <td class="cell-muted">{{ ($site->always_enforce_geofence ?? false) ? 'Yes' : 'No' }}</td>
            <td>
              <span class="sd {{ $site->is_active ? 'st-green' : 'off' }}"><i></i>{{ $site->is_active ? 'Active' : 'Inactive' }}</span>
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="9" class="empty">
              <h4>No sites yet</h4>
              <p><a href="{{ route('admin.sites.create') }}">Add your first site</a> to start logging service requests.</p>
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="foot">
    <div>
      @if ($sites->total() > 0)
        Showing <strong>{{ $sites->firstItem() }}</strong>–<strong>{{ $sites->lastItem() }}</strong>
        of <strong>{{ number_format($sites->total()) }}</strong> {{ Str::plural('site', $sites->total()) }}
      @else
        No results
      @endif
    </div>

    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
      <label class="per-page">
        Rows:
        <select onchange="window.location = this.value">
          @foreach ($perPageOptions as $opt)
            <option value="{{ $sites->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
          @endforeach
        </select>
      </label>

      @if ($sites->hasPages())
        <nav class="pg-nav">
          @if ($sites->onFirstPage()) <span class="off">‹</span>
          @else <a href="{{ $sites->previousPageUrl() }}">‹</a> @endif

          @php
            $cur=$sites->currentPage(); $last=$sites->lastPage();
            $show=collect(range(1,$last))->filter(fn($p)=>$p===1||$p===$last||abs($p-$cur)<=1)->values();
          @endphp
          @foreach ($show as $i => $p)
            @if ($i>0 && $p-$show[$i-1]>1) <span>…</span> @endif
            @if ($p===$cur) <span class="on">{{ $p }}</span>
            @else <a href="{{ $sites->url($p) }}">{{ $p }}</a> @endif
          @endforeach

          @if ($sites->hasMorePages()) <a href="{{ $sites->nextPageUrl() }}">›</a>
          @else <span class="off">›</span> @endif
        </nav>
      @endif
    </div>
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