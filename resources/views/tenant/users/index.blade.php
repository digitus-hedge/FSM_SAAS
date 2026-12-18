@extends('layouts.admin')
@section('title', 'Users')
@section('content')

<script>
function copyText(text, btn) {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    ta.setSelectionRange(0, 99999);
    try {
        document.execCommand('copy');
        if (btn) {
            const original = btn.textContent;
            btn.textContent = 'Copied!';
            setTimeout(() => { btn.textContent = original; }, 1500);
        }
    } catch (e) {
        alert('Could not copy automatically — please select and copy manually.');
    }
    document.body.removeChild(ta);
}
</script>

@include('layouts._page_ui')
<style>
  .xcode{display:inline-block;background:var(--field);padding:4px 8px;border-radius:6px;font:500 12.5px Consolas,monospace;margin-top:6px;word-break:break-all}
  .xfilt{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:0}
  .xfilt select{height:36px;padding:0 12px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);color:var(--ink);font:500 12.5px var(--font-body)}
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a em{font-style:normal;margin-left:6px;color:var(--subtle);font-weight:600}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xrs{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font:500 12.5px var(--font-body);color:var(--muted)}
  .xrs b{color:var(--ink);font-weight:700}
  .xusr{display:flex;align-items:center;gap:10px}
  .xusr b{font:600 12.5px var(--font-body);color:var(--ink)}
  .xav{display:inline-grid;place-items:center;width:32px;height:32px;border-radius:50%;background:var(--field);color:var(--ink);font:700 11px var(--font-display);flex:none}
</style>


<div class="xph">
  <div class="xph-t">
    <h1>Users</h1>
    <div class="xrs">
      <span><b>{{ number_format($counts['active']) }}</b> active</span>
      <span><b>{{ number_format($counts['technicians']) }}</b> technicians</span>
      <span><b>{{ number_format($counts['invited']) }}</b> invited, not joined</span>
    </div>
    <div class="xsub">Everyone who signs in to this company.</div>
  </div>
  <div class="xacts">
    @if (\App\Services\Users\UserAdminScope::for(auth()->user())->isAdmin())
      <a href="{{ route('tenant.users.import.show') }}" class="xb">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
        <span>Import CSV</span>
      </a>
    @endif
    <a href="{{ route('tenant.users.create') }}" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>New user</span>
    </a>
  </div>
</div>

@if ($activeAdminCount === 1)
  <div class="xnote" style="--tc:var(--amber)">Add a second admin so you are never locked out.</div>
@endif

@if (session('temp_password'))
  @php $tp = session('temp_password'); @endphp
  <div class="xnote" style="--tc:var(--green);display:block">
    <strong>Temporary password for {{ $tp['user'] }}</strong><br>
    <code class="xcode">{{ $tp['password'] }}</code>
    <button type="button" class="xb" style="height:28px;margin-left:8px" onclick="copyText('{{ $tp['password'] }}', this)">Copy</button>
    <div style="font-size:12px;color:var(--muted);margin-top:8px">Shown once. They must change it on first sign-in.</div>
  </div>
@endif
@if (session('invitation_link'))
  @php $il = session('invitation_link'); @endphp
  <div class="xnote" style="--tc:var(--acc);display:block">
    <strong>Invitation link for {{ $il['user'] }}</strong><br>
    <code class="xcode">{{ $il['url'] }}</code>
    <button type="button" class="xb" style="height:28px;margin-left:8px" onclick="copyText('{{ $il['url'] }}', this)">Copy</button>
    <div style="font-size:12px;color:var(--muted);margin-top:8px">Share with them. Works once, expires in 7 days. Email delivery lands later.</div>
  </div>
@endif

@php
  $status  = request('status');
  $tabUrl  = fn ($st) => route('tenant.users.index', array_filter(['q' => request('q'), 'role' => request('role'), 'status' => $st]));
  $hasFilter = request()->filled('q') || request()->filled('role') || request()->filled('status');
