{{-- One figure (Role-Dashboards spec 3.5). $label, $value (null = "No data yet"), $hint, optional $href, $badge ({text,up,good}), $tone (good|warn|bad), $now (true for a "Now" figure), $days (for the badge tooltip). --}}
@php $tag = ! empty($href) ? 'a' : 'div'; @endphp
<{{ $tag }} @if (! empty($href)) href="{{ $href }}" @endif class="card dx-kpi dx-tile {{ ! empty($href) ? 'lnk' : '' }}">
  <div class="t"><span>{{ $label }}</span>@if (! empty($now))<span class="dx-now">Now</span>@endif</div>
  <div class="vr">
    @if ($value === null)
      <span class="dx-nodata">No data yet</span>
    @else
      <span class="v tnum {{ $tone ?? '' }}">{{ $value }}</span>
    @endif
    @if (! empty($badge))
      <span class="dx-d {{ $badge['good'] ? 'up' : 'dn' }}" title="Compared with the previous {{ $days ?? '' }} days">{{ $badge['up'] ? '▲' : '▼' }} {{ $badge['text'] }}</span>
    @endif
  </div>
  <div class="s">{{ $hint ?? '' }}</div>
</{{ $tag }}>
