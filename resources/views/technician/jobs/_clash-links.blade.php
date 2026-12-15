{{-- After a refused accept or reschedule: the clashing accepted jobs, each with a link to its Reschedule form, and the next free time. --}}
@if (session('clashes'))
<div style="margin-top:10px;padding:10px 12px;border-radius:12px;border:1px solid var(--line);background:#fff">
    @foreach (session('clashes') as $c)
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:13px;padding:3px 0">
            <span><b>{{ $c['number'] }}</b> &middot; {{ $c['site'] }}<br><span class="sub">{{ $c['at'] }}</span></span>
            <a href="{{ $c['url'] }}" class="btn" style="width:auto;padding:6px 12px">Change its time</a>
        </div>
    @endforeach
    @if (session('free_at'))
        <button type="button" class="btn dark block use-free" style="margin-top:8px" data-free="{{ session('free_at') }}">
            Use the next free time ({{ \Carbon\Carbon::parse(session('free_at'))->format('D, j M \a\t g:ia') }})
        </button>
    @endif
</div>
@endif
