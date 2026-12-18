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
<style>
  .ct-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .ct-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .ct-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .ct-stats span{white-space:nowrap}
  .ct-stats b{color:var(--ink);font-weight:700}
  .ct-stats b.amb{color:var(--amber)}
  .ct-sub{font-size:12.5px;color:var(--muted);margin-top:4px;max-width:64ch;line-height:1.45}
  .ct-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:36px;padding:0 14px;border-radius:10px;border:1px solid transparent;background:var(--btn);color:var(--btntx);font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap}
  .ct-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
  .ct-srch{flex:1;min-width:230px;display:flex;align-items:center;gap:8px;height:36px;padding:0 12px;border:1px solid var(--line);border-radius:10px;background:var(--surface);color:var(--subtle);position:relative}
  .ct-srch input{border:0;outline:0;background:transparent;font-size:12.5px;font-weight:500;color:var(--ink);width:100%}
  .tb-spin{position:absolute;right:12px;width:12px;height:12px;border:2px solid var(--ln);border-top-color:var(--acc);border-radius:50%;display:none;animation:sspin .8s linear infinite}
  @keyframes sspin{to{transform:rotate(360deg)}}
  .ct-sel{height:36px;font-size:12.5px;font-weight:500;padding:0 10px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink);cursor:pointer}
  .ct-clear{font-size:12.5px;font-weight:700;color:var(--red);text-decoration:none;padding:0 6px}
  .ct-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:6px 6px 4px}
  .ct-tw{overflow-x:auto}
  table.ct{width:100%;border-collapse:collapse;min-width:900px}
  table.ct th{text-align:left;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  table.ct th.r,table.ct td.r{text-align:right}
  table.ct td{padding:8px 10px;border-top:1px solid var(--line);font-size:12.5px;font-weight:500;line-height:1.3;color:var(--ink);white-space:nowrap;vertical-align:middle}
  table.ct td.b{font-weight:700}
  table.ct td.mu{color:var(--muted)}
  table.ct td.num{font-variant-numeric:tabular-nums}
  table.ct tbody tr{cursor:pointer}
  table.ct tbody tr:hover td{background:var(--fill2)}
  table.ct tbody tr:hover td:first-child{border-radius:8px 0 0 8px}
  table.ct tbody tr:hover td:last-child{border-radius:0 8px 8px 0}
  table.ct tbody tr.ct-none{cursor:default}
  table.ct tbody tr.ct-none:hover td{background:none}
  .ct-sd{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:var(--ink);white-space:nowrap}
  .ct-sd i{width:7px;height:7px;border-radius:50%;flex:none;background:var(--subtle)}
  .ct-sd.amb i{background:#D99A00}.ct-sd.ok i{background:var(--green)}.ct-sd.cor i{background:var(--red)}
  .ct-empty{padding:30px 16px;text-align:center;color:var(--muted);font-size:12px}
  .ct-empty h4{font-size:14px;font-weight:700;color:var(--ink);margin:0 0 4px}
  .ct-empty a{color:var(--acc);text-decoration:none;font-weight:700}
  .ct-foot{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;padding:9px 10px 6px;font-size:11.5px;font-weight:500;color:var(--subtle)}
  .ct-foot strong{color:var(--ink)}
  .per-page{display:flex;align-items:center;gap:8px}
  .per-page select{font-size:12px;padding:5px 10px;border-radius:8px;border:1px solid var(--line);background:var(--surface);color:var(--ink);cursor:pointer}
  .pg-nav{display:flex;gap:4px}
  .pg-nav a,.pg-nav span{display:inline-flex;align-items:center;justify-content:center;min-width:30px;height:30px;padding:0 9px;font-size:12px;font-weight:700;color:var(--ink);background:var(--surface);border:1px solid var(--line);border-radius:8px;text-decoration:none}
  .pg-nav a:hover{background:var(--fill)}
  .pg-nav .on{background:var(--btn);border-color:transparent;color:var(--btntx)}
  .pg-nav .off{color:var(--subtle);background:var(--fill2);pointer-events:none}
  .alert-err{background:var(--red-soft);border:1px solid var(--line);color:var(--red);padding:12px 14px;border-radius:10px;margin-bottom:14px;font-size:13px}
  .alert-ok{background:var(--green-soft);border:1px solid var(--line);color:var(--green);padding:12px 14px;border-radius:10px;margin-bottom:14px;font-size:13px}
</style>

<div class="ct-head">
  <div>
    <h1>{{ $plural }}</h1>
    <div class="ct-stats">
      <span><b>{{ $stats['active'] }}</b> active</span>
      <span><b class="amb">{{ $stats['expiring'] }}</b> expiring soon</span>
      @if ($stats['value'] !== null)
        <span><b>{{ number_format($stats['value'], 3) }}</b> annual value</span>
      @endif
    </div>
    <div class="ct-sub">Service agreements, AMCs and warranties for your clients.</div>
  </div>
  @if ($canManage)
    <a href="{{ route('admin.contracts.create') }}" class="ct-btn">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      New {{ strtolower($label) }}
    </a>
  @endif
</div>

@if (session('error'))
  <div class="alert-err">{{ session('error') }}</div>
@endif
@if (session('success'))
  <div class="alert-ok">{{ session('success') }}</div>
@endif

<form method="GET" class="ct-bar" id="contract-filter">
  <label class="ct-srch">
    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by number or client" autocomplete="off" id="contract-search">
    <span class="tb-spin" id="contract-spin"></span>
  </label>
  <select name="client_id" class="ct-sel auto-submit">
    <option value="">All clients</option>
    @foreach ($clients as $c)
      <option value="{{ $c->id }}" @selected((string) request('client_id') === (string) $c->id)>{{ $c->name }}</option>
    @endforeach
  </select>
  <select name="contract_type" class="ct-sel auto-submit">
    <option value="">All types</option>
    @foreach (\App\Models\Contract::TYPES as $k => $v)
      <option value="{{ $k }}" @selected(request('contract_type') === $k)>{{ $v }}</option>
    @endforeach
  </select>
  <select name="status" class="ct-sel auto-submit">
    <option value="">All status</option>
    @foreach (\App\Models\Contract::STATUSES as $k => $v)
      <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
    @endforeach
  </select>
  <select name="expiry" class="ct-sel auto-submit">
    <option value="">Any expiry</option>
    <option value="30"      @selected(request('expiry') === '30')>Ends within 30 days</option>
    <option value="60"      @selected(request('expiry') === '60')>Ends within 60 days</option>
    <option value="90"      @selected(request('expiry') === '90')>Ends within 90 days</option>
    <option value="expired" @selected(request('expiry') === 'expired')>Already ended</option>
  </select>
  <select name="has_cap" class="ct-sel auto-submit">
    <option value="">Any cap</option>
    <option value="1" @selected(request()->boolean('has_cap'))>Has a call cap</option>
  </select>
  @if ($hasFilter)
    <a href="{{ route('admin.contracts.index') }}" class="ct-clear">× Clear</a>
  @endif
  <input type="hidden" name="per_page" value="{{ $perPage }}">
</form>

<section class="ct-card">
  <div class="ct-tw">
    <table class="ct">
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
            <td><span class="ct-sd {{ $dot[$c->status] ?? 'mu' }}"><i></i>{{ $c->status_label }}</span></td>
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
            <td colspan="{{ $showMoney ? 9 : 8 }}" class="ct-empty">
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
  </div>

  <div class="ct-foot">
    <div>
      @if ($contracts->total() > 0)
        Showing <strong>{{ $contracts->firstItem() }}</strong>–<strong>{{ $contracts->lastItem() }}</strong>
        of <strong>{{ number_format($contracts->total()) }}</strong>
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

      @if ($contracts->hasPages())
        <nav class="pg-nav">
          @if ($contracts->onFirstPage()) <span class="off">‹</span>
          @else <a href="{{ $contracts->previousPageUrl() }}">‹</a> @endif
          @php
            $cur = $contracts->currentPage(); $last = $contracts->lastPage();
            $show = collect(range(1, $last))->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $cur) <= 1)->values();
          @endphp
          @foreach ($show as $i => $p)
            @if ($i > 0 && $p - $show[$i - 1] > 1) <span>…</span> @endif
            @if ($p === $cur) <span class="on">{{ $p }}</span>
            @else <a href="{{ $contracts->url($p) }}">{{ $p }}</a> @endif
          @endforeach
          @if ($contracts->hasMorePages()) <a href="{{ $contracts->nextPageUrl() }}">›</a>
          @else <span class="off">›</span> @endif
        </nav>
      @endif
    </div>
  </div>
</section>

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