@endphp
<div class="xbar">
  <div class="xtabs">
    <a href="{{ $tabUrl(null) }}" class="{{ ! $status ? 'on' : '' }}">All <em>{{ $counts['all'] }}</em></a>
    <a href="{{ $tabUrl('active') }}" class="{{ $status === 'active' ? 'on' : '' }}">Active <em>{{ $counts['active'] }}</em></a>
    <a href="{{ $tabUrl('invited') }}" class="{{ $status === 'invited' ? 'on' : '' }}">Invited <em>{{ $counts['invited'] }}</em></a>
    <a href="{{ $tabUrl('deactivated') }}" class="{{ $status === 'deactivated' ? 'on' : '' }}">Turned off <em>{{ $counts['deactivated'] }}</em></a>
  </div>

  <form method="GET" class="xfilt">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="search" name="q" value="{{ request('q') }}" placeholder="Search users" aria-label="Search">
    </label>
    <select name="role" aria-label="Role" onchange="this.form.submit()">
      <option value="">All roles</option>
      @foreach ($roles as $r)
        <option value="{{ $r->code }}" @selected(request('role')===$r->code)>{{ $r->name }}</option>
      @endforeach
    </select>
    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
    @if ($hasFilter)
      <a href="{{ route('tenant.users.index') }}" class="xclear">Clear</a>
    @endif
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>User</th>
        <th>Email / phone</th>
        <th>Role</th>
        <th>Last active</th>
        <th>Status</th>
        <th class="r" style="width:150px">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($users as $u)
        <tr>
          <td>
            <div class="xusr">
              <span class="xav">{{ collect(preg_split('/\s+/', trim($u->name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}</span>
              <b>{{ $u->name }}</b>
            </div>
          </td>
          <td style="color:var(--muted)">{{ $u->email ?? $u->phone ?? '—' }}</td>
          <td>
            {{ $u->role?->name ?? '—' }}
            @if ($u->client_id)
              <div style="color:var(--muted);font-size:11.5px;margin-top:2px">{{ $u->client?->name ?? 'Unknown company' }}</div>
            @elseif (in_array($u->role?->code, ['client_user', 'client_admin', 'client_viewer'], true))
              <div style="color:var(--red);font-size:11.5px;margin-top:2px">No company linked</div>
            @endif
          </td>
          <td style="color:var(--muted);font-size:12px">{{ $u->last_sign_in_at?->diffForHumans() ?? 'Never' }}</td>
          <td>
            @if ($u->deactivated_at)
              <span class="xsd t-cor"><i></i>Turned off</span>
            @elseif ($u->must_change_password && ! $u->last_sign_in_at)
              <span class="xsd t-amb"><i></i>Invited</span>
            @else
              <span class="xsd t-ok"><i></i>Active</span>
            @endif
          </td>
          <td>
            <div class="xrow">
              <a href="{{ route('tenant.users.edit', $u) }}" class="xic" data-tip="Edit" aria-label="Edit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></a>
              <a href="{{ route('tenant.users.devices', $u) }}" class="xic" data-tip="Devices" aria-label="Devices"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="7" y="2" width="10" height="20" rx="2.5"/><path d="M11 18h2"/></svg></a>

              <form method="POST" action="{{ route('tenant.users.temp-password', $u) }}" style="margin:0" class="needs-confirm" data-confirm-title="Reset {{ $u->name }}'s password?" data-confirm-text="A new one-time password will be generated. Share it with them directly. It won't be emailed." data-confirm-ok="Generate" data-confirm-ok-color="yellow">
                @csrf
                <button type="submit" class="xic" data-tip="Reset password" aria-label="Reset password"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="8" cy="15" r="4"/><path d="M10.85 12.15 19 4M18 5l3 3M15 8l3 3"/></svg></button>
              </form>

              @if ($u->deactivated_at)
                <form method="POST" action="{{ route('tenant.users.reactivate', $u) }}" style="margin:0">
                  @csrf
                  <button type="submit" class="xic rea" data-tip="Turn on" aria-label="Turn on"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="5 3 19 12 5 21 5 3"/></svg></button>
                </form>
              @else
                <form method="POST" action="{{ route('tenant.users.deactivate', $u) }}" style="margin:0" class="needs-confirm" data-confirm-title="Turn off {{ $u->name }}?" data-confirm-text="They won't be able to sign in." data-confirm-ok="Turn off" data-confirm-ok-color="red">
                  @csrf
                  <button type="submit" class="xic sus" data-tip="Turn off" aria-label="Turn off"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.8 0"/></svg></button>
                </form>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="xempty">No users match these filters.</td></tr>
      @endforelse
    </tbody>
  </table>
</section>

<div style="margin-top:14px">{{ $users->links() }}</div>
@endsection
