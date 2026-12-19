@extends('layouts.client-portal', ['active' => 'contracts'])
@section('title', $contract->contract_number)
@section('content')
@php
        $remaining = $contract->max_calls ? max(0, $contract->max_calls - $contract->calls_used_current_period) : null;
        $minutes = fn ($m) => $m ? ($m >= 60 ? rtrim(rtrim(number_format($m / 60, 1), '0'), '.') . ' hours' : $m . ' minutes') : 'Not set';
    @endphp
<a class="bk" href="{{ route('portal.contracts.index') }}">@include('client._icon', ['n' => 'back', 's' => 15]){{ term_title('contract') }}</a>
<div class="tb"><div><div class="cap">{{ term_cap('contract') }}</div><h1 style="margin-top:5px">{{ $contract->contract_number }}</h1></div>@include('client._status', ['key' => $contract->status, 'label' => ucfirst(str_replace('_', ' ', $contract->status))])</div>
<div class="card" style="padding:20px"><div class="kv" style="grid-template-columns:170px 1fr">
    <span>Type</span><div>{{ $contract->type_label }}</div>
    <span>Starts</span><div>{{ $contract->start_date->format('j M Y') }}</div>
    <span>Ends</span><div>{{ $contract->end_date->format('j M Y') }}</div>
    <span>Covered sites</span><div>{{ $contract->sites->isEmpty() ? 'All your sites' : $contract->sites->pluck('name')->join(', ') }}</div>
    <span>Covered categories</span><div>{{ $contract->categories->isEmpty() ? 'All categories' : $contract->categories->pluck('name')->join(', ') }}</div>
    <span>Response time</span><div>{{ $minutes($contract->response_sla_minutes) }}</div>
    <span>Resolution time</span><div>{{ $minutes($contract->resolution_sla_minutes) }}</div>
    <span>Calls used</span><div>{{ $contract->calls_used_current_period }}@if ($contract->max_calls) of {{ $contract->max_calls }} @endif</div>
    <span>Calls remaining</span><div>{{ $remaining === null ? 'No call limit' : $remaining }}</div>
</div></div>
@endsection
