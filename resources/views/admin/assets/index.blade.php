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
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;gap:6px;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a em{font-style:normal;font-size:11px;color:var(--subtle)}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xbar form{justify-content:flex-end}
  .xbar form select.xin{width:auto;height:36px;min-width:130px}
  .xtbl tbody tr{cursor:pointer}
  .xtbl td{white-space:nowrap}
  .xtbl .cc{display:block;font-size:11.5px;color:var(--muted);font-weight:500}
  .xtbl .mu{color:var(--muted)}
  .xempty{white-space:normal}
  .xempty h4{font:700 16px var(--font-display);color:var(--ink);margin:0 0 4px}
  .xstat-red b{color:var(--red)}
</style>

@php
    $u = auth()->user();
    $full = \App\Models\Tenant::current()?->hasFeature('assets_full');
    $outOfService = ($counts['under_repair'] ?? 0) + ($counts['inactive'] ?? 0);
    $curStatus = request('status');
    $tabUrl = fn ($s) => route('admin.assets.index', array_filter(array_merge(request()->except('status', 'page'), ['status' => $s])));
@endphp

<div class="xph">
  <div class="xph-t">
    <div class="xcap">Equipment</div>
    <h1>{{ $plural }}</h1>
    <div class="xsub">
      <b>{{ number_format($counts['all'] ?? 0) }}</b> tracked
      @if (($counts['due'] ?? null) !== null)
        &middot; <b>{{ number_format($counts['due']) }}</b> due for service in 30 days
      @endif
      &middot; <span class="{{ $outOfService > 0 ? 'xstat-red' : '' }}"><b>{{ number_format($outOfService) }}</b> out of service</span>
    </div>
  </div>
  <div class="xacts">
    @if (\App\Services\Permissions\PermissionLevel::canView($u, 'asset.view') && $full)
      <a href="{{ route('admin.assets.labels', request()->query()) }}" class="xb" target="_blank">Print labels</a>
    @endif
    @if (\App\Services\Permissions\PermissionLevel::canChange($u, 'asset.import') && $full)
      <a href="{{ route('admin.assets.import') }}" class="xb">Import CSV</a>
    @endif
    @if (\App\Services\Permissions\PermissionLevel::canChange($u, 'asset.manage'))
      <a href="{{ route('admin.assets.create') }}" class="xb pri">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        <span>New {{ strtolower($label) }}</span>
      </a>
    @endif
  </div>
</div>

@if (session('error'))
  <div class="xnote t-cor">{{ session('error') }}</div>
@endif

<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl(null) }}" class="{{ !$curStatus ? 'on' : '' }}">All <em>{{ $counts['all'] ?? 0 }}</em></a>
    @foreach ($statusLabels as $k => $v)
      <a href="{{ $tabUrl($k) }}" class="{{ $curStatus === $k ? 'on' : '' }}">{{ $v }} <em>{{ $counts[$k] ?? 0 }}</em></a>
    @endforeach
  </div>
  <form method="GET" id="asset-filter">
    @if ($hasFilter)
      <a href="{{ route('admin.assets.index') }}" class="xclear">× Clear</a>
    @endif
    <select name="site_id" class="xin auto-submit" aria-label="Site">
      <option value="">All sites</option>
      @foreach ($sites as $s)
        <option value="{{ $s->id }}" @selected((string) request('site_id') === (string) $s->id)>{{ $s->name }}</option>
      @endforeach
    </select>
    <select name="category_id" class="xin auto-submit" aria-label="Category">
      <option value="">All categories</option>
      @foreach ($categories as $c)
        <option value="{{ $c->id }}" @selected((string) request('category_id') === (string) $c->id)>{{ $c->name }}</option>
      @endforeach
    </select>
    <select name="warranty" class="xin auto-submit" aria-label="Warranty">
      <option value="">Any warranty</option>
      <option value="in_warranty" @selected(request('warranty') === 'in_warranty')>In warranty</option>
      <option value="expired"     @selected(request('warranty') === 'expired')>Expired</option>
      <option value="none"        @selected(request('warranty') === 'none')>No warranty date</option>
    </select>
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="asset-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search {{ strtolower($plural) }}" autocomplete="off" id="asset-search" aria-label="Search">
    </label>
    @if ($curStatus)<input type="hidden" name="status" value="{{ $curStatus }}">@endif
    <input type="hidden" name="per_page" value="{{ $perPage }}">
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Asset</th><th>Category</th><th>Client · Site</th><th>Serial no.</th><th>Warranty</th><th>Last service</th><th>Status</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($assets as $a)
        @php $dot = ['active' => 't-ok', 'under_repair' => 't-amb', 'inactive' => 't-mu', 'decommissioned' => 't-mu']; $ls = $lastService[$a->id] ?? null; @endphp
        <tr onclick="window.location='{{ $full ? route('admin.assets.show', $a) : route('admin.assets.edit', $a) }}'">
          <td class="b">{{ $a->asset_code }}<span class="cc">{{ $a->name }}</span></td>
          <td class="mu">{{ $a->category?->name ?? '—' }}</td>
          <td class="mu">{{ $a->client?->name ?? '—' }}@if ($a->site) · {{ $a->site->name }}@endif</td>
          <td class="mu">{{ $a->serial_number ?: '—' }}</td>
          <td>
            @if ($a->status === 'decommissioned')
              <span class="mu">—</span>
            @elseif ($a->warranty_status === 'in_warranty')
              <span class="xsd t-ok"><i></i>In warranty · {{ $a->warranty_expiry_date->format('d M Y') }}</span>
            @elseif ($a->warranty_status === 'expired')
              <span class="xsd t-cor"><i></i>Expired · {{ $a->warranty_expiry_date->format('d M Y') }}</span>
            @else
              <span class="mu">—</span>
            @endif
          </td>
          <td class="mu">{{ $ls ? \Illuminate\Support\Carbon::parse($ls)->format('d M') : '—' }}</td>
          <td><span class="xsd {{ $dot[$a->status] ?? 't-mu' }}"><i></i>{{ $statusLabels[$a->status] ?? $a->status }}</span></td>
        </tr>
      @empty
        <tr>
          <td colspan="7" class="xempty">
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
</section>

<div class="xpg">
  <div>
    @if ($assets->total() > 0)
      Showing <strong>{{ $assets->firstItem() }}</strong>–<strong>{{ $assets->lastItem() }}</strong>
      of <strong>{{ number_format($assets->total()) }}</strong>
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ request()->fullUrlWithQuery(['per_page' => $opt, 'page' => 1]) }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($assets->hasPages())
      <nav class="xpn">
        @if ($assets->onFirstPage()) <span class="off">‹</span>
        @else <a href="{{ $assets->previousPageUrl() }}">‹</a> @endif
        @php
          $cur = $assets->currentPage(); $last = $assets->lastPage();
          $show = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $cur) <= 1)->values();
        @endphp
        @foreach ($show as $i => $p)
          @if ($i > 0 && $p - $show[$i - 1] > 1) <span class="dots">…</span> @endif
          @if ($p === $cur) <span class="on">{{ $p }}</span>
          @else <a href="{{ $assets->url($p) }}">{{ $p }}</a> @endif
        @endforeach
        @if ($assets->hasMorePages()) <a href="{{ $assets->nextPageUrl() }}">›</a>
        @else <span class="off">›</span> @endif
      </nav>
    @endif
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
