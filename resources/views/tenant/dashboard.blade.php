@extends('layouts.admin')
@section('title', 'Company dashboard')

@section('content')
@php
  use App\Services\Dashboard\DashboardFormat as F;
  $days  = $range->days();
  $fmt   = fn ($s) => $s ? F::minutes($s['median']) : null;
  $avg   = fn ($s) => $s ? 'average ' . F::minutes($s['average']) . ' · ' . $s['count'] . ' ' . \Illuminate\Support\Str::plural('request', $s['count']) : 'no completed requests in this range';
  $pct   = fn ($s) => $s ? $s['percent'] . '%' : null;
  $toneFor = fn ($p) => $p === null ? '' : ($p >= 90 ? 'good' : ($p >= 75 ? 'warn' : 'bad'));
  $list  = fn (array $q = []) => route('service-requests.index', $q);
  $rangeQ = ['created_from' => $range->from->toDateString(), 'created_to' => $range->to->toDateString()];
  $doneQ  = ['completed_from' => $range->from->toDateString(), 'completed_to' => $range->to->toDateString()];

  $hour  = (int) now($range->tz)->format('G');
  $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
  $first = \Illuminate\Support\Str::of(auth()->user()->name ?? '')->before(' ')->toString() ?: 'there';

  $open = collect($d['by_status']);
  $openTotal = $d['open_total'];
  $statusColor = ['Pending' => 'var(--bar2)', 'Quoted' => '#8E6BBF', 'Approved' => 'var(--bar)', 'Assigned' => 'var(--acc)', 'In Progress' => '#5B7DB1', 'Pending Review' => '#E8B100', 'Awaiting Invoice' => '#E58A3A', 'Rework' => '#C8283A'];
  $stops = []; $acc = 0;
  foreach ($open as $r) {
      $p = $openTotal > 0 ? ($r['count'] / $openTotal) * 100 : 0;
      $stops[] = ($statusColor[$r['label']] ?? 'var(--track)') . ' ' . round($acc, 2) . '% ' . round($acc + $p, 2) . '%';
      $acc += $p;
  }
  $conic = $stops ? 'conic-gradient(' . implode(',', $stops) . ')' : 'conic-gradient(var(--track) 0 100%)';
@endphp

@include('dashboard._style')

