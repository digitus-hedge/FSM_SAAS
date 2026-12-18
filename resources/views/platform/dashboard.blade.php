@extends('layouts.platform')

@section('title', 'Dashboard')
@section('search', 'Search workspaces, addresses, contacts')

@section('content')
@php
    use App\Services\Platform\DashboardFigures as DF;
    use App\Support\PlatformCharts as Ch;

    $pu    = auth('platform')->user();
    $first = explode(' ', trim((string) ($pu?->name ?: 'there')))[0];
    $hour  = (int) now()->format('G');
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $ndText = fn () => '<div class="xempty"><b>No data yet</b><small>Not tracked yet.</small></div>';
    $newLabel = ['today' => 'today', '7d' => 'in 7 days', '30d' => 'in 30 days', 'year' => 'this year'][$f->range];
    $rq = $requests;
    $half = intdiv(count($rq['values']), 2);
    $prev = array_sum(array_slice($rq['values'], 0, $half)); $cur = array_sum(array_slice($rq['values'], $half));
@endphp

{{-- hero --}}
<section class="hero">
    <div class="hero-l">
        <div class="live"><i></i>LIVE · {{ strtoupper(now()->format('D, j M')) }} · AIYWAH PLATFORM</div>
        <h2>{{ $greet }}, {{ $first }}</h2>
        <p>
            <b>{{ $tenants['trials'] }} {{ \Illuminate\Support\Str::plural('trial', $tenants['trials']) }}</b> end this week
            and <b>{{ $tenants['suspended'] }} {{ \Illuminate\Support\Str::plural('workspace', $tenants['suspended']) }}</b> {{ $tenants['suspended'] === 1 ? 'is' : 'are' }} suspended.
            <b>{{ $tenants['new'] }}</b> new {{ \Illuminate\Support\Str::plural('workspace', $tenants['new']) }} {{ $newLabel }}.
        </p>
    </div>
    <div class="hero-tabs">
        @foreach (DF::RANGES as $k => $lbl)
            <a href="{{ route('admin.dashboard', ['range' => $k]) }}" class="{{ $f->range === $k ? 'on' : '' }}">{{ $lbl }}</a>
        @endforeach
    </div>
    <div class="hero-stats">
        <div><small>Active workspaces</small><b>{{ $tenants['active'] }}</b>@if($tenants['new'])<em class="up">▲ {{ $tenants['new'] }}</em>@else<em>&nbsp;</em>@endif</div>
        <div><small>MRR</small><b class="nd">No data yet</b><em>&nbsp;</em></div>
        <div><small>Active users</small><b>{{ number_format($users) }}</b><em>&nbsp;</em></div>
        <div><small>Uptime, 30 d</small><b class="nd">No data yet</b><em>&nbsp;</em></div>
    </div>
</section>

{{-- needs attention --}}
<div class="dg4">
    <div class="xc nd-tile"><span class="xic t-amb">@include('layouts._platform_icon', ['n' => 'clock'])</span><div class="tx"><b>{{ $tenants['trials'] }}</b><span>Trials ending soon</span></div><a href="{{ route('admin.workspaces') }}" class="act">Follow up @include('layouts._platform_icon', ['n' => 'chev'])</a></div>
    <div class="xc nd-tile"><span class="xic t-cor">@include('layouts._platform_icon', ['n' => 'card'])</span><div class="tx"><b class="nd">No data yet</b><span>Failed payments</span></div></div>
    <div class="xc nd-tile"><span class="xic t-blu">@include('layouts._platform_icon', ['n' => 'life'])</span><div class="tx"><b class="nd">No data yet</b><span>Open support tickets</span></div></div>
    <div class="xc nd-tile"><span class="xic t-amb">@include('layouts._platform_icon', ['n' => 'alert'])</span><div class="tx"><b>{{ $limits['near'] }}</b><span>Tenants near a plan limit</span></div><a href="#limits" class="act">View @include('layouts._platform_icon', ['n' => 'chev'])</a></div>
</div>

{{-- key figures --}}
<div class="dg4">
    <section class="xc kp"><small>Monthly recurring revenue</small>{!! $ndText() !!}</section>
    <section class="xc kp"><small>Net revenue retention</small>{!! $ndText() !!}</section>
    <section class="xc kp">
        <small>Logo churn · 30 days</small>
        @php $ch = $tenants['total'] ? round($tenants['suspended30'] / $tenants['total'] * 100, 1) : 0; @endphp
        <div class="kv"><b>{{ $ch }}<i>%</i></b></div>
        <div class="ks">{{ $tenants['suspended30'] }} of {{ $tenants['total'] }} {{ \Illuminate\Support\Str::plural('workspace', $tenants['total']) }} suspended</div>
    </section>
    <section class="xc kp"><small>Trial to paid</small>{!! $ndText() !!}</section>
