<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Platform Console') — AIYWAH FSM</title>
@php
    $brandTenant = \App\Models\Tenant::current();
    $brandFont   = \App\Models\BrandFont::where('key', $brandTenant?->font_key ?? 'dm_sans')->first();
    $brandColor  = $brandTenant?->primary_color ?? '#7FE0B9';   // the platform console (no company) is mint
    $googleParam = $brandFont->google_param ?? 'DM+Sans:wght@400;500;700&family=Figtree:wght@600;700';
    $fontBody    = $brandFont->body_family ?? 'DM Sans';
    $fontDisplay = $brandFont->display_family ?? 'Figtree';
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family={{ $googleParam }}&display=swap" rel="stylesheet">

@php
    if (!function_exists('term_title')) {
        function term_title($key, $form = 'plural') {
            $row = \DB::table('tenant_terminology')
                ->where('tenant_id', auth()->user()->tenant_id)
                ->where('term_key', $key)->first();
            return ucwords($row?->{$form} ?? str_replace('_',' ',$key));
        }
    }
@endphp

<style>
:root{
  --bg:#FBFAF6; --ink:#1B1A24; --muted:#5F5D6E; --subtle:#8B89A0;
  --line:#E6E4EE; --soft:#F5F4FA;
  --yellow:{{ $brandColor }}; --yellow-soft:color-mix(in srgb, {{ $brandColor }} 18%, white); --amber:color-mix(in srgb, {{ $brandColor }} 60%, black 25%);
  --green:#00866F; --green-soft:#DDF7F1; --red:#C2381B; --red-soft:#FDECE7;
 @php
    // allow only safe characters for a CSS font-family list
    $cssFont = fn ($f) => preg_replace('/[^A-Za-z0-9 ,\'"\-]/', '', (string) $f);
@endphp
  --font-body:{!! $cssFont($fontBody) !!}, system-ui, sans-serif;
  --font-display:{!! $cssFont($fontDisplay) !!}, system-ui, sans-serif;
}
*{box-sizing:border-box;margin:0;padding:0}
html, body{height:100%}
body{background:var(--bg);color:var(--ink);font-family:var(--font-body),system-ui,sans-serif;font-size:14px;line-height:1.5}
/* the shell, sidebar, top bar and phone dock live in public/css/admin.css */

