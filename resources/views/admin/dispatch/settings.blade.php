@extends('layouts.admin')
@section('title', 'Dispatch settings')

@section('content')
@include('layouts._page_ui')

@php
  $weights = [
    'w_skill'        => ['Skill match', 'Has the skill for the request category.'],
    'w_availability' => ['Availability', 'No other job near the chosen arrival time.'],
    'w_workload'     => ['Workload', 'Fewer scheduled minutes in the next 7 days.'],
    'w_proximity'    => ['Proximity', 'Closer to the site, from the last punch or home base.'],
    'w_first_fix'    => ['First-time fix', 'Share of finished jobs with no rework.'],
  ];
  $workload = [
    'job_minutes'          => ['Minutes counted for each scheduled job', 'Used for workload and for clash checks. Default 120.', 15, 1440, $s->job_minutes],
    'workload_green_below' => ['Green below', "Percent of the week's capacity. Default 60.", 1, 100, $s->workload_green_below ?? 60],
    'workload_amber_up_to' => ['Amber up to', 'Above this the technician shows red. Default 90.', 2, 200, $s->workload_amber_up_to ?? 90],
  ];
@endphp

<div class="xph">
  <div class="xph-t">
    <h1>Dispatch settings</h1>
    <div class="xsub">How technicians are ranked when you assign a request. These are suggestions only; you can always choose anyone.</div>
  </div>
  <div class="xacts">
    <button type="submit" form="dsp-form" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <span>Save changes</span>
    </button>
  </div>
</div>

@if (session('dispatch_saved'))<div class="xok">{{ session('dispatch_saved') }}</div>@endif

<section class="xc" style="padding:14px 16px">
  <form method="POST" action="{{ route('dispatch.settings.update') }}" id="dsp-form" class="xsf">
    @csrf @method('PUT')

    <div class="xgrp">Ranking weights</div>
    @foreach ($weights as $name => [$label, $help])
      <div class="xfr">
        <label for="{{ $name }}">{{ $label }}<small>{{ $help }}</small></label>
        <input class="xin dsp-w" type="number" min="0" max="100" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $s->$name) }}" required>
        @error($name)<div class="xerr">{{ $message }}</div>@enderror
      </div>
    @endforeach
    <div class="xfr">
      <label>Total<small>They do not have to add up to 100; each is counted in proportion.</small></label>
      <div style="font:700 13px var(--font-display);color:var(--ink)" id="dsp-sum">0</div>
    </div>

    <div class="xgrp">Workload</div>
    @foreach ($workload as $name => [$label, $help, $min, $max, $val])
      <div class="xfr">
        <label for="{{ $name }}">{{ $label }}<small>{{ $help }}</small></label>
        <input class="xin" type="number" min="{{ $min }}" max="{{ $max }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $val) }}" required>
        @error($name)<div class="xerr">{{ $message }}</div>@enderror
      </div>
    @endforeach
  </form>
</section>

<script>
(function () {
  const sum = document.getElementById('dsp-sum');
  const inputs = document.querySelectorAll('.dsp-w');
  function update() {
    let t = 0; inputs.forEach(i => t += parseInt(i.value || '0', 10) || 0);
    sum.textContent = t;
  }
  inputs.forEach(i => i.addEventListener('input', update));
  update();
})();
</script>
@endsection
