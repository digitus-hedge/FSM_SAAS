@extends('layouts.platform')

@section('title', 'Workspaces')

@section('content')
@php
    $canSupport = in_array(auth('platform')->user()?->platform_role, ['owner', 'support'], true);
    $tone  = ['active' => 'ok', 'trial' => 'amb', 'suspended' => 'cor'];
    $label = ['active' => 'Active', 'trial' => 'Trial', 'suspended' => 'Suspended'];
@endphp

<div class="xph">
    <div class="xph-r">
        <div class="xph-t">
            <h1>Workspaces</h1>
            <div class="xsub">Every company on the platform. Each one is a tenant using Aiywah FSM.</div>
            <div class="xrs">
                <span><b>{{ $stats['total'] }}</b> workspaces</span>
                <span><b class="t-ok">{{ $stats['active'] }}</b> active</span>
                <span><b class="t-amb">{{ $stats['trial'] }}</b> on trial</span>
                <span><b class="t-cor">{{ $stats['suspended'] }}</b> suspended</span>
            </div>
        </div>
        <div class="xacts">
            <a href="{{ route('admin.tenants.create') }}" class="xb pri">@include('layouts._platform_icon', ['n' => 'plus', 'w' => 2.1])<span>New workspace</span></a>
        </div>
    </div>
</div>

<div class="xbar">
    <div class="xtabs">
        <button type="button" class="on" data-ws-tab="all">All</button>
        <button type="button" data-ws-tab="active">Active</button>
        <button type="button" data-ws-tab="trial">Trial</button>
        <button type="button" data-ws-tab="suspended">Suspended</button>
    </div>
    <label class="xsrch">@include('layouts._platform_icon', ['n' => 'search'])<input type="search" data-ws-search value="{{ request('q') }}" placeholder="Search name, address or email" aria-label="Search" autocomplete="off"></label>
</div>

<section class="xc xc-t">
    @if ($tenants->isEmpty())
        <div class="xempty"><b>No workspaces yet</b><small>Create your first workspace to get started.</small></div>
    @else
    <div class="xtw">
        <table class="xtbl">
            <thead>
                <tr><th>Workspace</th><th>Address</th><th>Plan</th><th>Status</th><th class="r">Users</th><th class="r">MRR</th><th>Created</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($tenants as $tenant)
                    @php
                        $companyUrl = \App\Support\TenantUrl::for($tenant);
                        $addr = preg_replace('#^https?://#', '', rtrim($companyUrl, '/'));
                        $st = $tenant->list_state;
                        $cap = $tenant->plan?->user_limit;
                    @endphp
                    <tr data-ws-row data-status="{{ $st }}" data-text="{{ strtolower($tenant->name . ' ' . $tenant->slug . ' ' . $tenant->contact_email . ' ' . $tenant->plan?->name) }}">
                        <td>
                            <span class="xwho">
                                <span class="xlogo" style="background:{{ preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $tenant->primary_color) ? $tenant->primary_color : '#5470D6' }}">{{ strtoupper(mb_substr($tenant->name, 0, 2)) }}</span>
                                <span><b>{{ $tenant->name }}</b><small>{{ $tenant->contact_email ?: 'no contact email' }}</small></span>
                            </span>
                        </td>
                        <td><a class="xcode sm" href="{{ \App\Support\TenantUrl::for($tenant, '/dashboard') }}" target="_blank" rel="noopener">{{ $addr }}</a></td>
                        <td>@if ($tenant->plan)<span class="xp t-blu">{{ $tenant->plan->name }}</span>@else<span class="mu">None</span>@endif</td>
                        <td><span class="xsd t-{{ $tone[$st] }}"><i></i>{{ $label[$st] }}</span>@if ($st === 'trial')<small class="xsm">ends {{ $tenant->trial_ends_on->format('j M Y') }}</small>@endif</td>
                        <td class="r num">{{ $tenant->list_users }}@if ($cap)<span class="mu"> / {{ $cap }}</span>@endif</td>
                        <td class="r num mu">&mdash;</td>
                        <td class="mu">{{ $tenant->created_at->format('j M Y') }}</td>
                        <td class="r">
                            <button type="button" class="xb sm ico" title="Actions" aria-label="Actions"
                                data-menu data-name="{{ $tenant->name }}" data-address="{{ $addr }}" data-state="{{ $st }}"
                                data-can-support="{{ $canSupport && $tenant->status === 'active' ? 1 : 0 }}"
                                @if ($canSupport && $tenant->status === 'active') data-support="{{ route('admin.tenants.impersonate', $tenant) }}" @endif
                                data-invite="{{ route('admin.tenants.resend-invitation', $tenant) }}"
                                data-suspend="{{ route('admin.tenants.suspend', $tenant) }}"
                                data-reactivate="{{ route('admin.tenants.reactivate', $tenant) }}">@include('layouts._platform_icon', ['n' => 'dots'])</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="xempty" data-ws-empty hidden><b>No workspaces match</b><small>Try another filter or search.</small></div>
    <div class="xfoot"><span>Showing <span data-ws-count>{{ $tenants->count() }}</span> of {{ $tenants->count() }}</span></div>
    @endif
