@extends('layouts.admin')
@section('title', 'My day')

@section('content')
@include('layouts._page_ui')
@include('dashboard._style')
@php
    $u = auth()->user();
    $first = \Illuminate\Support\Str::of($u->name ?? '')->before(' ')->toString() ?: 'there';
    $hr = (int) now()->format('G');
    $greet = $hr < 12 ? 'Good morning' : ($hr < 17 ? 'Good afternoon' : 'Good evening');
    $left = max(0, $total - $done - $todayJobs->where('status', 'cancelled')->count());
    $pct = $total > 0 ? (int) round($done / $total * 100) : 0;
    $assets = (bool) \App\Models\Tenant::current()?->hasFeature('assets_full');
    $ic = fn ($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
    $go = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg>';
    $urgentFirst = $urgent->first();
    $maps = function ($job) {
        $s = $job->site;
        if (! $s) return null;
        $dest = ($s->lat && $s->lng) ? ($s->lat . ',' . $s->lng) : trim(($s->address ?? '') . ' ' . ($s->city ?? ''));
        return $dest !== '' ? 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode($dest) : null;
    };
@endphp

<div class="dx">

  <section class="hz">
    <i class="bl b1"></i><i class="bl b2"></i><i class="bl b3"></i>
    <div class="hz-in">
      <div class="hz-l">
        <div class="hz-cap"><span class="lv"></span><span>Live · {{ now()->format('D, j M') }} · {{ \App\Models\Tenant::current()?->name }} · Field technician</span></div>
        <h1>{{ $greet }}, {{ $first }}</h1>
        <p>
          @if ($total === 0)
            <b>No jobs today.</b> New assignments appear here as soon as they are scheduled.
          @else
            <b>{{ $done }} of {{ $total }} {{ $total === 1 ? 'job is' : 'jobs are' }} done.</b>
            @if ($inProgress)<b>{{ $inProgress->sr_number }}</b> is in progress @if ($next) and <b>{{ $next->sr_number }}</b> is next, {{ $next->scheduled_eta_at->format('g:i a') }}@endif.
            @elseif ($next)<b>{{ $next->sr_number }}</b> is next, {{ $next->scheduled_eta_at->format('D j M, g:i a') }}.
            @endif
          @endif
        </p>
        <div class="hz-acts">
          <a class="dx-b p" href="{{ route('technician.desk.jobs') }}">Open my jobs</a>
          @if ($assets)<a class="dx-b" href="{{ route('technician.scan.index') }}">Scan asset</a>@endif
        </div>
      </div>
      <div class="hz-r">
        <div class="hz-st" aria-label="Today">
          <div><small>Today's jobs</small><b class="tnum">{{ number_format($total) }}</b><em></em></div>
          <div><small>Done</small><b class="tnum">{{ number_format($done) }}</b><em></em></div>
          <div><small>Jobs left</small><b class="tnum">{{ number_format($left) }}</b><em></em></div>
          <div><small>This week</small><b class="tnum">{{ number_format($weekDone) }} {{ $weekDone === 1 ? 'job' : 'jobs' }}</b><em></em></div>
        </div>
      </div>
    </div>
  </section>

  <section class="ns4" aria-label="Now">
    @if ($inProgress)
      <a class="nd bl" href="{{ route('technician.jobs.show', $inProgress) }}">
        <span class="ni2">{!! $ic('<path d="M6 4l14 8-14 8z"/>') !!}</span>
        <div><b class="tnum">{{ $todayJobs->where('status', 'in_progress')->count() }}</b><small>Job in progress</small></div>
        <span class="go">Open{!! $go !!}</span>
      </a>
    @else
      <div class="nd ok"><span class="ni2">{!! $ic('<path d="M6 4l14 8-14 8z"/>') !!}</span><div><b class="tnum">0</b><small>Job in progress</small></div></div>
    @endif
    @if ($urgentFirst)
      <a class="nd cr" href="{{ route('technician.jobs.show', $urgentFirst) }}">
        <span class="ni2">{!! $ic('<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>') !!}</span>
        <div><b class="tnum">{{ $urgent->count() }}</b><small>Urgent @if ($urgentFirst->sla_resolution_due_at), due {{ $urgentFirst->sla_resolution_due_at->diffForHumans(['parts' => 1, 'short' => true]) }}@endif</small></div>
        <span class="go">Open{!! $go !!}</span>
      </a>
    @else
      <div class="nd ok"><span class="ni2">{!! $ic('<path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/>') !!}</span><div><b class="tnum">0</b><small>Urgent jobs</small></div></div>
    @endif
    <a class="nd {{ $toAccept > 0 ? 'am' : 'ok' }}" href="{{ route('technician.desk.jobs') }}">
      <span class="ni2">{!! $ic('<path d="M5 12.5l4.5 4.5L19 7.5"/>') !!}</span>
      <div><b class="tnum">{{ number_format($toAccept) }}</b><small>To accept</small></div>
      <span class="go">View{!! $go !!}</span>
    </a>
    <a class="nd {{ $review > 0 ? 'am' : 'ok' }}" href="{{ route('technician.desk.jobs', ['tab' => 'review']) }}">
      <span class="ni2">{!! $ic('<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6"/>') !!}</span>
      <div><b class="tnum">{{ number_format($review) }}</b><small>Waiting for review</small></div>
      <span class="go">View{!! $go !!}</span>
    </a>
    @if ($expensesWaiting !== null)
      <div class="nd {{ $expensesWaiting > 0 ? 'am' : 'ok' }}">
        <span class="ni2">{!! $ic('<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/>') !!}</span>
        <div><b class="tnum">{{ number_format($expensesWaiting) }}</b><small>Expenses waiting</small></div>
      </div>
    @endif
  </section>

  <section class="k4" style="margin-top:16px" aria-label="My figures">
    <div class="kc4 rw">
      <svg class="ring" viewBox="0 0 80 80" aria-hidden="true">
        <circle cx="40" cy="40" r="32" fill="none" stroke="var(--soft)" stroke-width="9"/>
        <circle cx="40" cy="40" r="32" fill="none" stroke="var(--acc)" stroke-width="9" stroke-linecap="round" stroke-dasharray="{{ round(201.06 * $pct / 100, 1) }} 201.06" transform="rotate(-90 40 40)"/>
        <text x="40" y="45" text-anchor="middle">{{ $pct }}%</text>
      </svg>
      <div><div class="l">Jobs done today</div><div class="v">{{ $done }} <small>of {{ $total }}</small></div></div>
    </div>
    <div class="kc4">
      <div class="l">Completed this week</div>
      <div class="v tnum">{{ number_format($weekDone) }} <small>{{ $weekDone === 1 ? 'job' : 'jobs' }}</small></div>
      <div class="f">since Monday</div>
    </div>
    <div class="kc4">
      <div class="l">My on-time SLA</div>
      @if ($sla)
        <div class="v tnum">{{ rtrim(rtrim(number_format($sla['percent'], 1), '0'), '.') }}<small>%</small></div>
        <div class="prg"><i style="width:{{ min(100, $sla['percent']) }}%"></i></div>
        <div class="f">{{ $sla['met'] }} of {{ $sla['total'] }} on time · last 30 days</div>
      @else
        <div class="v2">No jobs yet</div><div class="f">last 30 days</div>
      @endif
    </div>
    <div class="kc4">
      <div class="l">My feedback</div>
      @if ($ratingAvg !== null)
        <div class="v tnum">{{ number_format($ratingAvg, 1) }} <small>/ 5</small></div>
        <div class="f">{{ $ratingCount }} {{ $ratingCount === 1 ? 'rating' : 'ratings' }} · last 30 days</div>
      @else
        <div class="v2">No ratings yet</div><div class="f">last 30 days</div>
      @endif
    </div>
  </section>

  <div class="dg2" style="margin-top:16px">
    <section class="dc2" style="grid-column:span 7">
      <div class="hd"><div><h3>What I am on now</h3><div class="sub">In progress and next up</div></div></div>
      @if (! $inProgress && ! $next)
        <div class="xempty">Nothing in progress and nothing scheduled next.</div>
      @endif
      @foreach (array_filter([$inProgress ? ['j' => $inProgress, 'now' => true] : null, $next && (! $inProgress || $next->id !== $inProgress->id) ? ['j' => $next, 'now' => false] : null]) as $row)
        @php
            $j = $row['j'];
            $phone = $j->site?->contact_phone;
            $dir = $maps($j);
            $urgentJ = in_array($j->priority, ['emergency', 'critical'], true);
        @endphp
        <div class="tj-now">
          <div class="tj-tags">
            <span class="tj-t {{ $row['now'] ? 'bl' : ($urgentJ ? 'cr' : '') }}">{{ $row['now'] ? ($j->is_on_hold ? 'On hold' : 'In progress') : ($j->statusLabel()) }}</span>
            @if ($urgentJ)<span class="tj-t cr">{{ $j->priorityLabel() }}</span>@endif
            @if ($j->client?->name)<span class="tj-t">{{ $j->client->name }}</span>@endif
            @if (! $j->tech_accepted_at && ! $row['now'])<span class="tj-t am">Not accepted</span>@endif
          </div>
          <h4>{{ $j->sr_number }} {{ $j->title }}</h4>
          <div class="m">
            @if ($row['now'] && $j->first_punch_in_at)Started {{ $j->first_punch_in_at->format('g:i a') }}@elseif ($j->scheduled_eta_at){{ $j->scheduled_eta_at->format('D, j M \a\t g:i a') }}@endif
            @if ($j->site?->name) · {{ $j->site->name }}@endif
          </div>
          <div class="tj-act">
            <a class="dx-b p" href="{{ route('technician.jobs.show', $j) }}">{{ $row['now'] ? 'Open job' : ($j->tech_accepted_at ? 'Open job' : 'Open and accept') }}</a>
            @if ($phone)<a class="dx-b" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">Call site</a>@endif
            @if ($dir)<a class="dx-b" href="{{ $dir }}" target="_blank" rel="noopener">Directions</a>@endif
          </div>
        </div>
      @endforeach
    </section>

    <section class="dc2" style="grid-column:span 5">
      <div class="hd"><div><h3>Today's jobs</h3>
        <div class="sub">{{ $total }} {{ $total === 1 ? 'job' : 'jobs' }}@if ($total && $todayJobs->first()?->scheduled_eta_at) · from {{ $todayJobs->first()->scheduled_eta_at->format('g:i a') }}@endif</div></div></div>
      @if ($todayJobs->isEmpty())
        <div class="xempty">No jobs today.</div>
      @else
        <ul class="tj-tl">
          @foreach ($todayJobs as $j)
            @php
                $isNow = $j->status === 'in_progress';
                $isNext = ! $isNow && $next && $next->id === $j->id;
                $lab = $j->status === 'completed' ? 'Done' : ($isNow ? 'Now' : ($isNext ? 'Next' : $j->statusLabel()));
            @endphp
            <li>
              <i class="dt {{ $isNow ? 'now' : ($isNext ? 'nx' : '') }}"></i>
              <div class="tx">
                <a href="{{ route('technician.jobs.show', $j) }}">{{ $j->scheduled_eta_at?->format('H:i') }} {{ $j->sr_number }} {{ $j->title }}</a>
                <small>{{ $j->client?->name }}@if ($isNow) · in progress @elseif (in_array($j->priority, ['emergency', 'critical'])) · urgent @endif</small>
              </div>
              <span class="st">{{ $lab }}</span>
            </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
</div>
@include('technician.jobs._tech-style')
@endsection
