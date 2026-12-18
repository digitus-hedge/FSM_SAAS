@extends('layouts.admin')
@section('title', 'Service Categories')

@section('content')
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xbar select.xin{width:auto;height:36px;min-width:150px}
  .xflags{display:flex;gap:5px;flex-wrap:wrap}
  .xflag{font:600 10.5px var(--font-body);padding:2px 8px;border-radius:999px;background:var(--field);color:var(--muted);border:1px solid var(--ln);white-space:nowrap}
  .xflag.inv{background:color-mix(in srgb,var(--amber) 14%,var(--surface));color:var(--ink);border-color:var(--amber)}
</style>

@php
  $status    = request('status');
  $hasFilter = request()->filled('q') || request()->filled('domain') || request()->filled('status');
  $tabUrl    = fn ($s) => route('admin.service-categories.index', array_filter(['q' => request('q'), 'domain' => request('domain'), 'status' => $s, 'per_page' => $perPage]));
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Service Categories</h1>
    <div class="xsub">Types of work your team does — defines proof rules, approval mode, and SLA scope.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.service-categories.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>New category</span>
    </a>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl(null) }}" class="{{ ! $status ? 'on' : '' }}">All</a>
    <a href="{{ $tabUrl('active') }}" class="{{ $status === 'active' ? 'on' : '' }}">Active</a>
    <a href="{{ $tabUrl('inactive') }}" class="{{ $status === 'inactive' ? 'on' : '' }}">Inactive</a>
  </div>

  <form method="GET" id="cat-filter">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="cat-search-ico"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="cat-search-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name, code or domain…" autocomplete="off" id="cat-search" aria-label="Search">
    </label>

    @if ($domains->count())
      <select name="domain" class="xin auto-submit" aria-label="Domain">
        <option value="">All domains</option>
        @foreach ($domains as $d)
          <option value="{{ $d }}" @selected(request('domain') === $d)>{{ $d }}</option>
        @endforeach
      </select>
    @endif

    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    <input type="hidden" name="per_page" value="{{ $perPage }}">

    @if ($hasFilter)
      <a href="{{ route('admin.service-categories.index') }}" class="xclear">Clear</a>
    @endif
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Code</th>
        <th>Name</th>
        <th>Domain</th>
        <th>Approval</th>
        <th>Proof flags</th>
        <th>Status</th>
        <th class="r" style="width:110px">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($categories as $cat)
        <tr>
          <td style="font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px;color:var(--muted)">{{ $cat->code }}</td>
          <td class="b">{{ $cat->name }}</td>
          <td style="color:var(--muted)">{{ $cat->service_domain ?? '—' }}</td>
          <td style="color:var(--muted)">
            @switch($cat->approval_mode)
              @case('manual') Manual @break
              @case('auto_if_in_contract') Auto if contract @break
              @case('always_auto') Always auto @break
              @case('finance_and_manager') Finance + Manager @break
            @endswitch
          </td>
          <td>
            <div class="xflags">
              @if ($cat->require_before_photo) <span class="xflag">Before pic</span> @endif
              @if ($cat->require_after_photo)  <span class="xflag">After pic</span> @endif
              @if ($cat->require_signature)    <span class="xflag">Signature</span> @endif
              @if ($cat->require_checklist)    <span class="xflag">Checklist</span> @endif
              @if ($cat->invoice_mandatory)    <span class="xflag inv">Invoice</span> @endif
              @if ($cat->allow_depot_mode)     <span class="xflag">Depot</span> @endif
            </div>
          </td>
          <td>
            @if ($cat->is_active)
              <span class="xsd t-ok"><i></i>Active</span>
            @else
              <span class="xsd t-mu"><i></i>Inactive</span>
            @endif
          </td>
          <td>
            <div class="xrow">
              <a href="{{ route('admin.service-categories.edit', $cat) }}" class="xic" data-tip="Edit" aria-label="Edit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </a>

              @if ($cat->is_active)
                <form method="POST" action="{{ route('admin.service-categories.suspend', $cat) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Deactivate {{ $cat->name }}?"
                      data-confirm-text="This category will stop appearing in new service requests."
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
                <form method="POST" action="{{ route('admin.service-categories.reactivate', $cat) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Reactivate {{ $cat->name }}?"
                      data-confirm-text="This category will become available again."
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
          <td colspan="7" class="xempty">
            No categories yet. <a href="{{ route('admin.service-categories.create') }}">Add your first category</a>.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<div class="xpg">
  <div>
    @if ($categories->total() > 0)
      Showing <strong>{{ $categories->firstItem() }}</strong>–<strong>{{ $categories->lastItem() }}</strong>
      of <strong>{{ number_format($categories->total()) }}</strong> {{ Str::plural('category', $categories->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $categories->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($categories->hasPages())
      <nav class="xpn">
        @if ($categories->onFirstPage())
          <span class="off">‹</span>
        @else
          <a href="{{ $categories->previousPageUrl() }}">‹</a>
        @endif

        @php
          $current = $categories->currentPage();
          $last    = $categories->lastPage();
          $show    = collect(range(1, $last))
            ->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)
            ->values();
        @endphp
        @foreach ($show as $i => $page)
          @if ($i > 0 && $page - $show[$i-1] > 1) <span class="dots">…</span> @endif
          @if ($page === $current)
            <span class="on">{{ $page }}</span>
          @else
            <a href="{{ $categories->url($page) }}">{{ $page }}</a>
          @endif
        @endforeach

        @if ($categories->hasMorePages())
          <a href="{{ $categories->nextPageUrl() }}">›</a>
        @else
          <span class="off">›</span>
        @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form   = document.getElementById('cat-filter');
  const search = document.getElementById('cat-search');
  const ico    = document.getElementById('cat-search-ico');
  const spin   = document.getElementById('cat-search-spin');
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

  // Auto-submit when the domain dropdown changes
  document.querySelectorAll('.auto-submit').forEach(sel => {
    sel.addEventListener('change', () => form.submit());
  });
})();
</script>
@endsection
