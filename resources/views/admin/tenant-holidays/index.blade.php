@extends('layouts.admin')
@section('title', 'Holidays')

@section('content')
<style>
  .page-head{display:flex;align-items:flex-end;justify-content:space-between;margin-bottom:22px}
  .page-head h1{font-family:'Figtree';font-size:26px;font-weight:700;letter-spacing:-.3px}
  .page-head p{color:var(--muted);font-size:13px;margin-top:3px}

  .btn{display:inline-flex;align-items:center;gap:6px;font-family:'DM Sans';font-size:13px;font-weight:600;padding:9px 16px;border-radius:999px;border:1px solid transparent;text-decoration:none;cursor:pointer;transition:background .15s}
  .btn-primary{background:var(--yellow);color:var(--ink)}
  .btn-primary:hover{background:#F0B700}
  .btn-ghost{background:var(--surface);color:var(--ink);border-color:var(--line)}
  .btn-ghost:hover{background:var(--soft)}

  .toolbar{display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap}
  .input{font-family:'DM Sans';font-size:13px;padding:10px 14px;border-radius:999px;border:1px solid var(--line);background:var(--surface);color:var(--ink);outline:none;transition:border .15s}
  .input:focus{border-color:var(--yellow)}
  .input-grow{flex:1;min-width:200px}
  .input-select{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%235F5D6E' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 14px center;padding-right:34px}

  .card{background:var(--surface);border:1px solid var(--line);border-radius:14px;overflow:hidden}
  table{width:100%;border-collapse:collapse;font-size:13px}
  thead th{text-align:left;padding:12px 16px;font-weight:600;font-size:11px;color:var(--subtle);text-transform:uppercase;letter-spacing:.06em;background:var(--fill2);border-bottom:1px solid var(--line)}
  tbody td{padding:14px 16px;border-top:1px solid var(--line);vertical-align:middle}
  tbody tr:first-child td{border-top:0}
  tbody tr:hover{background:var(--fill2)}

  .date-cell{display:flex;align-items:center;gap:12px}
  .date-badge{
    display:flex;flex-direction:column;align-items:center;justify-content:center;
    width:44px;height:48px;background:var(--fill2);border:1px solid var(--line);border-radius:8px;flex-shrink:0;
  }
  .date-badge .d{font-family:'Figtree';font-size:16px;font-weight:700;color:var(--ink);line-height:1}
  .date-badge .m{font-size:9px;font-weight:600;color:var(--amber);text-transform:uppercase;letter-spacing:.08em;margin-top:2px}
  .date-meta .y{font-size:12px;color:var(--muted);font-weight:500}
  .date-meta .wd{font-size:11px;color:var(--subtle);text-transform:uppercase;letter-spacing:.05em;margin-top:1px}

  .cell-name{font-weight:600;color:var(--ink)}

  .pill{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:600;padding:3px 9px;border-radius:999px}
  .pill-ok{background:var(--green-soft);color:var(--green)}
  .pill-off{background:var(--soft);color:var(--muted)}
  .pill-amber{background:var(--yellow-soft);color:var(--amber)}
  .pill-dot{width:5px;height:5px;border-radius:50%;background:currentColor}

  .row-actions{display:flex;gap:4px;justify-content:flex-end;align-items:center}
  .icon-btn{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;border:1px solid transparent;background:transparent;cursor:pointer;color:var(--muted);transition:all .12s;text-decoration:none;padding:0;position:relative}
  .icon-btn:hover{background:var(--soft);border-color:var(--line);color:var(--ink)}
  .icon-btn svg{width:16px;height:16px}
  .icon-btn.edit:hover{background:var(--pop-amb-b);border-color:var(--yellow);color:var(--amber)}
  .icon-btn.delete:hover{background:var(--red-soft);border-color:var(--red);color:var(--red)}

  .icon-btn::after{
    content:attr(data-tip);
    position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);
    background:var(--ink);color:#fff;font-size:10px;font-weight:600;padding:4px 8px;border-radius:6px;
    white-space:nowrap;opacity:0;pointer-events:none;transition:opacity .12s;z-index:10;
  }
  .icon-btn:hover::after{opacity:1}

  .empty{padding:60px 20px;text-align:center;color:var(--muted);font-size:13px}
  .empty a{color:var(--amber);text-decoration:none;font-weight:600;border-bottom:1px solid var(--yellow)}

  .pager{display:flex;align-items:center;justify-content:space-between;margin-top:18px;flex-wrap:wrap;gap:12px}
  .pager-info{font-size:12px;color:var(--muted)}
  .pager-info strong{color:var(--ink);font-weight:600}
  .pager-right{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
  .per-page{display:flex;align-items:center;gap:8px;font-size:12px;color:var(--muted)}
  .per-page select{font-family:'DM Sans';font-size:12px;padding:6px 24px 6px 10px;border-radius:999px;border:1px solid var(--line);background:var(--surface);color:var(--ink);outline:none;cursor:pointer;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='8' height='5' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%235F5D6E' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 10px center}
  .pagination-nav{display:flex;align-items:center;gap:4px}
  .pagination-nav a,.pagination-nav span{display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;font-size:12px;font-weight:600;color:var(--ink);background:var(--surface);border:1px solid var(--line);border-radius:8px;text-decoration:none;transition:all .12s}
  .pagination-nav a:hover{background:var(--soft)}
  .pagination-nav .is-active{background:var(--yellow);border-color:var(--yellow);cursor:default}
  .pagination-nav .is-disabled{color:var(--subtle);background:var(--fill2);pointer-events:none}
  .pagination-nav .ellipsis{border:0;background:transparent;color:var(--subtle);min-width:20px}
</style>

<div class="page-head">
  <div>
    <h1>Holidays</h1>
    <p>Non-working days — the SLA scheduler skips these when calculating response and resolution timers.</p>
  </div>
  <a href="{{ route('admin.tenant-holidays.create') }}" class="btn btn-primary">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
    New holiday
  </a>
</div>

   @php
      $hasFilter = request()->filled('q')
      || request()->filled('scope')
      || request()->filled('year');
      @endphp


            <form method="GET" class="toolbar" id="hol-filter">
  <div style="position:relative;flex:1;min-width:200px">
    <input type="text" name="q" value="{{ request('q') }}"
           placeholder="Search by name…"
           class="input" style="width:100%;padding-right:36px"
           autocomplete="off" id="hol-search">
    <svg id="hol-search-ico"
         style="position:absolute;right:14px;top:50%;transform:translateY(-50%);color:var(--subtle);pointer-events:none"
         width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
      <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
    </svg>
    <span id="hol-search-spin"
          style="position:absolute;right:14px;top:50%;transform:translateY(-50%);width:12px;height:12px;border:2px solid var(--line);border-top-color:var(--amber);border-radius:50%;display:none;animation:holspin .8s linear infinite"></span>
  </div>

  <select name="scope" class="input input-select auto-submit" style="width:170px">
    <option value="">All dates</option>
    <option value="upcoming" @selected(request('scope')==='upcoming')>Upcoming only</option>
    <option value="past"     @selected(request('scope')==='past')>Past only</option>
  </select>

  <select name="year" class="input input-select auto-submit" style="width:140px">
    <option value="">All years</option>
    @foreach ($years as $y)
      <option value="{{ $y }}" @selected((int) request('year') === $y)>{{ $y }}</option>
    @endforeach
  </select>

  <input type="hidden" name="per_page" value="{{ $perPage }}" />

  @if ($hasFilter)
    <a href="{{ route('admin.tenant-holidays.index') }}"
       style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:600;color:var(--muted);text-decoration:none;padding:9px 14px;border-radius:999px;border:1px dashed var(--line);transition:all .12s"
       onmouseover="this.style.borderColor='var(--red)';this.style.color='var(--red)';this.style.background='var(--red-soft)'"
       onmouseout="this.style.borderColor='var(--line)';this.style.color='var(--muted)';this.style.background='transparent'">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      Clear
    </a>
  @endif
</form>

<div class="card">
  <table>
    <thead>
      <tr>
        <th>Date</th>
        <th>Name</th>
        <th>Status</th>
        <th style="text-align:right;width:120px">Actions</th>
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
            <div class="date-cell">
              <div class="date-badge">
                <span class="d">{{ $h->holiday_date->format('d') }}</span>
                <span class="m">{{ $h->holiday_date->format('M') }}</span>
              </div>
              <div class="date-meta">
                <div class="y">{{ $h->holiday_date->format('Y') }}</div>
                <div class="wd">{{ $h->holiday_date->format('l') }}</div>
              </div>
            </div>
          </td>
          <td class="cell-name">{{ $h->name }}</td>
          <td>
            @if ($isToday)
              <span class="pill pill-amber"><span class="pill-dot"></span>Today</span>
            @elseif ($isPast)
              <span class="pill pill-off"><span class="pill-dot"></span>Past</span>
            @else
              <span class="pill pill-ok"><span class="pill-dot"></span>Upcoming</span>
            @endif
          </td>
          <td>
            <div class="row-actions">
              <a href="{{ route('admin.tenant-holidays.edit', $h) }}"
                 class="icon-btn edit" data-tip="Edit">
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
          <td colspan="4" class="empty">
            No holidays yet. <a href="{{ route('admin.tenant-holidays.create') }}">Add your first holiday</a>.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="pager">
  <div class="pager-info">
    @if ($holidays->total() > 0)
      Showing <strong>{{ $holidays->firstItem() }}</strong>–<strong>{{ $holidays->lastItem() }}</strong>
      of <strong>{{ number_format($holidays->total()) }}</strong> {{ Str::plural('holiday', $holidays->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="pager-right">
    <label class="per-page">
      Rows:
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $holidays->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>

    @if ($holidays->hasPages())
      <nav class="pagination-nav">
        @if ($holidays->onFirstPage())
          <span class="is-disabled">‹</span>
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
          @if ($i > 0 && $page - $show[$i-1] > 1) <span class="ellipsis">…</span> @endif
          @if ($page === $current)
            <span class="is-active">{{ $page }}</span>
          @else
            <a href="{{ $holidays->url($page) }}">{{ $page }}</a>
          @endif
        @endforeach

        @if ($holidays->hasMorePages())
          <a href="{{ $holidays->nextPageUrl() }}">›</a>
        @else
          <span class="is-disabled">›</span>
        @endif
      </nav>
    @endif
  </div>
</div>


<style>
  @keyframes holspin { to { transform: translateY(-50%) rotate(360deg); } }
</style>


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

  // Auto-submit when either dropdown changes
  document.querySelectorAll('.auto-submit').forEach(sel => {
    sel.addEventListener('change', () => form.submit());
  });
})();
</script>

@endsection