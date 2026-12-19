@extends('layouts.admin')
@section('title', 'Service Requests')

@section('content')
@include('layouts._page_ui')
<style>
  .xsel{width:auto}
  .sr-cell{display:flex;flex-direction:column;gap:2px;min-width:0}
  .sr-num{font:600 11px var(--font-body);color:var(--acc);letter-spacing:.04em}
  .sr-title{font-weight:600;color:var(--ink);line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:380px}
  .cell-sub{color:var(--muted);font-size:12px;line-height:1.4}
  .cell-sub small{color:var(--subtle);font-size:10px;text-transform:uppercase;letter-spacing:.06em;display:block;margin-top:1px}
  .choice-chip{display:inline-flex;align-items:center;gap:8px;margin:0 0 12px;padding:8px 14px;border-radius:999px;border:1px solid var(--amber);background:color-mix(in srgb,var(--amber) 10%,var(--surface));color:var(--ink);font:600 12.5px var(--font-body);text-decoration:none}
  .choice-chip .n{display:inline-flex;align-items:center;justify-content:center;min-width:21px;height:21px;padding:0 6px;border-radius:999px;background:var(--surface);font-size:11px}
  .choice-chip.active{background:var(--btn);border-color:transparent;color:var(--btntx)}
  .xtbl a.xl{text-decoration:none;color:inherit;display:block}
  @keyframes srspin { to { transform: translateY(-50%) rotate(360deg); } }
</style>

@php
  // Map SR status → pill color
  $statusPill = [
    'pending'          => 'gray',
    'waiting_for_quote'=> 'blue',
    'quoted'           => 'blue',
    'approved'         => 'green',
    'assigned'         => 'blue',
    'in_progress'      => 'amber',
    'pending_review'   => 'orange',
    'awaiting_invoice' => 'orange',
    'rework'           => 'red',
    'completed'        => 'green',
    'cancelled'        => 'gray',
  ];
@endphp

@php
  $openN = collect(['needs','quote','quoted','assign','assigned','progress','review','invoice','rework'])->sum(fn ($k) => $stageCounts[$k] ?? 0);
@endphp
<div class="xph">
  <div class="xph-t">
    <h1>{{ term_cap('service_request', 'plural') }}</h1>
    <div class="xsub">All {{ mb_strtolower(term('service_request', 'plural')) }} from {{ mb_strtolower(term('client', 'plural')) }}, the core workflow for your field team.</div>
    <div class="sr-stats">
      <span><b>{{ number_format($openN) }}</b> open</span>
      <span class="amb"><b>{{ $stageCounts['assign'] ?? 0 }}</b> to assign</span>
      <span class="amb"><b>{{ $stageCounts['needs'] ?? 0 }}</b> need approval</span>
      <span class="cor"><b>{{ $stageCounts['overdue'] ?? 0 }}</b> overdue</span>
    </div>
  </div>
  <div class="xacts">
  @if (\App\Services\Permissions\PermissionLevel::canView(auth()->user(), 'sr.export'))
    <a href="{{ route('service-requests.export', request()->except('page', 'per_page')) }}" id="sr-export" class="xb"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></svg>Export</a>
  @endif
  @if (\App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'sr.create'))
  <a href="{{ route('service-requests.create') }}" class="xb pri">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
    New {{ term('service_request') }}
  </a>
  @endif
  </div>
</div>

@php
    $stageTabs = [
        'all'       => ['label' => 'All',              'status' => ''],
        'needs'     => ['label' => 'Needs approval',   'status' => 'pending'],
        'quote'     => ['label' => 'Waiting for quote','status' => 'waiting_for_quote'],
        'quoted'    => ['label' => 'Quoted',           'status' => 'quoted'],
        'assign'    => ['label' => 'To assign',        'status' => 'approved'],
        'assigned'  => ['label' => 'Assigned',         'status' => 'assigned'],
        'progress'  => ['label' => 'In progress',      'status' => 'in_progress'],
        'review'    => ['label' => 'To review',        'status' => 'pending_review'],
        'invoice'   => ['label' => 'Awaiting invoice', 'status' => 'awaiting_invoice'],
        'overdue'   => ['label' => 'Overdue',          'status' => 'overdue'],   // NEW
        'rework'    => ['label' => 'Rework',           'status' => 'rework'],
        'done'      => ['label' => 'Completed',        'status' => 'completed'],
        'cancelled' => ['label' => 'Cancelled',        'status' => 'cancelled'],
    ];

    // Use the controller's activeStage (don't recompute — handles ?overdue=1 param)
    $activeStage = $activeStage ?? request('stage', 'all');
