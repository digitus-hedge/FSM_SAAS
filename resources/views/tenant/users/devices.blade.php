@extends('layouts.admin')
@section('title', $targetUser->name . ' — devices')
@section('content')
@include('layouts._page_ui')
<div class="xph">
  <div class="xph-t">
    <h1>{{ $targetUser->name }}'s devices</h1>
    <div class="xsub">Browsers signed into this account.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('tenant.users.edit', $targetUser) }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back to user</span>
    </a>
  </div>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>Device</th>
        <th>IP</th>
        <th>Last used</th>
        <th>Trusted until</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($devices as $d)
        <tr>
          <td class="b">{{ $d->label }}</td>
          <td style="color:var(--muted);font-family:Consolas,monospace;font-size:12px">{{ $d->ip ?? '—' }}</td>
          <td style="color:var(--muted);font-size:12px">{{ $d->last_used_at?->diffForHumans() ?? 'Never' }}</td>
          <td style="color:var(--muted);font-size:12px">{{ $d->trusted_until?->diffForHumans() ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="4" class="xempty">No active devices.</td></tr>
      @endforelse
    </tbody>
  </table>
</section>
@endsection