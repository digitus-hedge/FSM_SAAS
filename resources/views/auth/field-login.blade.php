@extends('layouts.auth-split')
@section('title', 'Technician sign-in')
@section('eyebrow', 'Technician sign-in')
@section('heading', 'Sign in to ' . $tenant->name)
@section('lede', 'Field sign-in. This phone stays signed in for 30 days.')
@section('content')
<form method="POST" action="{{ route('field.login.attempt') }}" autocomplete="on">
    @csrf
    @if ($errors->any())<div class="au-err" role="alert">{{ $errors->first() }}</div>@endif
    @include('auth._input', ['id' => 'identifier', 'name' => 'identifier', 'label' => 'Phone or email', 'type' => 'text', 'icon' => 'user', 'autocomplete' => 'username', 'value' => old('identifier'), 'autofocus' => true])
    @include('auth._input', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'current-password', 'eye' => true])
    <button type="submit" class="xb pri wide"><span>Sign in</span></button>
    <p class="au-note" style="margin:16px 0 0;text-align:center">Having trouble signing in? Contact your office admin.</p>
</form>
@endsection
