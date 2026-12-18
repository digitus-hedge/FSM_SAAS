@extends('layouts.auth-split')
@section('title', 'Two-factor code')
@section('eyebrow', 'Two-factor check')
@section('heading')Enter your <span style="white-space:nowrap">6-digit</span> code
@endsection
@section('lede', 'From your authenticator app.')
@section('content')
<form method="POST" action="{{ route($verifyRoute ?? 'two-factor.verify') }}" autocomplete="off">
    @csrf
    @include('auth._code')
    @error('code') <div class="au-err" role="alert">{{ $message }}</div> @enderror
    @error('identifier') <div class="au-err" role="alert">{{ $message }}</div> @enderror
    <button type="submit" class="xb pri wide"><span>Continue</span></button>
</form>
@endsection
