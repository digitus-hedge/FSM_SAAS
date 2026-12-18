@extends('layouts.auth-split')
@section('title', 'Platform sign-in')
@section('lock_label', 'Platform console')
@section('heading', 'Sign in')
@section('lede', 'Aiywah staff console.')
@section('content')
<form method="POST" action="{{ route('platform.login.attempt') }}" autocomplete="on">
    @csrf
    @if ($errors->any())
        <div class="au-err" role="alert">{{ $errors->first() }}</div>
    @endif
    @include('auth._input', ['id' => 'identifier', 'name' => 'identifier', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'autocomplete' => 'username', 'value' => old('identifier'), 'autofocus' => true])
    @include('auth._input', ['id' => 'password', 'name' => 'password', 'label' => 'Password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'current-password', 'eye' => true])
    <button type="submit" class="xb pri wide"><span>Continue</span></button>
</form>
@endsection
