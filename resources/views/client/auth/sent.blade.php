@extends('layouts.auth-split')
@section('title', 'Check your email')
@section('heading', 'Check your email')
@section('lede')If this email is linked to a client contact at <b>{{ $tenant->name }}</b>, we've sent a sign-in link to <b>{{ $email ?: 'the address you entered' }}</b>.@endsection
@section('content')
<p class="au-note">The link arrives in a minute. Tap the button in that email to sign in. It works once and expires in 24 hours.</p>
<div class="au-links"><a href="{{ route('client.sign-in') }}">Use a different email</a></div>
@endsection
