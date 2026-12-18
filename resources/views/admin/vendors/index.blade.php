@extends('layouts.admin')
@section('title', 'Vendors')

@section('content')
@include('layouts._page_ui')
<style>
  .xbar form{justify-content:flex-end}
  .xbar form select.xin{width:auto;height:36px;min-width:150px}
  .vend-cell{display:flex;align-items:center;gap:12px}
  .vend-av{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:10px;background:var(--field);color:var(--ink);font:700 13px var(--font-display);flex:none}
  .xtbl .cc{display:block;font-size:11px;color:var(--muted);font-weight:500;margin-top:1px}
  .xtbl .mu{color:var(--muted)}
  .xtbl .mono{font-size:11.5px;color:var(--muted);letter-spacing:.03em}
</style>

@php
  $hasFilter = request()->filled('q') || request()->filled('status');
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Vendors</h1>
    <div class="xsub">Subcontractors and suppliers you work with — OEMs, part suppliers, specialized service providers.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.vendors.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>New vendor</span>
    </a>
  </div>
</div>

<div class="xbar">
  <div></div>
  <form method="GET" id="ven-filter">
    @if ($hasFilter)
      <a href="{{ route('admin.vendors.index') }}" class="xclear">× Clear</a>
    @endif
    <select name="status" class="xin auto-submit" aria-label="Status">
      <option value="">All status</option>
      <option value="active"    @selected(request('status')==='active')>Active only</option>
      <option value="suspended" @selected(request('status')==='suspended')>Suspended only</option>
    </select>
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="ven-search-ico"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <span class="xspin" id="ven-search-spin"></span>
      <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by name, contact, email, phone or tax ID…" autocomplete="off" id="ven-search" aria-label="Search">
    </label>
    <input type="hidden" name="per_page" value="{{ $perPage }}" />
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Vendor</th>
        <th>Contact</th>
        <th>Tax ID</th>
        <th>Status</th>
        <th class="r" style="width:140px">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($vendors as $v)
        @php
          $initials = collect(preg_split('/\s+/', trim($v->name)))
            ->filter()->take(2)
            ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
        @endphp
        <tr>
          <td>
            <div class="vend-cell">
              <span class="vend-av">{{ $initials ?: '•' }}</span>
              <div>
                <div class="b" style="font-weight:700">{{ $v->name }}</div>
                @if ($v->contact_name)
                  <div class="cc">{{ $v->contact_name }}</div>
                @endif
              </div>
            </div>
          </td>
          <td>
            @if ($v->email || $v->phone)
              <div>
                @if ($v->email)<div>{{ $v->email }}</div>@endif
                @if ($v->phone)<div class="cc">{{ $v->phone }}</div>@endif
              </div>
            @else
              <span class="mu">—</span>
            @endif
          </td>
          <td>
            @if ($v->tax_id)
              <span class="mono">{{ $v->tax_id }}</span>
            @else
              <span class="mu">—</span>
            @endif
          </td>
          <td>
            @if ($v->status === 'active')
              <span class="xsd t-ok"><i></i>Active</span>
            @else
              <span class="xsd t-amb"><i></i>Suspended</span>
            @endif
          </td>
          <td>
            <div class="xrow">
              <a href="{{ route('admin.vendors.edit', $v) }}" class="xic" data-tip="Edit" aria-label="Edit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </a>

              @if ($v->status === 'active')
                <form method="POST" action="{{ route('admin.vendors.suspend', $v) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Suspend {{ $v->name }}?"
                      data-confirm-text="This vendor will stop appearing in the vendor picker on new service requests and POs."
                      data-confirm-ok="Yes, suspend"
                      data-confirm-ok-color="amber">
                  @csrf
                  <button type="submit" class="xic sus" data-tip="Suspend" aria-label="Suspend">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/>
                    </svg>
                  </button>
                </form>
              @else
                <form method="POST" action="{{ route('admin.vendors.reactivate', $v) }}" style="margin:0"
                      class="needs-confirm"
                      data-confirm-title="Reactivate {{ $v->name }}?"
                      data-confirm-text="This vendor will become available again."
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

              <form method="POST" action="{{ route('admin.vendors.destroy', $v) }}" style="margin:0"
                    class="needs-confirm"
                    data-confirm-title="Delete {{ $v->name }}?"
                    data-confirm-text="This vendor will be removed. Existing service requests and POs keep their reference, but no new ones can use it. You can restore it from the archive later."
                    data-confirm-ok="Yes, delete"
                    data-confirm-ok-color="red">
                @csrf @method('DELETE')
                <button type="submit" class="xic" data-tip="Delete" aria-label="Delete">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    <path d="M10 11v6M14 11v6"/>
                    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                  </svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="xempty">
            No vendors yet. <a href="{{ route('admin.vendors.create') }}">Add your first vendor</a>.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<div class="xpg">
  <div>
    @if ($vendors->total() > 0)
      Showing <strong>{{ $vendors->firstItem() }}</strong>–<strong>{{ $vendors->lastItem() }}</strong>
      of <strong>{{ number_format($vendors->total()) }}</strong> {{ Str::plural('vendor', $vendors->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">
      Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $vendors->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($vendors->hasPages())
      <nav class="xpn">
        @if ($vendors->onFirstPage())
          <span class="off">‹</span>
        @else
          <a href="{{ $vendors->previousPageUrl() }}">‹</a>
        @endif

        @php
          $current = $vendors->currentPage();
          $last    = $vendors->lastPage();
          $show    = collect(range(1, $last))
            ->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)
            ->values();
        @endphp
        @foreach ($show as $i => $page)
          @if ($i > 0 && $page - $show[$i-1] > 1) <span class="dots">…</span> @endif
          @if ($page === $current)
            <span class="on">{{ $page }}</span>
          @else
            <a href="{{ $vendors->url($page) }}">{{ $page }}</a>
          @endif
        @endforeach

        @if ($vendors->hasMorePages())
          <a href="{{ $vendors->nextPageUrl() }}">›</a>
        @else
          <span class="off">›</span>
        @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form   = document.getElementById('ven-filter');
  const search = document.getElementById('ven-search');
  const ico    = document.getElementById('ven-search-ico');
  const spin   = document.getElementById('ven-search-spin');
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

  // Auto-submit when the status dropdown changes
  document.querySelectorAll('.auto-submit').forEach(sel => {
    sel.addEventListener('change', () => form.submit());
  });
})();
</script>
@endsection
