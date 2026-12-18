@extends('layouts.admin')
@section('title', 'SLA policies')

@section('content')
@include('layouts._page_ui')
<style>
  .grid-head,.grid-row{display:grid;gap:16px;align-items:center;grid-template-columns:var(--cols)}
  .grid-head{padding:12px 20px 8px;font:600 9.5px var(--font-body);letter-spacing:.1em;text-transform:uppercase;color:var(--subtle)}
  .grid-row{padding:16px 20px;border-top:1px solid var(--ln)}
  .grid-row:hover{background:var(--fill2)}

  .pri-name{font:700 13px var(--font-body);color:var(--ink)}
  .pri-default{font:500 11.5px var(--font-body);color:var(--muted);margin-top:3px}
  .pri-err{color:var(--red);font:600 11.5px/1.3 var(--font-body);margin-top:6px}

  .dhm{display:flex;align-items:center;gap:6px}
  .dhm input{width:100%;min-width:0;max-width:64px;height:36px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);padding:0 8px;text-align:center;font:500 13px var(--font-body);color:var(--ink);outline:0}
  .dhm input:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
  .dhm input.err{border-color:var(--red)}
  .dhm input:disabled{background:var(--field);color:var(--subtle)}
  .dhm .unit{color:var(--muted);font:600 12px var(--font-body)}

  .bh-sub{display:block;max-width:200px}

  .foot-note{color:var(--muted);font:500 12px/1.5 var(--font-body);padding:14px 20px;border-top:1px solid var(--ln)}
  .xfa{display:flex;gap:8px;justify-content:flex-end;padding:14px 20px;border-top:1px solid var(--ln)}

  @media (max-width:900px){
    .grid-head{display:none}
    .grid-row{grid-template-columns:1fr;gap:12px}
    .dhm::before{content:attr(data-label);flex:0 0 78px;color:var(--muted);font:600 11px var(--font-body);text-transform:uppercase;letter-spacing:.08em}
    .dhm input{max-width:72px}
  }
</style>

<div class="xph">
  <div class="xph-t">
    <h1>SLA policies</h1>
    <div class="xsub">Response is met when the technician punches in on site. Resolution is met at the quality check.</div>
  </div>
</div>

{{-- Category picker (reloads the grid) --}}
<div class="xbar">
  <select class="xin" style="width:auto;min-width:240px" onchange="window.location = '?category_id=' + this.value" aria-label="Category">
    <option value="default" @selected($scope === 'default')>Company default</option>
    @foreach ($categories as $c)
      <option value="{{ $c->id }}" @selected((string) $scope === (string) $c->id)>{{ $c->name }} ({{ $c->code }})</option>
    @endforeach
  </select>
</div>

@php
    $isCat = $categoryId !== null;
    // Columns differ between Company default (4 cols) and Category (5 cols with "Scope")
    $gridCols = $isCat ? '220px 140px 1fr 1fr 200px' : '160px 1fr 1fr 220px';

    // Pretty "Default: 1 hour / 4 hours" formatter
    $fmt = function ($mins) {
        if ($mins >= 1440 && $mins % 1440 === 0) return ($mins/1440).' '.\Illuminate\Support\Str::plural('day',  $mins/1440);
        if ($mins >= 60   && $mins % 60   === 0) return ($mins/60)  .' '.\Illuminate\Support\Str::plural('hour', $mins/60);
        return $mins.' min';
    };
@endphp