/* SweetAlert2 */
.swal2-popup{font-family:var(--font-body),system-ui,sans-serif!important;border-radius:16px!important;padding:28px!important}
.swal2-title{font-family:var(--font-display)!important;font-size:20px!important;font-weight:700!important;color:var(--ink)!important}
.swal2-html-container{font-size:13px!important;color:var(--muted)!important;margin-top:6px!important}
.swal2-confirm.swal2-styled{background:var(--yellow)!important;color:var(--ink)!important;font-family:var(--font-body)!important;font-weight:600!important;font-size:13px!important;border-radius:999px!important;padding:10px 20px!important;box-shadow:none!important}
.swal2-confirm.swal2-styled:hover{background:#F0B700!important}
.swal2-cancel.swal2-styled{background:#fff!important;color:var(--ink)!important;border:1px solid var(--line)!important;font-family:var(--font-body)!important;font-weight:600!important;font-size:13px!important;border-radius:999px!important;padding:10px 20px!important}
.swal2-icon.swal2-error{border-color:var(--red)!important;color:var(--red)!important}
.swal2-icon.swal2-success{border-color:var(--green)!important;color:var(--green)!important}
.swal2-icon.swal2-warning{border-color:var(--yellow)!important;color:var(--amber)!important}
.swal2-icon.swal2-error [class^='swal2-x-mark-line']{background-color:var(--red)!important}
.swal2-icon.swal2-success [class^='swal2-success-line']{background-color:var(--green)!important}
.swal2-toast{font-family:var(--font-body)!important;border-radius:12px!important;box-shadow:0 8px 24px rgba(0,0,0,.08)!important;border:1px solid var(--line)!important}
.swal2-toast .swal2-title{font-size:13px!important;color:var(--ink)!important}
.swal-btn-red.swal2-confirm.swal2-styled{background:var(--red)!important;color:#fff!important}
.swal-btn-red.swal2-confirm.swal2-styled:hover{background:#A52E15!important}
.swal-btn-amber.swal2-confirm.swal2-styled{background:var(--yellow)!important;color:var(--ink)!important}
.swal-btn-green.swal2-confirm.swal2-styled{background:var(--green)!important;color:#fff!important}
.swal-btn-green.swal2-confirm.swal2-styled:hover{background:#006756!important}
</style>
@if (\App\Models\Tenant::current())
@include('layouts._theme', ['ctx' => 'admin', 'dock' => true])
@include('layouts._brand_font', ['withLink' => false])
@else
{{-- platform console: the same theme and dock as a company, with mint as its colour and the default font --}}
@php $pu = auth('platform')->user(); @endphp
@include('layouts._theme', ['ctx' => 'admin', 'dock' => true, 'brandOverride' => $pu?->brand_color ?: '#4FC9A0', 'brandEdit' => $pu ? [
    'action' => route('admin.platform.branding.update'), 'color' => $pu->brand_color ?: '#4FC9A0', 'font' => $pu->font_key ?: 'dm_sans',
    'fonts' => \App\Models\BrandFont::where('is_active', true)->orWhere('key', $pu->font_key)->orderBy('name')->get(['key', 'name'])->map(fn ($f) => [$f->key, $f->name])->all(),
] : null])
@include('layouts._brand_font', ['withLink' => true, 'fontKey' => $pu?->font_key ?: 'dm_sans'])
@endif
<link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ @filemtime(public_path('css/admin.css')) }}">
</head>
<body>
@include('layouts._impersonation_banner')

@php
    $isPlatform = \Illuminate\Support\Facades\Auth::guard('platform')->check()
                  && ! \App\Models\Tenant::current();
    $u          = $isPlatform
                  ? \Illuminate\Support\Facades\Auth::guard('platform')->user()
                  : auth()->user();
    $showContracts = ! $isPlatform
                  && $u?->canDo('contract.view')
                  && \App\Models\Tenant::current()?->hasFeature('contracts');   // Contracts and AMCs: Professional and above
    $hasOps     = $u?->canDo('client.manage') || $u?->canDo('form.manage') || $u?->canDo('workflow.manage') || $u?->canDo('pm.view') || $u?->canDo('vendor.manage') || $u?->canDo('report.view') || $u?->canDo('notification.manage') || $u?->canDo('site.manage') || $u?->canDo('category.manage') || $u?->canDo('asset.view') || $showContracts;
    $hasSetup   = $u?->canDo('settings.manage');
    $hasPeople  = $u?->canDo('user.manage') || $u?->canDo('role.manage') || $u?->canDo('audit.view') || $u?->canDo('notification.manage');

    $opsOpen    = request()->routeIs('admin.clients.*')
               || request()->routeIs('admin.sites.*')
               || request()->routeIs('admin.assets.*')
               || request()->routeIs('admin.contracts.*')
               || request()->routeIs('admin.service-categories.*')
               || request()->routeIs('admin.checklists.*')
               || request()->routeIs('admin.maintenance.*')
               || request()->routeIs('admin.vendors.*')
               || request()->routeIs('admin.reports.*')
               || request()->routeIs('admin.summary-settings.*')
               || request()->routeIs('admin.vendor-spend.*')
               || request()->routeIs('admin.approval-rules.*')
               || request()->routeIs('admin.team-lead-categories.*');
    $setupOpen  = request()->routeIs('admin.sla-policies.*')
               || request()->routeIs('admin.tax-rates.*')
               || request()->routeIs('admin.hold-reasons.*')
               || request()->routeIs('admin.expense-categories.*')
               || request()->routeIs('admin.tenant-holidays.*')
               || request()->routeIs('admin.vendors.*')
               || request()->routeIs('admin.reports.*')
               || request()->routeIs('admin.summary-settings.*')
               || request()->routeIs('admin.terminology.*')
               || request()->routeIs('admin.tenant-business-hours.*')
               || request()->routeIs('admin.company-settings.*')
               || request()->routeIs('admin.currencies.*')
               || request()->routeIs('admin.reminder-settings.*');

    // Who sees the Work and Money sections (same role-name checks as before)
    $roleName    = $isPlatform ? null : $u?->role?->name;
    $isAdminRole = $roleName === 'Company Admin';
    $showWork    = ! $isPlatform && ($u?->canDo('sr.view') || $isAdminRole);
    $showMoney   = ! $isPlatform && ($isAdminRole || $roleName === 'Finance');

    // The Team Lead stays in the Field View routes (technician/team/...), only the shell is the office one.
    $isTL       = ! $isPlatform && $u?->role?->code === 'team_lead';
    // The Field Technician: the wide-screen pages (technician/desk...) in the office shell; the phone pages keep the field layout.
    $isTech     = ! $isPlatform && $u?->role?->code === 'field_technician';
    $brandSub   = $isPlatform ? 'Platform console' : ($u?->tenant?->name ?? 'Workspace');
    $brandHome  = $isPlatform ? route('admin.dashboard') : ($isTL ? route('technician.team.desktop') : ($isTech ? route('technician.desk') : route('tenant.dashboard')));
    $notifUrl   = $isTL ? route('notifications.index') : (! $isPlatform ? route('notifications.index') : null);
@endphp

@php
    $coName   = $isPlatform ? 'AIYWAH FSM' : ($u?->tenant?->name ?? 'Workspace');
    $coInit   = strtoupper(collect(preg_split('/\s+/', trim($coName)))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) ?: 'A';
    $coLogo   = (! $isPlatform && $u?->tenant?->logo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($u->tenant->logo_path))
                ? \Illuminate\Support\Facades\Storage::disk('public')->url($u->tenant->logo_path) : null;
    $brandRole = $isPlatform ? 'Platform console' : ($u?->role?->name ?? 'Workspace');
    $myInit   = strtoupper(mb_substr((string) $u?->name, 0, 2));
    $unreadTop = $isPlatform ? 0 : \App\Models\UserNotification::where('user_id', $u->id)->whereNull('read_at')->count();
@endphp

<div class="shell">

@include('layouts._office_nav')

<div class="main">
    <header class="topbar">
        <a href="{{ $brandHome }}" class="tb-brand">
            <span class="lg2 sm">@if ($coLogo)<img src="{{ $coLogo }}" alt="">@else{{ $coInit }}@endif</span>
            <b>{{ $coName }}</b>
        </a>
        <div class="tb-r">
            <span class="chipd">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
                {{ now()->format('D, j M') }}
            </span>
            @if (! $isPlatform)
                <a href="{{ $notifUrl }}" class="rb" aria-label="Notifications">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    @if ($unreadTop > 0)<i class="dot"></i>@endif
                </a>
            @endif
            <button type="button" class="av4" id="pfBtn" title="{{ $u->name }}" aria-label="Your profile" aria-haspopup="dialog" aria-controls="pfBd">{{ $myInit }}</button>
        </div>
    </header>

    <main class="content">
        @yield('content')
    </main>
</div>

{{-- phone: floating dock, the rest of the menu opens from "More" --}}
@if (! $isPlatform)
@php
    $dockItems = $isTech ? [
        ['route' => 'technician.desk', 'on' => request()->routeIs('technician.desk'), 'label' => 'My day', 'show' => true,
         'icon' => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>'],
        ['route' => 'technician.desk.jobs', 'on' => request()->routeIs('technician.desk.jobs'), 'label' => 'My jobs', 'show' => true,
         'icon' => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>'],
        ['route' => 'technician.scan.index', 'on' => request()->routeIs('technician.scan.*'), 'label' => 'Scan', 'show' => (bool) \App\Models\Tenant::current()?->hasFeature('assets_full'),
         'icon' => '<path d="M4 8V5a1 1 0 0 1 1-1h3M16 4h3a1 1 0 0 1 1 1v3M20 16v3a1 1 0 0 1-1 1h-3M8 20H5a1 1 0 0 1-1-1v-3M4 12h16"/>'],
        ['route' => 'notifications.index', 'on' => request()->routeIs('notifications.*'), 'label' => 'Alerts', 'show' => true,
         'icon' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9zM10 20a2 2 0 0 0 4 0"/>'],
    ] : ($isTL ? [
        ['route' => 'technician.team.desktop', 'on' => request()->routeIs('technician.team.desktop'), 'label' => 'Home', 'show' => true,
         'icon' => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>'],
        ['route' => 'technician.team.desktop.requests', 'on' => request()->routeIs('technician.team.desktop.requests*'), 'label' => 'Requests', 'show' => true,
         'icon' => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>'],
        ['route' => 'technician.team.desktop.overrides', 'on' => request()->routeIs('technician.team.desktop.overrides'), 'label' => 'Overrides', 'show' => true,
         'icon' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>'],
        ['route' => 'notifications.index', 'on' => request()->routeIs('notifications.*'), 'label' => 'Alerts', 'show' => true,
         'icon' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9zM10 20a2 2 0 0 0 4 0"/>'],
    ] : [
        ['route' => 'tenant.dashboard',   'on' => request()->routeIs('tenant.dashboard'),         'label' => 'Home',     'show' => true,
         'icon' => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>'],
        ['route' => 'service-requests.index', 'on' => request()->routeIs('service-requests.*'),   'label' => 'Requests', 'show' => (bool) $u?->canDo('sr.view'),
         'icon' => '<path d="M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01"/>'],
        ['route' => 'dispatch.calendar',  'on' => request()->routeIs('dispatch.calendar*'),       'label' => 'Calendar', 'show' => (bool) $u?->canDo('sr.assign'),
         'icon' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>'],
        ['route' => 'admin.invoices.index', 'on' => request()->routeIs('admin.invoices.*'),       'label' => 'Invoices', 'show' => $showMoney && in_array($u->role?->code, ['company_admin', 'finance'], true),
         'icon' => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/>'],
        ['route' => 'notifications.index', 'on' => request()->routeIs('notifications.*'),         'label' => 'Alerts',   'show' => true,
         'icon' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9zM10 20a2 2 0 0 0 4 0"/>'],
    ]);
    $dockItems = array_slice(array_values(array_filter($dockItems, fn ($i) => $i['show'])), 0, 4);
@endphp
<nav class="dockbar" aria-label="Quick menu">
    @foreach ($dockItems as $di)
        <a href="{{ route($di['route']) }}" class="{{ $di['on'] ? 'on' : '' }}" aria-label="{{ $di['label'] }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $di['icon'] !!}</svg>
            @if ($di['on'])<span>{{ $di['label'] }}</span>@endif
            @if (in_array($di['route'], ['notifications.index', 'technician.notifications'], true) && $unreadTop > 0)<em>{{ $unreadTop > 99 ? '99+' : $unreadTop }}</em>@endif
        </a>
    @endforeach
    <button type="button" id="sideOpen" aria-label="More" aria-controls="side" aria-expanded="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>
    </button>
</nav>
@else
<nav class="dockbar" aria-label="Quick menu">
    <button type="button" id="sideOpen" aria-label="Menu" aria-controls="side" aria-expanded="false" style="margin-left:auto">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/></svg>
    </button>
</nav>
@endif

</div>

{{-- profile popup, opened from the avatar in the top bar --}}
@php
    $pfRole  = $isPlatform ? ucfirst($u->platform_role ?? 'Admin') : ($u->role?->name ?? 'User');
    $pfWhere = $isPlatform ? 'Platform console' : ($u->tenant?->name ?? 'Workspace');
    $pfIcon  = fn ($d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
@endphp
<div class="pf-bd" id="pfBd" hidden>
    <div class="pf-card" role="dialog" aria-modal="true" aria-labelledby="pfName" tabindex="-1">
        <button type="button" class="pf-x" id="pfClose" aria-label="Close">{!! $pfIcon('<path d="M18 6 6 18M6 6l12 12"/>') !!}</button>
        <h2 id="pfName">{{ $u->name }}</h2>
        <div class="pf-sub">{{ $pfRole }} · {{ $pfWhere }}</div>
        <span class="pf-pill">{{ $pfRole }}</span>
        @if ($u->email ?? $u->phone)<div class="pf-em">{{ $u->email ?? $u->phone }}</div>@endif
        <nav class="pf-list" aria-label="Your account">
            <a href="{{ route($isPlatform ? 'platform.two-factor.setup' : 'two-factor.setup') }}">{!! $pfIcon('<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>') !!}<span>Two-factor sign-in</span></a>
            <a href="{{ route($isPlatform ? 'platform.profile.devices.index' : 'profile.devices.index') }}">{!! $pfIcon('<rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/>') !!}<span>Devices</span></a>
            @if (! $isPlatform && ! $isTL && ! $isTech)
                <a href="{{ route('notifications.preferences') }}">{!! $pfIcon('<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>') !!}<span>Notifications</span></a>
            @endif
            <form method="POST" action="{{ $isPlatform ? route('platform.logout') : route('logout') }}">
                @csrf
                <button type="submit" class="pf-out">{!! $pfIcon('<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>') !!}<span>Sign out</span></button>
            </form>
        </nav>
    </div>
</div>

<script>
(function () {
  var btn = document.getElementById('pfBtn'), bd = document.getElementById('pfBd');
  if (!btn || !bd) return;
  var card = bd.querySelector('.pf-card');
  function open() { bd.hidden = false; document.body.classList.add('pf-open'); btn.setAttribute('aria-expanded', 'true'); card.focus(); }
  function close() { bd.hidden = true; document.body.classList.remove('pf-open'); btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
  btn.addEventListener('click', open);
  document.getElementById('pfClose').addEventListener('click', close);
  bd.addEventListener('click', function (e) { if (e.target === bd) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !bd.hidden) close(); });
})();
</script>

<script>
(function () {
  // phone: the menu opens as a sheet from "More"
  var side = document.getElementById('side'), bd = document.getElementById('sideBackdrop'), op = document.getElementById('sideOpen');
  function set(v) { if (!side) return; side.classList.toggle('open', v); if (bd) bd.classList.toggle('open', v); if (op) op.setAttribute('aria-expanded', v ? 'true' : 'false'); }
  if (op) op.addEventListener('click', function () { set(!side.classList.contains('open')); });
  if (bd) bd.addEventListener('click', function () { set(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });

  // collapsible menu groups; the choice is remembered in this browser, the group with the current page stays open
  var KEY = 'aw-nav-groups', st = {};
  try { st = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) {}
  document.querySelectorAll('#znav .zg').forEach(function (h) {
    var g = h.dataset.g, body = document.querySelector('#znav [data-gi="' + g.replace(/"/g, '') + '"]');
    function apply(closed) { h.classList.toggle('cl', closed); if (body) body.classList.toggle('cl', closed); h.setAttribute('aria-expanded', closed ? 'false' : 'true'); }
    if (h.dataset.cur !== '1' && Object.prototype.hasOwnProperty.call(st, g)) apply(!!st[g]);
    h.addEventListener('click', function () {
      var closed = !h.classList.contains('cl'); apply(closed); st[g] = closed;
      try { localStorage.setItem(KEY, JSON.stringify(st)); } catch (e) {}
    });
  });

  // dark / light switch on the user card (the company colour and font always stay)
  var mb = document.getElementById('modeBtn'), root = document.documentElement;
  function paintMode() {
    if (!mb) return;
    var dark = root.getAttribute('data-mode') === 'dark';
    mb.querySelector('svg').innerHTML = dark ? mb.dataset.sun : mb.dataset.moon;
  }
  root.removeAttribute('data-theme');   // no preset colour: the Branding colour is the only accent
  if (mb) mb.addEventListener('click', function () {
    var dark = root.getAttribute('data-mode') === 'dark';
    if (dark) root.removeAttribute('data-mode'); else root.setAttribute('data-mode', 'dark');
    try { localStorage.setItem('fsmMode', dark ? 'light' : 'dark'); } catch (e) {}
    paintMode(); window.dispatchEvent(new Event('aw-theme'));
  });
  paintMode();
})();
</script>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
@if (auth()->check() && ! ($isTL ?? false) && ! (\Illuminate\Support\Facades\Auth::guard('platform')->check() && ! \App\Models\Tenant::current()))
<script>
// Browser notifications while the app is open (spec D12). Only after the user allowed them; nothing leaves the browser except the poll to this app.
(function () {
  if (!('Notification' in window) || Notification.permission !== 'granted') return;
  var key = 'aw-last-notif', last = parseInt(sessionStorage.getItem(key) || '-1', 10);
  function poll() {
    fetch(@json(route('notifications.latest')) + '?after=' + Math.max(last, 0), {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
      .then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
        if (!d) return;
        if (last >= 0) d.items.forEach(function (n) { try { var x = new Notification(n.title, {body: n.body || ''}); if (n.url) x.onclick = function () { window.open(n.url); }; } catch (e) {} });
        last = d.last; try { sessionStorage.setItem(key, String(last)); } catch (e) {}
      }).catch(function () {});
  }
  poll(); setInterval(poll, 60000);
})();
</script>
@endif
<script>
document.addEventListener('DOMContentLoaded', function () {

    @if (session('success'))
    Swal.fire({
        toast: true, position: 'top-end', icon: 'success',
        title: @json(session('success')),
        showConfirmButton: false, timer: 3500, timerProgressBar: true
    });
    @endif

    @if ($errors->any() && ! $errors->has('email'))
    Swal.fire({
        icon: 'error',
        title: 'Please check your form',
        html: @json(
            $errors->count() . ' field' . ($errors->count() === 1 ? '' : 's')
            . ' need' . ($errors->count() === 1 ? 's' : '') . ' attention. '
            . 'Scroll down to see what to fix.'
        ),
        confirmButtonText: 'Got it'
    }).then(() => {
        const firstBad = document.querySelector('.input.has-error, .has-error');
        if (firstBad) {
            firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            firstBad.focus({ preventScroll: true });
        }
    });
    @endif

    document.querySelectorAll('form.needs-confirm').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') return;
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: form.dataset.confirmTitle || 'Are you sure?',
                text:  form.dataset.confirmText  || '',
                showCancelButton: true,
                confirmButtonText: form.dataset.confirmOk || 'Yes, continue',
                cancelButtonText: 'Cancel',
                reverseButtons: true, focusCancel: true,
                customClass: { confirmButton: 'swal-btn-' + (form.dataset.confirmOkColor || 'amber') }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmed = '1';
                    form.submit();
                }
            });
        });
    });

});
</script>

</body>
</html>
