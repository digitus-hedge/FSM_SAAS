@extends('layouts.admin')
@section('title', 'Team dashboard')

@section('content')
@include('layouts._page_ui')
@include('dashboard._style')
@php
    $priorityRank = ['emergency' => 0, 'critical' => 1, 'high' => 2, 'medium' => 3, 'low' => 4];
    $actionRows = $needsAction
        ->filter(fn ($r) => in_array($r->status, ['pending', 'approved']))
        ->sort(function ($a, $b) use ($priorityRank) {
            $pa = $priorityRank[$a->priority] ?? 9;
            $pb = $priorityRank[$b->priority] ?? 9;
            if ($pa !== $pb) return $pa <=> $pb;
            $da = $a->sla_resolution_due_at;
            $db = $b->sla_resolution_due_at;
            if ($da && $db && ! $da->eq($db)) return $da <=> $db;
            if ($da && ! $db) return -1;
            if ($db && ! $da) return 1;
            return $b->created_at <=> $a->created_at;
        })
        ->take(6);
    $first = \Illuminate\Support\Str::of(auth()->user()->name ?? '')->before(' ')->toString() ?: 'there';
    $hr = (int) now()->format('G');
    $greet = $hr < 12 ? 'Good morning' : ($hr < 17 ? 'Good afternoon' : 'Good evening');
    $toReviewN = $toReview->count();
    $waiting = $needsApprovalCount + $toAssignCount + $toReviewN;
@endphp