<form method="POST" action="{{ route('admin.sla-policies.save-all') }}">
  @csrf
  <input type="hidden" name="category_id" value="{{ $categoryId }}">

  <section class="xc" style="--cols: {{ $gridCols }}">
    <div class="grid-head">
      <div>Priority</div>
      @if ($isCat) <div>Scope</div> @endif
      <div>Response</div>
      <div>Resolution</div>
      <div>Hours</div>
    </div>

    @foreach ($priorities as $key => $label)
      @php
        $row  = $editable[$key];
        $useD = (bool) old("rows.$key.use_default", $row['use_default']);
        $resp = $row['response_minutes'];
        $resn = $row['resolution_minutes'];

        $rD = intdiv($resp, 1440); $rH = intdiv($resp % 1440, 60); $rM = $resp % 60;
        $nD = intdiv($resn, 1440); $nH = intdiv($resn % 1440, 60); $nM = $resn % 60;

        $defaultLabel = $fmt($row['base_response']).' / '.$fmt($row['base_resolution']);
        $err = $errors->first("rows.$key");
      @endphp

      <div class="grid-row">
        <div>
          <div class="pri-name">{{ $label }}</div>
          @if ($isCat)
            <div class="pri-default">Default: {{ $defaultLabel }}</div>
          @endif
          @if ($err)<div class="pri-err">{{ $err }}</div>@endif
        </div>

        @if ($isCat)
          <div>
            <label class="xchk">
              <input type="hidden" name="rows[{{ $key }}][use_default]" value="0">
              <input type="checkbox" class="use-default" name="rows[{{ $key }}][use_default]" value="1" @checked($useD)>
              <span><b>Use default</b></span>
            </label>
          </div>
        @endif

        <div class="dhm" data-label="Response">
          <input type="number" name="rows[{{ $key }}][response_d]" min="0" max="365" value="{{ old("rows.$key.response_d", $rD) }}" class="val-input {{ $err ? 'err' : '' }}" aria-label="Response days">
          <span class="unit">d</span>
          <input type="number" name="rows[{{ $key }}][response_h]" min="0" max="23"  value="{{ old("rows.$key.response_h", $rH) }}"  class="val-input {{ $err ? 'err' : '' }}" aria-label="Response hours">
          <span class="unit">h</span>
          <input type="number" name="rows[{{ $key }}][response_m]" min="0" max="59"  value="{{ old("rows.$key.response_m", $rM) }}"  class="val-input {{ $err ? 'err' : '' }}" aria-label="Response minutes">
          <span class="unit">m</span>
        </div>

        <div class="dhm" data-label="Resolution">
          <input type="number" name="rows[{{ $key }}][resolution_d]" min="0" max="365" value="{{ old("rows.$key.resolution_d", $nD) }}" class="val-input {{ $err ? 'err' : '' }}" aria-label="Resolution days">
          <span class="unit">d</span>
          <input type="number" name="rows[{{ $key }}][resolution_h]" min="0" max="23"  value="{{ old("rows.$key.resolution_h", $nH) }}"  class="val-input {{ $err ? 'err' : '' }}" aria-label="Resolution hours">
          <span class="unit">h</span>
          <input type="number" name="rows[{{ $key }}][resolution_m]" min="0" max="59"  value="{{ old("rows.$key.resolution_m", $nM) }}"  class="val-input {{ $err ? 'err' : '' }}" aria-label="Resolution minutes">
          <span class="unit">m</span>
        </div>

        <div>
          <label class="xchk">
            <input type="hidden" name="rows[{{ $key }}][uses_business_hours]" value="0">
            <input type="checkbox" name="rows[{{ $key }}][uses_business_hours]" value="1"
                   @checked(old("rows.$key.uses_business_hours", $row['uses_business_hours']))
                   onchange="toggleHint(this)">
            <span>
              <b>Business hours</b>
              <small class="bh-sub" style="display:{{ old("rows.$key.uses_business_hours", $row['uses_business_hours']) ? 'block' : 'none' }}">
                Only open time counts, so 1 day here means 24 open hours.
              </small>
            </span>
          </label>
        </div>
      </div>
    @endforeach

    <div class="foot-note">
      Contract SLAs, when they arrive, take priority over this table. A policy change affects only clocks that start afterwards.
    </div>

    <div class="xfa">
      <button type="submit" class="xb pri">Save</button>
    </div>
  </section>
</form>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
<script>
function toggleHint(cb) {
  const sub = cb.closest('label').querySelector('.bh-sub');
  if (sub) sub.style.display = cb.checked ? 'block' : 'none';
}

// "Use default" greys out the row's d/h/m inputs
document.querySelectorAll('.use-default').forEach(cb => {
  const row = cb.closest('.grid-row');
  function sync() {
    row.querySelectorAll('.val-input').forEach(i => {
      i.disabled = cb.checked;
      i.style.opacity = cb.checked ? .5 : 1;
      if (cb.checked) i.value = 0;
    });
  }
  cb.addEventListener('change', sync);
  sync();
});

@if (session('success'))
  Swal.fire({toast:true,position:'top-end',icon:'success',title:@json(session('success')),showConfirmButton:false,timer:2500});
@endif
</script>
@endsection
