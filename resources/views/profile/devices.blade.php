@extends(\App\Models\Tenant::current() ? 'layouts.admin' : 'layouts.platform')
@section('title', 'Devices')
@section('content')
    @php $devPrefix = \App\Models\Tenant::current() ? 'profile.devices.' : 'platform.profile.devices.'; @endphp
@if (! \App\Models\Tenant::current())
<div class="xph">
    <div class="xph-r">
        <div class="xph-t">
            <h1>Devices</h1>
            <div class="xsub">Every browser signed into your account.</div>
        </div>
        @if ($devices->count() > 1)
        <div class="xacts">
            <form method="POST" action="{{ route($devPrefix . 'revoke-others') }}" onsubmit="return confirm('Sign out everywhere else? You stay signed in on this device.')">
                @csrf
                <button type="submit" class="xb dng">@include('layouts._platform_icon', ['n' => 'logout'])<span>Sign out everywhere else</span></button>
            </form>
        </div>
        @endif
    </div>
</div>
<section class="xc">
    <div class="xtw">
        <table class="xtbl">
            <thead><tr><th>Device</th><th>IP</th><th>Last used</th><th>Trusted until</th><th></th></tr></thead>
            <tbody>
                @foreach ($devices as $d)
                    <tr>
                        <td><b>{{ $d->label }}</b>
                            @if ($d->session_id === $currentSessionId)<span class="xp t-ok" style="margin-left:6px">This device</span>@endif</td>
                        <td class="mu"><span class="xcode">{{ $d->ip ?? '-' }}</span></td>
                        <td class="mu">{{ $d->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                        <td class="mu">{{ $d->trusted_until->diffForHumans() }}</td>
                        <td class="r">
                            @if ($d->session_id !== $currentSessionId)
                                <form method="POST" action="{{ route($devPrefix . 'revoke', $d) }}" style="display:inline" onsubmit="return confirm('Sign out {{ addslashes($d->label) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="xb sm dng">Sign out</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
@else
@include('layouts._page_ui')
<style>
  .xlink{background:none;border:0;padding:0 6px;font:600 12px var(--font-body);color:var(--red);cursor:pointer}
  .xmono{font:500 12px Consolas,monospace}
</style>
<div class="xph">
    <div class="xph-t">
        <h1>Devices</h1>
        <div class="xsub">Every browser signed into your account.</div>
    </div>
    @if ($devices->count() > 1)
    <div class="xacts">
        <form method="POST" action="{{ route($devPrefix . 'revoke-others') }}" style="margin:0"
              class="needs-confirm" data-confirm-title="Sign out everywhere?"
              data-confirm-text="You'll stay signed in on this device. All other devices will be signed out immediately."
              data-confirm-ok="Sign out everywhere" data-confirm-ok-color="red">
            @csrf
            <button type="submit" class="xb" style="color:var(--red)">Sign out everywhere else</button>
        </form>
    </div>
    @endif
</div>

<section class="xc xc-t">
    <table class="xtbl">
        <thead>
            <tr>
                <th>Device</th>
                <th>IP</th>
                <th>Last used</th>
                <th>Trusted until</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($devices as $d)
                <tr>
                    <td class="b">
                        {{ $d->label }}
                        @if ($d->session_id === $currentSessionId)
                            <span class="xsd t-ok" style="margin-left:8px"><i></i>This device</span>
                        @endif
                    </td>
                    <td class="xmono" style="color:var(--muted)">{{ $d->ip ?? '—' }}</td>
                    <td style="color:var(--muted);font-size:12px">{{ $d->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                    <td style="color:var(--muted);font-size:12px">{{ $d->trusted_until->diffForHumans() }}</td>
                    <td class="r">
                        @if ($d->session_id !== $currentSessionId)
                            <form method="POST" action="{{ route($devPrefix . 'revoke', $d) }}" style="display:inline;margin:0"
                                  class="needs-confirm" data-confirm-title="Sign out {{ $d->label }}?"
                                  data-confirm-ok="Sign out" data-confirm-ok-color="red">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="xlink">Sign out</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>
@endif
@endsection
