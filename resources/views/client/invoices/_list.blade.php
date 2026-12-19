<div class="rt card ls">
    <div class="hd" style="--cols:1.6fr .8fr .9fr 110px 20px"><span>{{ term_cap('invoice') }}</span><span>Due</span><span>Balance</span><span>Status</span><span></span></div>
    @forelse ($items as $x)
        <a class="rw" style="--cols:1.6fr .8fr .9fr 110px 20px;{{ isset($invoice) && $invoice->id === $x->id ? 'background:var(--bsoft)' : '' }}" href="{{ route('portal.invoices.show', $x) }}">
            <span class="c1"><span class="mono">{{ $x->invoice_number }}</span><b>{{ $x->serviceRequest?->title }}</b></span>
            <span class="mu">{{ $x->due_date?->format('j M Y') }}</span>
            <span>{{ $x->currency_code }} {{ \App\Services\Currency\Money::format($x->balance, $x->currency_code) }}</span>
            <span>@include('client._status', ['key' => $x->status, 'label' => ucwords(str_replace('_', ' ', $x->status))])</span>
            <span class="sub">@include('client._icon', ['n' => 'chev', 's' => 15])</span>
        </a>
    @empty
        <div class="empty">No {{ strtolower(term('invoice', 'plural')) }} yet.</div>
    @endforelse
</div>
