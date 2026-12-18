@extends('layouts.admin')

@php
    $contracts      = $contracts      ?? collect();
    $clients        = $clients        ?? collect();
    $perPage        = $perPage        ?? 10;
    $perPageOptions = $perPageOptions ?? [10, 25, 50, 100];
    $dot            = ['draft' => 'mu', 'active' => 'ok', 'expiring_soon' => 'amb', 'expired' => 'cor', 'renewed' => 'mu', 'cancelled' => 'mu'];
    $stats          = $stats ?? ['active' => 0, 'expiring' => 0, 'value' => null];
    $hasFilter      = request()->filled('q') || request()->filled('client_id') || request()->filled('contract_type')
                   || request()->filled('status') || request()->filled('expiry') || request()->boolean('has_cap');
    $showMoney      = $showMoney ?? false;
    $canManage      = \App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'contract.manage');
@endphp

@section('title', $plural)

@section('content')
@include('layouts._page_ui')
<style>
  .xbar form{justify-content:flex-start}
  .xbar form select.xin{width:auto;height:36px;min-width:120px}
  .xbar form .xsrch{flex:1 1 230px}
  .xtbl td{white-space:nowrap}
  .xtbl tbody tr{cursor:pointer}
  .xtbl tbody tr.ct-none{cursor:default}
  .xtbl tbody tr.ct-none:hover td{background:none}
  .xtbl td.mu{color:var(--muted)}
  .xtbl td.num{font-variant-numeric:tabular-nums}
  .xempty h4{font:700 14px var(--font-display);color:var(--ink);margin:0 0 4px}
  .xsub b{color:var(--ink);font-weight:700}
  .xsub b.amb{color:var(--amber)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $plural }}</h1>
    <div class="xsub">
      Service agreements, AMCs and warranties for your clients.
      <br>
      <b>{{ $stats['active'] }}</b> active &middot;
      <b class="amb">{{ $stats['expiring'] }}</b> expiring soon
      @if ($stats['value'] !== null)
        &middot; <b>{{ number_format($stats['value'], 3) }}</b> annual value
      @endif
    </div>
  </div>
  <div class="xacts">
    @if ($canManage)
      <a href="{{ route('admin.contracts.create') }}" class="xb pri">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        <span>New {{ strtolower($label) }}</span>
      </a>
    @endif
  </div>
</div>

@if (session('error'))
  <div class="xnote t-cor">{{ session('error') }}</div>
@endif
@if (session('success'))
  <div class="xok">{{ session('success') }}</div>
@endif

