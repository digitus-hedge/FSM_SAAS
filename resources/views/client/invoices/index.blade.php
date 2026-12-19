@extends('layouts.client-portal', ['active' => 'invoices'])
@section('title', term_title('invoice'))
@section('content')
<div><div class="cap">{{ term_title('invoice') }}</div><h1 style="margin-top:5px">{{ term_title('invoice') }}</h1></div>
@include('client.invoices._list', ['items' => $items])
@if ($items->hasPages())<div class="pager"><span>Showing {{ $items->firstItem() }} to {{ $items->lastItem() }} of {{ $items->total() }}</span>{{ $items->links() }}</div>@endif
@endsection
