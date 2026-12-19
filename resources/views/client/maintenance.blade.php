@extends('layouts.client-portal', ['active' => 'maintenance'])
@section('title', 'Maintenance')
@section('content')
@php
    $view  = request('view', 'calendar') === 'list' ? 'list' : 'calendar';
    $tz    = \App\Models\Tenant::current()->timezone ?: config('app.timezone');
    $today = now($tz)->startOfDay();
    $m     = preg_match('/^\d{4}-\d{2}$/', (string) request('m')) ? \Carbon\Carbon::createFromFormat('Y-m-d', request('m') . '-01', $tz)->startOfDay() : $today->copy()->startOfMonth();
    $byDay = collect($visits)->groupBy(fn ($v) => $v['date']->format('Y-m-d'));
    $start = $m->copy()->startOfMonth()->startOfWeek(\Carbon\Carbon::MONDAY);
    $inMonth = collect($visits)->filter(fn ($v) => $v['date']->format('Y-m') === $m->format('Y-m'))->count();
@endphp
<div class="tb"><div><div class="cap">Maintenance</div><h1 style="margin-top:5px">Scheduled maintenance</h1><div class="rs"><span><b>{{ count($visits) }}</b> visits in the next {{ $days }} days</span></div></div>
    <div class="seg"><a href="{{ route('portal.maintenance', ['view' => 'calendar']) }}" class="{{ $view === 'calendar' ? 'on' : '' }}">Calendar</a><a href="{{ route('portal.maintenance', ['view' => 'list']) }}" class="{{ $view === 'list' ? 'on' : '' }}">List</a></div></div>
@if ($view === 'calendar')
    <div style="display:flex;justify-content:space-between;align-items:center"><h2>{{ $m->format('F Y') }}</h2>
        <div class="acts"><a class="btn sm" href="{{ route('portal.maintenance', ['view' => 'calendar', 'm' => $m->copy()->subMonth()->format('Y-m')]) }}" aria-label="Previous month">@include('client._icon', ['n' => 'back', 's' => 15])</a><a class="btn sm" href="{{ route('portal.maintenance', ['view' => 'calendar', 'm' => $m->copy()->addMonth()->format('Y-m')]) }}" aria-label="Next month">@include('client._icon', ['n' => 'chev', 's' => 15])</a></div></div>
    <div class="card cal">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<div class="dh">{{ $d }}</div>@endforeach
        @for ($i = 0; $i < 42; $i++)
            @php $d = $start->copy()->addDays($i); if ($i >= 35 && $d->format('Y-m') !== $m->format('Y-m')) break; $ev = $byDay[$d->format('Y-m-d')] ?? collect(); @endphp
            <div class="{{ $d->isSameDay($today) ? 'today' : ($d->format('Y-m') !== $m->format('Y-m') ? 'out' : '') }}"><b>{{ $d->day }}</b>@foreach ($ev as $v)<span class="ev" title="{{ $v['what'] }}, {{ $v['site'] }}">{{ $v['what'] }}</span>@endforeach</div>
        @endfor
    </div>
    <div class="mu only-m" style="font-size:12px">Dots mark visit days. Switch to List for details.</div>
@else
    <div style="display:flex;flex-direction:column;gap:10px">
        @forelse ($visits as $v)
            <div class="card" style="padding:14px 16px;display:flex;flex-direction:column;gap:4px"><div class="cap" style="color:var(--brand-ink)">{{ $v['date']->format('D j M Y') }}</div><b>{{ $v['what'] }}</b><div class="mu" style="font-size:12px">{{ $v['site'] }} · {{ $v['category'] }}</div></div>
        @empty
            <div class="card empty">No maintenance is planned for your sites in the next {{ $days }} days.</div>
        @endforelse
    </div>
@endif
@endsection
