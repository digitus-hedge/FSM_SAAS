@extends('layouts.admin')
@section('title','Quotes')

@section('content')
@include('layouts._page_ui')
@php
  $currencyCode = auth()->user()->tenant?->currency_code ?? 'AED';
  $tabs = ['draft' => 'Draft', 'sent' => 'Sent', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'expired' => 'Expired', 'all' => 'All'];
  $tone = ['draft' => 't-amb', 'sent' => 't-amb', 'accepted' => 't-ok', 'rejected' => 't-cor', 'expired' => 't-cor', 'superseded' => 't-mu'];
  $money = fn ($v) => \App\Services\Currency\Money::format($v, $currencyCode);
@endphp
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a em{font-style:normal;margin-left:5px;color:var(--subtle);font-weight:600}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xstats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font:500 12.5px var(--font-body);color:var(--muted)}
  .xstats span{white-space:nowrap}
  .xstats b{color:var(--ink);font-weight:700}
  .xtbl td{white-space:nowrap}
  .xtbl .num{font-variant-numeric:tabular-nums}
  .xtbl .mu{color:var(--muted)}
  .xtbl tbody tr.row-link{cursor:pointer}
  .xtbl .sm{display:block;font-size:10.5px;font-weight:500;color:var(--subtle);margin-top:2px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Quotes</h1>
    <div class="xstats">
      <span><b>{{ $counts['draft'] }}</b> draft</span>
      <span><b>{{ $counts['sent'] }}</b> sent</span>
      <span><b>{{ $stats['accepted_quarter'] }}</b> accepted this quarter</span>
      <span><b>{{ $currencyCode }} {{ $money($stats['open_value']) }}</b> open value</span>
    </div>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    @foreach ($tabs as $key => $label)
      <a href="{{ route('admin.quotes.index', array_filter(['tab' => $key, 'q' => $search])) }}" class="{{ $tab === $key ? 'on' : '' }}">{{ $label }}<em>{{ $counts[$key] }}</em></a>
    @endforeach
  </div>
  <form method="GET" action="{{ route('admin.quotes.index') }}" role="search" style="flex:0 1 auto">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search quotes" aria-label="Search quotes">
    </label>
  </form>
</div>

<section class="xc xc-t">
  @if ($items->isEmpty())
    <div class="xempty">
      <b style="display:block;font:700 14px var(--font-display);color:var(--ink);margin-bottom:4px">{{ $search !== '' ? 'Nothing matches' : 'Nothing here.' }}</b>
      {{ $search !== '' ? 'Try another search.' : 'No quotes in this tab.' }}
    </div>
  @else
    <table class="xtbl">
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
          <tr class="row-link" onclick="window.location='{{ $openUrl }}'">
            <td class="b">{{ $q->quote_number }}</td>
            <td>{{ $q->serviceRequest?->sr_number ?? '—' }}</td>
            <td>{{ $q->client?->name ?? '—' }}</td>
            <td class="r num b">{{ $q->currency_code }} {{ \App\Services\Currency\Money::format($q->total, $q->currency_code) }}
              @if (strtoupper($q->currency_code) !== $currencyCode)<span class="sm">≈ {{ $money($q->base_total) }} {{ $currencyCode }}</span>@endif
            </td>
            <td>{{ $q->valid_until?->format('j M Y') ?? '—' }}</td>
            <td><span class="xsd {{ $tone[$q->status] ?? 't-mu' }}"><i></i>{{ ucfirst($q->status) }}</span></td>
            <td class="mu">{{ $q->updated_at->diffForHumans() }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div class="xfoot"><span>Showing {{ $items->count() }} of {{ $counts[$tab] ?? $total }}</span></div>
  @endif
</section>
@endsection
