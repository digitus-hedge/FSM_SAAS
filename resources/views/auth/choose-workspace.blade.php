@extends('layouts.auth-split')
@section('title', 'Choose your company')
@section('heading', 'Choose your company')
@section('lede', 'This email has access to more than one company. Pick the one you want to open.')
@section('content')
<div class="au-picks">
    @foreach ($users as $u)
        <form method="POST" action="{{ route('login.choose') }}">
            @csrf
            <input type="hidden" name="user_id" value="{{ $u->id }}">
            <button type="submit" class="au-pick">
                @if (! empty($u->tenant->logo_path))
                    <span class="zsq lg img"><img src="{{ \Illuminate\Support\Facades\Storage::url($u->tenant->logo_path) }}" alt=""></span>
                @else
                    <span class="zsq lg">{{ strtoupper(mb_substr($u->tenant->name, 0, 2)) }}</span>
                @endif
                <span>
                    <b>{{ $u->tenant->name }}</b>
                    <small>{{ $u->role?->name ?? 'Member' }}</small>
                </span>
            </button>
        </form>
    @endforeach
</div>
<div class="au-links"><a href="{{ route('central.login') }}">Use a different email</a></div>
@endsection
