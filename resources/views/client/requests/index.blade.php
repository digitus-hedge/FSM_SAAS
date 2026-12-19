@extends('layouts.client-portal', ['active' => 'requests'])
@section('title', term_title('service_request'))
@section('content')
@php $isAdmin = in_array(auth()->user()->role?->code, ['client_admin', 'client_user'], true);   // may raise a request @endphp
<div class="tb">
    <div><div class="cap">{{ term_title('service_request') }}</div><h1 style="margin-top:5px">Your {{ strtolower(term('service_request', 'plural')) }}</h1></div>
    @if ($isAdmin)<div class="acts"><a href="{{ route('portal.requests.raise') }}" class="btn pri">@include('client._icon', ['n' => 'plus', 's' => 16])Raise a {{ strtolower(term('service_request')) }}</a></div>@endif
</div>
<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
    <div class="seg">
        @foreach (['open' => 'Open', 'closed' => 'Closed', 'all' => 'All'] as $k => $l)
            <a href="{{ route('portal.requests.index', ['tab' => $k] + ($q !== '' ? ['q' => $q] : [])) }}" class="{{ $tab === $k ? 'on' : '' }}" @if($tab === $k) aria-current="true" @endif>{{ $l }}</a>
        @endforeach
    </div>
    <form method="GET" style="flex:1;min-width:200px;max-width:320px;position:relative" role="search">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input class="in" name="q" value="{{ $q }}" placeholder="Search by number or title" aria-label="Search" maxlength="80">
    </form>
</div>
@include('client.requests._table', ['rows' => $items])
@if ($items->hasPages())<div class="pager"><span>Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }}</span>{{ $items->links() }}</div>@endif
@endsection
