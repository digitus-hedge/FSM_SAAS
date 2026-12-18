@extends('layouts.admin')
@section('title', 'Finance dashboard')

@section('content')
@include('dashboard._style')
<div class="dx">
  <section class="hz"><i class="bl b1"></i><i class="bl b2"></i><div class="hz-in"><div class="hz-l">
      <div class="hz-cap">{{ $tenant->name }} · Finance</div>
      <h1>Finance</h1>
      <p>Money figures in {{ $money['currency'] }}, the company's base currency.</p>
    </div></div></section>

  @include('dashboard._range')

  <section class="dx-kpis" id="dx-money" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
    @foreach ([['Unpaid', $money['unpaid'], 'open invoices'], ['Overdue', $money['overdue'], 'unpaid after the due date'], ['Payments received', $money['received'], 'in the range, reversed ones left out']] as [$mt, $mv, $ms])
      <div class="card dx-kpi">
        <div class="t">{{ $mt }}</div>
        <div class="vr"><span class="v tnum">{{ $money['currency'] }} {{ $mv }}</span></div>
        <div class="s">{{ $ms }}</div>
      </div>
    @endforeach
  </section>
  @if ($money['converted'])
    <div style="color:var(--muted);font-size:12.5px;margin:-4px 2px 4px">Converted at each document's rate.</div>
  @endif
  <div class="dx-foot">{{ $range->from->format('j M Y') }} – {{ $range->to->format('j M Y') }} · {{ $range->days() }} {{ \Illuminate\Support\Str::plural('day', $range->days()) }}. Updated {{ now($range->tz)->format('H:i') }} company time. Figures are kept for 60 seconds.</div>
</div>
@endsection