@endphp


<div class="stage-tabs" role="group" aria-label="Request stages">
    @foreach ($stageTabs as $key => $tab)
        <a href="{{ route('service-requests.index', array_merge(request()->except('page', 'stage', 'overdue'), ['stage' => $key])) }}"
            class="stage-tab {{ $activeStage === $key ? 'active' : '' }}"
            data-stage="{{ $key }}"
            aria-pressed="{{ $activeStage === $key ? 'true' : 'false' }}">
            {{ $tab['label'] }}
            <span class="stage-count">
                {{ $stageCounts[$key] ?? 0 }}
            </span>
        </a>
    @endforeach
</div>



@php
  $hasFilter = request()->filled('q')
            || request()->filled('status')
            || request()->filled('priority')
            || request()->filled('client_id')
            || request()->filled('contract_id')
            || request()->boolean('choice');
  $choiceOn     = request()->boolean('choice');
  $contractsOn  = (bool) \App\Models\Tenant::current()?->hasFeature('contracts');
@endphp

@if ($contractsOn)
  <a href="{{ $choiceOn
              ? route('service-requests.index', request()->except('page', 'choice'))
              : route('service-requests.index', array_merge(request()->except('page', 'stage', 'status', 'overdue'), ['choice' => 1])) }}"
     class="choice-chip {{ $choiceOn ? 'active' : '' }}" aria-pressed="{{ $choiceOn ? 'true' : 'false' }}">
    Needs a contract choice <span class="n">{{ $choiceCount ?? 0 }}</span>
  </a>
@endif

<form method="GET" class="xbar" id="sr-filter" style="justify-content:flex-start">
  <label class="xsrch" style="flex:1 1 260px">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" id="sr-search-ico"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <span class="xspin" id="sr-search-spin"></span>
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search by SR #, title or PO ref…" autocomplete="off" id="sr-search" aria-label="Search">
  </label>

 <select class="xin" style="width:180px" id="status-filter"
        data-current-status="{{ request('status') }}"
        data-current-stage="{{ $activeStage }}">
  <option value="">All statuses</option>
  @foreach ($statuses as $key => $label)
    <option value="status:{{ $key }}" @selected(request('status')===$key && $activeStage !== 'overdue')>
      {{ $label }}
    </option>
  @endforeach
  <option value="stage:overdue" @selected($activeStage === 'overdue')>Overdue</option>
</select>

  <select name="priority" class="xin auto-submit" style="width:160px">
    <option value="">All priorities</option>
    @foreach ($priorities as $key => $label)
      <option value="{{ $key }}" @selected(request('priority')===$key)>{{ $label }}</option>
    @endforeach
  </select>

  <select name="client_id" class="xin auto-submit" style="width:200px">
    <option value="">All clients</option>
    @foreach ($clients as $c)
      <option value="{{ $c->id }}" @selected((int) request('client_id') === $c->id)>{{ $c->name }}</option>
    @endforeach
  </select>

  @if ($contractsOn)
    <select name="contract_id" class="xin auto-submit" style="width:190px" aria-label="Contract">
      <option value="">All contracts</option>
      @foreach ($contracts as $ct)
        <option value="{{ $ct->id }}" @selected((int) request('contract_id') === $ct->id)>{{ $ct->contract_number }}</option>
      @endforeach
    </select>
  @endif


  <input type="hidden" name="per_page" value="{{ $perPage }}" />
  @if (request()->boolean('choice'))<input type="hidden" name="choice" value="1" />@endif

  @if ($hasFilter)
    <a href="{{ route('service-requests.index') }}"
       class="xclear">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      Clear
    </a>
  @endif