<div class="dx">

  {{-- ============== HERO ============== --}}
  <section class="card dx-hero">
    <div class="l">
      <div class="dx-eyebrow">{{ $tenant->name }} · Company report · <span>● Live</span></div>
      <h1>{{ $greet }}, {{ $first }}</h1>
      <p id="needs-line">
        @if ($needs['total'] > 0)
          <b>{{ F::needsActionLine($needs['total']) }}</b>
          {{ collect([$needs['to_approve'] ? $needs['to_approve'] . ' to approve' : null, $needs['contract_choice'] ? $needs['contract_choice'] . ' waiting for a contract choice' : null, $needs['to_review'] ? $needs['to_review'] . ' to review' : null])->filter()->implode(', ') }}.
        @else
          {{ F::needsActionLine(0) }}
        @endif
      </p>
      <div class="dx-acts">
        @if ($seesQueue)<a class="dx-b p" href="{{ route('admin.operations-queue.index') }}">Open operations queue</a>@endif
        <a class="dx-b g" href="{{ $list() }}">All requests</a>
        @if ($seesExpenses)<a class="dx-b g" href="{{ route('admin.expenses-review.index') }}">Expenses to review</a>@endif
      </div>
    </div>
    <div class="dx-glance">
      <div class="t">This range <span>{{ $range->from->format('j M') }} – {{ $range->to->format('j M Y') }}</span></div>
      <div class="g">
        <div><div class="v tnum">{{ number_format($d['created']) }}</div><div class="k">created</div></div>
        <div><div class="v tnum">{{ number_format($d['completed']) }}</div><div class="k">completed</div></div>
        <div><div class="v tnum">{{ number_format($d['still_open']) }}</div><div class="k">still open</div></div>
        <div><div class="v tnum">{{ $d['completion'] !== null ? $d['completion'] . '%' : '—' }}</div><div class="k">done</div></div>
      </div>
    </div>
  </section>

  {{-- ============== RANGE ============== --}}
  @include('dashboard._range')

  {{-- ============== NOW: queues that need someone ============== --}}
  <section class="dx-grid" aria-label="Now">
    @include('dashboard._tile', ['label' => 'To approve', 'value' => number_format($needs['to_approve']), 'hint' => 'Pending, waiting for approval', 'href' => $list(['stage' => 'needs']), 'now' => true])
    @include('dashboard._tile', ['label' => 'To review', 'value' => number_format($needs['to_review']), 'hint' => 'Pending QC review', 'href' => $list(['status' => 'pending_review']), 'now' => true])
    @include('dashboard._tile', ['label' => 'Unassigned', 'value' => number_format($unassigned), 'hint' => 'Approved, no technician yet', 'href' => $list(['unassigned' => 1]), 'now' => true, 'tone' => $unassigned > 0 ? 'warn' : ''])
    @if ($needs['contract_choice'] > 0 || $needs['total'] === 0)
      @include('dashboard._tile', ['label' => 'Contract choice', 'value' => number_format($needs['contract_choice']), 'hint' => 'Waiting for a contract choice', 'href' => $list(['choice' => 1]), 'now' => true])
    @endif
    @include('dashboard._tile', ['label' => 'SLA at risk', 'value' => number_format($d['at_risk']), 'hint' => '80% of the time used, not missed yet', 'href' => $list(['sla' => 'risk']), 'now' => true, 'tone' => $d['at_risk'] > 0 ? 'warn' : ''])
    @include('dashboard._tile', ['label' => 'SLA breached today', 'value' => number_format($d['breached_today']), 'hint' => 'Due time passed today', 'href' => $list(['sla' => 'breached_today']), 'now' => true, 'tone' => $d['breached_today'] > 0 ? 'bad' : ''])
  </section>

  {{-- ============== KPI CARDS (range) ============== --}}
  <section class="dx-kpis" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr))">
    @include('dashboard._tile', ['label' => 'Created', 'value' => number_format($d['created']), 'hint' => 'new in range', 'badge' => $d['deltas']['created'], 'days' => $days, 'href' => $list($rangeQ)])
    @include('dashboard._tile', ['label' => 'Open requests', 'value' => number_format($openTotal), 'hint' => 'all open, as of now', 'href' => $list(['stage' => 'all']), 'now' => true])
    @include('dashboard._tile', ['label' => 'Completed', 'value' => number_format($d['completed']), 'hint' => $d['completion'] !== null ? $d['completion'] . '% of created' : 'nothing created in range', 'badge' => $d['deltas']['completed'], 'days' => $days, 'href' => $list(['status' => 'completed'] + $doneQ)])
    @include('dashboard._tile', ['label' => 'SLA met, resolution', 'value' => $pct($d['sla_resolution']), 'tone' => $toneFor($d['sla_resolution']['percent'] ?? null), 'hint' => $d['sla_resolution'] ? $d['sla_resolution']['met'] . ' met · ' . $d['sla_resolution']['missed'] . ' missed' : 'no tracked requests', 'badge' => $d['deltas']['sla'], 'days' => $days, 'href' => $list(['status' => 'completed'] + $doneQ)])
    @include('dashboard._tile', ['label' => 'SLA met, response', 'value' => $pct($d['sla_response']), 'tone' => $toneFor($d['sla_response']['percent'] ?? null), 'hint' => $d['sla_response'] ? $d['sla_response']['met'] . ' met · ' . $d['sla_response']['missed'] . ' missed' : 'no tracked requests'])
    @include('dashboard._tile', ['label' => 'First-time fix', 'value' => $d['first_time_fix'] ? $d['first_time_fix']['percent'] . '%' : null, 'hint' => $d['first_time_fix'] ? $d['first_time_fix']['first_time'] . ' of ' . $d['first_time_fix']['completed'] . ' completed' : 'nothing completed in range', 'badge' => $d['deltas']['first_fix'], 'days' => $days, 'href' => $list(['rework' => 1])])
    @include('dashboard._tile', ['label' => 'Rework', 'value' => number_format($d['rework']), 'hint' => 'sent back for rework in range', 'href' => $list(['rework' => 1])])
  </section>

  {{-- ============== MONEY (Company Admin) ============== --}}
  @if ($d['money'])
    @php $m = $d['money']; @endphp
    <section class="dx-grid" id="dx-money">
      @include('dashboard._tile', ['label' => 'Invoiced', 'value' => $m['currency'] . ' ' . $m['invoiced'], 'hint' => 'issued in range, not draft or void', 'href' => route('admin.invoices.index')])
      @include('dashboard._tile', ['label' => 'Collected', 'value' => $m['currency'] . ' ' . $m['received'], 'hint' => 'payments received in range', 'href' => route('admin.payments.index')])
      @include('dashboard._tile', ['label' => 'Overdue invoices', 'value' => $m['currency'] . ' ' . $m['overdue'], 'hint' => $m['overdue_count'] . ' ' . \Illuminate\Support\Str::plural('invoice', $m['overdue_count']) . ' past due', 'href' => route('admin.aging.index'), 'now' => true, 'tone' => $m['overdue_count'] > 0 ? 'warn' : ''])
    </section>
    @if ($m['converted'])
      <div style="color:var(--muted);font-size:12.5px;margin:-4px 2px 4px">Converted at each document's rate.</div>
    @endif
  @endif

  {{-- ============== TIMES AND FEEDBACK ============== --}}
  <section class="dx-grid">
    @include('dashboard._tile', ['label' => 'Response time', 'value' => $fmt($d['times']['response']), 'hint' => 'median, ' . $avg($d['times']['response']), 'badge' => $d['deltas']['response'], 'days' => $days])
    @include('dashboard._tile', ['label' => 'Resolution time', 'value' => $fmt($d['times']['resolution']), 'hint' => 'median, ' . $avg($d['times']['resolution'])])
    @include('dashboard._tile', ['label' => 'Review time', 'value' => $d['times']['review'] ? F::minutes($d['times']['review']['median']) : null, 'hint' => 'created to approved, median'])
    @php $fb = $d['feedback']; @endphp
    @include('dashboard._tile', ['label' => 'Client feedback', 'value' => ($fb && $fb['stars'] !== null) ? number_format($fb['stars'], 1) . ' stars' : null, 'hint' => $fb ? $fb['stars_count'] . ' ' . \Illuminate\Support\Str::plural('rating', $fb['stars_count']) . ($fb['nps'] !== null ? ' · NPS ' . $fb['nps'] : '') : 'No ratings yet', 'href' => $list(['feedback' => 1])])
  </section>

  {{-- ============== STATUS + TREND ============== --}}
  <section class="dx-two">
    <div class="card dx-pad">
      <h3 class="dx-h3">Open requests by status <span class="dx-now">Now</span></h3>
      <div class="dx-sub">{{ number_format($openTotal) }} open</div>
      @if ($open->isEmpty())
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="dx-donut">
          <div class="dx-ring" style="background:{{ $conic }}"><div class="in"><span class="n tnum">{{ number_format($openTotal) }}</span><small>open</small></div></div>
          <div class="dx-leg">
            @foreach ($open as $r)
              <a href="{{ $list(['status' => $r['status']]) }}"><i style="background:{{ $statusColor[$r['label']] ?? 'var(--track)' }}"></i><span>{{ $r['label'] }}</span><b class="tnum">{{ number_format($r['count']) }}</b></a>
            @endforeach
          </div>
        </div>
      @endif
    </div>

    <div class="card dx-pad">
      <div class="dx-head">
        <div><h3 class="dx-h3" id="trend-title">Requests per month</h3><div class="dx-sub" id="trend-sub">Created and completed, last 12 months</div></div>
        <div class="dx-seg" role="group" aria-label="Chart interval">
          <button type="button" class="on" data-k="monthly">Monthly</button>
          <button type="button" data-k="weekly">Weekly</button>
        </div>
      </div>
      <div class="dx-chartwrap"><canvas id="trend-chart" aria-label="Requests created and completed per month or week"></canvas></div>
    </div>
  </section>

  {{-- ============== SLA BY PRIORITY ============== --}}
  <section class="card dx-pad">
    <div class="dx-head">
      <div><h3 class="dx-h3">SLA met by priority</h3><div class="dx-sub">Resolution target, completed in range plus open requests already past it</div></div>
      <span style="background:var(--green-soft);color:var(--green);padding:4px 12px;border-radius:99px;font-size:12px;font-weight:600">{{ $d['sla_resolution'] ? $d['sla_resolution']['percent'] . '% overall' : 'No data yet' }}</span>
    </div>
    <div class="dx-prio">
      @foreach ($d['sla_by_priority'] as $p => $r)
        <div>
          <div class="r" title="{{ $r ? $r['met'] . ' met of ' . $r['total'] : 'No data yet' }}"><a href="{{ $list(['priority' => $p, 'status' => 'completed'] + $doneQ) }}" style="color:inherit;text-decoration:none">{{ ucfirst($p) }}</a><b class="tnum {{ $toneFor($r['percent'] ?? null) }}">{{ $r ? $r['percent'] . '%' : 'No data yet' }}</b></div>
          <div class="dx-bar"><i style="width:{{ min(100, $r['percent'] ?? 0) }}%"></i></div>
        </div>
      @endforeach
    </div>
  </section>

  {{-- ============== WORKLOAD, TOP CLIENTS, CONTRACTS, USAGE ============== --}}
  <section class="dx-two">
    <div class="card dx-pad">
      <h3 class="dx-h3">Technician workload today <span class="dx-now">Now</span></h3>
      <div class="dx-sub">Booked time against each technician's day</div>
      @if (empty($d['workload']))
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="dx-wl">
          @foreach (array_slice($d['workload'], 0, 8) as $w)
            <div class="r"><span class="n">{{ $w['name'] }}</span><span class="b" title="{{ $w['percent'] }}%"><i class="{{ $w['band'] === 'green' ? '' : $w['band'] }}" style="width:{{ min(100, $w['percent']) }}%"></i></span><b class="tnum">{{ $w['jobs'] }} {{ $w['jobs'] === 1 ? 'job' : 'jobs' }}</b></div>
          @endforeach
        </div>
        @if (count($d['workload']) > 8)<div class="dx-sub" style="margin-top:10px">and {{ count($d['workload']) - 8 }} more</div>@endif
      @endif
      <div style="margin-top:14px"><a class="dx-b g" href="{{ route('dispatch.workload') }}">Open dispatch</a></div>
    </div>

    @if ($isCompanyAdmin)
    <div class="card dx-pad">
      <h3 class="dx-h3">Top clients</h3>
      <div class="dx-sub">Most requests created in range</div>
      @if (empty($d['top_clients']))
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="dx-rows">
          @foreach ($d['top_clients'] as $c)
            <a href="{{ $list(['client_id' => $c['id']] + $rangeQ) }}"><span>{{ $c['name'] }}</span><b class="tnum">{{ number_format($c['count']) }}</b></a>
          @endforeach
        </div>
      @endif
    </div>
    @endif
  </section>

  @if ($isCompanyAdmin)
  <section class="dx-two">
    @if (! empty($d['contracts_expiring']))
    <div class="card dx-pad">
      <h3 class="dx-h3">Contracts expiring in 90 days <span class="dx-now">Now</span></h3>
      <div class="vr" style="margin-top:10px"><span class="v tnum" style="font-size:28px;font-weight:700">{{ $d['contracts_expiring']['count'] }}</span></div>
      <div class="dx-rows">
        @foreach ($d['contracts_expiring']['next'] as $c)<div class="row"><span>{{ $c['number'] }}</span><span style="color:var(--muted)">ends {{ $c['ends'] }}</span></div>@endforeach
      </div>
      <div style="margin-top:14px"><a class="dx-b g" href="{{ route('admin.contracts.index', ['expiry' => 90]) }}">Open contracts</a></div>
    </div>
    @endif
    <div class="card dx-pad">
      <h3 class="dx-h3">Plan usage <span class="dx-now">Now</span></h3>
      <div class="dx-wl">
        @foreach ($d['usage'] as $u)
          <div class="r"><span class="n">{{ $u['label'] }}</span><span class="b"><i class="{{ ($u['percent'] ?? 0) >= 100 ? 'red' : (($u['percent'] ?? 0) >= 80 ? 'amber' : '') }}" style="width:{{ min(100, $u['percent'] ?? 0) }}%"></i></span><b class="tnum">{{ $u['limit'] ? rtrim(rtrim(number_format($u['used'], 2), '0'), '.') . ' / ' . $u['limit'] : 'No limit' }}</b></div>
        @endforeach
      </div>
      <div style="margin-top:14px"><a class="dx-b g" href="{{ route('admin.usage.index') }}">Open usage</a></div>
    </div>
  </section>
  @endif

  <div class="dx-foot">Updated {{ now($range->tz)->format('H:i') }} company time. Figures are kept for 60 seconds. Queue counts are live.</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  const cv = document.getElementById('trend-chart');
  if (!cv || !window.Chart) return;
  const T = @json($trend);
  const wrap = cv.parentElement;
  function col(v) {
    const s = document.createElement('span');
    s.style.color = 'var(' + v + ')'; s.style.display = 'none';
    wrap.appendChild(s);
    const c = getComputedStyle(s).color; s.remove(); return c;
  }
  function palette() { return { created: col('--bar2'), done: col('--bar'), muted: col('--muted'), line: col('--ln'), ink: col('--ink') }; }
  let p = palette(), key = 'monthly';
  const chart = new Chart(cv, {
    type: 'bar',
    data: { labels: T[key].labels, datasets: [
      { label: 'Created',   data: T[key].created,   backgroundColor: p.created, borderRadius: 6, borderSkipped: 'bottom', barPercentage: .9, categoryPercentage: .8 },
      { label: 'Completed', data: T[key].completed, backgroundColor: p.done,    borderRadius: 6, borderSkipped: 'bottom', barPercentage: .9, categoryPercentage: .8 } ] },
    options: { responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false }, tooltip: { intersect: false, mode: 'index', backgroundColor: p.ink, callbacks: { title: (items) => T[key].full[items[0].dataIndex] } } },
      scales: { x: { grid: { display: false }, border: { color: p.line }, ticks: { color: p.muted, font: { size: 12 }, maxRotation: 0 } }, y: { display: false, beginAtZero: true, ticks: { precision: 0 } } } }
  });
  const titles = { monthly: ['Requests per month', 'Created and completed, last 12 months'], weekly: ['Requests per week', 'Created and completed, last 12 weeks'] };
  document.querySelectorAll('.dx-seg button').forEach(function (b) {
    b.addEventListener('click', function () {
      key = b.dataset.k;
      document.querySelectorAll('.dx-seg button').forEach(function (x) { x.classList.toggle('on', x === b); });
      document.getElementById('trend-title').textContent = titles[key][0];
      document.getElementById('trend-sub').textContent = titles[key][1];
      chart.data.labels = T[key].labels;
      chart.data.datasets[0].data = T[key].created;
      chart.data.datasets[1].data = T[key].completed;
      chart.update();
    });
  });
  window.addEventListener('aw-theme', function () {
    p = palette();
    chart.data.datasets[0].backgroundColor = p.created;
    chart.data.datasets[1].backgroundColor = p.done;
    chart.options.scales.x.ticks.color = p.muted;
    chart.options.scales.x.border.color = p.line;
    chart.options.plugins.tooltip.backgroundColor = p.ink;
    chart.update();
  });
})();
</script>
@include('tenant.partials._figures')
@endsection
