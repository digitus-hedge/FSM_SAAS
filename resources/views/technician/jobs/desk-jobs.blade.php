@extends('layouts.admin')
@section('title', 'My jobs')

@section('content')
@include('layouts._page_ui')
@include('dashboard._style')
@php
    $tabs = ['active' => 'Active', 'review' => 'Review', 'done' => 'Done'];
    $prio = ['emergency' => 'cor', 'critical' => 'cor', 'high' => 'amb', 'medium' => 'mu', 'low' => 'mu'];
    $stat = ['assigned' => 'mu', 'in_progress' => 'ok', 'rework' => 'amb', 'pending_review' => 'amb', 'completed' => 'ok', 'cancelled' => 'mu'];
@endphp
<div class="xph">
  <div class="xph-t"><h1>My jobs</h1><div class="xsub">{{ $counts['active'] }} active · {{ $counts['review'] }} in review · {{ $counts['done'] }} done</div></div>
  @if (\App\Models\Tenant::current()?->hasFeature('assets_full'))
    <div class="xacts"><a href="{{ route('technician.scan.index') }}" class="xb pri">Scan asset</a></div>
  @endif
</div>

<div class="tj-ct" role="tablist">
  @foreach ($tabs as $k => $label)
    <a href="{{ route('technician.desk.jobs', ['tab' => $k, 'q' => $search]) }}" class="{{ $tab === $k ? 'on' : '' }}" role="tab" aria-selected="{{ $tab === $k ? 'true' : 'false' }}">{{ $label }} <b>{{ $counts[$k] }}</b></a>
  @endforeach
</div>

<form method="GET" class="tj-sr">
  <input type="hidden" name="tab" value="{{ $tab }}">
  <input type="search" name="q" value="{{ $search }}" placeholder="Search job number, title..." class="xin">
  <button type="submit" class="xb">Search</button>
</form>

<div class="xc xc-t">
  @if ($jobs->isEmpty())
    <div class="xempty">@if ($search)No jobs match "{{ $search }}" in this tab.@else No {{ $tab }} jobs right now.@endif</div>
  @else
    <table class="xtbl tj-stack">
      <thead><tr><th>Job</th><th>{{ term_cap('client') }} · site</th><th>When</th><th>Priority</th><th>Status</th></tr></thead>
      <tbody>
        @foreach ($jobs as $job)
          <tr>
            <td data-l="Job"><a href="{{ route('technician.jobs.show', $job) }}"><b>{{ $job->sr_number }}</b></a><br><span style="color:var(--muted);font-size:12px">{{ $job->title }}</span></td>
            <td data-l="{{ term_cap('client') }}" style="color:var(--muted)">{{ $job->client?->name }}@if ($job->site?->name), {{ $job->site->name }}@endif</td>
            <td data-l="When" style="color:var(--muted)">{{ $job->scheduled_eta_at?->format('D j M, g:i a') ?? '—' }}</td>
            <td data-l="Priority"><span class="xsd t-{{ $prio[$job->priority] ?? 'mu' }}"><i></i>{{ $job->priorityLabel() }}</span></td>
            <td data-l="Status">
              <span class="xsd t-{{ $job->is_on_hold ? 'amb' : ($stat[$job->status] ?? 'mu') }}"><i></i>{{ $job->is_on_hold ? 'On hold' : $job->statusLabel() }}</span>
              @if (in_array($job->status, ['assigned', 'rework']) && ! $job->tech_accepted_at)<span class="xsd t-amb"><i></i>Not accepted</span>@endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>

@if ($jobs->hasPages())
  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:14px">
    @if ($jobs->onFirstPage())<span class="xb" style="opacity:.4;pointer-events:none">Prev</span>@else<a href="{{ $jobs->previousPageUrl() }}" class="xb">Prev</a>@endif
    <span style="color:var(--muted);font-size:13px">Page {{ $jobs->currentPage() }} of {{ $jobs->lastPage() }}</span>
    @if ($jobs->hasMorePages())<a href="{{ $jobs->nextPageUrl() }}" class="xb">Next</a>@else<span class="xb" style="opacity:.4;pointer-events:none">Next</span>@endif
  </div>
@endif
@include('technician.jobs._tech-style')
@endsection
