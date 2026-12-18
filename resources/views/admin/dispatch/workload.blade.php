@extends('layouts.admin')
@section('title', 'Technician workload')

@section('content')
@php
  $totMin  = $rows->sum('minutes');
  $totCap  = max(1, $rows->sum('capacity'));
  $hrs     = fn ($m) => rtrim(rtrim(number_format($m / 60, 1), '0'), '.');
  $avg     = round($totMin / $totCap * 100);
  $nearFull = $rows->whereIn('band', ['amber', 'red'])->count();
  $green   = $settings->workload_green_below ?? 60;
  $amber   = $settings->workload_amber_up_to ?? 90;
@endphp
<style>
  .wl-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .wl-cap{font-size:10.5px;font-weight:600;letter-spacing:.12em;text-transform:uppercase;color:var(--subtle);margin-bottom:5px}
  .wl-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .wl-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .wl-stats b{color:var(--ink);font-weight:700}
  .wl-stats b.amb{color:var(--amber)}
  .wl-acts{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
  .wl-btn{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 14px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-size:13px;font-weight:600;text-decoration:none}
  .wl-btn.pri{background:var(--btn);border-color:transparent;color:var(--btntx)}
  .wl-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:4px 14px}
  .wl-row{display:grid;grid-template-columns:auto 220px 1fr 52px;gap:14px;align-items:center;padding:10px 2px;border-top:1px solid var(--line)}
  .wl-row:first-child{border-top:0}
  .wl-av{width:30px;height:30px;border-radius:9px;background:var(--fill);color:var(--acc);display:inline-grid;place-items:center;font-size:10.5px;font-weight:700;flex:none}
  .wl-nm b{display:block;font-size:13px;font-weight:600;color:var(--ink)}
  .wl-nm small{font-size:11.5px;font-weight:500;color:var(--muted)}
  .wl-bar{display:block;height:8px;border-radius:4px;background:var(--track);overflow:hidden;width:100%}
  .wl-bar>i{display:block;height:100%;border-radius:4px;background:var(--bar)}
  .wl-bar>i.amber{background:#D99A00}.wl-bar>i.red{background:var(--red)}
  .wl-br small{display:block;font-size:11px;font-weight:500;color:var(--subtle);margin-top:5px}
  .wl-pc{text-align:right;font-size:13px;font-weight:700;color:var(--ink)}
  .wl-empty{padding:28px;text-align:center;color:var(--muted);font-size:13px}
  .wl-key{font-size:12px;color:var(--muted);margin-top:12px}
  @media(max-width:700px){.wl-row{grid-template-columns:auto 1fr 52px}.wl-br{grid-column:1 / -1}}
</style>

<div class="wl-head">
  <div>
    <div class="wl-cap">Next 7 days · each scheduled job counts {{ $settings->job_minutes }} minutes</div>
    <h1>Technician workload</h1>
    <div class="wl-stats">
      <span><b>{{ $hrs($totMin) }} h</b> of {{ $hrs($totCap) }} h booked</span>
      <span><b>{{ $avg }}%</b> average use</span>
      <span><b class="amb">{{ $nearFull }}</b> near full</span>
    </div>
  </div>
  <div class="wl-acts">
    @if (auth()->user()->role?->code === 'company_admin')
      <a class="wl-btn" href="{{ route('dispatch.settings') }}">Dispatch settings</a>
    @endif
    <a class="wl-btn pri" href="{{ route('dispatch.calendar') }}">Dispatch calendar</a>
  </div>
</div>

<section class="wl-card">
  @if ($rows->isEmpty())
    <div class="wl-empty">No active technicians or team leads yet.</div>
  @else
    @foreach ($rows as $r)
      @php
        $parts = preg_split('/\s+/', trim($r['name']));
        $ini = mb_strtoupper(mb_substr($parts[0], 0, 1) . (count($parts) > 1 ? mb_substr(end($parts), 0, 1) : ''));
      @endphp
      <div class="wl-row">
        <span class="wl-av">{{ $ini }}</span>
        <div class="wl-nm"><b>{{ $r['name'] }}</b><small>{{ $r['is_lead'] ? 'Team lead' : 'Technician' }} · {{ $r['location'] }}</small></div>
        <div class="wl-br">
          <span class="wl-bar"><i class="{{ $r['band'] }}" style="width:{{ min(100, $r['pct']) }}%"></i></span>
          <small>{{ $hrs($r['minutes']) }} of {{ $hrs($r['capacity']) }} h · {{ $r['jobs'] }} {{ $r['jobs'] === 1 ? 'job' : 'jobs' }} · Next: {{ $r['next'] ? $r['next']->format('D d M, H:i') : 'None scheduled' }}</small>
        </div>
        <b class="wl-pc dsp-pill {{ $r['band'] }}">{{ rtrim(rtrim(number_format($r['pct'], 1), '0'), '.') }}%</b>
      </div>
    @endforeach
  @endif
</section>
<div class="wl-key">Green below {{ $green }} percent, amber {{ $green }} to {{ $amber }}, red above {{ $amber }}. Capacity is daily capacity times 7.</div>
@endsection
