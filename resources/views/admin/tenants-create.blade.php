@extends('layouts.platform')
@section('title', 'New workspace')
@section('content')
@php
    $err = fn ($f) => $errors->first($f);
    $tpl = preg_replace('#^https?://#', '', rtrim(\App\Support\TenantUrl::for((new \App\Models\Tenant)->forceFill(['slug' => 'zzaddresszz'])), '/'));
    $zones = array_values(array_unique(array_filter(['Asia/Kolkata', 'Asia/Dubai', 'Asia/Riyadh', 'Asia/Muscat', 'Asia/Qatar', 'Europe/London', 'Asia/Singapore', old('timezone')])));
    $colors = ['#5E8A3C', '#5470D6', '#0E7490', '#B45309', '#BE185D', '#6D28D9', '#0F766E', '#B91C1C', '#4D7C0F'];
    $color = old('primary_color', $colors[0]);
    $start = old('start_as', 'active');
@endphp

<div class="xph">
    <a class="xbk" href="{{ route('admin.workspaces') }}">@include('layouts._platform_icon', ['n' => 'chev', 'w' => 2])<span>Workspaces</span></a>
    <div class="xph-r">
        <div class="xph-t">
            <h1>New workspace</h1>
            <div class="xsub">A company and its first admin. The admin gets an invitation link.</div>
        </div>
    </div>
</div>

