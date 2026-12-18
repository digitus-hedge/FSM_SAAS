@extends('layouts.admin')
@section('title', 'Tax Rates')

@section('content')
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xdef{display:inline-block;font:700 10px var(--font-body);letter-spacing:.04em;padding:3px 8px;border-radius:999px;background:var(--btn);color:var(--btntx)}
</style>

@php
  $status    = request('status');
  $hasFilter = request()->filled('q') || request()->filled('status');
  $tabUrl    = fn ($s) => route('admin.tax-rates.index', array_filter(['q' => request('q'), 'status' => $s, 'per_page' => $perPage]));
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Tax Rates</h1>
    <div class="xsub">Tax rates used on quotes and invoices. Mark one as default so it pre-fills new line items.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.tax-rates.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>New tax rate</span>
    </a>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl(null) }}" class="{{ ! $status ? 'on' : '' }}">All</a>
    <a href="{{ $tabUrl('active') }}" class="{{ $status === 'active' ? 'on' : '' }}">Active</a>
    <a href="{{ $tabUrl('inactive') }}" class="{{ $status === 'inactive' ? 'on' : '' }}">Inactive</a>
  </div>

  <form method="GET" id="tax-filter">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="tax-search-ico"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="tax-search-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name…" autocomplete="off" id="tax-search" aria-label="Search">
    </label>
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <input type="hidden" name="per_page" value="{{ $perPage }}">
    @if ($hasFilter)
      <a href="{{ route('admin.tax-rates.index') }}" class="xclear">Clear</a>
    @endif
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Name</th>
        <th>Rate</th>
        <th>Default</th>
        <th>Status</th>
        <th class="r" style="width:150px">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($rates as $rate)
        <tr>
          <td class="b">{{ $rate->name }}</td>
          <td class="b">{{ number_format((float) $rate->rate_percent, 2) }}%</td>
          <td>
            @if ($rate->is_default)
              <span class="xdef">DEFAULT</span>
            @else
              <span style="color:var(--subtle)">—</span>
            @endif
          </td>
          <td>
            @if ($rate->is_active)
              <span class="xsd t-ok"><i></i>Active</span>
            @else
              <span class="xsd t-mu"><i></i>Inactive</span>
            @endif
          </td>
          <td>
            <div class="xrow">
              @if (!$rate->is_default)
                <form method="POST" action="{{ route('admin.tax-rates.set-default', $rate) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Set {{ $rate->name }} as default?"
                      data-confirm-text="New quote and invoice lines will pre-fill with this tax rate."
                      data-confirm-ok="Yes, set as default"
                      data-confirm-ok-color="amber">
                  @csrf
                  <button type="submit" class="xic sus" data-tip="Set as default" aria-label="Set as default">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                  </button>
                </form>
              @endif

              <a href="{{ route('admin.tax-rates.edit', $rate) }}" class="xic" data-tip="Edit" aria-label="Edit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </a>

              @if ($rate->is_active)
                <form method="POST" action="{{ route('admin.tax-rates.suspend', $rate) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Deactivate {{ $rate->name }}?"
                      data-confirm-text="This rate will stop appearing in the tax dropdown on new line items."
                      data-confirm-ok="Yes, deactivate"
                      data-confirm-ok-color="amber">
                  @csrf
                  <button type="submit" class="xic sus" data-tip="Deactivate" aria-label="Deactivate">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>
                    </svg>
                  </button>
                </form>
              @else
                <form method="POST" action="{{ route('admin.tax-rates.reactivate', $rate) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Reactivate {{ $rate->name }}?"
                      data-confirm-text="This rate will become available on new line items."
                      data-confirm-ok="Yes, reactivate"
                      data-confirm-ok-color="green">
                  @csrf
                  <button type="submit" class="xic rea" data-tip="Reactivate" aria-label="Reactivate">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <polygon points="5 3 19 12 5 21 5 3"/>
                    </svg>
                  </button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="xempty">
            No tax rates yet. <a href="{{ route('admin.tax-rates.create') }}">Add your first rate</a>.
            <br><span style="font-size:11px">Common starters for India: GST 18%, GST 12%, GST 5%, Zero-rated.</span>
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<div class="xpg">
  <div>
    @if ($rates->total() > 0)
      Showing <strong>{{ $rates->firstItem() }}</strong>–<strong>{{ $rates->lastItem() }}</strong>
      of <strong>{{ number_format($rates->total()) }}</strong> {{ Str::plural('rate', $rates->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $rates->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($rates->hasPages())
      <nav class="xpn">
        @if ($rates->onFirstPage())
          <span class="off">‹</span>
        @else
          <a href="{{ $rates->previousPageUrl() }}">‹</a>
        @endif

        @php
          $current = $rates->currentPage();
          $last    = $rates->lastPage();
          $show    = collect(range(1, $last))
            ->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)
            ->values();
        @endphp
        @foreach ($show as $i => $page)
          @if ($i > 0 && $page - $show[$i-1] > 1) <span class="dots">…</span> @endif
          @if ($page === $current)
            <span class="on">{{ $page }}</span>
          @else
            <a href="{{ $rates->url($page) }}">{{ $page }}</a>
          @endif
        @endforeach

        @if ($rates->hasMorePages())
          <a href="{{ $rates->nextPageUrl() }}">›</a>
        @else
          <span class="off">›</span>
        @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form   = document.getElementById('tax-filter');
  const search = document.getElementById('tax-search');
  const ico    = document.getElementById('tax-search-ico');
  const spin   = document.getElementById('tax-search-spin');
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
})();
</script>
@endsection
