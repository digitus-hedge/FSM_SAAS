{{--
    The signed-in client portal shell (docs/specs/Client-Portal.md section 10): left menu on a desktop, bottom bar on a phone.
    Colour and font come from the company's Branding through layouts/_public_brand. A page sets @section('title'), $active (dashboard, requests, quotes, invoices, maintenance, contracts, more)
    and puts its content in @section('content').
--}}
@php
    $pTenant  = \App\Models\Tenant::current();
    $pUser    = auth()->user();
    $pCo      = \App\Services\Notifications\EmailContent::company($pTenant);
    $pFig     = new \App\Services\Client\PortalFigures($pUser);
    $pRole    = $pUser->role?->code;
    $pAdmin   = $pRole === 'client_admin';
    $pOpen    = $pFig->openRequests();
    $pWait    = $pFig->quotesWaiting();
    $pInit    = mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N} ]/u', '', $pTenant->name), 0, 2));
    $pMe      = mb_strtoupper(collect(explode(' ', trim($pUser->name)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join(''));
    $active   = $active ?? '';
    $nav = [['home', 'Dashboard', 'dashboard', 'portal.dashboard', 0]];
    $nav[] = ['list', term_title('service_request'), 'requests', 'portal.requests.index', $pOpen];
    $nav[] = ['quote', term_title('quote'), 'quotes', 'portal.quotes.index', $pWait];
    $nav[] = ['inv', term_title('invoice'), 'invoices', 'portal.invoices.index', 0];
    $more = [];
    if ($pTenant->hasFeature('pm_time')) { $more[] = ['cal', 'Maintenance', 'maintenance', 'portal.maintenance', 0]; }
    if ($pAdmin && $pTenant->hasFeature('contracts')) { $more[] = ['doc', term_title('contract'), 'contracts', 'portal.contracts.index', 0]; }
    $side = array_merge($nav, $more);
    $bottom = array_merge($nav, [['more', 'More', 'more', 'portal.more', 0]]);
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title>@yield('title', 'Portal') · {{ $pTenant->name }}</title>
<link rel="stylesheet" href="{{ asset('css/client-portal.css') }}?v={{ @filemtime(public_path('css/client-portal.css')) }}">
@include('layouts._public_brand', ['brandTenant' => $pTenant])
</head>
<body>
<div class="shell">
<aside class="sd">
    <div class="br"><div class="sk">@if ($pCo['logo'])<img src="{{ $pCo['logo'] }}" alt="">@else{{ $pInit }}@endif</div><div><b>{{ $pTenant->name }}</b><small>Client portal</small></div></div>
    <nav class="nv" aria-label="Main">
        @foreach ($side as [$i, $n, $k, $r, $b])
            <a href="{{ route($r) }}" class="{{ $k === $active ? 'on' : '' }}" @if($k === $active) aria-current="page" @endif>@include('client._icon', ['n' => $i]){{ $n }}@if ($b)<em>{{ $b }}</em>@endif</a>
        @endforeach
    </nav>
    <div class="us" style="margin-top:auto"><div class="av">{{ $pMe }}</div><div style="min-width:0"><b>{{ $pUser->name }}</b><small>{{ $pUser->client?->name ?? $pTenant->name }}</small><small>{{ $pAdmin ? 'Client admin' : ($pRole === 'client_viewer' ? 'Viewer' : 'Client user') }}</small></div>
        <form method="POST" action="{{ route('portal.sign-out') }}">@csrf<button type="submit" aria-label="Sign out" title="Sign out">@include('client._icon', ['n' => 'out', 's' => 16])</button></form></div>
    <div class="pw">Powered by aiywah</div>
</aside>
<main class="mn">
    <div class="mbar"><div class="sk s">@if ($pCo['logo'])<img src="{{ $pCo['logo'] }}" alt="">@else{{ $pInit }}@endif</div><div><b>{{ $pTenant->name }}</b><small>Client portal</small></div></div>
    @if (session('success'))<div class="flash" role="status">{{ session('success') }}</div>@endif
    @if ($errors->any() && empty($hideErrorSummary))<div class="flash bad" role="alert">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
<nav class="bn" aria-label="Main">
    @foreach ($bottom as [$i, $n, $k, $r, $b])
        @php $on = $k === $active || ($k === 'more' && in_array($active, ['maintenance', 'contracts', 'more'], true)); @endphp
        <a href="{{ route($r) }}" class="{{ $on ? 'on' : '' }}">@include('client._icon', ['n' => $i, 's' => 20]){{ $n }}@if ($b)<em>{{ $b }}</em>@endif</a>
    @endforeach
</nav>
</div>
@stack('dialogs')
<script src="{{ asset('js/client-portal.js') }}?v={{ @filemtime(public_path('js/client-portal.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
