@extends('layouts.admin')
@section('title', 'Notifications')

@section('content')
<style>
  .nl-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:18px}
  .nl-head h1{font-family:var(--font-display);font-size:26px;font-weight:700;letter-spacing:-.3px;line-height:1.15}
  .nl-stats{display:flex;gap:14px;margin-top:6px;font-size:12.5px;color:var(--muted)}
  .nl-stats b{color:var(--ink);font-weight:700;margin-right:3px}.nl-stats .u b{color:var(--acc,var(--brand))}
  .nl-btn{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 14px;border-radius:10px;border:1px solid var(--ln,var(--line));background:var(--surface);color:var(--ink);font:600 13px var(--font-body);cursor:pointer}
  .nl-btn:hover{background:var(--soft)}
  .nl-card{background:var(--surface);border:1px solid var(--ln,var(--line));border-radius:14px;box-shadow:var(--shadow);padding:6px 16px}
  .nl-row{display:flex;align-items:flex-start;gap:12px;padding:12px 2px;border-top:1px solid var(--ln,var(--line));text-decoration:none;color:inherit}
  .nl-row:first-child{border-top:0}.nl-row:hover{background:var(--soft);border-radius:8px}
  .nl-ic{width:32px;height:32px;border-radius:10px;display:inline-grid;place-items:center;flex:none;background:color-mix(in srgb,var(--brand) 12%,var(--surface));color:var(--acc,var(--brand))}
  .nl-ic svg{width:16px;height:16px}
  .nl-tx{flex:1;min-width:0}
  .nl-tx b{display:block;font:600 13px var(--font-body);color:var(--ink)}
  .nl-row.unread .nl-tx b::after{content:"";display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--acc,var(--brand));margin-left:8px;vertical-align:middle}
  .nl-tx small{display:block;font:500 12px/1.4 var(--font-body);color:var(--muted);margin-top:2px}
  .nl-row time{font:500 11px var(--font-body);color:var(--subtle);white-space:nowrap;padding-top:2px}
  .nl-empty{padding:50px 20px;text-align:center;color:var(--muted);font-size:13px}
  .pager{margin-top:18px}
</style>

@php
  $icons = [
    'sr'      => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
    'invoice' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
    'quote'   => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/>',
    'expense' => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
    'payment' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
    'sla'     => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0zM12 9v4M12 17h.01"/>',
    'pm'      => '<path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.5-.5-.5-2.5z"/>',
    'default' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
  ];
  $iconFor = function ($key) use ($icons) {
    $p = explode('.', (string) $key)[0];
    return $icons[$p] ?? $icons['default'];
  };
@endphp
<div class="nl-head">
  <div>
    <h1>Notifications</h1>
    <div class="nl-stats"><span class="u"><b>{{ $unread }}</b>unread</span><span><b>{{ $week }}</b>this week</span></div>
  </div>
  @if ($unread)
    <form method="POST" action="{{ route('notifications.read-all') }}">
      @csrf
      <button class="nl-btn" type="submit"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>Mark all as read</button>
    </form>
  @endif
</div>

<div class="nl-card">
  @forelse ($items as $n)
    <a href="{{ route('notifications.open', $n) }}" class="nl-row {{ $n->read_at ? '' : 'unread' }}">
      <span class="nl-ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">{!! $iconFor($n->event_key) !!}</svg></span>
      <div class="nl-tx">
        <b>{{ $n->title }}</b>
        @if ($n->body)<small>{{ $n->body }}</small>@endif
      </div>
      <time title="{{ $n->created_at->format('j M Y, H:i') }}">{{ $n->created_at->diffForHumans(null, ['parts' => 1, 'short' => true]) }}</time>
    </a>
  @empty
    <div class="nl-empty">No notifications yet.</div>
  @endforelse
</div>

@if ($items->hasPages())
  <div class="pager">{{ $items->links() }}</div>
@endif
@endsection
