@extends('layouts.admin')
@section('title', 'Front desk')

@section('content')
@include('dashboard._style')
@php
  use App\Services\Dashboard\DashboardFormat as F;
  $list = fn (array $q = []) => route('service-requests.index', $q);
  $first = \Illuminate\Support\Str::of(auth()->user()->name ?? '')->before(' ')->toString() ?: 'there';
@endphp
<div class="dx">
  <section class="hz"><i class="bl b1"></i><i class="bl b2"></i><div class="hz-in"><div class="hz-l">
      <div class="hz-cap">{{ $tenant->name }} · Front desk</div>
      <h1>Hello, {{ $first }}</h1>
      <p>{{ $d['open_total'] > 0 ? number_format($d['open_total']) . ' of your ' . mb_strtolower(term('service_request', 'plural')) . ' ' . ($d['open_total'] === 1 ? 'is' : 'are') . ' still open.' : 'You have no open ' . mb_strtolower(term('service_request', 'plural')) . '.' }}</p>
      <div class="hz-acts"><a class="dx-b p" href="{{ $list(['mine' => 1]) }}">My requests</a></div>
    </div></div></section>

  <section class="dx-grid">
    @include('dashboard._tile', ['label' => "Today's calls", 'value' => number_format($d['todays_calls']), 'hint' => 'raised today by the front desk, all users', 'now' => true])
    @include('dashboard._tile', ['label' => 'New requests today', 'value' => number_format($d['new_today']), 'hint' => 'raised by you today', 'href' => $list(['mine' => 1, 'today' => 1]), 'now' => true])
    @include('dashboard._tile', ['label' => 'My open requests', 'value' => number_format($d['open_total']), 'hint' => 'raised by you, not completed', 'href' => $list(['mine' => 1, 'stage' => 'all']), 'now' => true])
  </section>

  <section class="dx-two">
    <div class="card dx-pad">
      <h3 class="dx-h3">My open requests by status <span class="dx-now">Now</span></h3>
      @if (empty($d['by_status']))
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="dx-rows">
          @foreach ($d['by_status'] as $r)
            <a href="{{ $list(['mine' => 1, 'status' => $r['status']]) }}"><span>{{ $r['label'] }}</span><b class="tnum">{{ number_format($r['count']) }}</b></a>
          @endforeach
        </div>
      @endif
    </div>
    <div class="card dx-pad">
      <h3 class="dx-h3">My oldest open requests <span class="dx-now">Now</span></h3>
      @if (empty($d['oldest']))
        <div class="dx-empty">Nothing to show.</div>
      @else
        <div class="dx-rows">
          @foreach ($d['oldest'] as $r)
            <a href="{{ route('service-requests.show', $r['id']) }}"><span>{{ $r['number'] }} · {{ \Illuminate\Support\Str::limit($r['title'], 36) }}<br><small style="color:var(--muted)">{{ $r['client'] }} · {{ $r['status'] }}</small></span><span style="color:var(--muted)">{{ $r['age'] }}</span></a>
          @endforeach
        </div>
      @endif
    </div>
  </section>
  <div class="dx-foot">{{ $range->from->format('j M Y') }} – {{ $range->to->format('j M Y') }} · {{ $range->days() }} {{ \Illuminate\Support\Str::plural('day', $range->days()) }}. Updated {{ now($range->tz)->format('H:i') }} company time. Figures are kept for 60 seconds.</div>
</div>
@endsection
