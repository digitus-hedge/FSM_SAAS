@extends('layouts.admin')
@section('title', 'Aging')

@section('content')
@include('layouts._page_ui')
@php
  $base = strtoupper($tenant->base_currency);
  $fmt  = fn ($v) => \App\Services\Currency\Money::format($v, $base);
  $link = fn ($band, $client = null) => route('admin.aging.invoices', array_filter(['band' => $band, 'client_id' => $client]));
  $tone = ['current' => '', 'd1_30' => 'amb', 'd31_60' => 'amb', 'd61_90' => 'cor', 'over90' => 'cor'];
@endphp
<style>
  .xstats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font:500 12.5px var(--font-body);color:var(--muted)}
  .xstats span{white-space:nowrap}
  .xstats b{color:var(--ink);font-weight:700}
  .xstats b.amb{color:var(--amber)}.xstats b.cor{color:var(--red)}
  .xag th,.xag td{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
  .xag th.l,.xag td.l{text-align:left}
  .xag td.l{font-weight:700;font-variant-numeric:normal}
  .xag td.z{color:var(--subtle)}
  .xag td.b{font-weight:700}
  .xag td a{color:inherit;text-decoration:none;border-bottom:1px dotted var(--muted)}
  .xag tfoot td{border-top:1px solid var(--ln);font-weight:700;padding:9px 10px}
  .xbar select.xin{width:auto;min-width:200px;height:36px;font-size:12.5px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Aging</h1>
    @if (! empty($report['rows']))
      <div class="xstats">
        @foreach ($bands as $key => $label)
          <span><b class="{{ $tone[$key] ?? '' }}">{{ $base }} {{ $fmt($report['totals'][$key]) }}</b> {{ $key === 'current' ? 'current' : strtolower($label) . ' days' }}</span>
        @endforeach
      </div>
    @endif
    <div class="xsub">As of {{ \Carbon\Carbon::parse($report['today'])->format('d M Y') }}. Unpaid balances in {{ $base }}, by days past the due date.
      @if (collect($report['rows'])->isNotEmpty()) Converted at each document's rate.@endif</div>
  </div>
  @if ($canExport)
    <div class="xacts">
      <a class="xb" href="{{ route('admin.aging.export', array_filter(['client_id' => $clientId])) }}">Export</a>
    </div>
  @endif
</div>

<div class="xbar">
  <form method="GET">
    <select name="client_id" class="xin" onchange="this.form.submit()">
      <option value="">All clients</option>
      @foreach ($clients as $c)<option value="{{ $c->id }}" @selected($clientId === $c->id)>{{ $c->name }}</option>@endforeach
    </select>
  </form>
</div>

<section class="xc xc-t">
  @if (empty($report['rows']))
    <div class="xempty"><b style="display:block;font:700 14px var(--font-display);color:var(--ink)">No unpaid invoices.</b></div>
  @else
    <table class="xtbl xag">
      <thead>
        <tr><th class="l">Client</th>@foreach ($bands as $label)<th>{{ $label }}</th>@endforeach<th>Total</th></tr>
      </thead>
      <tbody>
        @foreach ($report['rows'] as $row)
          <tr>
            <td class="l">{{ $row['client'] }}</td>
            @foreach ($bands as $key => $label)
              @if ((float) $row['bands'][$key] > 0)
                <td><a href="{{ $link($key, $row['client_id']) }}">{{ $fmt($row['bands'][$key]) }}</a></td>
              @else
                <td class="z">{{ $fmt($row['bands'][$key]) }}</td>
              @endif
            @endforeach
            <td class="b"><a href="{{ $link('all', $row['client_id']) }}">{{ $fmt($row['total']) }}</a></td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr><td class="l">Total</td>@foreach ($bands as $key => $label)<td>{{ $fmt($report['totals'][$key]) }}</td>@endforeach<td>{{ $fmt($report['totals']['total']) }}</td></tr>
      </tfoot>
    </table>
    <div class="xfoot"><span>Showing {{ count($report['rows']) }} of {{ count($report['rows']) }}</span></div>
  @endif
</section>
@endsection