</form>

<div class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Request</th>
        <th>{{ term_cap('client') }} · site</th>
        <th>Type</th>
        <th>Priority</th>
        <th>Technician</th>
        <th>Status</th>
        <th>SLA</th>
        <th>Updated</th>
        <th class="r" style="width:84px"></th>
      </tr>
    </thead>
    <tbody>
      @forelse ($requests as $sr)
        <tr>
          <td>
            <a href="{{ route('service-requests.show', $sr) }}" class="xl">
              <div class="sr-cell">
                <div class="sr-num">{{ $sr->sr_number }}</div>
                <div class="sr-title" title="{{ $sr->title }}">{{ $sr->title }}</div>
              </div>
            </a>
          </td>

          <td>
            <a href="{{ route('service-requests.show', $sr) }}" class="xl">
              <div class="cell-sub">
                {{ $sr->client->name ?? '—' }}
                <small>{{ $sr->site->name ?? '—' }}</small>
              </div>
            </a>
          </td>

          <td class="cell-sub">
            <a href="{{ route('service-requests.show', $sr) }}" class="xl">
              {{ $sr->category->name ?? '—' }}
            </a>
          </td>
          <td>
            <a href="{{ route('service-requests.show', $sr) }}" class="xl">
              <span class="pr-t pr-{{ $sr->priorityColor() }}">{{ $sr->priorityLabel() }}</span>
            </a>
          </td>

          <td>
            @if ($sr->assignedTech)
              <span class="tchip"><i>{{ collect(preg_split('/\s+/', trim($sr->assignedTech->name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</i>{{ $sr->assignedTech->name }}</span>
            @elseif ($sr->status === 'approved')
              <a class="asg" href="{{ route('service-requests.show', $sr) }}"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>Assign</a>
            @else
              <span class="cell-sub">—</span>
            @endif
          </td>

          <td>
            <a href="{{ route('service-requests.show', $sr) }}" class="xl">
              <span class="st-d st-{{ $statusPill[$sr->displayStatus()] ?? 'gray' }}"><i></i>{{ $sr->statusLabel() }}</span>
            </a>
          </td>
          @php
            $slaS = $sr->slaState();
            $done = in_array($sr->status, ['completed', 'cancelled', 'pending_review', 'awaiting_invoice'], true);
            $due  = $sr->sla_resolution_due_at;
            $slaTone = $slaS === 'resolution_breached' || $slaS === 'response_breached' ? 'cor' : ($slaS === 'at_risk' ? 'amb' : 'blu');
            $slaTxt = ! $due || $slaS === 'not_started' || $slaS === 'no_policy' ? '—'
                : ($done ? ($sr->completed_at && $sr->completed_at->gt($due) ? 'Missed' : 'Met')
                : ($due->isPast() ? $due->diffForHumans(null, ['parts' => 1, 'syntax' => \Carbon\Carbon::DIFF_ABSOLUTE]) . ' over' : $due->diffForHumans(null, ['parts' => 1, 'syntax' => \Carbon\Carbon::DIFF_ABSOLUTE]) . ' left'));
            $slaPct = 0;
            if ($due && $sr->sla_clock_started_at && ! $done) {
                $w = max(1, $sr->sla_clock_started_at->diffInSeconds($due));
                $slaPct = (int) min(100, max(4, $sr->sla_clock_started_at->diffInSeconds(now()) / $w * 100));
            } elseif ($done && $due) { $slaPct = 100; }
          @endphp
          <td><div class="sla-c"><span class="{{ $slaTone === 'blu' ? '' : $slaTone }}">{{ $slaTxt }}</span>@if ($slaTxt !== '—')<em><i class="{{ $slaTone }}" style="width:{{ $slaPct }}%"></i></em>@endif</div></td>
          <td class="cell-sub">{{ $sr->updated_at->diffForHumans(null, ['parts' => 1, 'short' => true]) }}</td>
          <td>
            <div class="xrow">
              <a href="{{ route('service-requests.show', $sr) }}" class="xic" data-tip="View" aria-label="View">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
              </a>

              @if ($sr->status !== 'cancelled')
              <a href="{{ route('service-requests.edit', $sr) }}" class="xic" data-tip="Edit" aria-label="Edit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </a>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="9" class="xempty">
          @if (request()->hasAny(['q', 'status', 'priority', 'client_id', 'stage', 'contract_id', 'overdue', 'choice']) && collect(request()->only(['q', 'status', 'priority', 'client_id', 'stage', 'contract_id', 'overdue', 'choice']))->filter(fn ($v) => $v !== null && $v !== '' && $v !== 'all')->isNotEmpty())
            No requests match this view. <a href="{{ route('service-requests.index') }}">Show all requests</a>.
          @else
            No requests yet. <a href="{{ route('service-requests.create') }}">Log your first request</a>.
          @endif
        </td></tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="xpg">
  <div>
    @if ($requests->total() > 0)
      Showing <strong>{{ $requests->firstItem() }}</strong>–<strong>{{ $requests->lastItem() }}</strong>
      of <strong>{{ number_format($requests->total()) }}</strong> {{ Str::plural('request', $requests->total()) }}
    @else
      No results
    @endif
  </div>
  <div class="xpg-r">
    <label style="display:flex;align-items:center;gap:8px">Rows
      <select onchange="window.location = this.value">
        @foreach ($perPageOptions as $opt)
          <option value="{{ $requests->url(1).'&per_page='.$opt }}" @selected($perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </label>
    @if ($requests->hasPages())
      <nav class="xpn">
        @if ($requests->onFirstPage())
          <span class="off">‹</span>
        @else
          <a href="{{ $requests->previousPageUrl() }}">‹</a>
        @endif
        @foreach (range(1, $requests->lastPage()) as $page)
          @if ($page === $requests->currentPage())
            <span class="on">{{ $page }}</span>
          @else
            <a href="{{ $requests->url($page) }}">{{ $page }}</a>
          @endif
        @endforeach
        @if ($requests->hasMorePages())
          <a href="{{ $requests->nextPageUrl() }}">›</a>
        @else
          <span class="off">›</span>
        @endif
      </nav>
    @endif
  </div>
</div>

<script>
(function () {
  const form   = document.getElementById('sr-filter');
  const search = document.getElementById('sr-search');
  const ico    = document.getElementById('sr-search-ico');
  const spin   = document.getElementById('sr-search-spin');
  let timer = null;

  // Debounced search submit
  search.addEventListener('input', function () {
    clearTimeout(timer);
    ico.style.display = 'none';
    spin.style.display = 'block';
    timer = setTimeout(() => form.submit(), 400);
  });

  // Submit on Enter without waiting for the debounce
  search.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      clearTimeout(timer);
      form.submit();
    }
  });

  // Auto-submit when any dropdown changes
    // Auto-submit regular .auto-submit dropdowns
  document.querySelectorAll('.auto-submit').forEach(sel => {
    sel.addEventListener('change', () => form.submit());
  });

  // Special handler for the status filter — may redirect to ?stage= or filter by ?status=
  const statusFilter = document.getElementById('status-filter');
  if (statusFilter) {
    statusFilter.addEventListener('change', (e) => {
      const value = e.target.value;
      const url = new URL(window.location.href);

      // Clear previous status + stage params + overdue param
      url.searchParams.delete('status');
      url.searchParams.delete('stage');
      url.searchParams.delete('overdue');
      url.searchParams.delete('page');

      if (value === '') {
        // "All statuses" — clear everything
        window.location = url.toString();
        return;
      }

      const [kind, val] = value.split(':');
      if (kind === 'stage') {
        url.searchParams.set('stage', val);
      } else {
        url.searchParams.set('status', val);
      }
      window.location = url.toString();
    });
  }
})();
</script>
@endsection
