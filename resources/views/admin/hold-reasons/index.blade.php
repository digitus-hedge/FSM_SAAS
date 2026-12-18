@extends('layouts.admin')
@section('title', 'Hold Reasons')

@section('content')
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
</style>

@php
  $status    = request('status');
  $hasFilter = request()->filled('q') || request()->filled('status');
  $tabUrl    = fn ($s) => route('admin.hold-reasons.index', array_filter(['q' => request('q'), 'status' => $s, 'per_page' => $perPage]));
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Hold Reasons</h1>
    <div class="xsub">Why work on a service request stops — e.g. "Waiting for parts", "Client unavailable". Controls whether the SLA clock pauses.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.hold-reasons.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>New reason</span>
    </a>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl(null) }}" class="{{ ! $status ? 'on' : '' }}">All</a>
    <a href="{{ $tabUrl('active') }}" class="{{ $status === 'active' ? 'on' : '' }}">Active</a>
    <a href="{{ $tabUrl('inactive') }}" class="{{ $status === 'inactive' ? 'on' : '' }}">Inactive</a>
  </div>

  <form method="GET" id="hr-filter">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="hr-search-ico"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="hr-search-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by label…" autocomplete="off" id="hr-search" aria-label="Search">
    </label>
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <input type="hidden" name="per_page" value="{{ $perPage }}">
    @if ($hasFilter)
      <a href="{{ route('admin.hold-reasons.index') }}" class="xclear">Clear</a>
    @endif
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Label</th>
        <th>Pauses SLA</th>
        <th>Requires Note</th>
        <th>Status</th>
        <th class="r" style="width:110px">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($reasons as $reason)
        <tr>
          <td class="b">{{ $reason->label }}</td>
          <td>
            @if ($reason->pauses_sla)
              <span class="xsd t-amb"><i></i>Pauses</span>
            @else
              <span class="xsd t-mu"><i></i>Continues</span>
            @endif
          </td>
          <td>
            @if ($reason->requires_note)
              <span class="xsd t-amb"><i></i>Required</span>
            @else
              <span class="xsd t-mu"><i></i>Optional</span>
            @endif
          </td>
          <td>
            @if ($reason->is_active)
              <span class="xsd t-ok"><i></i>Active</span>
            @else
              <span class="xsd t-mu"><i></i>Inactive</span>
            @endif
          </td>
          <td>
            <div class="xrow">
              <a href="{{ route('admin.hold-reasons.edit', $reason) }}" class="xic" data-tip="Edit" aria-label="Edit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </a>

              @if ($reason->is_active)
                <form method="POST" action="{{ route('admin.hold-reasons.suspend', $reason) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Deactivate {{ $reason->label }}?"
                      data-confirm-text="This reason will stop appearing in the hold-reason picker on service requests."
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
                <form method="POST" action="{{ route('admin.hold-reasons.reactivate', $reason) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Reactivate {{ $reason->label }}?"
                      data-confirm-text="This reason will become available again."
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
            No hold reasons yet. <a href="{{ route('admin.hold-reasons.create') }}">Add your first reason</a>.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<div class="xpg">
  <div>
    @if ($reasons->total() > 0)
      Showing <strong>{{ $reasons->firstItem() }}</strong>–<strong>{{ $reasons->lastItem() }}</strong>
      of <strong>{{ number_format($reasons->total()) }}</strong> {{ Str::plural('reason', $reasons->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $reasons->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($reasons->hasPages())
      <nav class="xpn">
        @if ($reasons->onFirstPage())
          <span class="off">‹</span>
        @else
          <a href="{{ $reasons->previousPageUrl() }}">‹</a>
        @endif

        @php
          $current = $reasons->currentPage();
          $last    = $reasons->lastPage();
          $show    = collect(range(1, $last))
            ->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)
            ->values();
        @endphp
        @foreach ($show as $i => $page)
          @if ($i > 0 && $page - $show[$i-1] > 1) <span class="dots">…</span> @endif
          @if ($page === $current)
            <span class="on">{{ $page }}</span>
          @else
            <a href="{{ $reasons->url($page) }}">{{ $page }}</a>
          @endif
        @endforeach

        @if ($reasons->hasMorePages())
          <a href="{{ $reasons->nextPageUrl() }}">›</a>
        @else
          <span class="off">›</span>
        @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form   = document.getElementById('hr-filter');
  const search = document.getElementById('hr-search');
  const ico    = document.getElementById('hr-search-ico');
  const spin   = document.getElementById('hr-search-spin');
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