<div class="xbar">
  <form method="GET" id="contract-filter">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by number or client" autocomplete="off" id="contract-search" aria-label="Search">
      <span class="xspin" id="contract-spin"></span>
    </label>
    <select name="client_id" class="xin auto-submit" aria-label="Client">
      <option value="">All clients</option>
      @foreach ($clients as $c)
        <option value="{{ $c->id }}" @selected((string) request('client_id') === (string) $c->id)>{{ $c->name }}</option>
      @endforeach
    </select>
    <select name="contract_type" class="xin auto-submit" aria-label="Type">
      <option value="">All types</option>
      @foreach (\App\Models\Contract::TYPES as $k => $v)
        <option value="{{ $k }}" @selected(request('contract_type') === $k)>{{ $v }}</option>
      @endforeach
    </select>
    <select name="status" class="xin auto-submit" aria-label="Status">
      <option value="">All status</option>
      @foreach (\App\Models\Contract::STATUSES as $k => $v)
        <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
      @endforeach
    </select>
    <select name="expiry" class="xin auto-submit" aria-label="Expiry">
      <option value="">Any expiry</option>
      <option value="30"      @selected(request('expiry') === '30')>Ends within 30 days</option>
      <option value="60"      @selected(request('expiry') === '60')>Ends within 60 days</option>
      <option value="90"      @selected(request('expiry') === '90')>Ends within 90 days</option>
      <option value="expired" @selected(request('expiry') === 'expired')>Already ended</option>
    </select>
    <select name="has_cap" class="xin auto-submit" aria-label="Cap">
      <option value="">Any cap</option>
      <option value="1" @selected(request()->boolean('has_cap'))>Has a call cap</option>
    </select>
    @if ($hasFilter)
      <a href="{{ route('admin.contracts.index') }}" class="xclear">× Clear</a>
    @endif
    <input type="hidden" name="per_page" value="{{ $perPage }}">
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Number</th><th>Client</th><th>Type</th><th>Status</th><th>Start</th><th>End</th><th>Calls used</th>@if ($showMoney)<th class="r">Value</th>@endif<th>Covers</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($contracts as $c)
        <tr onclick="window.location='{{ route('admin.contracts.show', $c) }}'">
          <td class="b">{{ $c->contract_number }}</td>
          <td class="b">{{ $c->client?->name ?? '—' }}</td>
          <td class="mu">{{ $c->type_label }}</td>
          <td><span class="xsd {{ ['draft' => 't-mu', 'active' => 't-ok', 'expiring_soon' => 't-amb', 'expired' => 't-cor', 'renewed' => 't-mu', 'cancelled' => 't-mu'][$c->status] ?? 't-mu' }}"><i></i>{{ $c->status_label }}</span></td>
          <td class="mu">{{ $c->start_date?->format('j M Y') }}</td>
          <td class="mu">{{ $c->end_date?->format('j M Y') }}</td>
          <td class="mu">
            @if ($c->max_calls)
              <span @if ($c->calls_used_current_period > $c->max_calls) style="color:var(--red);font-weight:700" @elseif ($c->calls_used_current_period >= $c->max_calls * 0.8) style="color:var(--amber);font-weight:700" @endif>{{ $c->calls_used_current_period }} of {{ $c->max_calls }}</span>
            @else
              {{ $c->calls_used_current_period }} · no cap
            @endif
          </td>
          @if ($showMoney)
            <td class="r num mu">{{ $c->annual_value !== null ? number_format((float) $c->annual_value, 3) : '—' }}</td>
          @endif
          <td class="mu">
            {{ $c->sites_count ? $c->sites_count . ' ' . \Illuminate\Support\Str::plural('site', $c->sites_count) : 'All sites' }}
            · {{ $c->categories_count ? $c->categories_count . ' ' . \Illuminate\Support\Str::plural('category', $c->categories_count) : 'All categories' }}
          </td>
        </tr>
      @empty
        <tr class="ct-none">
          <td colspan="{{ $showMoney ? 9 : 8 }}" class="xempty">
            @if ($hasFilter)
              <h4>No {{ strtolower($plural) }} match.</h4>
              <p>Try different words or <a href="{{ route('admin.contracts.index') }}">clear all filters</a>.</p>
            @else
              <h4>No {{ strtolower($plural) }} yet.</h4>
              @if ($canManage)
                <p><a href="{{ route('admin.contracts.create') }}">Add your first {{ strtolower($label) }}</a> to cover a client's work.</p>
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
    @if ($contracts->total() > 0)
      Showing <strong>{{ $contracts->firstItem() }}</strong>–<strong>{{ $contracts->lastItem() }}</strong>
      of <strong>{{ number_format($contracts->total()) }}</strong>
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

    @if ($contracts->hasPages())
      <nav class="xpn">
        @if ($contracts->onFirstPage()) <span class="off">‹</span>
        @else <a href="{{ $contracts->previousPageUrl() }}">‹</a> @endif
        @php
          $cur = $contracts->currentPage(); $last = $contracts->lastPage();
          $show = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $cur) <= 1)->values();
        @endphp
        @foreach ($show as $i => $p)
          @if ($i > 0 && $p - $show[$i - 1] > 1) <span class="dots">…</span> @endif
          @if ($p === $cur) <span class="on">{{ $p }}</span>
          @else <a href="{{ $contracts->url($p) }}">{{ $p }}</a> @endif
        @endforeach
        @if ($contracts->hasMorePages()) <a href="{{ $contracts->nextPageUrl() }}">›</a>
        @else <span class="off">›</span> @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form = document.getElementById('contract-filter');
  const search = document.getElementById('contract-search');
  const spin = document.getElementById('contract-spin');
  let timer = null;
  search.addEventListener('input', () => { clearTimeout(timer); spin.style.display = 'block'; timer = setTimeout(() => form.submit(), 400); });
  search.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); form.submit(); } });
  document.querySelectorAll('.auto-submit').forEach(s => s.addEventListener('change', () => form.submit()));
})();
</script>
@endsection
