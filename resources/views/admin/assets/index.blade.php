@extends('layouts.admin')

@php
    $assets         = $assets         ?? collect();
    $sites          = $sites          ?? collect();
    $categories     = $categories     ?? collect();
    $perPage        = $perPage        ?? 10;
    $perPageOptions = $perPageOptions ?? [10, 25, 50, 100];
    $statusLabels   = ['active' => 'Active', 'under_repair' => 'Under repair', 'inactive' => 'Inactive', 'decommissioned' => 'Decommissioned'];
    $statusClass    = ['active' => 'status-ok', 'under_repair' => 'status-warn', 'inactive' => 'status-off', 'decommissioned' => 'status-off'];
    $hasFilter      = request()->filled('q') || request()->filled('site_id') || request()->filled('category_id')
                   || request()->filled('status') || request()->filled('warranty');
@endphp

@section('title', $plural)

@section('content')
<style>
  .as-head{display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-bottom:18px}
  .as-cap{font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--subtle);margin-bottom:4px}
  .as-head h1{font-family:var(--font-display),sans-serif;font-size:26px;font-weight:800;letter-spacing:-.02em;margin:0;color:var(--ink)}
  .as-stats{display:flex;gap:16px;flex-wrap:wrap;margin-top:6px;font-size:12.5px;color:var(--muted)}
  .as-stats b{color:var(--ink);font-weight:700;margin-right:3px}
  .as-stats .red b{color:var(--red)}
  .as-acts{display:flex;gap:8px;flex-wrap:wrap}
  .btn{display:inline-flex;align-items:center;gap:7px;border-radius:10px;padding:9px 16px;font-family:var(--font-body),sans-serif;font-size:13px;font-weight:700;border:1px solid transparent;cursor:pointer;text-decoration:none;white-space:nowrap}
  .btn-primary{background:var(--brand);color:#fff}
  .btn-primary:hover{filter:brightness(.92)}
  .btn-ghost{background:var(--surface);color:var(--ink);border-color:var(--ln)}
  .btn-ghost:hover{background:var(--soft)}
  .as-bar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:14px}
  .as-tabs{display:inline-flex;background:var(--soft);padding:3px;border-radius:11px;gap:2px;flex-wrap:wrap}
  .as-tabs a{display:inline-flex;align-items:center;gap:6px;height:30px;padding:0 12px;border-radius:8px;font-size:12.5px;font-weight:600;color:var(--muted);text-decoration:none}
  .as-tabs a em{font-style:normal;font-size:11px;color:var(--subtle)}
  .as-tabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 2px rgba(0,0,0,.08)}
  .as-filter{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
  .tb-search{position:relative;display:flex;align-items:center}
  .tb-search svg{position:absolute;left:10px;color:var(--subtle)}
  .tb-search input{width:230px;height:34px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);padding:0 28px 0 32px;font-family:var(--font-body);font-size:12.5px;color:var(--ink);outline:none}
  .tb-spin{position:absolute;right:10px;width:11px;height:11px;border:2px solid var(--ln);border-top-color:var(--brand);border-radius:50%;display:none;animation:sspin .8s linear infinite}
  @keyframes sspin{to{transform:rotate(360deg)}}
  .tb-sel{height:34px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);font-family:var(--font-body);font-size:12.5px;color:var(--ink);padding:0 10px;outline:none;cursor:pointer}
  .tb-clear{font-size:12px;font-weight:700;color:var(--red);text-decoration:none}
  .card{background:var(--surface);border:1px solid var(--ln);border-radius:14px;overflow:hidden}
  .tblwrap{overflow-x:auto}
  table{width:100%;border-collapse:collapse;min-width:900px}
  thead th{text-align:left;padding:10px 16px;font-weight:700;font-size:9.5px;letter-spacing:.06em;text-transform:uppercase;color:var(--subtle);border-bottom:1px solid var(--ln);white-space:nowrap}
  tbody td{padding:11px 16px;border-bottom:1px solid var(--ln);vertical-align:middle;color:var(--ink);font-size:12.5px;white-space:nowrap}
  tbody tr:last-child td{border-bottom:0}
  tbody tr{cursor:pointer}
  tbody tr:hover{background:var(--soft)}
  .as-code{font-weight:700;color:var(--ink)}
  .as-sub{display:block;font-size:11.5px;color:var(--muted);font-weight:500}
  .cell-muted{color:var(--muted)}
  .as-d{display:inline-flex;align-items:center;gap:7px;font-weight:600}
  .as-d:before{content:"";width:7px;height:7px;border-radius:50%;background:var(--subtle)}
  .as-d.ok:before{background:var(--green)}
  .as-d.warn:before{background:var(--pop-amb,#D98A00)}
  .as-d.bad:before{background:var(--red)}
  .empty{padding:60px 20px;text-align:center;color:var(--muted);font-size:13px;white-space:normal}
  .empty h4{font-family:var(--font-display);font-size:16px;font-weight:700;color:var(--ink);margin:0 0 4px}
  .empty a{color:var(--brand);text-decoration:none;font-weight:700}
  .foot{padding:12px 16px;border-top:1px solid var(--ln);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;font-size:12px;color:var(--muted)}
  .foot strong{color:var(--ink)}
  .per-page{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted)}
  .per-page select{font-family:var(--font-body);font-size:12px;padding:5px 22px 5px 10px;border-radius:8px;border:1px solid var(--ln);background:var(--surface);color:var(--ink)}
  .pg-nav{display:flex;gap:4px}
  .pg-nav a,.pg-nav span{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;font-size:12px;font-weight:700;color:var(--ink);background:var(--surface);border:1px solid var(--ln);border-radius:8px;text-decoration:none}
  .pg-nav .on{background:var(--brand);border-color:var(--brand);color:#fff}
  .pg-nav .off{color:var(--subtle);pointer-events:none}
  .alert-err{background:var(--red-soft);border:1px solid var(--ln);color:var(--red);padding:12px 14px;border-radius:10px;margin-bottom:14px;font-size:13px}
</style>

@php
    $u = auth()->user();
    $full = \App\Models\Tenant::current()?->hasFeature('assets_full');
    $outOfService = ($counts['under_repair'] ?? 0) + ($counts['inactive'] ?? 0);
    $curStatus = request('status');
    $tabUrl = fn ($s) => route('admin.assets.index', array_filter(array_merge(request()->except('status', 'page'), ['status' => $s])));
@endphp

<div class="as-head">
  <div>
    <div class="as-cap">Equipment</div>
    <h1>{{ $plural }}</h1>
    <div class="as-stats">
      <span><b>{{ number_format($counts['all'] ?? 0) }}</b>tracked</span>
      @if (($counts['due'] ?? null) !== null)
        <span><b>{{ number_format($counts['due']) }}</b>due for service in 30 days</span>
      @endif
      <span class="{{ $outOfService > 0 ? 'red' : '' }}"><b>{{ number_format($outOfService) }}</b>out of service</span>
    </div>
  </div>
  <div class="as-acts">
    @if (\App\Services\Permissions\PermissionLevel::canView($u, 'asset.view') && $full)
      <a href="{{ route('admin.assets.labels', request()->query()) }}" class="btn btn-ghost" target="_blank">Print labels</a>
    @endif
    @if (\App\Services\Permissions\PermissionLevel::canChange($u, 'asset.import') && $full)
      <a href="{{ route('admin.assets.import') }}" class="btn btn-ghost">Import CSV</a>
    @endif
    @if (\App\Services\Permissions\PermissionLevel::canChange($u, 'asset.manage'))
      <a href="{{ route('admin.assets.create') }}" class="btn btn-primary">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        New {{ strtolower($label) }}
      </a>
    @endif
  </div>
</div>

@if (session('error'))
  <div class="alert-err">{{ session('error') }}</div>
@endif

<div class="as-bar">
  <div class="as-tabs">
    <a href="{{ $tabUrl(null) }}" class="{{ !$curStatus ? 'on' : '' }}">All <em>{{ $counts['all'] ?? 0 }}</em></a>
    @foreach ($statusLabels as $k => $v)
      <a href="{{ $tabUrl($k) }}" class="{{ $curStatus === $k ? 'on' : '' }}">{{ $v }} <em>{{ $counts[$k] ?? 0 }}</em></a>
    @endforeach
  </div>
  <form method="GET" class="as-filter" id="asset-filter">
    <div class="tb-search">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($plural) }}" autocomplete="off" id="asset-search">
      <span class="tb-spin" id="asset-spin"></span>
    </div>
    <select name="site_id" class="tb-sel auto-submit">
      <option value="">All sites</option>
      @foreach ($sites as $s)
        <option value="{{ $s->id }}" @selected((string) request('site_id') === (string) $s->id)>{{ $s->name }}</option>
      @endforeach
    </select>
    <select name="category_id" class="tb-sel auto-submit">
      <option value="">All categories</option>
      @foreach ($categories as $c)
        <option value="{{ $c->id }}" @selected((string) request('category_id') === (string) $c->id)>{{ $c->name }}</option>
      @endforeach
    </select>
    <select name="warranty" class="tb-sel auto-submit">
      <option value="">Any warranty</option>
      <option value="in_warranty" @selected(request('warranty') === 'in_warranty')>In warranty</option>
      <option value="expired"     @selected(request('warranty') === 'expired')>Expired</option>
      <option value="none"        @selected(request('warranty') === 'none')>No warranty date</option>
    </select>
    @if ($curStatus)<input type="hidden" name="status" value="{{ $curStatus }}">@endif
    @if ($hasFilter)
      <a href="{{ route('admin.assets.index') }}" class="tb-clear">× Clear</a>
    @endif
    <input type="hidden" name="per_page" value="{{ $perPage }}">
  </form>
