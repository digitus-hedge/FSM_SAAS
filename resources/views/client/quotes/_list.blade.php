<div class="card ls" style="padding:8px">
    @forelse ($items as $x)
        <a href="{{ route('portal.quotes.show', $x) }}" style="display:flex;flex-direction:column;gap:5px;padding:13px 14px;border-radius:12px;{{ isset($quote) && $quote->id === $x->id ? 'background:var(--bsoft)' : '' }}">
            <div style="display:flex;justify-content:space-between;gap:8px"><span class="mono">{{ $x->quote_number }}</span>@include('client._status', ['key' => $x->status, 'label' => $x->status === 'sent' ? 'Waiting for you' : ucfirst($x->status)])</div>
            <b>{{ $x->serviceRequest?->title }}</b>
            <span class="mu" style="font-size:12px">{{ $x->currency_code }} {{ \App\Services\Currency\Money::format($x->total, $x->currency_code) }}@if ($x->valid_until && $x->status === 'sent') · valid to {{ $x->valid_until->format('j M') }}@endif</span>
        </a>
    @empty
        <div class="empty">No {{ strtolower(term('quote', 'plural')) }} yet.</div>
    @endforelse
</div>