<div class="dx">

  <section class="hz">
    <i class="bl b1"></i><i class="bl b2"></i><i class="bl b3"></i>
    <div class="hz-in">
      <div class="hz-l">
        <div class="hz-cap"><span class="lv"></span><span>Live · {{ now()->format('D, j M') }} · {{ \App\Models\Tenant::current()?->name }} · My team</span></div>
        <h1>{{ $greet }}, {{ $first }}</h1>
        <p>
          @if ($waiting > 0)
            <b>{{ $toReviewN }} {{ $toReviewN === 1 ? 'job' : 'jobs' }} to review</b> and <b>{{ $toAssignCount }} to assign</b> are waiting. Your team: {{ $teamMembers->pluck('name')->join(', ') ?: 'no one assigned to you yet' }}.
          @else
            Nothing is waiting for you. Your team: {{ $teamMembers->pluck('name')->join(', ') ?: 'no one assigned to you yet' }}.
          @endif
        </p>
        <div class="hz-acts">
          <a class="dx-b p" href="{{ route('technician.team.desktop.requests') }}">Open the request list</a>
          <a class="dx-b" href="{{ route('technician.team.desktop.requests.create') }}">New {{ term('service_request') }}</a>
        </div>
      </div>
      <div class="hz-r">
        <div class="hz-st" aria-label="Team now">
          <div><small>Active jobs</small><b class="tnum">{{ number_format($jobsTodayCount) }}</b><em></em></div>
          <div><small>In progress</small><b class="tnum">{{ number_format($inProgressCount) }}</b><em></em></div>
          <div><small>To review</small><b class="tnum">{{ number_format($toReviewN) }}</b><em></em></div>
          <div><small>Rework</small><b class="tnum">{{ number_format($reworkCount) }}</b><em></em></div>
        </div>
      </div>
    </div>
  </section>

  <section class="ns4" aria-label="Now">
    <a class="nd {{ $needsApprovalCount > 0 ? 'am' : 'ok' }}" href="{{ route('technician.team.desktop.requests') }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
      <div><b class="tnum">{{ number_format($needsApprovalCount) }}</b><small>Needs approval</small></div>
      <span class="go">Review<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $toAssignCount > 0 ? 'am' : 'ok' }}" href="{{ route('technician.team.desktop.requests') }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg></span>
      <div><b class="tnum">{{ number_format($toAssignCount) }}</b><small>Waiting to be assigned</small></div>
      <span class="go">Assign<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $toReviewN > 0 ? 'am' : 'ok' }}" href="#review">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8zM14 3v5h5M9 13h6M9 17h6"/></svg></span>
      <div><b class="tnum">{{ number_format($toReviewN) }}</b><small>To review</small></div>
      <span class="go">View<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $overrides->count() > 0 ? 'cr' : 'ok' }}" href="{{ route('technician.team.desktop.overrides') }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/></svg></span>
      <div><b class="tnum">{{ number_format($overrides->count()) }}</b><small>Geofence overrides</small></div>
      <span class="go">Review<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $conflicts->count() > 0 ? 'cr' : 'ok' }}" href="{{ route('technician.team.desktop.conflicts') }}">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
      <div><b class="tnum">{{ number_format($conflicts->count()) }}</b><small>Field conflicts</small></div>
      <span class="go">Check<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
    <a class="nd {{ $atRiskCount > 0 ? 'cr' : 'ok' }}" href="#workload">
      <span class="ni2"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"/><path d="M12 10v5M12 18h.01"/></svg></span>
      <div><b class="tnum">{{ number_format($atRiskCount) }}</b><small>Technicians overdue</small></div>
      <span class="go">View<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></span>
    </a>
  </section>

  <div class="dg2" style="margin-top:16px">
    <section class="dc2" style="grid-column:span 12" id="action">
      <div class="hd"><div><h3>Needs your action</h3><div class="sub">Approve or assign, most urgent first</div></div>
        <a class="dx-b" href="{{ route('technician.team.desktop.requests') }}">Open the request list</a></div>
      @if ($actionRows->isEmpty())
        <div class="xempty">Nothing needs your action right now.</div>
      @else
        <div class="xc-t" style="padding:0;overflow-x:auto">
          <table class="xtbl tl-stack">
            <thead><tr><th>{{ term_cap('service_request') }}</th><th>{{ term_cap('client') }} · site</th><th>Priority</th><th>Status</th><th>SLA</th><th class="r">Action</th></tr></thead>
            <tbody>
              @foreach ($actionRows as $job)
              <tr>
                <td data-l="{{ term_cap('service_request') }}"><b>{{ $job->sr_number }}</b><br><span style="color:var(--muted);font-size:12px">{{ $job->title }}</span></td>
                <td data-l="{{ term_cap('client') }}" style="color:var(--muted)">{{ $job->client?->name }}@if ($job->site?->name), {{ $job->site->name }}@endif</td>
                <td data-l="Priority"><span class="xsd t-{{ in_array($job->priority, ['emergency', 'critical']) ? 'cor' : ($job->priority === 'high' ? 'amb' : 'mu') }}"><i></i>{{ $job->priorityLabel() }}</span></td>
                <td data-l="Status"><span class="xsd t-amb"><i></i>{{ $job->statusLabel() }}</span></td>
                <td data-l="SLA"><span class="xsd t-{{ ['red' => 'cor', 'amber' => 'amb', 'green' => 'ok'][$job->slaStateColor()] ?? 'mu' }}"><i></i>{{ $job->slaStateLabel() }}</span></td>
                <td class="r">
                  @if ($job->status === 'pending')
                    <form method="POST" action="{{ route('technician.team.approve', $job) }}" class="tl-f">
                      @csrf
                      <select name="coverage_type" class="xin" required>
                        <option value="">Coverage…</option>
                        <option value="in_warranty" @selected($job->coverage_type === 'in_warranty')>In warranty</option>
                        <option value="out_of_coverage" @selected(! $job->coverage_type || $job->coverage_type === 'out_of_coverage')>Out of coverage</option>
                      </select>
                      <button type="submit" class="xb pri">Approve</button>
                    </form>
                  @else
                    <form method="POST" action="{{ route('technician.team.assign', $job) }}" class="tl-f">
                      @csrf
                      <select name="assigned_tech_user_id" class="xin" required>
                        <option value="">Assign to…</option>
                        @foreach ($teamMembers as $tm)<option value="{{ $tm->id }}">{{ $tm->name }}</option>@endforeach
                      </select>
                      <button type="submit" class="xb pri">Assign</button>
                    </form>
                  @endif
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <section class="dc2" style="grid-column:span 6" id="review">
      <div class="hd"><div><h3>Awaiting review</h3><div class="sub">{{ $toReviewN }} {{ $toReviewN === 1 ? 'job' : 'jobs' }} finished by the crew</div></div></div>
      @if ($toReview->isEmpty())
        <div class="xempty">Nothing to review.</div>
      @else
        <div class="xc-t" style="padding:0;overflow-x:auto">
          <table class="xtbl">
            <thead><tr><th>{{ term_cap('service_request') }}</th><th>{{ term_cap('client') }}</th><th class="r">Finished</th></tr></thead>
            <tbody>
              @foreach ($toReview->take(8) as $job)
              <tr>
                <td><b>{{ $job->sr_number }}</b><br><span style="color:var(--muted);font-size:12px">{{ $job->title }}</span></td>
                <td style="color:var(--muted)">{{ $job->client?->name }}</td>
                <td class="r" style="color:var(--muted)">{{ $job->last_punch_out_at?->diffForHumans() ?? '—' }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <section class="dc2" style="grid-column:span 6" id="workload">
      <div class="hd"><div><h3>Team workload today</h3><div class="sub">Active jobs for each technician</div></div></div>
      @if ($teamMembers->isEmpty())
        <div class="xempty">No one is assigned to you yet.</div>
      @else
        <div class="xc-t" style="padding:0;overflow-x:auto">
          <table class="xtbl">
            <thead><tr><th>Technician</th><th>Jobs</th><th>Load</th><th>{{ term_cap('service_request') }} numbers</th></tr></thead>
            <tbody>
              @foreach ($teamMembers as $member)
                @php $n = $member->active_jobs->count(); $lc = $n >= 5 ? 'cor' : ($n >= 3 ? 'amb' : 'ok'); @endphp
                <tr>
                  <td class="b">{{ $member->name }}</td>
                  <td>{{ $n }}</td>
                  <td><span class="xsd t-{{ $n ? $lc : 'mu' }}"><i></i>{{ $n ? ($lc === 'cor' ? 'Red' : ($lc === 'amb' ? 'Amber' : 'Green')) : 'None' }}</span></td>
                  <td style="color:var(--muted);font-size:12px">{{ $member->active_jobs->pluck('sr_number')->join(', ') ?: 'No jobs' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <section class="dc2" style="grid-column:span 12">
      <div class="hd"><div><h3>What you can do here</h3></div></div>
      <div class="tl-cols">
        <div><b>You can</b>
          <ul>
            <li>See, approve, reject and assign requests for your own team</li>
            <li>Raise new requests and edit details before work starts</li>
            <li>Approve geofence overrides and review field conflicts for your team</li>
            <li>Add notes</li>
          </ul></div>
        <div><b>You cannot</b>
          <ul>
            <li>Cancel or reopen a request — the Operations Manager does that</li>
            <li>Pass the quality check, unless the admin switches it on for you</li>
            <li>See quotes, invoices, expense amounts or contract values</li>
            <li>Manage clients, sites, users or settings</li>
          </ul></div>
      </div>
    </section>
  </div>
</div>

@include('technician.team._tl-style')
@endsection
