{{-- The range picker (spec 3.1) in the design's segmented style: the period chips only (a custom range still works through ?range=custom&start=&end=, but has no inputs here). $range is a DashboardRange. $inHero (optional) puts it inside the hero. --}}
@php $chips = ['today' => 'Today', 'last7' => '7 days', 'last30' => '30 days', 'thismonth' => 'This month', 'lastmonth' => 'Last month']; @endphp
<div class="dx-fbar {{ ! empty($inHero) ? 'in-hero' : '' }}">
  <div class="gseg" role="group" aria-label="Period">
    @foreach ($chips as $key => $label)
      <a class="dx-chip {{ $range->key === $key ? 'on' : '' }}" href="{{ route('tenant.dashboard', ['range' => $key]) }}">{{ $label }}</a>
    @endforeach
  </div>
  @unless ($range->isDefault())<span class="dx-fnote"><a href="{{ route('tenant.dashboard') }}">Reset</a></span>@endunless
</div>
@if ($range->notice)<div class="dx-notice" role="status">{{ $range->notice }}</div>@endif
