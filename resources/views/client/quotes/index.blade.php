@extends('layouts.client-portal', ['active' => 'quotes'])
@section('title', term_title('quote'))
@section('content')
<div><div class="cap">{{ term_title('quote') }}</div><h1 style="margin-top:5px">{{ term_title('quote') }}</h1></div>
@include('client.quotes._list', ['items' => $items])
@if ($items->hasPages())<div class="pager"><span>Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }}</span>{{ $items->links() }}</div>@endif
@endsection
