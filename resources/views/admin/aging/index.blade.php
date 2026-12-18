@extends('layouts.admin')
@section('title', 'Aging')

@section('content')
@php
  $base = strtoupper($tenant->base_currency);
  $fmt  = fn ($v) => \App\Services\Currency\Money::format($v, $base);
  $link = fn ($band, $client = null) => route('admin.aging.invoices', array_filter(['band' => $band, 'client_id' => $client]));
  $tone = ['current' => '', 'd1_30' => 'amb', 'd31_60' => 'amb', 'd61_90' => 'cor', 'over90' => 'cor'];
@endphp
<style>
  .ag-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .ag-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .ag-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .ag-stats span{white-space:nowrap}
  .ag-stats b{color:var(--ink);font-weight:700}
  .ag-stats b.amb{color:var(--amber)}.ag-stats b.cor{color:var(--red)}
  .ag-sub{font-size:12.5px;color:var(--muted);margin-top:4px;max-width:70ch;line-height:1.45}
  .ag-bar{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;align-items:center}
  .ag-in{height:36px;font-size:12.5px;font-weight:500;padding:0 12px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink)}
  .ag-btn{display:inline-flex;align-items:center;justify-content:center;height:36px;padding:0 14px;border-radius:10px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-size:13px;font-weight:600;text-decoration:none;cursor:pointer}
  .ag-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:6px 6px 4px}
  .ag-tw{overflow-x:auto}
  table.ag{width:100%;border-collapse:collapse}
  table.ag th{text-align:right;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  table.ag th.l,table.ag td.l{text-align:left}
  table.ag td{padding:8px 10px;border-top:1px solid var(--line);font-size:12.5px;font-weight:500;line-height:1.3;color:var(--ink);white-space:nowrap;vertical-align:middle;text-align:right;font-variant-numeric:tabular-nums}
  table.ag td.l{font-weight:700;font-variant-numeric:normal}
  table.ag td.z{color:var(--subtle)}
  table.ag td a{color:inherit;text-decoration:none;border-bottom:1px dotted var(--muted)}
  table.ag tbody tr:hover td{background:var(--fill2)}
  table.ag tbody tr:hover td:first-child{border-radius:8px 0 0 8px}
  table.ag tbody tr:hover td:last-child{border-radius:0 8px 8px 0}
  table.ag td.b{font-weight:700}
  table.ag tfoot td{border-top:1px solid var(--line);font-weight:700;padding:9px 10px}
  .ag-foot{display:flex;justify-content:space-between;padding:9px 10px 6px;font-size:11.5px;font-weight:500;color:var(--subtle)}
  .ag-empty{display:flex;flex-direction:column;align-items:center;gap:6px;padding:30px 16px;text-align:center}
  .ag-empty b{font-size:14px;font-weight:700;color:var(--ink)}
  .ag-back{color:var(--muted);font-size:12.5px;font-weight:600;text-decoration:none}
  .ag-back:hover{color:var(--ink)}
</style>

<div class="ag-head">
  <div>
    <h1>Aging</h1>
    @if (! empty($report['rows']))
      <div class="ag-stats">
        @foreach ($bands as $key => $label)
          <span><b class="{{ $tone[$key] ?? '' }}">{{ $base }} {{ $fmt($report['totals'][$key]) }}</b> {{ $key === 'current' ? 'current' : strtolower($label) . ' days' }}</span>
        @endforeach
      </div>
    @endif
    <div class="ag-sub">As of {{ \Carbon\Carbon::parse($report['today'])->format('d M Y') }}. Unpaid balances in {{ $base }}, by days past the due date.
      @if (collect($report['rows'])->isNotEmpty()) Converted at each document's rate.@endif</div>
  </div>
  @if ($canExport)
    <a class="ag-btn" href="{{ route('admin.aging.export', array_filter(['client_id' => $clientId])) }}">Export</a>
  @endif
</div>

<form method="GET" class="ag-bar">
  <select name="client_id" class="ag-in" onchange="this.form.submit()">
    <option value="">All clients</option>
    @foreach ($clients as $c)<option value="{{ $c->id }}" @selected($clientId === $c->id)>{{ $c->name }}</option>@endforeach
  </select>
</form>

<section class="ag-card">
  @if (empty($report['rows']))
    <div class="ag-empty"><b>No unpaid invoices.</b></div>
  @else
    <div class="ag-tw">
    <table class="ag">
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
    </div>
    <div class="ag-foot"><span>Showing {{ count($report['rows']) }} of {{ count($report['rows']) }}</span></div>
  @endif
</section>
@endsection
