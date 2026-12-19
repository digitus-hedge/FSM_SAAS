{{-- $rows: a collection of ServiceRequest with site loaded --}}
<div class="rt card">
    <div class="hd" style="--cols:1.9fr 1.1fr 130px 110px 20px"><span>{{ term_cap('service_request') }}</span><span>{{ term_cap('site') }}</span><span>Status</span><span>Date</span><span></span></div>
    @forelse ($rows as $sr)
        <a class="rw" style="--cols:1.9fr 1.1fr 130px 110px 20px" href="{{ route('portal.requests.show', $sr) }}">
            <span class="c1"><span class="mono">{{ $sr->sr_number }}</span><b>{{ $sr->title }}</b></span>
            <span class="mu">{{ $sr->site?->name }}</span>
            <span>@include('client._status', ['key' => $sr->clientStatusKey(), 'label' => $sr->clientStatusLabel()])</span>
            <span class="mu">{{ $sr->created_at->format('j M Y') }}</span>
            <span class="sub">@include('client._icon', ['n' => 'chev', 's' => 15])</span>
        </a>
    @empty
        <div class="empty">No {{ strtolower(term('service_request', 'plural')) }} yet.</div>
    @endforelse
</div>
