@extends('layouts.admin')
@section('title', 'Message log')
@section('content')
@include('layouts._page_ui')
@php $canRetry = \App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'notification.manage'); @endphp
<style>
  .xfl .xin{width:auto;min-width:130px;height:36px;font-size:12.5px}
  .xfl .xin[name=q]{min-width:160px}
  .xtbl td{vertical-align:top}
  .xtbl td form{margin:0}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Message log</h1>
    <div class="xsub">Every email the system tried to send for your company. A failed message can be sent again when it can be built again. {{ $failed }} failed.</div>
  </div>
</div>

@if (session('success'))<div class="xok">{{ session('success') }}</div>@endif
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xbar">
  <form method="GET" class="xfl">
    <select name="status" class="xin"><option value="">All statuses</option>
      @foreach (\App\Models\MessageLog::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="channel" class="xin"><option value="">All channels</option>
      @foreach (\App\Models\MessageLog::CHANNELS as $k => $v)<option value="{{ $k }}" @selected(request('channel') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="event" class="xin"><option value="">All events</option>
      @foreach ($events as $e)<option value="{{ $e }}" @selected(request('event') === $e)>{{ $e }}</option>@endforeach
    </select>
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Recipient" class="xin">
    <input type="date" name="from" value="{{ request('from') }}" class="xin">
    <input type="date" name="to" value="{{ request('to') }}" class="xin">
    <button type="submit" class="xb">Filter</button>
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead><tr><th>When</th><th>Event</th><th>Recipient</th><th>Channel</th><th>Status</th><th>Tries</th><th>Error</th><th class="r"></th></tr></thead>
    <tbody>
      @forelse ($logs as $l)
        <tr>
          <td>{{ $l->created_at->copy()->setTimezone($tz)->format('d M Y H:i') }}</td>
          <td>{{ $l->event_key }}</td>
          <td>{{ $l->recipient_address }}</td>
          <td>{{ \App\Models\MessageLog::CHANNELS[$l->channel] ?? $l->channel }}</td>
          <td><span class="xsd {{ $l->status === 'sent' ? 't-ok' : ($l->status === 'failed' ? 't-cor' : 't-mu') }}"><i></i>{{ \App\Models\MessageLog::STATUSES[$l->status] ?? $l->status }}</span></td>
          <td>{{ $l->attempts }}</td>
          <td style="max-width:280px">{{ $l->failure_reason }}</td>
          <td class="r">
            @if ($l->isFailed() && $canRetry)
              @if ($logger->isRetryable($l))
                <form method="POST" action="{{ route('admin.message-log.retry', $l) }}">@csrf<button class="xb" style="height:30px" type="submit">Retry</button></form>
              @else
                <span style="color:var(--subtle);font-size:12px">Send a new one from its screen</span>
              @endif
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="8" class="xempty">No messages match.</td></tr>
      @endforelse
    </tbody>
  </table>
</section>
<div style="margin-top:14px">{{ $logs->links() }}</div>
@endsection
