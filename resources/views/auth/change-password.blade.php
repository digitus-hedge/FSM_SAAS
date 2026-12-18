@extends('layouts.auth-split')
@section('title', 'Change password')
@section('heading', 'Choose a new password to continue')
@section('lede', 'Your admin set a temporary password. Replace it before you can use the app.')
@section('content')
<form method="POST" action="{{ route('password.change.submit') }}" autocomplete="on">
    @csrf
    @include('auth._input', ['id' => 'current', 'name' => 'current', 'label' => 'Current (temporary) password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'current-password', 'showError' => true, 'eye' => true, 'autofocus' => true])
    @include('auth._input', ['id' => 'new', 'name' => 'new', 'label' => 'New password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'new-password', 'showError' => true, 'eye' => true])
    @include('auth._input', ['id' => 'repeat', 'name' => 'repeat', 'label' => 'Repeat new password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'new-password', 'showError' => true, 'eye' => true])
    <p class="au-note">Use at least 10 characters. Avoid passwords you have used before.</p>
    <button type="submit" class="xb pri wide"><span>Change password and continue</span></button>
</form>
@endsection
