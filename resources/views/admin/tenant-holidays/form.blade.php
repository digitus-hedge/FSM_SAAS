@extends('layouts.admin')
@section('title', ($mode === 'create' ? 'New' : 'Edit') . ' Holiday')
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:760px}
  .xsec{padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ln)}
  .xsec:last-of-type{border-bottom:0;margin-bottom:0;padding-bottom:0}
  .xsec-t{font:700 14px var(--font-display);color:var(--ink);margin-bottom:3px}
  .xsec-s{font:500 12px var(--font-body);color:var(--muted);margin-bottom:14px}
  .xsec .xf+.xf{margin-top:16px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New Holiday' : 'Edit Holiday' }}</h1>
    <div class="xsub">Add a non-working day so the SLA scheduler skips it.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.tenant-holidays.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST"
      action="{{ $mode === 'create'
                   ? route('admin.tenant-holidays.store')
                   : route('admin.tenant-holidays.update', $holiday) }}"
      class="xc xform">
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  <div class="xsec">
    <div class="xsec-t">Holiday details</div>
    <div class="xsec-s">Pick the date and give it a short name so staff can recognize it in the calendar.</div>

    <div class="xf">
      <label for="holiday_date">Date <span style="color:var(--red)">*</span></label>
      <input type="date" id="holiday_date" name="holiday_date" required
             value="{{ old('holiday_date', optional($holiday->holiday_date)->format('Y-m-d')) }}"
             class="xin {{ $errors->has('holiday_date') ? 'bad' : '' }}">
      <small>SLA timers won't run on this date.</small>
      @error('holiday_date') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
      <label for="name">Name <span style="color:var(--red)">*</span></label>
      <input type="text" id="name" name="name" maxlength="120" required
             value="{{ old('name', $holiday->name) }}" class="xin {{ $errors->has('name') ? 'bad' : '' }}"
             placeholder="e.g. Republic Day, Diwali, Christmas, Company anniversary">
      @error('name') <small class="er">{{ $message }}</small> @enderror
    </div>
  </div>

  <div class="xfa">
    <a href="{{ route('admin.tenant-holidays.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      <span>{{ $mode === 'create' ? 'Create holiday' : 'Save changes' }}</span>
    </button>
  </div>
</form>
@endsection
