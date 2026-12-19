@extends('layouts.client-portal', ['active' => 'more'])
@section('title', 'More')
@section('content')
@php $t = \App\Models\Tenant::current(); $u = auth()->user(); @endphp
<h1>More</h1>
<div class="card" style="padding:14px;display:flex;gap:12px;align-items:center"><div class="av" style="width:42px;height:42px">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</div><div><b>{{ $u->name }}</b><div class="mu" style="font-size:12px">{{ $u->client?->name }}</div></div></div>
<div class="card" style="padding:14px;display:flex;gap:12px;align-items:flex-start">@include('client._icon', ['n' => 'qr', 's' => 19])<div><b>Scan an asset label</b><div class="mu" style="font-size:12px;margin-top:2px">Scan the QR label on the asset with your phone camera and sign in to report a problem.</div></div></div>
@if ($t->hasFeature('pm_time'))<a class="card" href="{{ route('portal.maintenance') }}" style="padding:14px;display:flex;gap:12px;align-items:center">@include('client._icon', ['n' => 'cal', 's' => 19])<b>Maintenance</b><span style="margin-left:auto" class="sub">@include('client._icon', ['n' => 'chev', 's' => 16])</span></a>@endif
@if ($u->role?->code === 'client_admin' && $t->hasFeature('contracts'))<a class="card" href="{{ route('portal.contracts.index') }}" style="padding:14px;display:flex;gap:12px;align-items:center">@include('client._icon', ['n' => 'doc', 's' => 19])<b>{{ term_title('contract') }}</b><span style="margin-left:auto" class="sub">@include('client._icon', ['n' => 'chev', 's' => 16])</span></a>@endif
@if ($t->contact_email || $t->contact_phone)<div class="card" style="padding:14px;line-height:1.6"><b>Contact {{ $t->name }}</b><div class="mu">@if ($t->contact_email)<a href="mailto:{{ $t->contact_email }}" style="text-decoration:underline">{{ $t->contact_email }}</a><br>@endif {{ $t->contact_phone }}</div></div>@endif
<form method="POST" action="{{ route('portal.sign-out') }}">@csrf<button class="card" type="submit" style="padding:14px;display:flex;gap:12px;align-items:center;color:var(--cor);width:100%;text-align:left">@include('client._icon', ['n' => 'out', 's' => 19])<b>Sign out</b></button></form>
<div class="pw">Powered by aiywah</div>
@endsection
