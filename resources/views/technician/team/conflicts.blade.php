@extends('layouts.admin')
@section('title', 'Field conflicts')

@section('content')
@include('layouts._page_ui')
@include('dashboard._style')
<div class="xph">
  <div class="xph-t"><h1>Field conflicts</h1><div class="xsub">Flagged events that need your review.</div></div>
</div>

<div class="xc xc-t">
  @if ($conflicts->isEmpty())
    <div class="xempty">No open conflicts.</div>
  @else
    <table class="xtbl tl-stack">
      <thead><tr><th>{{ term_cap('service_request') }}</th><th>Technician</th><th>What was sent</th><th>What happened</th><th>When</th><th>Evidence</th><th class="r">Actions</th></tr></thead>
      <tbody>
        @foreach ($conflicts as $c)
          <tr>
            <td data-l="{{ term_cap('service_request') }}"><b>{{ $c->serviceRequest?->sr_number }}</b><br><span style="color:var(--muted);font-size:12px">{{ $c->serviceRequest?->title }}</span></td>
            <td data-l="Technician">{{ $c->user?->name }}</td>
            <td data-l="Sent" style="color:var(--muted)">{{ \Illuminate\Support\Str::of($c->event_type ?? '—')->replace('_', ' ')->title() }}</td>
            <td data-l="What happened"><span class="xsd t-cor"><i></i>{{ $c->conflict_note ?: ($c->conflict_code ?: 'Conflict') }}</span></td>
            <td data-l="When" style="color:var(--muted)">{{ $c->created_at?->diffForHumans() }}</td>
            <td data-l="Evidence" style="color:var(--muted)">Kept on file</td>
            <td class="r">
              <form method="POST" action="{{ route('technician.team.conflicts.reviewed', $c) }}" class="tl-f">
                @csrf
                <button type="submit" class="xb pri">Mark reviewed</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@include('technician.team._tl-style')
@endsection
