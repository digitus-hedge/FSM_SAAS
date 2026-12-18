@extends('layouts.auth-split')
@section('title', 'Sign in')
@section('heading', 'Sign in')
@section('lede', "We'll email you a one-time link. No password to remember.")
@section('content')
<form method="POST" action="{{ route('client.sign-in.request') }}" autocomplete="on">
    @csrf
    @if (! empty($next))<input type="hidden" name="next" value="{{ $next }}">@endif
    @if ($errors->any())<div class="au-err" role="alert">{{ $errors->first() }}</div>@endif
    @include('auth._input', ['id' => 'email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'icon' => 'mail', 'autocomplete' => 'username', 'value' => old('email'), 'placeholder' => 'you@company.com', 'autofocus' => true])
    <button type="submit" class="xb pri wide"><span>Send me a sign-in link</span></button>
    <p class="au-note" style="margin:16px 0 0;text-align:center">The link works once and expires in 24 hours.</p>
</form>
@endsection
