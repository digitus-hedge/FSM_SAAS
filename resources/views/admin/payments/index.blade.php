@extends('layouts.admin')
@section('title', 'Payments')

@section('content')
@php
  $base = strtoupper($tenant->base_currency);
  $tz   = $tenant->timezone ?: config('app.timezone');
@endphp
<style>
  .pl-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .pl-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .pl-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .pl-stats span{white-space:nowrap}
  .pl-stats b{color:var(--ink);font-weight:700}
  .pl-sub{font-size:12.5px;color:var(--muted);margin-top:4px;max-width:64ch;line-height:1.45}
  .pl-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
  .pl-in{height:36px;font-size:12.5px;font-weight:500;padding:0 12px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink)}
  .pl-chk{font-size:12.5px;font-weight:500;color:var(--muted);display:flex;gap:6px;align-items:center}
  .pl-btn{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 14px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-size:13px;font-weight:600;text-decoration:none;cursor:pointer}
  .pl-btn.pri{background:var(--btn);border-color:transparent;color:var(--btntx)}
  .pl-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:6px 6px 4px}
  .pl-tw{overflow-x:auto}
  table.pl{width:100%;border-collapse:collapse}
  table.pl th{text-align:left;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  table.pl th.r,table.pl td.r{text-align:right}
  table.pl td{padding:7px 10px;border-top:1px solid var(--line);font-size:12.5px;font-weight:500;line-height:1.3;color:var(--ink);white-space:nowrap;vertical-align:middle}
  table.pl td.b{font-weight:700}
  table.pl td.num{font-variant-numeric:tabular-nums}
  table.pl tbody tr.row-link{cursor:pointer}
  table.pl tbody tr.row-link:hover td{background:var(--fill2)}
  table.pl tbody tr.row-link:hover td:first-child{border-radius:8px 0 0 8px}
  table.pl tbody tr.row-link:hover td:last-child{border-radius:0 8px 8px 0}
  table.pl tfoot td{border-top:1px solid var(--line);font-weight:700;padding:9px 10px}
  .pl-sd{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:var(--ink);white-space:nowrap}
  .pl-sd i{width:7px;height:7px;border-radius:50%;flex:none;background:var(--green)}
  .pl-sd.cor i{background:var(--red)}
  .pl-rev td{color:var(--muted)}
  .pl-rev td.strike{text-decoration:line-through}
  .pl-empty{display:flex;flex-direction:column;align-items:center;gap:6px;padding:30px 16px;text-align:center}
  .pl-empty b{font-size:14px;font-weight:700;color:var(--ink)}
  .pl-foot{display:flex;justify-content:space-between;padding:9px 10px 6px;font-size:11.5px;font-weight:500;color:var(--subtle)}
</style>

<div class="pl-head">
  <div>
    <h1>Payments</h1>
    <div class="pl-stats">
      <span><b>{{ $payments->total() }}</b> {{ $payments->total() === 1 ? 'payment' : 'payments' }}</span>
      <span><b>{{ $base }} {{ \App\Services\Currency\Money::format($totalBase, $base) }}</b> received</span>
    </div>
    <div class="pl-sub">Every payment on every invoice. Totals are in {{ $base }} and leave out reversed payments.</div>
  </div>
  @if ($canExport)
    <a class="pl-btn" href="{{ route('admin.payments.export', request()->query()) }}">Export</a>
  @endif
</div>
@error('export') <div style="color:var(--red);font-size:13px;margin-bottom:12px">{{ $message }}</div> @enderror

<form method="GET" class="pl-bar">
  <input type="date" name="from" class="pl-in" value="{{ $f['from'] }}" aria-label="From">
  <input type="date" name="to" class="pl-in" value="{{ $f['to'] }}" aria-label="To">
  <select name="client_id" class="pl-in">
    <option value="">All clients</option>
    @foreach ($clients as $c)<option value="{{ $c->id }}" @selected($f['client_id'] === $c->id)>{{ $c->name }}</option>@endforeach
  </select>
  <select name="method" class="pl-in">
    <option value="">All methods</option>
    @foreach (['cash' => 'Cash', 'bank_transfer' => 'Bank transfer', 'cheque' => 'Cheque', 'card' => 'Card', 'other' => 'Other'] as $k => $l)
      <option value="{{ $k }}" @selected($f['method'] === $k)>{{ $l }}</option>
    @endforeach
  </select>
  <select name="currency" class="pl-in">
    <option value="">All currencies</option>
    @foreach ($currencies as $cur)<option value="{{ $cur }}" @selected($f['currency'] === $cur)>{{ $cur }}</option>@endforeach
  </select>
  <label class="pl-chk">
    <input type="checkbox" name="include_reversed" value="1" @checked($f['include_reversed'])> Include reversed
  </label>
  <button class="pl-btn pri" type="submit">Filter</button>
</form>

<section class="pl-card">
  @if ($payments->isEmpty())
    <div class="pl-empty">
      <b>{{ $hasPayments ? 'No payments match.' : 'No payments recorded yet.' }}</b>
      <small style="font-size:12px;color:var(--muted)">{{ $hasPayments ? 'Try another filter.' : 'Payments appear here once recorded on an invoice.' }}</small>
    </div>
  @else
    <div class="pl-tw">
    <table class="pl">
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
                <span class="pl-sd cor" title="{{ $p->reversal_reason }}"><i></i>Reversed</span>
              @else
                <span class="pl-sd"><i></i>Completed</span>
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
    </div>
    <div class="pl-foot"><span>Showing {{ $payments->count() }} of {{ $payments->total() }}</span></div>
  @endif
</section>

<div style="margin-top:14px">{{ $payments->links() }}</div>
@endsection
