@extends('layouts.auth-split')
@section('title', 'Sign-in error')
@section('heading')@if ($errorKey === 'expired')This link has expired @elseif ($errorKey === 'used')This link was already used @elseif ($errorKey === 'starter')Client sign-in isn't available @else This link isn't valid @endif @endsection
@section('lede')@if ($errorKey === 'expired')Sign-in links are valid for 24 hours.{{ isset($sentAt) ? ' This one was sent on ' . $sentAt->format('d M') . '.' : '' }}
@elseif ($errorKey === 'used')For your security, each sign-in link works only once.{{ isset($usedAt) ? ' Last sign-in: ' . $usedAt->format('d M, H:i') . '.' : '' }}
@elseif ($errorKey === 'starter')This company's plan doesn't include client sign-in. Ask your contact at <b>{{ $tenant->name }}</b> — they'll send you links to answer quotes and view invoices by email.
@else The link you clicked may be incomplete or no longer active.@endif @endsection
@section('content')
@if ($errorKey === 'starter')
    @if ($tenant->contact_email)
        <a href="mailto:{{ $tenant->contact_email }}" class="xb pri wide"><span>Email your contact</span></a>
    @endif
@else
    <a href="{{ route('client.sign-in') }}" class="xb pri wide"><span>Request a new link</span></a>
@endif
@endsection
