@extends('layouts.admin')
@section('title', $schedule->name)

@section('content')
@include('layouts._page_ui')
<style>
  .xkv{padding:6px 16px}
  .xkv .xfr{grid-template-columns:200px minmax(0,1fr);padding:9px 0}
  .xkv .xfr>span:first-child{font:600 12.5px var(--font-body);color:var(--muted)}
  .xkv .xfr>span:last-child{font:500 13px var(--font-body);color:var(--ink)}
  .xacts form{margin:0}
</style>
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>{{ $schedule->name }}</h1>
    <div class="xsub">{{ $schedule->site?->name }} · {{ $schedule->category?->name }} · {{ $schedule->frequency_label }}
      <span class="xsd {{ $schedule->status === 'active' ? 't-ok' : ($schedule->status === 'paused' ? 't-amb' : 't-mu') }}" style="margin-left:6px"><i></i>{{ ucfirst($schedule->status) }}</span></div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.maintenance.index') }}" class="xb">Back</a>
    @if ($canManage && $schedule->status !== 'ended')
      <a href="{{ route('admin.maintenance.edit', $schedule) }}" class="xb">Edit</a>
      @if ($schedule->status === 'active')
        <form method="POST" action="{{ route('admin.maintenance.pause', $schedule) }}">@csrf<button class="xb">Pause</button></form>
      @else
        <form method="POST" action="{{ route('admin.maintenance.resume', $schedule) }}">@csrf<button class="xb">Resume</button></form>
      @endif
      <form method="POST" action="{{ route('admin.maintenance.end', $schedule) }}" onsubmit="return confirm('End this schedule?')">@csrf<button class="xb" style="color:var(--red)">End</button></form>
    @endif
  </div>
</div>

<section class="xc xkv" style="margin-bottom:14px">
  <div class="xsf">
    <div class="xfr"><span>Next due</span><span>{{ $schedule->next_due_date?->format('j M Y') }} (request created {{ $schedule->lead_days }} days before)</span></div>
    <div class="xfr"><span>Default technician</span><span>{{ $schedule->technician?->name ?? '—' }}</span></div>
    <div class="xfr"><span>Checklist</span><span>{{ $schedule->template?->name ?? '—' }}</span></div>
    <div class="xfr"><span>Pinned contract</span><span>{{ $schedule->contract?->contract_number ?? '—' }}</span></div>
    <div class="xfr"><span>Skip if open</span><span>{{ $schedule->skip_if_open ? 'Yes' : 'No' }}</span></div>
    <div class="xfr"><span>Assets</span><span>{{ $schedule->assetRows->map(fn ($r) => $r->asset?->name)->filter()->implode(', ') }}</span></div>
    @if ($schedule->end_date)<div class="xfr"><span>Ends</span><span>{{ $schedule->end_date->format('j M Y') }}</span></div>@endif
  </div>
</section>

@if (count($upcoming))
<section class="xc" style="margin-bottom:14px;padding:14px 16px">
  <div class="xcap">Next due dates</div>
  <div style="font:500 13px var(--font-body);color:var(--ink)">{{ collect($upcoming)->take(6)->map(fn ($d) => $d->format('j M Y'))->implode(', ') }}</div>
</section>
@endif

<section class="xc xc-t" style="margin-bottom:14px">
  <table class="xtbl">
    <thead><tr><th>Due date</th><th>Result</th><th>Request</th><th>Note</th></tr></thead>
    <tbody>
    @forelse ($schedule->runs as $run)
      <tr>
        <td>{{ $run->due_date->format('j M Y') }}</td>
        <td>{{ ucfirst(str_replace('_', ' ', $run->result)) }}</td>
        <td>@if ($run->serviceRequest)<a href="{{ route('service-requests.show', $run->serviceRequest) }}" style="color:var(--acc);font-weight:700;text-decoration:none">{{ $run->serviceRequest->sr_number }}</a>@endif</td>
        <td>{{ $run->note }}</td>
      </tr>
    @empty
      <tr><td colspan="4" class="xempty">Nothing has been created yet.</td></tr>
    @endforelse
    </tbody>
  </table>
</section>
@endsection
