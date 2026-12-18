@extends('layouts.admin')
@section('title', 'Payments')

@section('content')
@include('layouts._page_ui')
@php
  $base = strtoupper($tenant->base_currency);
  $tz   = $tenant->timezone ?: config('app.timezone');
@endphp
<style>
  .xstats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font:500 12.5px var(--font-body);color:var(--muted)}
  .xstats span{white-space:nowrap}
  .xstats b{color:var(--ink);font-weight:700}
  .xfilter .xin{width:auto;height:36px;font-size:12.5px}
  .xfilter .xin[type=date]{min-width:140px}
  .xfilter .xchk{align-items:center;font:500 12.5px var(--font-body);color:var(--muted)}
  .xtbl td{white-space:nowrap}
  .xtbl .num{font-variant-numeric:tabular-nums}
  .xtbl tbody tr.row-link{cursor:pointer}
  .xtbl tr.pl-rev td{color:var(--muted)}
  .xtbl td.strike{text-decoration:line-through}
  .xtbl tfoot td{border-top:1px solid var(--ln);font-weight:700;padding:9px 10px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Payments</h1>
    <div class="xstats">
      <span><b>{{ $payments->total() }}</b> {{ $payments->total() === 1 ? 'payment' : 'payments' }}</span>
      <span><b>{{ $base }} {{ \App\Services\Currency\Money::format($totalBase, $base) }}</b> received</span>
    </div>
    <div class="xsub">Every payment on every invoice. Totals are in {{ $base }} and leave out reversed payments.</div>
  </div>
  @if ($canExport)
    <div class="xacts">
      <a class="xb" href="{{ route('admin.payments.export', request()->query()) }}">Export</a>
    </div>
  @endif
</div>
@error('export') <div class="xnote t-cor">{{ $message }}</div> @enderror

<div class="xbar">
  <form method="GET" class="xfilter">
    <input type="date" name="from" class="xin" value="{{ $f['from'] }}" aria-label="From">
    <input type="date" name="to" class="xin" value="{{ $f['to'] }}" aria-label="To">
    <select name="client_id" class="xin">
      <option value="">All clients</option>
      @foreach ($clients as $c)<option value="{{ $c->id }}" @selected($f['client_id'] === $c->id)>{{ $c->name }}</option>@endforeach
    </select>
    <select name="method" class="xin">
      <option value="">All methods</option>
      @foreach (['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other'] as $k => $l)
        <option value="{{ $k }}" @selected($f['method'] === $k)>{{ $l }}</option>
      @endforeach
    </select>
    <select name="currency" class="xin">
      <option value="">All currencies</option>
      @foreach ($currencies as $cur)<option value="{{ $cur }}" @selected($f['currency'] === $cur)>{{ $cur }}</option>@endforeach
    </select>
    <label class="xchk">
      <input type="checkbox" name="include_reversed" value="1" @checked($f['include_reversed'])>
      <span>Include reversed</span>
    </label>
    <button class="xb pri" type="submit">Filter</button>
  </form>
</div>

<section class="xc xc-t">
  @if ($payments->isEmpty())
    <div class="xempty">
      <b style="display:block;font:700 14px var(--font-display);color:var(--ink);margin-bottom:4px">{{ $hasPayments ? 'No payments match.' : 'No payments recorded yet.' }}</b>
      {{ $hasPayments ? 'Try another filter.' : 'Payments appear here once recorded on an invoice.' }}
    </div>
  @else
    <table class="xtbl">
      <thead>
        <tr><th>Payment</th><th>Invoice</th><th>Client</th><th>Method</th><th class="r">Amount</th><th class="r">Base amount ({{ $base }})</th><th>Received</th><th>Reference</th><th>Recorded by</th><th>Status</th></tr>
      </thead>
      <tbody>
        @foreach ($payments as $p)
          <tr class="row-link {{ $p->reversed_at ? 'pl-rev' : '' }}" onclick="location.href='{{ route('admin.invoices.show', $p->invoice_id) }}'">
            <td class="b {{ $p->reversed_at ? 'strike' : '' }}">{{ $p->payment_number }}</td>
            <td class="{{ $p->reversed_at ? 'strike' : '' }}">{{ $p->invoice?->invoice_number }}</td>
            <td class="{{ $p->reversed_at ? 'strike' : '' }}">{{ $p->invoice?->client?->name }}</td>
            <td class="{{ $p->reversed_at ? 'strike' : '' }}">{{ ucfirst(str_replace('_', ' ', $p->method)) }}</td>
            <td class="r num b {{ $p->reversed_at ? 'strike' : '' }}">{{ $p->currency_code }} {{ \App\Services\Currency\Money::format($p->amount, $p->currency_code) }}</td>
            <td class="r num {{ $p->reversed_at ? 'strike' : '' }}">{{ \App\Services\Currency\Money::format($p->base_amount, $base) }}</td>
            <td class="{{ $p->reversed_at ? 'strike' : '' }}">{{ $p->received_at->copy()->setTimezone($tz)->format('j M Y') }}</td>
            <td class="{{ $p->reversed_at ? 'strike' : '' }}">{{ $p->reference }}</td>
            <td class="{{ $p->reversed_at ? 'strike' : '' }}">{{ $p->receivedBy?->name }}</td>
            <td>
              @if ($p->reversed_at)
                <span class="xsd t-cor" title="{{ $p->reversal_reason }}"><i></i>Reversed</span>
              @else
                <span class="xsd t-ok"><i></i>Completed</span>
              @endif
            </td>
          </tr>
          @if ($p->reversed_at && $p->reversal_reason)
            <tr class="pl-rev"><td colspan="10" style="padding-top:0;font-size:12px;border-top:0">Reason: {{ $p->reversal_reason }}</td></tr>
          @endif
        @endforeach
      </tbody>
      <tfoot>
        <tr><td colspan="5">Total</td>
            <td class="r num">{{ $base }} {{ \App\Services\Currency\Money::format($totalBase, $base) }}</td>
            <td colspan="4"></td></tr>
      </tfoot>
    </table>
    <div class="xfoot"><span>Showing {{ $payments->count() }} of {{ $payments->total() }}</span></div>
  @endif
</section>

<div style="margin-top:14px">{{ $payments->links() }}</div>
@endsection
