@extends('layouts.client-portal', ['active' => 'quotes'])
@section('title', $quote->quote_number)
@section('content')
@php $cur = $quote->currency_code; $m = fn ($v) => \App\Services\Currency\Money::format($v, $cur); $canAnswer = $quote->status === 'sent' && auth()->user()->role?->code === 'client_admin'; @endphp
<a class="bk only-m" href="{{ route('portal.quotes.index') }}">@include('client._icon', ['n' => 'back', 's' => 15]){{ term_title('quote') }}</a>
<div><div class="cap">{{ term_title('quote') }}</div><h1 style="margin-top:5px">{{ term_title('quote') }}</h1></div>
<div class="grid split det">
    @include('client.quotes._list', ['items' => $list])
    <div class="card dt" style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:flex;justify-content:space-between;align-items:start;gap:10px;flex-wrap:wrap">
            <div><div class="mono">{{ $quote->quote_number }}@if ($quote->version_no > 1) · Version {{ $quote->version_no }}@endif</div><h1 style="font-size:21px;margin-top:5px">{{ $quote->serviceRequest?->title }}</h1></div>
            <div class="acts">@include('client._status', ['key' => $quote->status, 'label' => $quote->status === 'sent' ? 'Waiting for your answer' : ucfirst($quote->status)])
                @if ($quote->pdfAttachment)<a class="btn sm" href="{{ $quote->pdfAttachment->url }}" target="_blank" rel="noopener">@include('client._icon', ['n' => 'dl', 's' => 15])PDF</a>@endif</div>
        </div>
        @if ($quote->items->isNotEmpty())
        <div class="rt">
            <div class="hd" style="--cols:1fr 90px 110px 110px"><span>Description</span><span>Qty</span><span>Rate</span><span style="text-align:right">Total</span></div>
            @foreach ($quote->items as $it)
                <div class="rw" style="--cols:1fr 90px 110px 110px;padding:10px 16px"><span>{{ $it->description }}</span><span class="mu">{{ rtrim(rtrim($it->quantity, '0'), '.') }} {{ $it->unit }}</span><span class="mu">{{ $m($it->unit_rate) }}</span><b style="text-align:right;font-weight:600">{{ $m($it->line_total) }}</b></div>
            @endforeach
        </div>
        <div style="align-self:flex-end;width:min(300px,100%);display:flex;flex-direction:column;gap:7px">
            <div class="mu" style="display:flex;justify-content:space-between"><span>Subtotal</span><span>{{ $m($quote->subtotal) }}</span></div>
            @if ((float) $quote->discount_total)<div class="mu" style="display:flex;justify-content:space-between"><span>Discount</span><span>−{{ $m($quote->discount_total) }}</span></div>@endif
            <div class="mu" style="display:flex;justify-content:space-between"><span>Tax</span><span>{{ $m($quote->tax_total) }}</span></div>
            <div class="sep"></div>
            <div style="display:flex;justify-content:space-between;font:800 18px var(--font-display)"><span>Total</span><span>{{ $cur }} {{ $m($quote->total) }}</span></div>
        </div>
        @elseif (! $quote->pdfAttachment)
            <div class="mu">Total: <b>{{ $cur }} {{ $m($quote->total) }}</b></div>
        @endif
        @if ($quote->valid_until || $quote->terms)
        <div class="mu" style="padding:13px;border-radius:11px;background:var(--s2);line-height:1.5;font-size:12.5px;white-space:pre-line">@if ($quote->valid_until)Valid until {{ $quote->valid_until->format('j M Y') }}.@endif @if ($quote->terms){{ "\n" . $quote->terms }}@endif</div>
        @endif
        @if ($canAnswer)
            <div class="acts" style="justify-content:flex-end"><button type="button" class="btn dng" data-dialog="reject-dlg">Reject</button><button type="button" class="btn pri" data-dialog="accept-dlg">Accept {{ strtolower(term('quote')) }}</button></div>
        @elseif ($quote->status !== 'sent')
            <div class="mu" style="text-align:right;font-size:12px">This {{ strtolower(term('quote')) }} can no longer be accepted or rejected.</div>
        @endif
    </div>
</div>
@if ($canAnswer)
@push('dialogs')
<dialog id="accept-dlg"><form method="POST" action="{{ route('portal.quotes.accept', $quote) }}" data-once>@csrf<h2>Accept this {{ strtolower(term('quote')) }}?</h2><p class="mu">The work will be planned. Your name, the time and your device address are recorded with your answer.</p><div class="acts" style="justify-content:flex-end"><button type="button" class="btn" data-close>Not yet</button><button class="btn pri" type="submit">Accept {{ strtolower(term('quote')) }}</button></div></form></dialog>
<dialog id="reject-dlg"><form method="POST" action="{{ route('portal.quotes.reject', $quote) }}" data-once>@csrf<h2>Reject this {{ strtolower(term('quote')) }}?</h2><div><label for="rr">Reason (optional)</label><textarea id="rr" name="reason" class="in" maxlength="500" style="min-height:84px" placeholder="Tell us what to change"></textarea></div><div class="acts" style="justify-content:flex-end"><button type="button" class="btn" data-close>Back</button><button class="btn dng" type="submit">Reject {{ strtolower(term('quote')) }}</button></div></form></dialog>
@endpush
@endif
@endsection
