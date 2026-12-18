@extends('layouts.admin')
@section('title', 'Holidays')

@section('content')
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xdate{display:flex;align-items:center;gap:12px}
  .xdb{display:flex;flex-direction:column;align-items:center;justify-content:center;width:44px;height:46px;background:var(--field);border:1px solid var(--ln);border-radius:9px;flex-shrink:0}
  .xdb .d{font:700 16px/1 var(--font-display);color:var(--ink)}
  .xdb .m{font:600 9px var(--font-body);color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-top:2px}
  .xdm .y{font:600 12px var(--font-body);color:var(--ink)}
  .xdm .wd{font:500 10.5px var(--font-body);color:var(--subtle);text-transform:uppercase;letter-spacing:.05em;margin-top:1px}
  .xbar select.xin{width:auto;height:36px;min-width:130px}
</style>

@php
  $scope     = request('scope');
  $hasFilter = request()->filled('q') || request()->filled('scope') || request()->filled('year');
  $tabUrl    = fn ($s) => route('admin.tenant-holidays.index', array_filter(['q' => request('q'), 'scope' => $s, 'year' => request('year'), 'per_page' => $perPage]));
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Holidays</h1>
    <div class="xsub">Non-working days — the SLA scheduler skips these when calculating response and resolution timers.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.tenant-holidays.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>New holiday</span>
    </a>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl(null) }}" class="{{ ! $scope ? 'on' : '' }}">All dates</a>
    <a href="{{ $tabUrl('upcoming') }}" class="{{ $scope === 'upcoming' ? 'on' : '' }}">Upcoming only</a>
    <a href="{{ $tabUrl('past') }}" class="{{ $scope === 'past' ? 'on' : '' }}">Past only</a>
  </div>

  <form method="GET" id="hol-filter">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="hol-search-ico"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="hol-search-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name…" autocomplete="off" id="hol-search" aria-label="Search">
    </label>

    @if ($scope)<input type="hidden" name="scope" value="{{ $scope }}">@endif

    <select name="year" class="xin auto-submit" aria-label="Year">
      <option value="">All years</option>
      @foreach ($years as $y)
        <option value="{{ $y }}" @selected((int) request('year') === $y)>{{ $y }}</option>
      @endforeach
    </select>

    <input type="hidden" name="per_page" value="{{ $perPage }}">

    @if ($hasFilter)
      <a href="{{ route('admin.tenant-holidays.index') }}" class="xclear">Clear</a>
    @endif
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Date</th>
        <th>Name</th>
        <th>Status</th>
        <th class="r" style="width:110px">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($holidays as $h)
        @php
          $isPast = $h->holiday_date->lt(now()->startOfDay());
          $isToday = $h->holiday_date->isSameDay(now());
        @endphp
        <tr>
          <td>
            <div class="xdate">
              <div class="xdb">
                <span class="d">{{ $h->holiday_date->format('d') }}</span>
                <span class="m">{{ $h->holiday_date->format('M') }}</span>
              </div>
              <div class="xdm">
                <div class="y">{{ $h->holiday_date->format('Y') }}</div>
                <div class="wd">{{ $h->holiday_date->format('l') }}</div>
              </div>
            </div>
          </td>
          <td class="b">{{ $h->name }}</td>
          <td>
            @if ($isToday)
              <span class="xsd t-amb"><i></i>Today</span>
            @elseif ($isPast)
              <span class="xsd t-mu"><i></i>Past</span>
            @else
              <span class="xsd t-ok"><i></i>Upcoming</span>
            @endif
          </td>
          <td>
            <div class="xrow">
              <a href="{{ route('admin.tenant-holidays.edit', $h) }}" class="xic" data-tip="Edit" aria-label="Edit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </a>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="4" class="xempty">
            No holidays yet. <a href="{{ route('admin.tenant-holidays.create') }}">Add your first holiday</a>.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<div class="xpg">
  <div>
    @if ($holidays->total() > 0)
      Showing <strong>{{ $holidays->firstItem() }}</strong>–<strong>{{ $holidays->lastItem() }}</strong>
      of <strong>{{ number_format($holidays->total()) }}</strong> {{ Str::plural('holiday', $holidays->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $holidays->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($holidays->hasPages())
      <nav class="xpn">
        @if ($holidays->onFirstPage())
          <span class="off">‹</span>
        @else
          <a href="{{ $holidays->previousPageUrl() }}">‹</a>
        @endif

        @php
          $current = $holidays->currentPage();
          $last    = $holidays->lastPage();
          $show    = collect(range(1, $last))
            ->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)
            ->values();
        @endphp
        @foreach ($show as $i => $page)
          @if ($i > 0 && $page - $show[$i-1] > 1) <span class="dots">…</span> @endif
          @if ($page === $current)
            <span class="on">{{ $page }}</span>
          @else
            <a href="{{ $holidays->url($page) }}">{{ $page }}</a>
          @endif
        @endforeach

        @if ($holidays->hasMorePages())
          <a href="{{ $holidays->nextPageUrl() }}">›</a>
        @else
          <span class="off">›</span>
        @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form   = document.getElementById('hol-filter');
  const search = document.getElementById('hol-search');
  const ico    = document.getElementById('hol-search-ico');
  const spin   = document.getElementById('hol-search-spin');
  let timer = null;

  // Debounced search (400ms after last keystroke)
  search.addEventListener('input', function () {
    clearTimeout(timer);
    ico.style.display = 'none';
    spin.style.display = 'block';
    timer = setTimeout(() => form.submit(), 400);
  });

  // Enter submits immediately
  search.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      clearTimeout(timer);
      form.submit();
    }
  });

  // Auto-submit when the year dropdown changes
  document.querySelectorAll('.auto-submit').forEach(sel => {
    sel.addEventListener('change', () => form.submit());
  });
})();
</script>
@endsection
