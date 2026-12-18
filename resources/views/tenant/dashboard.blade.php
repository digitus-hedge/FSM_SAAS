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
  <section class="hz">
    <i class="bl b1"></i><i class="bl b2"></i><i class="bl b3"></i>
    <div class="hz-in">
      <div class="hz-l">
        <div class="hz-cap"><span class="lv"></span><span>Live · {{ now($range->tz)->format('D, j M') }} · {{ $tenant->name }} · Company report</span></div>
        <h1>{{ $greet }}, {{ $first }}</h1>
      <p id="needs-line">
          @if ($needs['total'] > 0)
            <b>{{ F::needsActionLine($needs['total']) }}</b>
            {{ collect([$needs['to_approve'] ? $needs['to_approve'] . ' to approve' : null, $needs['contract_choice'] ? $needs['contract_choice'] . ' waiting for a contract choice' : null, $needs['to_review'] ? $needs['to_review'] . ' to review' : null])->filter()->implode(', ') }}.
          @else
            {{ F::needsActionLine(0) }}
          @endif
        </p>
        <div class="hz-acts">
          @if ($seesQueue)<a class="dx-b p" href="{{ route('admin.operations-queue.index') }}">Open operations queue</a>@endif
          <a class="dx-b" href="{{ $list() }}">All requests</a>
          @if ($seesExpenses)<a class="dx-b" href="{{ route('admin.expenses-review.index') }}">Expenses to review</a>@endif
        </div>
      </div>
      <div class="hz-r">
        @include('dashboard._range', ['inHero' => true])
        <div class="hz-st" aria-label="This range">
          <div><small>Open now</small><b class="tnum">{{ number_format($openTotal) }}</b><em></em></div>
          <div><small>Created</small><b class="tnum">{{ number_format($d['created']) }}</b><em class="{{ ($d['deltas']['created']['good'] ?? true) ? '' : 'dn' }}">@if ($d['deltas']['created']){{ $d['deltas']['created']['up'] ? '▲' : '▼' }} {{ $d['deltas']['created']['text'] }}@endif</em></div>
          <div><small>Completed</small><b class="tnum">{{ number_format($d['completed']) }}</b><em class="{{ ($d['deltas']['completed']['good'] ?? true) ? '' : 'dn' }}">@if ($d['deltas']['completed']){{ $d['deltas']['completed']['up'] ? '▲' : '▼' }} {{ $d['deltas']['completed']['text'] }}@endif</em></div>
          @if ($d['money'])
          <div><small>Invoiced</small><b class="tnum">{{ $d['money']['invoiced'] }}</b><em>{{ $d['money']['currency'] }}</em></div>
          @else
          <div><small>Done</small><b class="tnum">{{ $d['completion'] !== null ? $d['completion'] . '%' : '—' }}</b><em></em></div>
          @endif
        </div>
      </div>
    </div>
  </section>

  {{-- ============== NOW: queues that need someone ============== --}}
  <section class="ns4" aria-label="Now">
    <a class="nd {{ $needs['to_approve'] > 0 ? 'am' : 'ok' }}" href="{{ $list(['stage' => 'needs']) }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
      <div><b class="tnum">{{ number_format($needs['to_approve']) }}</b><small title="Pending, waiting for approval">To approve</small></div>
      <span class="go">Review<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $needs['to_review'] > 0 ? 'am' : 'ok' }}" href="{{ $list(['status' => 'pending_review']) }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6"/></svg></span>
      <div><b class="tnum">{{ number_format($needs['to_review']) }}</b><small title="Pending QC review">To review</small></div>
      <span class="go">Review<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $unassigned > 0 ? 'am' : 'ok' }}" href="{{ $list(['unassigned' => 1]) }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></span>
      <div><b class="tnum">{{ number_format($unassigned) }}</b><small title="Approved, no technician yet">Unassigned</small></div>
      <span class="go">Assign<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    @if ($needs['contract_choice'] > 0 || $needs['total'] === 0)
    <a class="nd {{ $needs['contract_choice'] > 0 ? 'am' : 'ok' }}" href="{{ $list(['choice' => 1]) }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6"/></svg></span>
      <div><b class="tnum">{{ number_format($needs['contract_choice']) }}</b><small title="Waiting for a contract choice">Contract choice</small></div>
      <span class="go">Choose<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    @endif
    <a class="nd {{ $d['at_risk'] > 0 ? 'am' : 'ok' }}" href="{{ $list(['sla' => 'risk']) }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
      <div><b class="tnum">{{ number_format($d['at_risk']) }}</b><small title="80% of the time used, not missed yet">SLA at risk</small></div>
      <span class="go">Open<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $d['breached_today'] > 0 ? 'cr' : 'ok' }}" href="{{ $list(['sla' => 'breached_today']) }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/></svg></span>
      <div><b class="tnum">{{ number_format($d['breached_today']) }}</b><small title="Due time passed today">SLA breached today</small></div>
      <span class="go">Open<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    @if ($notInvoiced !== null)
    <a class="nd {{ $notInvoiced > 0 ? 'bl' : 'ok' }}" href="{{ route('admin.invoices.index', ['tab' => 'toinvoice']) }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3 10h18M7 15h4"/></svg></span>
      <div><b class="tnum">{{ number_format($notInvoiced) }} {{ $notInvoiced === 1 ? 'job' : 'jobs' }}</b><small title="Work done, no invoice yet">Not yet invoiced</small></div>
      <span class="go">Invoice<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    @endif
  </section>


  @php
    $mb = $d['money_board'] ?? null;
    $m  = $d['money'];
    $ringPct = fn ($s) => $s ? max(0, min(100, (float) $s['percent'])) : 0;
    $circ = 2 * M_PI * 30;
    $ring = fn ($pct, $stroke) => '<svg class="ring" viewBox="0 0 76 76" aria-hidden="true"><circle cx="38" cy="38" r="30" fill="none" stroke="var(--soft)" stroke-width="8"/><circle cx="38" cy="38" r="30" fill="none" stroke="' . $stroke . '" stroke-width="8" stroke-linecap="round" stroke-dasharray="' . round($circ * $pct / 100, 1) . ' ' . round($circ, 1) . '" transform="rotate(-90 38 38)"/><text x="38" y="43" text-anchor="middle">' . ($pct === null ? '—' : rtrim(rtrim(number_format($pct, 1), '0'), '.') . '%') . '</text></svg>';
    $collectedPct = $m && (float) $m['raw']['invoiced'] > 0 ? min(100, round((float) $m['raw']['received'] / (float) $m['raw']['invoiced'] * 100)) : 0;
    $mq = $mb['quotes'] ?? null;
  @endphp

  {{-- ============== KPI ROW: invoiced, quote win rate, SLA, client rating ============== --}}
  <section class="k4"@if ($m) id="dx-money"@endif>
    @if ($m)
    <a class="kc4" href="{{ route('admin.invoices.index') }}">
      <div class="l">Invoiced · {{ $days }} {{ \Illuminate\Support\Str::plural('day', $days) }}</div>
      <div class="v tnum">{{ $m['currency'] }} {{ $m['invoiced'] }}</div>
      <div class="prg"><i style="width:{{ $collectedPct }}%"></i></div>
      <div class="f"><span>Collected <b>{{ $m['currency'] }} {{ $m['received'] }}</b></span><span>{{ $collectedPct }}%</span></div>
    </a>
    @endif
    @if ($mb)
    <a class="kc4 rw" href="{{ route('admin.quotes.index') }}">
      {!! $ring($mq['percent'] ?? 0, 'var(--c1)') !!}
      <div>
        <div class="l">Quote win rate</div>
        @if ($mq)
          <div class="v2 tnum">{{ $mq['won'] }} of {{ $mq['sent'] }} accepted</div>
          <div class="f">@if ($mq['delta'])<span class="dlt {{ $mq['delta']['good'] ? 'u' : 'd' }}" title="Compared with the previous {{ $days }} days">{{ $mq['delta']['up'] ? '▲' : '▼' }} {{ $mq['delta']['text'] }}</span>@endif<span>quotes sent in range</span></div>
        @else
          <div class="v2">No data yet</div>
          <div class="f"><span>no quotes sent in range</span></div>
        @endif
      </div>
    </a>
    @endif

    {{-- SLA met, resolution --}}
    <a class="kc4 rw" href="{{ $list(['status' => 'completed'] + $doneQ) }}">
      <svg class="ring" viewBox="0 0 76 76" aria-hidden="true"><circle cx="38" cy="38" r="30" fill="none" stroke="var(--soft)" stroke-width="8"/><circle cx="38" cy="38" r="30" fill="none" stroke="var(--c1)" stroke-width="8" stroke-linecap="round" stroke-dasharray="{{ round($circ * $ringPct($d['sla_resolution']) / 100, 1) }} {{ round($circ, 1) }}" transform="rotate(-90 38 38)"/><text x="38" y="43" text-anchor="middle">{{ $d['sla_resolution'] ? $d['sla_resolution']['percent'] . '%' : '—' }}</text></svg>
      <div>
        <div class="l">SLA met, resolution</div>
        @if ($d['sla_resolution'])
          <div class="v2 tnum">{{ $d['sla_resolution']['met'] }} met · {{ $d['sla_resolution']['missed'] }} missed</div>
          <div class="f">@if ($d['deltas']['sla'])<span class="dlt {{ $d['deltas']['sla']['good'] ? 'u' : 'd' }}" title="Compared with the previous {{ $days }} days">{{ $d['deltas']['sla']['up'] ? '▲' : '▼' }} {{ $d['deltas']['sla']['text'] }}</span>@endif</div>
        @else
          <div class="v2">No data yet</div>
          <div class="f"><span>no tracked requests</span></div>
        @endif
      </div>
    </a>
    @php $fb = $d['feedback']; @endphp
    <a class="kc4" href="{{ $list(['feedback' => 1]) }}">
      <div class="l">Client feedback</div>
      @if ($fb && $fb['stars'] !== null)
        <div class="v tnum">{{ number_format($fb['stars'], 1) }} stars</div>
        <div class="stars" aria-hidden="true">
          @for ($i = 1; $i <= 5; $i++)
            <svg viewBox="0 0 24 24" fill="{{ $i <= round($fb['stars']) ? 'var(--c1)' : 'var(--soft)' }}"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></svg>
          @endfor
        </div>
      @else
        <div class="v2 nodata dx-nodata">No data yet</div>
      @endif
      <div class="f"><span>{{ $fb ? $fb['stars_count'] . ' ' . \Illuminate\Support\Str::plural('rating', $fb['stars_count']) . ($fb['nps'] !== null ? ' · NPS ' . $fb['nps'] : '') : 'No ratings yet' }}</span></div>
    </a>
  </section>


  @if ($m)
  <section class="k4">
    <a class="kc4" href="{{ route('admin.payments.index') }}">
      <div class="l">Collected</div>
      <div class="v tnum">{{ $m['currency'] }} {{ $m['received'] }}</div>
      <div class="f"><span>payments received in range</span></div>
    </a>
    <a class="kc4" href="{{ route('admin.aging.index') }}">
      <div class="l">Overdue invoices <span class="dx-now">Now</span></div>
      <div class="v tnum {{ $m['overdue_count'] > 0 ? 'warn' : '' }}">{{ $m['currency'] }} {{ $m['overdue'] }}</div>
      <div class="f"><span>{{ $m['overdue_count'] }} {{ \Illuminate\Support\Str::plural('invoice', $m['overdue_count']) }} past due</span></div>
    </a>
    {{-- SLA met, response --}}
    <div class="kc4 rw" >
      <svg class="ring" viewBox="0 0 76 76" aria-hidden="true"><circle cx="38" cy="38" r="30" fill="none" stroke="var(--soft)" stroke-width="8"/><circle cx="38" cy="38" r="30" fill="none" stroke="var(--c1)" stroke-width="8" stroke-linecap="round" stroke-dasharray="{{ round($circ * $ringPct($d['sla_response']) / 100, 1) }} {{ round($circ, 1) }}" transform="rotate(-90 38 38)"/><text x="38" y="43" text-anchor="middle">{{ $d['sla_response'] ? $d['sla_response']['percent'] . '%' : '—' }}</text></svg>
      <div>
        <div class="l">SLA met, response</div>
        @if ($d['sla_response'])
          <div class="v2 tnum">{{ $d['sla_response']['met'] }} met · {{ $d['sla_response']['missed'] }} missed</div>
          <div class="f"></div>
        @else
          <div class="v2">No data yet</div>
          <div class="f"><span>no tracked requests</span></div>
        @endif
      </div>
    </div>
  </section>
  @if ($m['converted'])
    <div style="color:var(--muted);font-size:12.5px;margin:-4px 2px 4px">Converted at each document's rate.</div>
  @endif
  @else
  <section class="k4">
    {{-- SLA met, response --}}
    <div class="kc4 rw" >
      <svg class="ring" viewBox="0 0 76 76" aria-hidden="true"><circle cx="38" cy="38" r="30" fill="none" stroke="var(--soft)" stroke-width="8"/><circle cx="38" cy="38" r="30" fill="none" stroke="var(--c1)" stroke-width="8" stroke-linecap="round" stroke-dasharray="{{ round($circ * $ringPct($d['sla_response']) / 100, 1) }} {{ round($circ, 1) }}" transform="rotate(-90 38 38)"/><text x="38" y="43" text-anchor="middle">{{ $d['sla_response'] ? $d['sla_response']['percent'] . '%' : '—' }}</text></svg>
      <div>
        <div class="l">SLA met, response</div>
        @if ($d['sla_response'])
          <div class="v2 tnum">{{ $d['sla_response']['met'] }} met · {{ $d['sla_response']['missed'] }} missed</div>
          <div class="f"></div>
        @else
          <div class="v2">No data yet</div>
          <div class="f"><span>no tracked requests</span></div>
        @endif
      </div>
    </div>
  </section>
  @endif

  <section class="k6">
    @include('dashboard._tile', ['label' => 'Created', 'value' => number_format($d['created']), 'hint' => 'new in range', 'badge' => $d['deltas']['created'], 'days' => $days, 'href' => $list($rangeQ)])
    @include('dashboard._tile', ['label' => 'Open requests', 'value' => number_format($openTotal), 'hint' => 'all open, as of now', 'href' => $list(['stage' => 'all']), 'now' => true])
    @include('dashboard._tile', ['label' => 'Completed', 'value' => number_format($d['completed']), 'hint' => $d['completion'] !== null ? $d['completion'] . '% of created' : 'nothing created in range', 'badge' => $d['deltas']['completed'], 'days' => $days, 'href' => $list(['status' => 'completed'] + $doneQ)])
    @include('dashboard._tile', ['label' => 'First-time fix', 'value' => $d['first_time_fix'] ? $d['first_time_fix']['percent'] . '%' : null, 'hint' => $d['first_time_fix'] ? $d['first_time_fix']['first_time'] . ' of ' . $d['first_time_fix']['completed'] . ' completed' : 'nothing completed in range', 'badge' => $d['deltas']['first_fix'], 'days' => $days, 'href' => $list(['rework' => 1])])
    @include('dashboard._tile', ['label' => 'Rework', 'value' => number_format($d['rework']), 'hint' => 'sent back for rework in range', 'href' => $list(['rework' => 1])])
    @include('dashboard._tile', ['label' => 'Response time', 'value' => $fmt($d['times']['response']), 'hint' => 'median, ' . $avg($d['times']['response']), 'badge' => $d['deltas']['response'], 'days' => $days])
    @include('dashboard._tile', ['label' => 'Resolution time', 'value' => $fmt($d['times']['resolution']), 'hint' => 'median, ' . $avg($d['times']['resolution'])])
    @include('dashboard._tile', ['label' => 'Review time', 'value' => $d['times']['review'] ? F::minutes($d['times']['review']['median']) : null, 'hint' => 'created to approved, median'])
  </section>

  {{-- ============== REVENUE + FUNNEL (money roles), then the request cards ============== --}}
  @if ($mb)
  <section class="dg2">
    <div class="dc2" style="grid-column:span 8">
      <div class="dx-head">
        <div><h3 class="dx-h3" id="rev-title">Revenue: invoiced and collected</h3><div class="dx-sub" id="rev-sub">{{ $mb['currency'] }}, last 12 months · {{ now($range->tz)->format('M') }} so far {{ number_format((float) \Illuminate\Support\Arr::last($mb['revenue']['monthly']['invoiced'])) }}</div></div>
        <div class="segd" role="group" aria-label="Revenue interval" id="rev-seg">
          <button type="button" class="on" data-k="monthly">Monthly</button>
          <button type="button" data-k="weekly">Weekly</button>
        </div>
      </div>
      <div class="chartwrap"><canvas id="rev-chart" aria-label="Revenue invoiced and collected per month or week"></canvas></div>
      <div class="vlg"><span><i style="background:var(--c3)"></i>Invoiced</span><span><i style="background:var(--c1)"></i>Collected</span></div>
    </div>
    <div class="dc2" style="grid-column:span 4">
      <div><h3 class="dx-h3">From request to payment</h3><div class="dx-sub">Requests created, {{ $days }} {{ \Illuminate\Support\Str::plural('day', $days) }}</div></div>
      @if (! $mb['funnel'])
        <div class="dx-empty">No data yet.</div>
      @else
        <div class="fz">
          @foreach ($mb['funnel']['steps'] as $i => $s)
            <div class="fzr"><span class="fzl">{{ $s['label'] }}</span><span class="fzb"><i style="width:{{ max(2, $s['width']) }}%;opacity:{{ 1 - $i * .1 }}"></i></span><b class="tnum">{{ number_format($s['count']) }}@if ($s['pct'] !== null)<em>{{ $s['pct'] }}%</em>@endif</b></div>
          @endforeach
        </div>
        <div class="fzf"><span>Created to paid<b>{{ $mb['funnel']['end_to_end'] }}%</b></span>@if ($mb['funnel']['biggest_drop'])<span>Biggest drop<b>{{ $mb['funnel']['biggest_drop'] }}</b></span>@endif</div>
      @endif
    </div>
  </section>
  <section class="dg2">
    <div class="dc2" style="grid-column:span 4">
      <div class="dx-head">
        <div><h3 class="dx-h3">Revenue leakage</h3><div class="dx-sub">Work done but not yet paid for</div></div>
        <a class="dx-b" href="{{ route('admin.invoices.index', ['tab' => 'toinvoice']) }}">Review</a>
      </div>
      @if (! $mb['leakage']['has_any'])
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="lkt"><b class="tnum">{{ $m['currency'] }} {{ $mb['leakage']['total'] }}</b><span>at risk right now</span></div>
        <div class="lkr"><i style="background:var(--pop-amb)"></i><div><b>Done, not invoiced</b><small>{{ $mb['leakage']['not_invoiced']['count'] }} {{ $mb['leakage']['not_invoiced']['count'] === 1 ? 'job' : 'jobs' }}@unless ($mb['leakage']['not_invoiced']['has_value']) · no accepted quote value @endunless</small></div><b class="lv tnum">{{ $mb['leakage']['not_invoiced']['has_value'] ? $m['currency'] . ' ' . $mb['leakage']['not_invoiced']['value'] : '—' }}</b></div>
        <div class="lkr"><i style="background:var(--pop-red)"></i><div><b>Quotes expired, no reply</b><small>{{ $mb['leakage']['expired']['count'] }} {{ $mb['leakage']['expired']['count'] === 1 ? 'quote' : 'quotes' }} in range</small></div><b class="lv tnum">{{ $m['currency'] }} {{ $mb['leakage']['expired']['value'] }}</b></div>
      @endif
    </div>
    <div class="dc2" style="grid-column:span {{ 4 }}">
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
    <div class="dc2" style="grid-column:span {{ 4 }}">
      <div class="dx-head">
        <div><h3 class="dx-h3" id="trend-title">Requests per month</h3><div class="dx-sub" id="trend-sub">Created and completed, last 12 months</div></div>
        <div class="segd" role="group" aria-label="Chart interval" id="trend-seg">
          <button type="button" class="on" data-k="monthly">Monthly</button>
          <button type="button" data-k="weekly">Weekly</button>
        </div>
      </div>
      <div class="chartwrap"><canvas id="trend-chart" aria-label="Requests created and completed per month or week"></canvas></div>
      <div class="vlg"><span><i style="background:var(--c2)"></i>Created</span><span><i style="background:var(--c1)"></i>Completed</span></div>
    </div>
  </section>
  @else
  <section class="dg2">
    <div class="dc2" style="grid-column:span {{ 8 }}">
      <div class="dx-head">
        <div><h3 class="dx-h3" id="trend-title">Requests per month</h3><div class="dx-sub" id="trend-sub">Created and completed, last 12 months</div></div>
        <div class="segd" role="group" aria-label="Chart interval" id="trend-seg">
          <button type="button" class="on" data-k="monthly">Monthly</button>
          <button type="button" data-k="weekly">Weekly</button>
        </div>
      </div>
      <div class="chartwrap"><canvas id="trend-chart" aria-label="Requests created and completed per month or week"></canvas></div>
      <div class="vlg"><span><i style="background:var(--c2)"></i>Created</span><span><i style="background:var(--c1)"></i>Completed</span></div>
    </div>
    <div class="dc2" style="grid-column:span {{ 4 }}">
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
  </section>
  @endif


  @php $hasAge = (bool) $d['ageing']; @endphp
  <section class="dg2">
    <div class="dc2" style="grid-column:span {{ $hasAge ? 6 : 8 }}">
      <h3 class="dx-h3">Technicians now <span class="dx-now">Now</span></h3>
      <div class="dx-sub">Current request, progress to its due time and the next job</div>
      @if (empty($d['technicians']))
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="tb">
          @foreach ($d['technicians'] as $t)
            <div class="tr">
              <span class="av">{{ collect(preg_split('/\s+/', trim($t['name'])))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
              <div class="who"><b>{{ $t['name'] }}</b><small><i class="dot {{ $t['tone'] }}"></i>{{ $t['state'] }}</small></div>
              <div class="job">
                @if ($t['sr'])
                  <a href="{{ route('service-requests.show', $t['sr']['id']) }}"><b>{{ $t['sr']['number'] }} {{ \Illuminate\Support\Str::limit($t['sr']['title'], 22) }}</b></a>
                  <small>{{ $t['sr']['when'] }}</small>
                  <span class="pb"><i class="{{ $t['tone'] }}" style="width:{{ $t['pct'] }}%"></i></span>
                @else
                  <small>No open job</small>
                @endif
              </div>
              <span class="nx">{{ $t['next'] ? 'Next: ' . $t['next'] : '' }}</span>
            </div>
          @endforeach
        </div>
      @endif
    </div>
    <div class="dc2" style="grid-column:span {{ $hasAge ? 3 : 4 }}">
  <div class="dx-head">
    <div><h3 class="dx-h3">SLA met by priority</h3><div class="dx-sub">Resolution target, completed in range plus open requests already past it</div></div>
    <span class="dlt u" style="padding:4px 12px;font-size:12px">{{ $d['sla_resolution'] ? $d['sla_resolution']['percent'] . '% overall' : 'No data yet' }}</span>
  </div>
  <div class="dx-prio">
    @foreach ($d['sla_by_priority'] as $p => $r)
      <div>
        <div class="r" title="{{ $r ? $r['met'] . ' met of ' . $r['total'] : 'No data yet' }}"><a href="{{ $list(['priority' => $p, 'status' => 'completed'] + $doneQ) }}" style="color:inherit;text-decoration:none">{{ ucfirst($p) }}</a><b class="tnum {{ $toneFor($r['percent'] ?? null) }}">{{ $r ? $r['percent'] . '%' : 'No data yet' }}</b></div>
        <div class="dx-bar"><i style="width:{{ min(100, $r['percent'] ?? 0) }}%"></i></div>
      </div>
    @endforeach
  </div>
    </div>
    @if ($hasAge)
    <div class="dc2" style="grid-column:span {{ 3 }}">
      <h3 class="dx-h3">Invoice ageing</h3>
      <div class="dx-sub">Unpaid balance by days past due</div>
      <div class="ag">
        @foreach ($d['ageing']['bands'] as $b)
          <div class="r"><span>{{ $b['label'] }}</span><span class="b"><i style="width:{{ $b['pct'] }}%"></i></span><b class="tnum">{{ $d['ageing']['currency'] }} {{ $b['amount'] }}</b></div>
        @endforeach
      </div>
      <div class="agf"><span>Oldest unpaid</span><b><a href="{{ route('admin.invoices.show', $d['ageing']['oldest']['id']) }}" style="color:inherit">{{ $d['ageing']['oldest']['number'] }}</a> · {{ $d['ageing']['oldest']['days'] }} days past due</b></div>
    </div>
    @endif
  </section>


  @php $nD = 2 + ($isCompanyAdmin ? 1 : 0); $spD = intdiv(12, $nD); @endphp
  <section class="dg2">
    <div class="dc2" style="grid-column:span {{ $spD }}">
      <h3 class="dx-h3">When requests come in</h3>
      <div class="dx-sub">Requests created in range, by day and time</div>
      @if ($d['heatmap']['total'] === 0)
        <div class="dx-empty">No data yet.</div>
      @else
        <div class="hm" style="grid-template-columns:34px repeat({{ count($d['heatmap']['slots']) }},1fr)">
          <span></span>@foreach ($d['heatmap']['slots'] as $s)<em>{{ $s }}</em>@endforeach
          @foreach (['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $di => $dn)
            <em>{{ $dn }}</em>
            @foreach ($d['heatmap']['grid'][$di] as $n)
              <span class="c" style="--k:{{ $n / $d['heatmap']['max'] }}">{{ $n ?: '' }}</span>
            @endforeach
          @endforeach
        </div>
        @if ($d['heatmap']['busiest'])<div class="dx-sub" style="margin-top:10px">Busiest: <b>{{ $d['heatmap']['busiest'] }}</b></div>@endif
      @endif
    </div>
    <div class="dc2" style="grid-column:span {{ $spD }}">
      <h3 class="dx-h3">Technician work share</h3>
      <div class="dx-sub">Hours worked on completed requests, as a share of scheduled hours</div>
      @if (empty($d['utilisation']))
        <div class="dx-empty">No data yet.</div>
      @else
        <div class="dx-wl" style="margin-top:12px">
          @foreach ($d['utilisation'] as $u)
            <div class="r"><span class="n">{{ $u['name'] }}</span><span class="b"><i style="width:{{ $u['pct'] }}%"></i></span><b class="tnum">{{ $u['pct'] }}%</b></div>
          @endforeach
        </div>
      @endif
    </div>
    @if ($isCompanyAdmin)
    <div class="dc2" style="grid-column:span {{ $spD }}">
      <h3 class="dx-h3">Top clients</h3>
      <div class="dx-sub">Most requests created in range</div>
      @if (empty($d['top_clients']))
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="dx-rows">
          @foreach ($d['top_clients'] as $c)
            <a href="{{ $list(['client_id' => $c['id']] + $rangeQ) }}"><span>{{ $c['name'] }}</span><b class="tnum">{{ number_format($c['count']) }} {{ $c['count'] === 1 ? 'job' : 'jobs' }}@if (! empty($c['revenue'])) · {{ $d['money']['currency'] ?? '' }} {{ number_format($c['revenue']) }}@endif</b></a>
          @endforeach
        </div>
      @endif
    </div>
    @endif
  </section>


  @php $showContr = $isCompanyAdmin && ! empty($d['contracts_expiring']); $nE = 1 + ($isCompanyAdmin ? 1 : 0) + ($showContr ? 1 : 0); $spE = intdiv(12, $nE); @endphp
  <section class="dg2">
    <div class="dc2" style="grid-column:span {{ $spE }}">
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
    @if ($showContr)
    <div class="dc2" style="grid-column:span {{ $spE }}">
      <h3 class="dx-h3">Contracts expiring in 90 days <span class="dx-now">Now</span></h3>
      <div class="vr" style="margin-top:10px"><span class="v tnum" style="font-size:28px;font-weight:700">{{ $d['contracts_expiring']['count'] }}</span></div>
      <div class="dx-rows">
        @foreach ($d['contracts_expiring']['next'] as $c)<div class="row"><span>{{ $c['number'] }}</span><span style="color:var(--muted)">ends {{ $c['ends'] }}</span></div>@endforeach
      </div>
      <div style="margin-top:14px"><a class="dx-b g" href="{{ route('admin.contracts.index', ['expiry' => 90]) }}">Open contracts</a></div>
    </div>
    @endif
    @if ($isCompanyAdmin)
    <div class="dc2" style="grid-column:span {{ $spE }}">
      <h3 class="dx-h3">Plan usage <span class="dx-now">Now</span></h3>
      <div class="dx-wl">
        @foreach ($d['usage'] as $u)
          <div class="r"><span class="n">{{ $u['label'] }}</span><span class="b"><i class="{{ ($u['percent'] ?? 0) >= 100 ? 'red' : (($u['percent'] ?? 0) >= 80 ? 'amber' : '') }}" style="width:{{ min(100, $u['percent'] ?? 0) }}%"></i></span><b class="tnum">{{ $u['limit'] ? rtrim(rtrim(number_format($u['used'], 2), '0'), '.') . ' / ' . $u['limit'] : 'No limit' }}</b></div>
        @endforeach
      </div>
      <div style="margin-top:14px"><a class="dx-b g" href="{{ route('admin.usage.index') }}">Open usage</a></div>
    </div>
    @endif
  </section>

  <div class="dx-foot">{{ $range->from->format('j M Y') }} – {{ $range->to->format('j M Y') }} · {{ $range->days() }} {{ \Illuminate\Support\Str::plural('day', $range->days()) }}. Updated {{ now($range->tz)->format('H:i') }} company time. Figures are kept for 60 seconds. Queue counts are live.</div>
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
  function palette() { return { created: col('--c2'), done: col('--c1'), muted: col('--muted'), line: col('--ln'), ink: col('--ink') }; }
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
  document.querySelectorAll('#trend-seg button').forEach(function (b) {
    b.addEventListener('click', function () {
      key = b.dataset.k;
      document.querySelectorAll('#trend-seg button').forEach(function (x) { x.classList.toggle('on', x === b); });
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

@if ($mb)
<script>
(function () {
  const cv = document.getElementById('rev-chart');
  if (!cv || !window.Chart) return;
  const R = @json($mb['revenue']);
  const wrap = cv.parentElement;
  function col(v) {
    const s = document.createElement('span');
    s.style.color = 'var(' + v + ')'; s.style.display = 'none';
    wrap.appendChild(s);
    const c = getComputedStyle(s).color; s.remove(); return c;
  }
  const compact = new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 });
  const full = new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 });
  let p = { inv: col('--ink'), col: col('--c1'), muted: col('--muted'), line: col('--ln') }, key = 'monthly';
  const chart = new Chart(cv, {
    type: 'line',
    data: { labels: R[key].labels, datasets: [
      { label: 'Invoiced',  data: R[key].invoiced,  borderColor: p.inv, backgroundColor: 'rgba(120,120,130,.10)', fill: true, tension: .4, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 },
      { label: 'Collected', data: R[key].collected, borderColor: p.col, backgroundColor: 'transparent', tension: .4, pointRadius: 0, pointHoverRadius: 4, borderWidth: 2 } ] },
    options: { responsive: true, maintainAspectRatio: false, interaction: { intersect: false, mode: 'index' },
      plugins: { legend: { display: false }, tooltip: { callbacks: { title: (i) => R[key].full[i[0].dataIndex], label: (c) => c.dataset.label + ': {{ $mb['currency'] }} ' + full.format(c.parsed.y) } } },
      scales: { x: { grid: { display: false }, border: { color: p.line }, ticks: { color: p.muted, font: { size: 12 }, maxRotation: 0 } },
                y: { beginAtZero: true, grid: { color: p.line }, border: { display: false }, ticks: { color: p.muted, font: { size: 11 }, maxTicksLimit: 5, callback: (v) => compact.format(v) } } } }
  });
  const titles = { monthly: 'last 12 months', weekly: 'last 12 weeks' };
  document.querySelectorAll('#rev-seg button').forEach(function (b) {
    b.addEventListener('click', function () {
      key = b.dataset.k;
      document.querySelectorAll('#rev-seg button').forEach(function (x) { x.classList.toggle('on', x === b); });
      document.getElementById('rev-sub').textContent = '{{ $mb['currency'] }}, ' + titles[key];
      chart.data.labels = R[key].labels;
      chart.data.datasets[0].data = R[key].invoiced;
      chart.data.datasets[1].data = R[key].collected;
      chart.update();
    });
  });
  window.addEventListener('aw-theme', function () {
    p = { inv: col('--ink'), col: col('--c1'), muted: col('--muted'), line: col('--ln') };
    chart.data.datasets[0].borderColor = p.inv; chart.data.datasets[1].borderColor = p.col;
    chart.options.scales.x.ticks.color = p.muted; chart.options.scales.y.ticks.color = p.muted;
    chart.options.scales.x.border.color = p.line; chart.options.scales.y.grid.color = p.line;
    chart.update();
  });
})();
</script>
@endif
@include('tenant.partials._figures')
@endsection
