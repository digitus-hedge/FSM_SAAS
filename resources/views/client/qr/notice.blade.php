@extends('layouts.client-portal', ['active' => 'requests'])
@section('title', $title)
@section('content')
<div class="card" style="max-width:480px;padding:28px;display:flex;flex-direction:column;gap:14px"><h1 style="font-size:22px">{{ $title }}</h1><p class="mu" style="line-height:1.5">{{ $line }}</p><a class="btn pri" href="{{ route('portal.dashboard') }}">Go to your portal</a></div>
@endsection
