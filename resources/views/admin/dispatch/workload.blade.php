@extends('layouts.admin')
@section('title', 'Technician workload')

@section('content')
@include('layouts._page_ui')
@php
  $totMin  = $rows->sum('minutes');
  $totCap  = max(1, $rows->sum('capacity'));
  $hrs     = fn ($m) => rtrim(rtrim(number_format($m / 60, 1), '0'), '.');
  $avg     = round($totMin / $totCap * 100);
  $nearFull = $rows->whereIn('band', ['amber', 'red'])->count();
  $green   = $settings->workload_green_below ?? 60;
  $amber   = $settings->workload_amber_up_to ?? 90;
  $bandTone = ['green' => 't-ok', 'amber' => 't-amb', 'red' => 't-cor'];
@endphp
<style>
  .wl-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font:500 12.5px var(--font-body);color:var(--muted)}
  .wl-stats b{color:var(--ink);font-weight:700}
  .wl-stats b.amb{color:var(--amber)}
  .wl-row{grid-template-columns:auto 220px 1fr 52px}
  .wl-av{width:30px;height:30px;border-radius:9px;background:var(--fill);color:var(--acc);display:inline-grid;place-items:center;font:700 10.5px var(--font-body);flex:none}
  .wl-br small{display:block;font:500 11px var(--font-body);color:var(--subtle);margin-top:5px}
  .wl-key{font:500 12px var(--font-body);color:var(--muted);margin-top:12px}
  @media(max-width:700px){.wl-row{grid-template-columns:auto 1fr 52px}.wl-br{grid-column:1 / -1}}
</style>

<div class="xph">
  <div class="xph-t">
    <div class="xcap">Next 7 days · each scheduled job counts {{ $settings->job_minutes }} minutes</div>
    <h1>Technician workload</h1>
    <div class="wl-stats">
      <span><b>{{ $hrs($totMin) }} h</b> of {{ $hrs($totCap) }} h booked</span>
      <span><b>{{ $avg }}%</b> average use</span>
      <span><b class="amb">{{ $nearFull }}</b> near full</span>
    </div>
  </div>
  <div class="xacts">
    @if (auth()->user()->role?->code === 'company_admin')
      <a class="xb" href="{{ route('dispatch.settings') }}">Dispatch settings</a>
    @endif
    <a class="xb pri" href="{{ route('dispatch.calendar') }}">Dispatch calendar</a>
  </div>
</div>

<section class="xc xc-l">
  @if ($rows->isEmpty())
    <div class="xempty">No active technicians or team leads yet.</div>
  @else
    <div class="xwl">
    @foreach ($rows as $r)
      @php
        $parts = preg_split('/\s+/', trim($r['name']));
        $ini = mb_strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
      @endphp
      <div class="xwr wl-row">
        <span class="wl-av">{{ $ini }}</span>
        <div class="nm"><b>{{ $r['name'] }}</b><small>{{ $r['is_lead'] ? 'Team lead' : 'Technician' }} · {{ $r['location'] }}</small></div>
        <div class="wl-br">
          <span class="xbarm"><i class="{{ $bandTone[$r['band']] ?? 't-ok' }}" style="width:{{ min(100, $r['pct']) }}%"></i></span>
          <small>{{ $hrs($r['minutes']) }} of {{ $hrs($r['capacity']) }} h · {{ $r['jobs'] }} {{ $r['jobs'] === 1 ? 'job' : 'jobs' }} · Next: {{ $r['next'] ? $r['next']->format('D d M, H:i') : 'None scheduled' }}</small>
        </div>
        <b class="pc dsp-pill {{ $r['band'] }}">{{ rtrim(rtrim(number_format($r['pct'], 1), '0'), '.') }}%</b>
      </div>
    @endforeach
    </div>
  @endif
</section>
<div class="wl-key">Green below {{ $green }} percent, amber {{ $green }} to {{ $amber }}, red above {{ $amber }}. Capacity is daily capacity times 7.</div>
@endsection
