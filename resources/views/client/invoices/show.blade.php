@extends('layouts.client-portal', ['active' => 'invoices'])
@section('title', $invoice->invoice_number)
@section('content')
@php $cur = $invoice->currency_code; $m = fn ($v) => \App\Services\Currency\Money::format($v, $cur); @endphp
<a class="bk" href="{{ route('portal.invoices.index') }}">@include('client._icon', ['n' => 'back', 's' => 15]){{ term_title('invoice') }}</a>
<div class="tb"><div><div class="cap">{{ term_title('invoice') }}</div><h1 style="margin-top:5px">{{ $invoice->invoice_number }}</h1><div class="rs"><span>{{ $invoice->serviceRequest?->title }}</span><span>Due {{ $invoice->due_date?->format('j M Y') }}</span></div></div>
    <div class="acts">@include('client._status', ['key' => $invoice->status, 'label' => ucwords(str_replace('_', ' ', $invoice->status))])<a class="btn" href="{{ route('portal.invoices.pdf', $invoice) }}" target="_blank" rel="noopener">@include('client._icon', ['n' => 'dl', 's' => 16])Download PDF</a></div></div>
<div class="grid g2b">
<div class="card" style="padding:20px;display:flex;flex-direction:column;gap:14px">
    <div class="rt"><div class="hd" style="--cols:1fr 90px 110px 110px"><span>Description</span><span>Qty</span><span>Rate</span><span style="text-align:right">Total</span></div>
        @foreach ($invoice->items as $it)<div class="rw" style="--cols:1fr 90px 110px 110px;padding:10px 16px"><span>{{ $it->description }}</span><span class="mu">{{ rtrim(rtrim($it->quantity, '0'), '.') }} {{ $it->unit }}</span><span class="mu">{{ $m($it->unit_rate) }}</span><b style="text-align:right;font-weight:600">{{ $m($it->line_total) }}</b></div>@endforeach</div>
    <div style="align-self:flex-end;width:min(300px,100%);display:flex;flex-direction:column;gap:7px">
        <div class="mu" style="display:flex;justify-content:space-between"><span>Subtotal</span><span>{{ $m($invoice->subtotal) }}</span></div>
        @if ((float) $invoice->discount_total)<div class="mu" style="display:flex;justify-content:space-between"><span>Discount</span><span>−{{ $m($invoice->discount_total) }}</span></div>@endif
        <div class="mu" style="display:flex;justify-content:space-between"><span>Tax</span><span>{{ $m($invoice->tax_total) }}</span></div>
        <div class="sep"></div>
        <div style="display:flex;justify-content:space-between;font-weight:700"><span>Total</span><span>{{ $cur }} {{ $m($invoice->total) }}</span></div>
        <div style="display:flex;justify-content:space-between;font:800 18px var(--font-display)"><span>Balance due</span><span>{{ $cur }} {{ $m($invoice->balance) }}</span></div>
    </div>
</div>
@if (! empty($invoice->bank_snapshot_json))
<div class="card" style="padding:18px;display:flex;flex-direction:column;gap:8px"><h2>Pay by bank transfer</h2>
    @foreach ($invoice->bank_snapshot_json as $k => $v)<div><span class="sub">{{ $k === 'bank_details' ? '' : ucwords(str_replace('_', ' ', $k)) }}</span> <span style="white-space:pre-line">{{ $v }}</span></div>@endforeach
    <div class="sub" style="font-size:12px">Reference {{ $invoice->invoice_number }}</div></div>
@endif
</div>
@endsection
