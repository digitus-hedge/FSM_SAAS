@extends(\App\Models\Tenant::current() ? 'layouts.admin' : 'layouts.platform')
@section('title', 'Two-factor sign-in')
@section('content')
@if (! \App\Models\Tenant::current())
<div class="xph">
    <div class="xph-t">
        <h1>Two-factor sign-in</h1>
        <div class="xsub">Protect your account with a code from an authenticator app.</div>
    </div>
</div>
<section class="xc xc-n">
    @if ($confirmed)
        <div class="xch"><div><h3>Two-factor is on</h3><small>Since {{ $confirmedAt->copy()->setTimezone(config('app.timezone'))->format('j M Y, H:i') }}</small></div></div>
        <div class="xsep"></div>
        <h4 class="xh4">Move to a new app</h4>
        <p class="xp1">Enter your current password and a code from your current app. Your current app keeps working until the new one is confirmed.</p>
        <form method="POST" action="{{ route(($tfa ?? 'two-factor.') . 'reset') }}">
            @csrf
            <div class="xf @error('current') bad @enderror"><label for="tf-cur">Current password</label>
                <input class="xin" id="tf-cur" type="password" name="current" autocomplete="current-password" required>
                @error('current')<small class="er">{{ $message }}</small>@enderror</div>
            <div class="xf @error('code') bad @enderror"><label for="tf-code">6-digit code from your current app</label>
                <input class="xin xcode-in" id="tf-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required>
                @error('code')<small class="er">{{ $message }}</small>@enderror</div>
            <button type="submit" class="xb pri wide"><span>Reset two-factor</span></button>
        </form>
    @else
        <p class="xp1">
            @if ($resetting)
                Scan this new code with your authenticator app, then enter the 6-digit code from it. Your old app stops working once this is confirmed.
            @else
                Scan this with an authenticator app (Google Authenticator, 1Password, Authy), then enter the 6-digit code to confirm.
            @endif
        </p>
        <div class="xqr"><img src="{{ $qrSvg }}" alt="QR code"></div>
        <p class="xp1" style="margin-bottom:6px">Can't scan? Enter this key manually:</p>
        <code class="xkey">{{ $secret }}</code>
        <form method="POST" action="{{ route(($tfa ?? 'two-factor.') . 'confirm') }}">
            @csrf
            <div class="xf @error('code') bad @enderror"><label for="tf-code">6-digit code</label>
                <input class="xin xcode-in" id="tf-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required>
                @error('code')<small class="er">{{ $message }}</small>@enderror</div>
            <button type="submit" class="xb pri wide"><span>{{ $resetting ? 'Confirm new app' : 'Turn on two-factor' }}</span></button>
        </form>
    @endif
</section>
@else
@include('layouts._page_ui')
<style>
  .tf-card{padding:18px 20px;max-width:560px}
  .tf-qrw{display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin:4px 0 14px}
  .tf-qr{width:150px;height:150px;background:#fff;border-radius:12px;border:1px solid var(--ln);flex:none;object-fit:contain}
  .tf-step{display:block;font:700 13px var(--font-body);color:var(--ink);margin-bottom:6px}
  .tf-lab{display:block;font:600 10.5px var(--font-body);letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);margin:2px 0 8px;max-width:300px;line-height:1.5}
  .tf-code{display:inline-block;font:700 12.5px ui-monospace,Menlo,Consolas,monospace;color:var(--acc);background:var(--field);border-radius:8px;padding:5px 10px;margin-bottom:8px;word-break:break-all}
  .tf-p{margin:0 0 10px;font:400 13px/1.6 var(--font-body);color:var(--muted)}
  .tf-h4{font:700 14px var(--font-display);margin:0 0 4px;color:var(--ink)}
  .tf-sep{height:1px;background:var(--ln);margin:14px 0}
  .tf-kv{display:grid;grid-template-columns:140px 1fr;gap:6px 12px;font-size:12.5px;margin-bottom:6px}
  .tf-kv dt{color:var(--muted);font-weight:500}.tf-kv dd{margin:0;color:var(--ink);font-weight:600}
  .tf-card .xf{margin-bottom:12px}
  .tf-card .xin{max-width:420px}
  .tf-card .xin.code{letter-spacing:.4em;text-align:center;font-family:ui-monospace,Consolas,monospace;font-size:16px}
  .tf-card .xf.bad .xin{border-color:var(--red)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Two-factor sign-in</h1>
    <div class="xsub">Protect your account with a code from an authenticator app.</div>
  </div>
</div>

@if ($confirmed)
  {{-- Two-factor is on: status only. The QR code and the secret are never shown again. --}}
  <section class="xc tf-card">
    <div style="margin-bottom:12px"><div style="font:700 14px var(--font-display);color:var(--ink)">Two-factor is on</div><div style="font:500 11.5px var(--font-body);color:var(--muted);margin-top:2px">Since {{ $confirmedAt->copy()->setTimezone(config('app.timezone'))->format('j M Y, H:i') }}</div></div>
    <div class="xok">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
      A code is needed at every new sign-in
    </div>
    <dl class="tf-kv"><dt>Method</dt><dd>Authenticator app</dd></dl>
    <div class="tf-sep"></div>
    <h4 class="tf-h4">Move to a new app</h4>
    <p class="tf-p">Enter your current password and a code from your current app. Your current app keeps working until the new one is confirmed.</p>
    <form method="POST" action="{{ route(($tfa ?? 'two-factor.') . 'reset') }}">
      @csrf
      <div class="xf @error('current') bad @enderror"><label for="tf-cur">Current password</label>
        <input class="xin" id="tf-cur" type="password" name="current" autocomplete="current-password" required>
        @error('current')<small class="er">{{ $message }}</small>@enderror</div>
      <div class="xf @error('code') bad @enderror"><label for="tf-code">6-digit code from your current app</label>
        <input class="xin code" id="tf-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" required>
        @error('code')<small class="er">{{ $message }}</small>@enderror</div>
      <button type="submit" class="xb pri" style="width:100%;max-width:420px">Reset two-factor</button>
    </form>
  </section>
@else
  <section class="xc tf-card">
    <div style="margin-bottom:12px">
      <div style="font:700 14px var(--font-display);color:var(--ink)">{{ $resetting ? 'Scan with your new app' : 'Two-factor is off' }}</div>
      <div style="font:500 11.5px var(--font-body);color:var(--muted);margin-top:2px">{{ $resetting ? 'Your old app stops working once this is confirmed.' : 'Turn it on in two steps' }}</div>
    </div>
    <div class="tf-qrw">
      <img class="tf-qr" src="{{ $qrSvg }}" alt="QR code">
      <div>
        <b class="tf-step">1 · Scan this code</b>
        <small class="tf-lab">Open your authenticator app (Google Authenticator, 1Password, Authy), add an account and scan. Or enter the key:</small>
        <code class="tf-code">{{ $secret }}</code>
      </div>
    </div>
    <form method="POST" action="{{ route(($tfa ?? 'two-factor.') . 'confirm') }}">
      @csrf
      <b class="tf-step">2 · Enter the 6-digit code</b>
      <div class="xf @error('code') bad @enderror"><label for="tf-code">6-digit code</label>
        <input class="xin code" id="tf-code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="[0-9]{6}" placeholder="123456" required>
        @error('code')<small class="er">{{ $message }}</small>@enderror</div>
      <button type="submit" class="xb pri" style="width:100%;max-width:420px">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
        {{ $resetting ? 'Confirm new app' : 'Turn on two-factor' }}
      </button>
    </form>
  </section>
@endif
@endif
@endsection
