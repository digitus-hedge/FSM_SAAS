@extends('layouts.admin')
@section('title', 'Profile')

@section('content')
@include('layouts._page_ui')
@include('dashboard._style')
<div class="xph">
  <div class="xph-t"><h1>Profile</h1><div class="xsub">Your details as your company has them.</div></div>
</div>

<div class="xc" style="padding:20px">
  <div class="tj-pf">
    <div><small>Name</small><b>{{ $user->name }}</b></div>
    @if ($user->role?->name)<div><small>Role</small><b>{{ $user->role->name }}</b></div>@endif
    @if ($user->email)<div><small>Email</small><b>{{ $user->email }}</b></div>@endif
    @if ($user->phone)<div><small>Phone</small><b>{{ $user->phone }}</b></div>@endif
    <div><small>Company</small><b>{{ \App\Models\Tenant::current()?->name }}</b></div>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px">
    <a class="xb" href="{{ route('two-factor.setup') }}">Two-factor sign-in</a>
    <a class="xb" href="{{ route('profile.devices.index') }}">Devices</a>
  </div>
</div>
@include('technician.jobs._tech-style')
@endsection
