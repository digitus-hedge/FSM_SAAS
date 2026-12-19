@extends('layouts.client-portal', ['active' => 'contracts'])
@section('title', term_title('contract'))
@section('content')
<div><div class="cap">{{ term_title('contract') }}</div><h1 style="margin-top:5px">Your {{ strtolower(term('contract', 'plural')) }}</h1></div>
<div class="grid g2c">
    @forelse ($contracts as $c)
        <a class="card" href="{{ route('portal.contracts.show', $c->id) }}" style="padding:20px;display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;justify-content:space-between;gap:8px"><div><div class="mono">{{ $c->contract_number }}</div><h2 style="font-size:16px;margin-top:4px">{{ $c->type_label }}</h2></div>@include('client._status', ['key' => $c->status, 'label' => ucfirst(str_replace('_', ' ', $c->status))])</div>
            <div class="mu">{{ $c->start_date->format('j M Y') }} to {{ $c->end_date->format('j M Y') }}</div>
            @if ($c->max_calls)
                <div><b style="font:800 20px var(--font-display)">{{ $c->calls_used_current_period }} of {{ $c->max_calls }} calls used</b></div>
                <div class="bar"><i style="width:{{ min(100, round($c->calls_used_current_period * 100 / $c->max_calls)) }}%"></i></div>
            @else
                <div class="mu">No call limit</div>
            @endif
        </a>
    @empty
        <div class="card empty" style="grid-column:1/-1">You have no {{ strtolower(term('contract', 'plural')) }} with {{ \App\Models\Tenant::current()->name }} yet.</div>
    @endforelse
</div>
<div class="note">@include('client._icon', ['n' => 'info'])<span>{{ term_cap('contract') }} value and terms stay with {{ \App\Models\Tenant::current()->name }} and are not shown here.</span></div>
@endsection
