@extends('layouts.auth-split')
@section('title', 'Sign in')
@section('heading', 'Sign in to ' . $tenant->name)
@section('lede', 'Use your work email and password.')
@section('content')
<form method="POST" action="{{ route('login.attempt') }}" autocomplete="on">
    @csrf
    @if ($errors->any())
        <div class="au-err" role="alert">{{ $errors->first() }}</div>
    @endif
    @include('auth._input', ['id' => 'identifier', 'name' => 'identifier', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'autocomplete' => 'username', 'value' => old('identifier'), 'autofocus' => true])
    @include('auth._input', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'current-password', 'eye' => true])
    <label class="xchk za-ck"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
    {{-- No forgot-password link: the feature does not exist yet (ACC-01 / ACC-05). Clients use the link below. --}}
    <button type="submit" class="xb pri wide"><span>Sign in</span></button>
</form>
<div class="au-links"><span>Client? <a href="{{ route('client.sign-in') }}">Sign in here</a></span></div>
@endsection