</div>

{{-- charts --}}
<div class="dg12">
    <section class="xc c8"><div class="xch"><div><h3>Recurring revenue</h3><small>Last 12 months</small></div></div>{!! $ndText() !!}</section>
    <section class="xc c4">
        <div class="xch"><div><h3>Tenants by plan</h3><small>{{ $tenants['total'] }} {{ \Illuminate\Support\Str::plural('tenant', $tenants['total']) }}</small></div></div>
        @if (count($plans))
            <div class="donut">{!! Ch::donut($plans) !!}
                <ul class="lg">@foreach ($plans as $p)<li><i style="background:{{ $p['color'] }}"></i><span>{{ $p['name'] }}</span><b>{{ $p['count'] }}</b></li>@endforeach</ul>
            </div>
        @else
            {!! $ndText() !!}
        @endif
    </section>
</div>

<div class="dg12">
    <section class="xc c4"><div class="xch"><div><h3>Signup to paid</h3><small>Last 90 days</small></div></div>{!! $ndText() !!}</section>
    <section class="xc c4">
        <div class="xch"><div><h3>Requests handled per day</h3><small>All tenants, last 30 days</small></div></div>
        {!! Ch::line($rq['values'], $rq['labels'], 380, 190, 3) !!}
        <div class="kvd"><span>Total, last 30 days</span><b>{{ number_format($rq['total']) }} {{ \Illuminate\Support\Str::plural('request', $rq['total']) }}</b></div>
    </section>
    <section class="xc c4" id="limits">
        <div class="xch"><div><h3>Usage against plan limits</h3><small>Tenants closest to the limit, this month</small></div></div>
        @if (count($limits['rows']))
            <div class="hb">@foreach ($limits['rows'] as $r)
                <div class="hbr"><span>{{ $r['name'] }} · {{ $r['what'] }}</span><i class="tr"><i class="fl {{ $r['pct'] >= 80 ? 'am' : 'bl' }}" style="width:{{ min(100, $r['pct']) }}%"></i></i><b>{{ $r['pct'] }}%</b></div>
            @endforeach</div>
            <div class="cpt">{{ $limits['near'] }} {{ \Illuminate\Support\Str::plural('tenant', $limits['near']) }} at 80% or more of a limit.</div>
        @else
            {!! $ndText() !!}
        @endif
    </section>
</div>

<div class="dg12">
    <section class="xc c4"><div class="xch"><div><h3>Top tenants by revenue</h3><small>Monthly, current plan</small></div></div>{!! $ndText() !!}</section>
    <section class="xc c4"><div class="xch"><div><h3>Tenants at risk</h3><small>Low activity in last 14 days</small></div></div>{!! $ndText() !!}</section>
    <section class="xc c4">
        <div class="xch"><div><h3>System health</h3><small>Last 24 hours</small></div></div>
        <div class="hl"><i class="ok"></i><span>Queue delay</span><b>{{ $health['delay'] >= 60 ? floor($health['delay'] / 60) . ' min' : $health['delay'] . ' s' }}</b></div>
        <div class="hl"><i class="{{ $health['waiting'] > 100 ? 'warn' : 'ok' }}"></i><span>Jobs waiting</span><b>{{ $health['waiting'] }}</b></div>
        <div class="hl"><i class="{{ $health['failed'] ? 'warn' : 'ok' }}"></i><span>Failed background jobs</span><b>{{ $health['failed'] }}</b></div>
        <div class="hl"><i class="ok"></i><span>Database size</span><b>{{ number_format($health['db_mb']) }} MB</b></div>
        <div class="cpt">@if ($health['failed'])<b>{{ $health['failed'] }} failed {{ \Illuminate\Support\Str::plural('job', $health['failed']) }}</b> in the last 24 hours.@else No failed jobs in the last 24 hours.@endif</div>
    </section>
</div>

<div class="dg12">
    <section class="xc c6"><div class="xch"><div><h3>Support tickets</h3><small>Open tickets and reply time</small></div></div>{!! $ndText() !!}</section>
    <section class="xc c6">
        <div class="xch"><div><h3>Recent platform events</h3><small>Audit log</small></div><a class="xb sm" href="{{ route('admin.audit') }}">Open log</a></div>
        @forelse ($events as $e)
            <div class="evr"><span class="et">{{ $e['when'] }}</span><div><b>{{ $e['who'] }}</b><small>{{ $e['what'] }}</small></div><span class="eb">{{ $e['actor'] }}</span></div>
        @empty
            <div class="xempty"><b>No events yet</b><small>Platform events appear here.</small></div>
        @endforelse
    </section>
</div>
@endsection
