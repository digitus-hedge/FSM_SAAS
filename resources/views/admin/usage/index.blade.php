@extends('layouts.admin')
@section('title', 'Usage')

@section('content')
@include('layouts._page_ui')

<div class="xph">
    <div class="xph-t">
        <div class="xcap">{{ $planName ? $planName . ' plan · ' : '' }}{{ $periodLabel }}</div>
        <h1>Usage</h1>
        <div class="xsub">How much of your plan this workspace is using.</div>
    </div>
</div>

@foreach ($limits as $key => $row)
    @if ($row['warn_100'])
        <div class="xnote t-cor">
            <span>You've reached 100% of your plan's {{ strtolower($row['label']) }} limit.
            Nothing is blocked and work in progress continues. Contact Aiywah to upgrade.</span>
        </div>
    @elseif ($row['warn_80'])
        <div class="xnote t-amb">
            <span>You're at {{ $row['percent'] }}% of your plan's {{ strtolower($row['label']) }} limit.</span>
        </div>
    @endif
@endforeach

<section class="xc xc-l">
    <div class="xwl">
        @foreach ($limits as $key => $row)
            @php
                $unit = $key === 'storage' ? ' GB' : '';
                $pct = $row['percent'];
                $tone = $pct === null ? '' : ($pct >= 100 ? 't-cor' : ($pct >= 80 ? 't-amb' : 't-ok'));
            @endphp
            <div class="xwr">
                <div class="nm">
                    <b>{{ $row['label'] }}</b>
                    <small>{{ $row['used'] }}{{ $unit }} of {{ $row['limit'] !== null ? $row['limit'] . $unit : 'no limit' }}</small>
                </div>
                <div class="br">
                    @if ($pct === null)
                        <i class="xbarm none"></i>
                    @else
                        <i class="xbarm {{ $tone }}"><i style="width: {{ min($pct, 100) }}%"></i></i>
                    @endif
                </div>
                @if ($pct === null)
                    <b class="pc mu">No limit</b>
                @else
                    <b class="pc">{{ rtrim(rtrim(number_format($pct, 1), '0'), '.') }}%</b>
                @endif
            </div>
        @endforeach
    </div>
</section>

<section class="xc xc-l" style="margin-top:14px">
    <div class="xch" style="padding-left:2px;padding-right:2px">
        <div>
            <h3>Messages this month</h3>
            <small>Not counted against any plan limit. Shown for visibility only.</small>
        </div>
    </div>
    <div class="xwl">
        <div class="xwr" style="grid-template-columns:1fr auto">
            <div class="nm"><b>WhatsApp messages sent</b></div>
            <b class="pc">{{ number_format((int) $whatsappCount) }}</b>
        </div>
        <div class="xwr" style="grid-template-columns:1fr auto">
            <div class="nm"><b>Email messages sent</b></div>
            <b class="pc">{{ number_format((int) $emailCount) }}</b>
        </div>
    </div>
</section>
@endsection
