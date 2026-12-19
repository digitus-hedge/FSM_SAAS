@extends('layouts.client-portal', ['active' => 'dashboard'])
@section('title', 'Dashboard')
@section('content')
@php
    $fig     = new \App\Services\Client\PortalFigures($user);
    $open    = $fig->openRequests();
    $done    = $fig->completedRecently();
    $wait    = $fig->quotesWaiting();
    $quote   = $fig->firstQuoteWaiting();
    $next    = $fig->nextVisit();
    $calls   = $fig->contractCalls($tenant);
    $isAdmin = in_array($user->role?->code, ['client_admin', 'client_user'], true);   // may raise a request
@endphp
<div class="tb">
    <div><div class="cap">{{ $user->client?->name ?? $tenant->name }}</div><h1 style="margin-top:5px">{{ now($tenant->timezone ?: config('app.timezone'))->hour < 12 ? 'Good morning' : (now($tenant->timezone ?: config('app.timezone'))->hour < 18 ? 'Good afternoon' : 'Good evening') }}, {{ explode(' ', trim($user->name))[0] }}</h1></div>
    @if ($isAdmin)<div class="acts"><a href="{{ route('portal.requests.raise') }}" class="btn pri">@include('client._icon', ['n' => 'plus', 's' => 16])Raise a {{ strtolower(term('service_request')) }}</a></div>@endif
</div>

<div class="grid g4">
    <a class="card stat" href="{{ route('portal.requests.index', ['tab' => 'open']) }}"><small>Open {{ strtolower(term('service_request', 'plural')) }}</small><b>{{ $open }}</b><small>See them</small></a>
    <a class="card stat" href="{{ route('portal.requests.index', ['tab' => 'closed']) }}"><small>Completed, last 90 days</small><b>{{ $done }}</b><small>&nbsp;</small></a>
    <a class="card stat" href="{{ route('portal.quotes.index') }}"><small>{{ term_title('quote') }} waiting for you</small><b>{{ $wait }}</b><small>{{ $wait ? 'Please answer' : 'Nothing waiting' }}</small></a>
    @if ($calls->isNotEmpty())
        @php $c = $calls->first(); @endphp
        <a class="card stat" href="{{ route('portal.contracts.index') }}"><small>{{ term_title('contract') }} calls used</small><b>{{ $c->calls_used_current_period }} / {{ $c->max_calls }}</b><small>{{ $c->contract_number }}@if ($calls->count() > 1), and {{ $calls->count() - 1 }} more @endif</small></a>
    @else
        <div class="card stat"><small>Next visit</small><b style="font-size:20px">{{ $next ? $next->scheduled_eta_at->format('D j M') : '—' }}</b><small>{{ $next ? $next->title : 'Nothing planned' }}</small></div>
    @endif
</div>

<div class="grid g2">
    <div style="display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;justify-content:space-between;align-items:center"><h2>Recent {{ strtolower(term('service_request', 'plural')) }}</h2><a href="{{ route('portal.requests.index', ['tab' => 'all']) }}" style="color:var(--brand-ink);font-weight:600;font-size:12.5px;text-decoration:underline">View all</a></div>
        @include('client.requests._table', ['rows' => $requests])
    </div>
    <div style="display:flex;flex-direction:column;gap:14px">
        <div class="card" style="padding:16px;display:flex;flex-direction:column;gap:11px">
            <div style="display:flex;justify-content:space-between;align-items:center"><h2>Waiting for your answer</h2>@if ($wait)<span class="pill t-amb">{{ $wait }}</span>@endif</div>
            @if ($quote)
                <div style="padding:12px;border-radius:11px;background:var(--s2)"><b>{{ $quote->quote_number }} · {{ $quote->serviceRequest?->title }}</b><div class="mu" style="margin-top:3px">{{ $quote->currency_code }} {{ \App\Services\Currency\Money::format($quote->total, $quote->currency_code) }}</div></div>
                <a class="btn pri w" href="{{ route('portal.quotes.show', $quote) }}">Review {{ strtolower(term('quote')) }}</a>
            @else
                <div class="mu" style="padding:8px 0">Nothing waiting for your answer.</div>
            @endif
        </div>
        @if ($next)
        <div class="card" style="padding:16px;display:flex;flex-direction:column;gap:11px"><div style="display:flex;justify-content:space-between"><h2>Next visit</h2><span class="sub">{{ $next->scheduled_eta_at->format('D j M') }}</span></div>
            <div style="display:flex;gap:10px;align-items:center"><div class="sk s">@include('client._icon', ['n' => 'wrench', 's' => 16])</div><div><b>{{ $next->title }}</b><div class="mu" style="font-size:12px">{{ $next->site?->name }} · {{ $next->scheduled_eta_at->format('g:i A') }}</div></div></div></div>
        @endif
    </div>
</div>
@endsection
