@extends('layouts.admin')
@section('title', 'Vendor spend')

@section('content')
@include('layouts._page_ui')
<style>
  .xbar form select.xin,.xbar form input.xin{width:auto;height:36px;min-width:150px}
  .xtbl tfoot td{border-top:1px solid var(--ln);font:700 12.5px var(--font-body);padding:9px 10px;color:var(--ink)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Vendor spend</h1>
    <div class="xsub">Approved expenses of vendor technicians, in {{ $currency }}. Your own technicians are not included.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.vendor-spend.export', request()->query()) }}" class="xb">Export to Excel</a>
  </div>
</div>

<div class="xbar">
  <form method="GET">
    <select name="vendor" class="xin" aria-label="Vendor"><option value="">All vendors</option>@foreach ($vendors as $v)<option value="{{ $v->id }}" @selected(request('vendor') == $v->id)>{{ $v->name }}</option>@endforeach</select>
    <input type="month" name="month" class="xin" value="{{ request('month') }}" aria-label="Month">
    <button class="xb">Filter</button>
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead><tr><th>Vendor</th><th>Month</th><th>Client</th><th class="r">Spend ({{ $currency }})</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
      <tr><td>{{ $r->vendor }}</td><td>{{ $r->month }}</td><td>{{ $r->client ?? '—' }}</td><td class="r">{{ number_format((float) $r->total, 2) }}</td></tr>
    @empty
      <tr><td colspan="4" class="xempty">No vendor expenses yet.</td></tr>
    @endforelse
    </tbody>
    @if ($rows->isNotEmpty())<tfoot><tr><td colspan="3">Total</td><td class="r">{{ number_format((float) $total, 2) }}</td></tr></tfoot>@endif
  </table>
</section>
@endsection
