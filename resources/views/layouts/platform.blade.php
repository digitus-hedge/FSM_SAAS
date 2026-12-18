<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#FFFFFF">
<title>@yield('title', 'Platform console') · Aiywah FSM</title>
<script>(function(){try{var t=localStorage.getItem('aiywah-theme');if(t!=='light'&&t!=='dark')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t)}catch(e){}})()</script>
@php
    $pfCss = public_path('css/platform.css');
    $pfJs  = public_path('js/platform.js');
    $auJs  = public_path('js/auth.js');
@endphp
<link rel="stylesheet" href="{{ asset('css/platform.css') }}?v={{ is_file($pfCss) ? filemtime($pfCss) : 1 }}">
</head>
<body class="pf">
@php
    $pfUser = auth('platform')->user();
    $pfName = $pfUser?->name ?: $pfUser?->email;
    $pfIni  = strtoupper(mb_substr(preg_replace('/[^A-Za-z0-9 ]/', '', (string) $pfName) ?: 'A', 0, 2));
@endphp
<div class="pf-app">
    <aside class="pf-side">
        <a class="pf-brand" href="{{ route('admin.dashboard') }}" title="Aiywah FSM">
            <i class="zlogo" role="img" aria-label="aiywah" style="width:118px;height:31px"></i>
            <small>Platform console</small>
        </a>
        <a class="nbtn" href="{{ route('admin.tenants.create') }}">@include('layouts._platform_icon', ['n' => 'plus', 'w' => 2.2])New workspace</a>
        <nav class="pf-nav">
            <a class="ni {{ request()->routeIs('admin.dashboard') ? 'on' : '' }}" href="{{ route('admin.dashboard') }}">@include('layouts._platform_icon', ['n' => 'home'])Dashboard</a>
            <a class="ni {{ request()->routeIs('admin.workspaces') ? 'on' : '' }}" href="{{ route('admin.workspaces') }}">@include('layouts._platform_icon', ['n' => 'bld'])Workspaces<em>{{ \App\Models\Tenant::count() }}</em></a>
            <a class="ni {{ request()->routeIs('admin.tenants.create') ? 'on' : '' }}" href="{{ route('admin.tenants.create') }}">@include('layouts._platform_icon', ['n' => 'plus'])New workspace</a>
            <a class="ni {{ request()->routeIs('admin.audit') ? 'on' : '' }}" href="{{ route('admin.audit') }}">@include('layouts._platform_icon', ['n' => 'list'])Audit log</a>
            <div class="ng">Account</div>
            <a class="ni {{ request()->routeIs('platform.two-factor.*') ? 'on' : '' }}" href="{{ route('platform.two-factor.setup') }}">@include('layouts._platform_icon', ['n' => 'lock'])Two-factor sign-in</a>
            <a class="ni {{ request()->routeIs('platform.profile.devices.*') ? 'on' : '' }}" href="{{ route('platform.profile.devices.index') }}">@include('layouts._platform_icon', ['n' => 'phone'])Devices</a>
        </nav>
        <div class="ucard">
            <span class="av3">{{ $pfIni }}</span>
            <div><b title="{{ $pfName }}">{{ $pfName }}</b><small>{{ $pfUser?->platform_role ?? 'admin' }}</small></div>
            <button type="button" class="rb" data-au-theme title="Switch dark or light">@include('layouts._platform_icon', ['n' => 'sun'])</button>
        </div>
        <form class="pf-out" method="POST" action="{{ route('platform.logout') }}">
            @csrf
            <button type="submit" class="xb wide">@include('layouts._platform_icon', ['n' => 'logout'])<span>Sign out</span></button>
        </form>
    </aside>

    <main class="pf-main">
        <div class="pf-top">
            <form class="xsrch" method="GET" action="{{ route('admin.workspaces') }}" role="search">@include('layouts._platform_icon', ['n' => 'search'])<input type="search" name="q" value="{{ request()->routeIs('admin.workspaces') ? '' : request('q') }}" placeholder="Search workspaces, addresses, contacts" autocomplete="off"></form>
            <div class="r"><span class="chipd">@include('layouts._platform_icon', ['n' => 'cal']){{ now()->format('D, j M') }}</span><a class="av4" href="{{ route('platform.two-factor.setup') }}" title="{{ $pfName }}">{{ mb_substr($pfIni, 0, 1) }}</a></div>
        </div>

        @foreach (['success' => 'ok', 'warning' => 'amb', 'error' => 'cor'] as $k => $tone)
            @if (session($k))
                <div class="xbn {{ $tone }}" role="status">@include('layouts._platform_icon', ['n' => $tone === 'ok' ? 'check' : 'alert'])<div>{{ session($k) }}</div></div>
            @endif
        @endforeach
        @if (session('invitation_link'))
            @php $inv = session('invitation_link'); @endphp
            @php if (is_string($inv)) { $inv = ['url' => $inv]; } @endphp
            @if (is_array($inv))
                <div class="xbn">@include('layouts._platform_icon', ['n' => 'mail'])<div>
                    <b>Invitation link{{ isset($inv['user']) ? ' for ' . $inv['user'] : '' }}</b>{{ isset($inv['email']) ? ' (' . $inv['email'] . ')' : '' }}. Copy it if the email does not arrive.
                    <input class="xin" id="pf-inv" readonly value="{{ $inv['url'] ?? '' }}" onclick="this.select()">
                </div></div>
            @endif
        @endif

        @yield('content')
    </main>
</div>
<script src="{{ asset('js/auth.js') }}?v={{ is_file($auJs) ? filemtime($auJs) : 1 }}"></script>
<script src="{{ asset('js/platform.js') }}?v={{ is_file($pfJs) ? filemtime($pfJs) : 1 }}"></script>
@stack('dialogs')
</body>
</html>
