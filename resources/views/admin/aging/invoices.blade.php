@extends('layouts.admin')
@section('title', 'Aging invoices')

@section('content')
@include('layouts._page_ui')
@php $base = strtoupper($tenant->base_currency); @endphp
<style>
  .xag th,.xag td{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
  .xag th.l,.xag td.l{text-align:left}
  .xag td.l{font-weight:700;font-variant-numeric:normal}
  .xag td.b{font-weight:700}
  .xag td a{color:inherit;text-decoration:none;border-bottom:1px dotted var(--muted)}
</style>

<div class="xph">
  <div class="xph-t">
    <a class="xcap" style="text-decoration:none;display:inline-block" href="{{ route('admin.aging.index', array_filter(['client_id' => $client?->id])) }}">← Aging</a>
    <h1>{{ $client?->name ?? 'All clients' }}: {{ $bandLabel }}</h1>
    <div class="xsub">Unpaid invoices behind this figure.</div>
  </div>
</div>

<section class="xc xc-t">
  @if ($invoices->isEmpty())
    <div class="xempty"><b style="display:block;font:700 14px var(--font-display);color:var(--ink)">No unpaid invoices.</b></div>
  @else
    <table class="xtbl xag">
      <thead><tr><th class="l">Invoice</th><th class="l">Client</th><th class="l">Due date</th><th>Days overdue</th><th>Balance</th><th>Balance ({{ $base }})</th></tr></thead>
      <tbody>
        @foreach ($invoices as $inv)
          <tr>
            <td class="l"><a href="{{ route('admin.invoices.show', $inv) }}">{{ $inv->invoice_number }}</a></td>
            <td class="l" style="font-weight:500">{{ $inv->client?->name }}</td>
            <td class="l" style="font-weight:500;font-variant-numeric:tabular-nums">{{ $inv->due_date?->format('d M Y') ?? 'No due date' }}</td>
            <td>{{ max(0, $inv->days_past_due) }}</td>
            <td>{{ $inv->currency_code }} {{ \App\Services\Currency\Money::format($inv->balance, $inv->currency_code) }}</td>
            <td class="b">{{ \App\Services\Currency\Money::format($inv->base_balance, $base) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div class="xfoot"><span>Showing {{ $invoices->count() }} of {{ $invoices->count() }}</span></div>
  @endif
</section>
@endsection