<div class="xwsn">
    <form method="POST" action="{{ route('admin.tenants.store') }}" class="xc xc-f" data-ws-form data-tpl="{{ $tpl }}">
        @csrf
        @if ($errors->any())
            <div class="xbn cor" style="margin-bottom:14px">@include('layouts._platform_icon', ['n' => 'alert'])<div><b>Fix the following:</b>
                <ul style="margin:4px 0 0 18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>
        @endif

        <h4 class="xh4">Company</h4>
        <div class="xg2">
            <div class="xf @if($err('name')) bad @endif"><label for="f-name">Company name</label>
                <input class="xin" id="f-name" type="text" name="name" value="{{ old('name') }}" placeholder="e.g. Skyline Technologies" required autocomplete="off">
                @if($err('name'))<small class="er">{{ $err('name') }}</small>@endif</div>
            <div class="xf @if($err('slug')) bad @endif"><label for="f-slug">Address</label>
                <input class="xin" id="f-slug" type="text" name="slug" value="{{ old('slug') }}" placeholder="skyline" required pattern="[a-z][a-z0-9-]*" autocomplete="off">
                @if($err('slug'))<small class="er">{{ $err('slug') }}</small>@else<small>Lowercase letters, numbers and hyphens. Becomes {{ $tpl }}.</small>@endif</div>
        </div>
        <div class="xg3">
            <div class="xf @if($err('plan_id')) bad @endif"><label for="f-plan">Plan</label>
                <select class="xin" id="f-plan" name="plan_id" required>
                    @foreach ($plans as $p)<option value="{{ $p->id }}" @selected(old('plan_id') == $p->id)>{{ $p->name }}</option>@endforeach
                </select>
                @if($err('plan_id'))<small class="er">{{ $err('plan_id') }}</small>@endif</div>
            <div class="xf @if($err('country')) bad @endif"><label for="f-country">Country (ISO 2)</label>
                <input class="xin" id="f-country" type="text" name="country" value="{{ old('country', 'IN') }}" maxlength="2" autocomplete="off">
                @if($err('country'))<small class="er">{{ $err('country') }}</small>@endif</div>
            <div class="xf @if($err('base_currency')) bad @endif"><label for="f-cur">Currency (ISO 3)</label>
                <input class="xin" id="f-cur" type="text" name="base_currency" value="{{ old('base_currency', 'INR') }}" maxlength="3" autocomplete="off">
                @if($err('base_currency'))<small class="er">{{ $err('base_currency') }}</small>@endif</div>
        </div>
        <div class="xg3">
            <div class="xf"><label for="f-tz">Time zone</label>
                <select class="xin" id="f-tz" name="timezone">
                    @foreach ($zones as $z)<option @selected(old('timezone', 'Asia/Kolkata') === $z)>{{ $z }}</option>@endforeach
                </select></div>
            <div class="xf"><label for="f-start">Start as</label>
                <select class="xin" id="f-start" name="start_as">
                    <option value="active" @selected($start === 'active')>Active</option>
                    <option value="trial" @selected($start === 'trial')>Trial</option>
                </select></div>
            <div class="xf @if($err('trial_ends_on')) bad @endif"><label for="f-trial">Trial ends on</label>
                <input class="xin" id="f-trial" type="date" name="trial_ends_on" value="{{ old('trial_ends_on', now()->addDays(14)->format('Y-m-d')) }}" @disabled($start !== 'trial')>
                @if($err('trial_ends_on'))<small class="er">{{ $err('trial_ends_on') }}</small>@else<small>Only for trials.</small>@endif</div>
        </div>
        <div class="xg2">
            <div class="xf @if($err('contact_email')) bad @endif"><label for="f-contact">Contact email</label>
                <input class="xin" id="f-contact" type="email" name="contact_email" value="{{ old('contact_email') }}" placeholder="accounts@company.com" autocomplete="off">
                @if($err('contact_email'))<small class="er">{{ $err('contact_email') }}</small>@endif</div>
            <div class="xf @if($err('primary_color')) bad @endif"><label>Logo colour</label>
                <input type="hidden" name="primary_color" value="{{ $color }}">
                <div class="xswts">@foreach ($colors as $c)<button type="button" class="xswt {{ strcasecmp($color, $c) === 0 ? 'on' : '' }}" data-swatch="{{ $c }}" style="background:{{ $c }}" aria-label="Colour {{ $c }}"></button>@endforeach</div>
                @if($err('primary_color'))<small class="er">{{ $err('primary_color') }}</small>@else<small>Companies can change this later in Branding.</small>@endif</div>
        </div>

        <div class="xsep"></div>
        <h4 class="xh4">First admin</h4>
        <div class="xg2">
            <div class="xf @if($err('first_admin_name')) bad @endif"><label for="f-an">Name</label>
                <input class="xin" id="f-an" type="text" name="first_admin_name" value="{{ old('first_admin_name') }}" placeholder="Full name" required autocomplete="off">
                @if($err('first_admin_name'))<small class="er">{{ $err('first_admin_name') }}</small>@endif</div>
            <div class="xf @if($err('first_admin_email')) bad @endif"><label for="f-ae">Email</label>
                <input class="xin" id="f-ae" type="email" name="first_admin_email" value="{{ old('first_admin_email') }}" placeholder="admin@company.com" required autocomplete="off">
                @if($err('first_admin_email'))<small class="er">{{ $err('first_admin_email') }}</small>@endif</div>
        </div>

        <div class="xrowb l">
            <button type="submit" class="xb pri">@include('layouts._platform_icon', ['n' => 'check', 'w' => 2.1])<span>Create workspace</span></button>
            <a href="{{ route('admin.workspaces') }}" class="xb">Cancel</a>
        </div>
    </form>

    <aside class="xc xprev" data-ws-prev>
        <small class="xlab">Preview</small>
        <div class="xwho lg">
            <span class="xlogo lg" data-p="logo">CO</span>
            <span><b data-p="name">Company name</b><code class="xcode sm" data-p="addr">address</code></span>
        </div>
        <div class="xkv">
            <div><span>Status</span><b><span class="xsd t-ok" data-p="status"><i></i>Active</span></b></div>
            <div><span>Plan</span><b data-p="plan"></b></div>
            <div><span>Region</span><b data-p="region"></b></div>
            <div><span>Time zone</span><b data-p="tz"></b></div>
            <div><span>First admin</span><b data-p="admin">-</b></div>
        </div>
        <ol class="xol">
            <li>The workspace gets its own data space and default roles.</li>
            <li>An invitation link is emailed to <span data-p="invite">the first admin</span>.</li>
            <li>The admin sets a password and invites the team.</li>
        </ol>
    </aside>
</div>
@endsection
