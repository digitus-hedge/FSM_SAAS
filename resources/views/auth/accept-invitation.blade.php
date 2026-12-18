@extends('layouts.auth-split')
@section('title', 'Set your password')
@section('heading', 'Welcome, ' . $link->user->name)
@section('lede', 'Set a password to finish setting up your account.')
@section('content')
<form method="POST" action="{{ route('invitation.accept.submit', $token) }}" autocomplete="on">
    @csrf
    @include('auth._input', ['id' => 'new', 'name' => 'new', 'label' => 'New password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'new-password', 'showError' => true, 'eye' => true, 'autofocus' => true])
    @include('auth._input', ['id' => 'repeat', 'name' => 'repeat', 'label' => 'Repeat new password', 'type' => 'password', 'icon' => 'lock', 'autocomplete' => 'new-password', 'showError' => true, 'eye' => true])
    <p class="au-note">Use at least 10 characters.</p>
    <button type="submit" class="xb pri wide"><span>Set password and sign in</span></button>
</form>
@endsection
