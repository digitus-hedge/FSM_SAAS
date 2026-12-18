{{-- The range picker (spec 3.1) in the design's segmented style. $range is a DashboardRange. $inHero (optional) puts it inside the hero. --}}
@php $chips = ['today' => 'Today', 'last7' => '7 days', 'last30' => '30 days', 'thismonth' => 'This month', 'lastmonth' => 'Last month']; @endphp
<form method="GET" action="{{ route('tenant.dashboard') }}" class="dx-fbar {{ ! empty($inHero) ? 'in-hero' : '' }}">
  <div class="gseg" role="group" aria-label="Period">
    @foreach ($chips as $key => $label)
      <a class="dx-chip {{ $range->key === $key ? 'on' : '' }}" href="{{ route('tenant.dashboard', ['range' => $key]) }}">{{ $label }}</a>
    @endforeach
  </div>
  <input type="hidden" name="range" value="custom">
  <span class="dx-dates">
    <input type="date" name="start" value="{{ $range->key === 'custom' ? $range->from->format('Y-m-d') : '' }}" class="dx-date" max="{{ now($range->tz)->format('Y-m-d') }}" aria-label="Start date" required>
    <span class="dx-to">to</span>
    <input type="date" name="end" value="{{ $range->key === 'custom' ? $range->to->format('Y-m-d') : '' }}" class="dx-date" max="{{ now($range->tz)->format('Y-m-d') }}" aria-label="End date" required>
    <button type="submit" class="dx-b p" style="min-height:30px;padding:0 12px">Apply</button>
  </span>
  <span class="dx-fnote">
    <span>{{ $range->from->format('j M Y') }} – {{ $range->to->format('j M Y') }} · {{ $range->days() }} {{ \Illuminate\Support\Str::plural('day', $range->days()) }}</span>
    @unless ($range->isDefault())<a href="{{ route('tenant.dashboard') }}">Reset</a>@endunless
  </span>
</form>
@if ($range->notice)<div class="dx-notice" role="status">{{ $range->notice }}</div>@endif
