@extends('layouts.admin')
@section('title','Invoices')
@section('content')
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a em{font-style:normal;margin-left:5px;color:var(--subtle);font-weight:600}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xtbl .num{font-variant-numeric:tabular-nums;white-space:nowrap}
  .xtbl tbody tr.row-link{cursor:pointer}
  .xtbl .sm{display:block;font-size:11px;font-weight:500;color:var(--subtle);margin-top:2px}
</style>

@php
  $currencyCode = auth()->user()->tenant?->currency_code ?? 'AED';
  $tabs = [
    'toinvoice' => 'To invoice', 'draft' => 'Draft', 'pending' => 'Pending approval', 'approved' => 'Approved',
    'sent' => 'Sent', 'overdue' => 'Overdue', 'paid' => 'Paid', 'all' => 'All',
  ];
  $srTone = ['awaiting_invoice' => 't-amb', 'completed' => 't-ok'];
  $invTone = [
    'draft' => 't-mu', 'pending_approval' => 't-amb', 'approved' => 't-ok', 'sent' => 't-amb', 'partially_paid' => 't-amb',
    'paid' => 't-ok', 'overdue' => 't-cor', 'written_off' => 't-mu', 'void' => 't-mu',
  ];
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Invoices</h1>
    <div class="xsub">Customer copies. The legal tax invoice is issued from your own accounting suite where the law requires it.</div>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    @foreach ($tabs as $key => $label)
      <a href="{{ route('admin.invoices.index',['tab'=>$key]) }}" class="{{ $tab===$key?'on':'' }}">{{ $label }}<em>{{ $counts[$key] }}</em></a>
    @endforeach
  </div>
</div>

<section class="xc xc-t">
  @if ($items->isEmpty())
    <div class="xempty">
      <b style="display:block;font:700 14px var(--font-display);color:var(--ink);margin-bottom:4px">Nothing here.</b>
      {{ $tab==='toinvoice' ? 'Nothing needs an invoice right now.' : 'No invoices in this tab.' }}
    </div>
  @elseif ($tab==='toinvoice')
    <table class="xtbl">
      <thead><tr><th>Request</th><th>Client</th><th>Status</th><th class="r"></th></tr></thead>
      <tbody>
        @foreach ($items as $r)
          <tr>
            <td><b>{{ $r->sr_number }}</b><span class="sm">{{ $r->title ?? '—' }}</span></td>
            <td>{{ $r->client?->name ?? '—' }}</td>
            <td><span class="xsd {{ $srTone[$r->status] ?? 't-amb' }}"><i></i>{{ ucfirst(str_replace('_',' ',$r->status)) }}</span></td>
            <td class="r"><a href="{{ route('admin.invoices.build', $r) }}" class="xb pri">Make invoice</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @else
    <table class="xtbl">
      <thead>
        <tr><th>Number</th><th>Request</th><th>Client</th><th class="r">Total</th><th class="r">Balance</th><th>Due date</th><th>Status</th></tr>
      </thead>
      <tbody>
        @foreach ($items as $i)
          <tr class="row-link" onclick="window.location='{{ route('admin.invoices.show', $i) }}'">
            <td class="b">{{ $i->invoice_number }}</td>
            <td>{{ $i->serviceRequest?->sr_number ?? '—' }}</td>
            <td>{{ $i->client?->name ?? '—' }}</td>
            <td class="r num b">{{ $i->currency_code }} {{ \App\Services\Currency\Money::format($i->total, $i->currency_code) }}
              @if (strtoupper($i->currency_code) !== $currencyCode)<span class="sm">≈ {{ \App\Services\Currency\Money::format($i->base_total, $currencyCode) }} {{ $currencyCode }}</span>@endif
            </td>
            <td class="r num b" style="color:{{ $i->balance > 0 ? 'var(--amber)' : 'var(--muted)' }}">
              {{ $i->balance > 0 ? $i->currency_code . ' ' . \App\Services\Currency\Money::format($i->balance, $i->currency_code) : '—' }}
            </td>
            <td class="num">{{ $i->due_date?->format('d M Y') ?? '—' }}</td>
            <td><span class="xsd {{ $invTone[$i->status] ?? 't-mu' }}"><i></i>{{ ucfirst(str_replace('_',' ',$i->status)) }}</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</section>
@endsection
