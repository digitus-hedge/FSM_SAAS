@extends('layouts.admin')
@section('title', 'Audit trail')
@section('content')
@include('layouts._page_ui')
<style>
  .xfilt select,.xfilt input[type=date]{height:36px;padding:0 12px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);color:var(--ink);font:500 12.5px var(--font-body)}
  .xpre{background:var(--field);padding:10px;border-radius:8px;font:400 11px Consolas,monospace;white-space:pre-wrap;margin:8px 0 0;max-width:420px;overflow-x:auto;text-align:left}
  .xmono{font:500 12px Consolas,monospace}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Audit trail</h1>
    <div class="xsub">Every change to users, roles, and company state. Read-only, kept for 3 years.</div>
  </div>
</div>

<div class="xbar">
  <form method="GET" class="xfilt">
    <input type="date" name="from" value="{{ request('from') }}" aria-label="From">
    <input type="date" name="to" value="{{ request('to') }}" aria-label="To">
    <select name="actor" aria-label="Person">
        <option value="">All people</option>
        @foreach ($actors as $a)
            <option value="{{ $a->id }}" @selected((int) request('actor') === $a->id)>{{ $a->name }}</option>
        @endforeach
    </select>
    <select name="action" aria-label="Action">
        <option value="">All actions</option>
        @foreach ($actionGroups as $prefix => $label)
            <option value="{{ $prefix }}." @selected(request('action') === $prefix.'.')>{{ $label }}</option>
        @endforeach
    </select>
    <select name="item" aria-label="Item">
        <option value="">All items</option>
        <option value="User"       @selected(request('item') === 'User')>Users</option>
        <option value="Role"       @selected(request('item') === 'Role')>Roles</option>
        <option value="Tenant"     @selected(request('item') === 'Tenant')>Company</option>
    </select>
    <button type="submit" class="xb">Filter</button>
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th>When</th>
        <th>Who</th>
        <th>What</th>
        <th>Item</th>
        <th>From</th>
        <th></th>
      </tr>
    </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td style="color:var(--muted);font-size:12px;white-space:nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                        <td class="b">{{ $log->actor_name ?? '—' }}</td>
                        <td class="xmono">{{ $log->action }}</td>
                        <td style="color:var(--muted)">
                            {{ $log->item_type ? class_basename($log->item_type) : '—' }}
                            @if ($log->item_id)<span style="color:var(--subtle)">#{{ $log->item_id }}</span>@endif
                        </td>
                        <td class="xmono" style="color:var(--muted)">{{ $log->ip_address ?? '—' }}</td>
                        <td class="r">
                            @if ($log->old_values || $log->new_values)
                                <details>
                                    <summary style="cursor:pointer;color:var(--ink);font-weight:600;font-size:12px">Values</summary>
                                    <pre class="xpre">@if ($log->old_values){{ 'OLD: ' . json_encode($log->old_values, JSON_PRETTY_PRINT) . "\n" }}@endif
@if ($log->new_values){{ 'NEW: ' . json_encode($log->new_values, JSON_PRETTY_PRINT) }}@endif</pre>
                                </details>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="xempty">No activity matches these filters.</td></tr>
                @endforelse
            </tbody>
  </table>
</section>

    @if ($logs->hasPages())
        <div class="xpg" style="justify-content:flex-end">
            <nav class="xpn">
                @if ($logs->onFirstPage())
                    <span class="off">‹</span>
                @else
                    <a href="{{ $logs->previousPageUrl() }}">‹</a>
                @endif

                @php
                    $current = $logs->currentPage();
                    $last    = $logs->lastPage();
                    $show    = collect(range(1, $last))
                        ->filter(fn ($p) => $p === 1 || $p === $last || abs($p - $current) <= 1)
                        ->values();
                @endphp
                @foreach ($show as $i => $page)
                    @if ($i > 0 && $page - $show[$i-1] > 1) <span class="dots">…</span> @endif
                    @if ($page === $current)
                        <span class="on">{{ $page }}</span>
                    @else
                        <a href="{{ $logs->url($page) }}">{{ $page }}</a>
                    @endif
                @endforeach

                @if ($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}">›</a>
                @else
                    <span class="off">›</span>
                @endif
            </nav>
        </div>
    @endif
@endsection