</div>

<div class="card">
  <div class="tblwrap">
    <table>
      <thead>
        <tr>
          <th>Asset</th><th>Category</th><th>Client · Site</th><th>Serial no.</th><th>Warranty</th><th>Last service</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($assets as $a)
          @php $dot = ['active' => 'ok', 'under_repair' => 'warn', 'inactive' => '', 'decommissioned' => '']; $ls = $lastService[$a->id] ?? null; @endphp
          <tr onclick="window.location='{{ $full ? route('admin.assets.show', $a) : route('admin.assets.edit', $a) }}'">
            <td><span class="as-code">{{ $a->asset_code }}</span><span class="as-sub">{{ $a->name }}</span></td>
            <td class="cell-muted">{{ $a->category?->name ?? '—' }}</td>
            <td class="cell-muted">{{ $a->client?->name ?? '—' }}@if ($a->site) · {{ $a->site->name }}@endif</td>
            <td class="cell-muted">{{ $a->serial_number ?: '—' }}</td>
            <td>
              @if ($a->status === 'decommissioned')
                <span class="cell-muted">—</span>
              @elseif ($a->warranty_status === 'in_warranty')
                <span class="as-d ok">In warranty · {{ $a->warranty_expiry_date->format('d M Y') }}</span>
              @elseif ($a->warranty_status === 'expired')
                <span class="as-d bad">Expired · {{ $a->warranty_expiry_date->format('d M Y') }}</span>
              @else
                <span class="cell-muted">—</span>
              @endif
            </td>
            <td class="cell-muted">{{ $ls ? \Illuminate\Support\Carbon::parse($ls)->format('d M') : '—' }}</td>
            <td><span class="as-d {{ $dot[$a->status] ?? '' }}">{{ $statusLabels[$a->status] ?? $a->status }}</span></td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="empty">
              @if ($hasFilter || $curStatus)
                <h4>No {{ strtolower($plural) }} match your search</h4>
                <p>Try different words or <a href="{{ route('admin.assets.index') }}">clear all filters</a>.</p>
              @else
                <h4>No {{ strtolower($plural) }} yet</h4>
                @if (\App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'asset.manage'))
                  <p><a href="{{ route('admin.assets.create') }}">Add your first {{ strtolower($label) }}</a> to start tracking equipment.</p>
                @endif
              @endif
            </td>
          </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="foot">
    <div>
      @if ($assets->total() > 0)
        Showing <strong>{{ $assets->firstItem() }}</strong>–<strong>{{ $assets->lastItem() }}</strong>
        of <strong>{{ number_format($assets->total()) }}</strong>
      @else
        No results
      @endif
    </div>
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap">
      <label class="per-page">
        Rows:
        <select onchange="window.location = this.value">
          @foreach ($perPageOptions as $opt)
            <option value="{{ request()->fullUrlWithQuery(['per_page' => $opt, 'page' => 1]) }}" @selected($perPage === $opt)>{{ $opt }}</option>
          @endforeach
        </select>
      </label>

      @if ($assets->hasPages())
        <nav class="pg-nav">
          @if ($assets->onFirstPage()) <span class="off">‹</span>
          @else <a href="{{ $assets->previousPageUrl() }}">‹</a> @endif
          @php
            $cur = $assets->currentPage(); $last = $assets->lastPage();
            $show = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $cur) <= 1)->values();
          @endphp
          @foreach ($show as $i => $p)
            @if ($i > 0 && $p - $show[$i - 1] > 1) <span>…</span> @endif
            @if ($p === $cur) <span class="on">{{ $p }}</span>
            @else <a href="{{ $assets->url($p) }}">{{ $p }}</a> @endif
          @endforeach
          @if ($assets->hasMorePages()) <a href="{{ $assets->nextPageUrl() }}">›</a>
          @else <span class="off">›</span> @endif
        </nav>
      @endif
    </div>
  </div>
</div>

<script>
(function () {
  const form = document.getElementById('asset-filter');
  const search = document.getElementById('asset-search');
  const spin = document.getElementById('asset-spin');
  let timer = null;
  search.addEventListener('input', () => { clearTimeout(timer); spin.style.display = 'block'; timer = setTimeout(() => form.submit(), 400); });
  search.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); form.submit(); } });
  document.querySelectorAll('.auto-submit').forEach(s => s.addEventListener('change', () => form.submit()));
})();
</script>
@endsection