@extends('layouts.admin')
@section('title', ($mode === 'create' ? 'New' : 'Edit') . ' Hold Reason')
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:760px}
  .xsec{padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ln)}
  .xsec:last-of-type{border-bottom:0;margin-bottom:0;padding-bottom:0}
  .xsec-t{font:700 14px var(--font-display);color:var(--ink);margin-bottom:3px}
  .xsec-s{font:500 12px var(--font-body);color:var(--muted);margin-bottom:14px}
  .xsw{display:flex;align-items:flex-start;gap:14px;padding:13px 14px;background:var(--fill2);border:1px solid var(--ln);border-radius:10px;margin-bottom:10px;cursor:pointer}
  .xsw:last-child{margin-bottom:0}
  .xsw input[type=checkbox]{position:absolute;opacity:0;pointer-events:none}
  .xsw .trk{position:relative;flex-shrink:0;width:36px;height:20px;background:var(--track);border:1px solid var(--ln);border-radius:999px;transition:background .15s;margin-top:1px}
  .xsw .trk::after{content:'';position:absolute;top:1px;left:1px;width:16px;height:16px;background:var(--surface);border-radius:50%;transition:transform .15s;box-shadow:0 1px 2px rgba(0,0,0,.18)}
  .xsw input:checked ~ .trk{background:var(--btn);border-color:var(--acc)}
  .xsw input:checked ~ .trk::after{transform:translateX(16px)}
  .xsw input:focus-visible ~ .trk{box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 22%,transparent)}
  .xsw b{display:block;font:600 12.5px var(--font-body);color:var(--ink)}
  .xsw small{display:block;font:500 11.5px/1.4 var(--font-body);color:var(--muted);margin-top:2px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New Hold Reason' : 'Edit Hold Reason' }}</h1>
    <div class="xsub">Define why work on a service request may be paused.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.hold-reasons.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST"
      action="{{ $mode === 'create'
                   ? route('admin.hold-reasons.store')
                   : route('admin.hold-reasons.update', $reason) }}"
      class="xc xform">
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  <div class="xsec">
    <div class="xsec-t">Basic</div>
    <div class="xsec-s">A short, recognizable label — this is what dispatchers pick from the dropdown.</div>

    <div class="xf">
      <label for="label">Reason label <span style="color:var(--red)">*</span></label>
      <input type="text" id="label" name="label" maxlength="120" required
             value="{{ old('label', $reason->label) }}" class="xin {{ $errors->has('label') ? 'bad' : '' }}"
             placeholder="e.g. Waiting for parts, Client unavailable, Permit pending">
      @error('label') <small class="er">{{ $message }}</small> @enderror
    </div>
  </div>

  <div class="xsec">
    <div class="xsec-t">Behavior</div>
    <div class="xsec-s">How this reason affects SLA tracking and operator input.</div>

    <label class="xsw">
      <input type="hidden" name="pauses_sla" value="0">
      <input type="checkbox" name="pauses_sla" value="1"
             {{ old('pauses_sla', $mode === 'edit' ? $reason->pauses_sla : false) ? 'checked' : '' }}>
      <span class="trk"></span>
      <span>
        <b>Pauses the SLA clock</b>
        <small>When a service request is placed on hold with this reason, response and resolution timers stop until the hold is cleared.</small>
      </span>
    </label>

    <label class="xsw">
      <input type="hidden" name="requires_note" value="0">
      <input type="checkbox" name="requires_note" value="1"
             {{ old('requires_note', $mode === 'edit' ? $reason->requires_note : false) ? 'checked' : '' }}>
      <span class="trk"></span>
      <span>
        <b>The technician must write a note</b>
        <small>Dispatcher must type an explanation (e.g. part number, callback time) before the hold can be saved.</small>
      </span>
    </label>
  </div>

  <div class="xfa">
    <a href="{{ route('admin.hold-reasons.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      <span>{{ $mode === 'create' ? 'Create reason' : 'Save changes' }}</span>
    </button>
  </div>
</form>
@endsection
