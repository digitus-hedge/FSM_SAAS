@extends('layouts.admin')
@section('title','Quotes')

@section('content')
@php
  $currencyCode = auth()->user()->tenant?->currency_code ?? 'AED';
  $tabs = ['draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'expired' => 'Expired', 'all' => 'All'];
  $dot  = ['draft' => 'amb', 'sent' => 'blu', 'accepted' => 'ok', 'rejected' => 'cor', 'expired' => 'cor', 'superseded' => 'mu'];
  $money = fn ($v) => \App\Services\Currency\Money::format($v, $currencyCode);
@endphp
<style>
  .qt-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .qt-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .qt-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .qt-stats span{white-space:nowrap}
  .qt-stats b{color:var(--ink);font-weight:700}
  .qt-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
  .qt-tabs{display:flex;gap:2px;flex-wrap:wrap;background:var(--fill);border-radius:11px;padding:3px}
  .qt-tabs a{height:30px;padding:0 11px;border-radius:8px;font-size:12px;font-weight:600;color:var(--muted);text-decoration:none;display:inline-flex;align-items:center;white-space:nowrap}
  .qt-tabs a em{font-style:normal;margin-left:5px;color:var(--subtle);font-weight:600}
  .qt-tabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .qt-srch{display:flex;align-items:center;gap:8px;height:36px;padding:0 12px;border:1px solid var(--line);border-radius:10px;background:var(--surface);color:var(--subtle);min-width:250px}
  .qt-srch input{border:0;outline:0;background:transparent;font-size:12.5px;font-weight:500;color:var(--ink);width:100%}
  .qt-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:6px 6px 4px}
  .qt-tw{overflow-x:auto}
  table.qt{width:100%;border-collapse:collapse}
  table.qt th{text-align:left;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  table.qt td{padding:7px 10px;border-top:1px solid var(--line);font-size:12.5px;font-weight:500;line-height:1.3;color:var(--ink);white-space:nowrap;vertical-align:middle}
  table.qt th.r,table.qt td.r{text-align:right}
  table.qt td.b{font-weight:700}
  table.qt td.mu{color:var(--muted)}
  table.qt tbody tr{cursor:pointer}
  table.qt tbody tr:hover td{background:var(--fill2)}
  table.qt tbody tr:hover td:first-child{border-radius:8px 0 0 8px}
  table.qt tbody tr:hover td:last-child{border-radius:0 8px 8px 0}
  .qt-num{font-variant-numeric:tabular-nums}
  .qt-sm{display:block;font-size:10.5px;font-weight:500;color:var(--subtle);margin-top:2px}
  .qt-sd{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:var(--ink);white-space:nowrap}
  .qt-sd i{width:7px;height:7px;border-radius:50%;flex:none;background:var(--subtle)}
  .qt-sd.amb i{background:#D99A00}.qt-sd.blu i{background:#4A6FD8}.qt-sd.ok i{background:var(--green)}.qt-sd.cor i{background:var(--red)}
  .qt-foot{display:flex;justify-content:space-between;padding:9px 10px 6px;font-size:11.5px;font-weight:500;color:var(--subtle)}
  .qt-empty{display:flex;flex-direction:column;align-items:center;gap:6px;padding:30px 16px;text-align:center}
  .qt-empty b{font-size:14px;font-weight:700;color:var(--ink)}
  .qt-empty small{font-size:12px;color:var(--muted)}
  @media(max-width:600px){.qt-srch{min-width:0;width:100%}}
</style>

<div class="qt-head">
  <div>
    <h1>Quotes</h1>
    <div class="qt-stats">
      <span><b>{{ $counts['draft'] }}</b> draft</span>
      <span><b>{{ $counts['sent'] }}</b> sent</span>
      <span><b>{{ $stats['accepted_quarter'] }}</b> accepted this quarter</span>
      <span><b>{{ $currencyCode }} {{ $money($stats['open_value']) }}</b> open value</span>
    </div>
  </div>
</div>

<div class="qt-bar">
  <div class="qt-tabs">
    @foreach ($tabs as $key => $label)
      <a href="{{ route('admin.quotes.index', array_filter(['tab' => $key, 'q' => $search])) }}" class="{{ $tab === $key ? 'on' : '' }}">{{ $label }}<em>{{ $counts[$key] }}</em></a>
    @endforeach
  </div>
  <form method="GET" action="{{ route('admin.quotes.index') }}" role="search">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label class="qt-srch">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search quotes" aria-label="Search quotes">
    </label>
  </form>
</div>

<section class="qt-card">
  @if ($items->isEmpty())
    <div class="qt-empty">
      <b>{{ $search !== '' ? 'Nothing matches' : 'Nothing here.' }}</b>
      <small>{{ $search !== '' ? 'Try another search.' : 'No quotes in this tab.' }}</small>
    </div>
  @else
    <div class="qt-tw">
    <table class="qt">
      <thead>
        <tr>
          <th>Quote</th>
          <th>Request</th>
          <th>Client</th>
          <th class="r">Amount</th>
          <th>Valid until</th>
          <th>Status</th>
          <th>Updated</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($items as $q)
          @php
            $openUrl = ($q->status === 'draft' && $q->source === 'builder' && \App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'quote.manage'))
                ? route('admin.quotes.edit', $q)
                : route('admin.quotes.show', $q);
          @endphp
          <tr onclick="window.location='{{ $openUrl }}'">
            <td class="b">{{ $q->quote_number }}</td>
            <td>{{ $q->serviceRequest?->sr_number ?? '—' }}</td>
            <td>{{ $q->client?->name ?? '—' }}</td>
            <td class="r qt-num b">{{ $q->currency_code }} {{ \App\Services\Currency\Money::format($q->total, $q->currency_code) }}
              @if (strtoupper($q->currency_code) !== $currencyCode)<span class="qt-sm">≈ {{ $money($q->base_total) }} {{ $currencyCode }}</span>@endif
            </td>
            <td>{{ $q->valid_until?->format('j M Y') ?? '—' }}</td>
            <td><span class="qt-sd {{ $dot[$q->status] ?? 'mu' }}"><i></i>{{ ucfirst($q->status) }}</span></td>
            <td class="mu">{{ $q->updated_at->diffForHumans() }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    </div>
    <div class="qt-foot"><span>Showing {{ $items->count() }} of {{ $counts[$tab] ?? $total }}</span></div>
  @endif
</section>
@endsection
