{{--
    resources/views/layouts/auth-split.blade.php
    The one layout of every sign-in page (platform, root, company, client, field, two-factor, invitation, password).
    Sections: title, heading (required); eyebrow, lede, lock_label (optional); content (the form or the message).
    Style: public/css/auth.css. Script: public/js/auth.js (theme toggle, show/hide password, code boxes).
    Company address: the company's logo, name and colour, "Powered by aiywah". Platform and root address: the Aiywah brand.
--}}
@php
    $auTenant  = $tenant ?? \App\Models\Tenant::current();
    $auCompany = $auTenant !== null;
    $auBrand   = $auCompany ? \App\Services\Notifications\EmailContent::brand($auTenant) : null;
    // Words of the sample panel: the company's own labels, else the product's.
    $pl = $auCompany
        ? ['request' => strtolower(term('service_request')), 'technician' => strtolower(term('technician')),
           'technicians' => strtolower(term('technician', 'plural')), 'client' => strtolower(term('client'))]
        : ['request' => 'service request', 'technician' => 'technician', 'technicians' => 'technicians', 'client' => 'client'];
    // The company's Branding font, loaded as the rest of the app does (BrandFont row, Google link, --font variables).
    // No Branding font saved (or the platform and root address): Poppins and DM Sans from public/fonts.
    $auFont = $auCompany && ! empty($auTenant->font_key) ? \App\Models\BrandFont::where('key', $auTenant->font_key)->first() : null;
    $auSafe = fn ($f) => preg_replace('/[^A-Za-z0-9 ,\'"\-]/', '', (string) $f);   // only safe characters in a CSS font list
@endphp
<!doctype html>
<html lang="en" @if ($auCompany) class="au-co" style="--brand:{{ $auBrand['accent'] }};--brand-ink:{{ $auBrand['ink'] }};--brand-soft:{{ $auBrand['soft'] }}" @endif>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#FFFFFF">
<title>@yield('title') · {{ $auCompany ? $auTenant->name : 'Aiywah FSM' }}</title>
<script>(function(){try{var t=localStorage.getItem('aiywah-theme');if(t!=='light'&&t!=='dark')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t)}catch(e){}})()</script>
<link rel="preload" href="{{ asset('fonts/dm-sans-400.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="{{ asset('fonts/poppins-800.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
@if ($auFont)
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family={{ $auFont->google_param }}&display=swap" rel="stylesheet">
<style id="aiywah-font">html{--au-body:{!! $auSafe($auFont->body_family) !!},"DM Sans",system-ui,sans-serif;--au-display:{!! $auSafe($auFont->display_family) !!},Poppins,system-ui,sans-serif}</style>
@endif
<script src="{{ asset('js/auth.js') }}?v={{ filemtime(public_path('js/auth.js')) }}" defer></script>
</head>
<body>
@php
    $sun  = '<svg class="au-sun" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>';
    $moon = '<svg class="au-moon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/></svg>';
@endphp
<main class="za lo-b">
    <section class="za-f">
        {{-- Phone and tablet header --}}
        <div class="zam-h">
            <i class="za-b b1"></i><i class="za-b b2"></i><i class="za-b b3"></i>
            <svg class="za-rg" viewBox="0 0 250 250" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true"><circle cx="125" cy="125" r="118"/><circle cx="125" cy="125" r="88"/><circle cx="125" cy="125" r="58"/><circle cx="125" cy="125" r="28"/></svg>
            <i class="zam-tech zt-lean" aria-hidden="true"></i>
            <button type="button" class="au-tg" data-au-theme aria-label="Switch to dark mode">{!! $sun !!}{!! $moon !!}</button>
            <div class="zam-in">
                @include('layouts._auth_lock')
                @hasSection('eyebrow')<div class="za-eb">@yield('eyebrow')</div>@endif
                <h1>@yield('heading')</h1>
                @include('layouts._auth_ticker')
            </div>
        </div>

        <div class="zam-s">
            <header class="za-hd"><button type="button" class="au-tg" data-au-theme aria-label="Switch to dark mode">{!! $sun !!}{!! $moon !!}</button></header>
            <div class="za-body">
                <div class="au-dk">
                    @include('layouts._auth_lock')
                    @hasSection('eyebrow')<div class="za-eb">@yield('eyebrow')</div>@endif
                    <h1>@yield('heading')</h1>
                </div>
                @hasSection('lede')<p class="za-p">@yield('lede')</p>@endif
                @yield('content')
            </div>
            <footer class="za-ft">
                @if ($auCompany)
                    <div class="za-pw">Powered by<i class="zlogo" role="img" aria-label="aiywah"></i></div>
                @else
                    <span>&copy; {{ date('Y') }} Aiywah</span>
                @endif
            </footer>
        </div>
    </section>
    @include('layouts._auth_panel')
</main>
</body>
</html>