</section>

@push('dialogs')
<div class="xov" id="dlg-menu" hidden>
    <div class="xdlg xmenu" role="dialog" aria-modal="true">
        <div class="xdh"><div><h3 data-menu-title></h3><p data-menu-sub></p></div>
            <button type="button" class="xb gh ico sm" data-close aria-label="Close">@include('layouts._platform_icon', ['n' => 'x'])</button></div>
        <div class="xdb"><div class="xlinks">
            <button type="button" data-menu-support>@include('layouts._platform_icon', ['n' => 'life'])Support sign-in</button>
            <button type="button" data-menu-invite>@include('layouts._platform_icon', ['n' => 'mail'])Resend invite</button>
            <button type="button" data-menu-copy>@include('layouts._platform_icon', ['n' => 'copy'])Copy address</button>
            <form method="POST" action="" data-menu-reactivate>@csrf<button type="submit">@include('layouts._platform_icon', ['n' => 'play'])Reactivate</button></form>
            <button type="button" class="dng" data-menu-suspend>@include('layouts._platform_icon', ['n' => 'pause'])Suspend</button>
        </div></div>
    </div>
</div>
<div class="xov" id="dlg-suspend" hidden>
    <form class="xdlg" method="POST" action="" role="dialog" aria-modal="true">
        @csrf
        <div class="xdh"><div><h3>Suspend workspace</h3><p><b data-fill></b> is signed out until you reactivate it. Their data is kept.</p></div>
            <button type="button" class="xb ico sm" data-close aria-label="Close">@include('layouts._platform_icon', ['n' => 'x'])</button></div>
        <div class="xdb">
            <div class="xf"><label for="sus-reason">Reason (shown to platform staff)</label>
                <textarea class="xin" id="sus-reason" name="reason" required minlength="5" maxlength="255" placeholder="e.g. Plan payment overdue"></textarea>
                <small>5 to 255 characters.</small></div>
        </div>
        <div class="xdf"><button type="button" class="xb" data-close>Cancel</button><button type="submit" class="xb pri">@include('layouts._platform_icon', ['n' => 'pause', 'w' => 2.1])<span>Suspend workspace</span></button></div>
    </form>
</div>

<div class="xov" id="dlg-support" hidden>
    <form class="xdlg" method="POST" action="" role="dialog" aria-modal="true">
        @csrf
        <div class="xdh"><div><h3>Support sign-in</h3><p>Sign in to <b data-fill></b> as support. Every action goes to the audit log.</p></div>
            <button type="button" class="xb ico sm" data-close aria-label="Close">@include('layouts._platform_icon', ['n' => 'x'])</button></div>
        <div class="xdb">
            <div class="xf"><label for="sup-reason">Reason</label>
                <input class="xin" id="sup-reason" type="text" name="reason" required minlength="10" maxlength="255" placeholder="Reason (10 to 255 characters)"></div>
            <div class="xf"><label for="sup-min">Length of the session</label>
                <select class="xin" id="sup-min" name="minutes"><option value="30">30 minutes</option><option value="60">1 hour</option><option value="120">2 hours</option></select></div>
        </div>
        <div class="xdf"><button type="button" class="xb" data-close>Cancel</button><button type="submit" class="xb pri">@include('layouts._platform_icon', ['n' => 'life', 'w' => 2.1])<span>Sign in</span></button></div>
    </form>
</div>

<div class="xov" id="dlg-resend" hidden>
    <form class="xdlg" method="POST" action="" role="dialog" aria-modal="true">
        @csrf
        <div class="xdh"><div><h3>Resend invitation</h3><p>Send a new invitation link to the first admin of <b data-fill></b>.</p></div>
            <button type="button" class="xb ico sm" data-close aria-label="Close">@include('layouts._platform_icon', ['n' => 'x'])</button></div>
        <div class="xdf"><button type="button" class="xb" data-close>Cancel</button><button type="submit" class="xb pri">@include('layouts._platform_icon', ['n' => 'mail', 'w' => 2.1])<span>Resend invite</span></button></div>
    </form>
</div>
@endpush
@endsection
