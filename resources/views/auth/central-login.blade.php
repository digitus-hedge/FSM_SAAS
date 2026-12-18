@extends('layouts.auth-split')
@section('title', 'Sign in')
@section('heading', 'Sign in')
@section('lede', "Use your work email. We'll find your company.")
@section('content')
<form method="POST" action="{{ route('central.login.attempt') }}" autocomplete="on">
    @csrf
    @if ($errors->any())
        <div class="au-err" role="alert">{{ $errors->first() }}</div>
    @endif
    @include('auth._input', ['id' => 'identifier', 'name' => 'identifier', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'autocomplete' => 'username', 'value' => old('identifier'), 'autofocus' => true])
    @include('auth._input', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'current-password', 'eye' => true])
    <label class="xchk za-ck"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
    <button type="submit" class="xb pri wide"><span>Sign in</span></button>
</form>
@endsection
