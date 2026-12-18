@extends('layouts.admin')
@section('title', $mode === 'create' ? 'New Tax Rate' : 'Edit Tax Rate')
@section('hide_layout_errors', true)
@php
    $hasDefault = $hasDefault ?? false;
@endphp
@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:760px}
  .xsec{padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ln)}
  .xsec:last-of-type{border-bottom:0;margin-bottom:0;padding-bottom:0}
  .xsec-t{font:700 14px var(--font-display);color:var(--ink);margin-bottom:3px}
  .xsec-s{font:500 12px var(--font-body);color:var(--muted);margin-bottom:14px}
  .xgrid{display:grid;grid-template-columns:1fr 1fr;gap:18px 20px}
  .xgrid .wide{grid-column:span 2}
  .xrate{position:relative}
  .xrate .xin{padding-right:36px;font-size:15px;font-weight:700}
  .xrate::after{content:'%';position:absolute;right:14px;top:50%;transform:translateY(-50%);color:var(--muted);font:600 14px var(--font-body);pointer-events:none}
  .xqp{display:flex;gap:6px;flex-wrap:wrap;margin-top:2px}
  .xqp button{font:600 11px var(--font-body);padding:4px 10px;border-radius:999px;border:1px solid var(--ln);background:var(--surface);cursor:pointer;color:var(--muted)}
  .xqp button:hover{border-color:var(--acc);color:var(--ink)}
  .xwarn{font:500 11.5px var(--font-body);color:var(--amber);margin-top:4px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
  @media (max-width:720px){.xgrid{grid-template-columns:1fr}.xgrid .wide{grid-column:auto}}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New tax rate' : 'Edit '.$rate->name }}</h1>
    <div class="xsub">A tax rate you can pick on quote and invoice lines.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.tax-rates.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST"
      action="{{ $mode === 'create' ? route('admin.tax-rates.store') : route('admin.tax-rates.update', $rate) }}"
      class="xc xform" novalidate>
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  <div class="xsec">
    <div class="xsec-t">Rate</div>
    <div class="xsec-s">The name shown on documents and the percentage applied.</div>

    <div class="xgrid">
      <div class="xf">
        <label for="name">Name <span style="color:var(--red)">*</span></label>
        <input id="name" name="name" value="{{ old('name', $rate->name) }}"
               maxlength="80" required
               placeholder="e.g. GST 18%"
               class="xin {{ $errors->has('name') ? 'bad' : '' }}" />
        @error('name')<small class="er">{{ $message }}</small>
        @else<small>What appears on invoices and in dropdowns.</small>@enderror
      </div>

      <div class="xf">
        <label for="rate_percent">Rate <span style="color:var(--red)">*</span></label>
        <div class="xrate">
          <input type="number" id="rate_percent" name="rate_percent"
                 min="0" max="999.99" step="0.01" required
                 value="{{ old('rate_percent', $rate->rate_percent) }}"
                 class="xin {{ $errors->has('rate_percent') ? 'bad' : '' }}" />
        </div>
        @error('rate_percent')<small class="er">{{ $message }}</small>
        @else<small>Percentage from 0.00 to 999.99.</small>@enderror
        <div class="xqp">
          <button type="button" onclick="setRate(0)">0%</button>
          <button type="button" onclick="setRate(5)">5%</button>
          <button type="button" onclick="setRate(12)">12%</button>
          <button type="button" onclick="setRate(18)">18%</button>
          <button type="button" onclick="setRate(28)">28%</button>
        </div>
      </div>
    </div>
  </div>

  <div class="xsec">
    <div class="xsec-t">Default</div>
    <div class="xsec-s">The default rate pre-fills new line items.</div>

    <input type="hidden" name="is_default" value="0">
    <label class="xchk" for="is_default">
      <input type="checkbox" name="is_default" id="is_default" value="1" @checked(old('is_default', $rate->is_default))>
      <span>
        <b>Set as the default tax rate</b>
        @if ($hasDefault && !$rate->is_default)
          <div class="xwarn">⚠ Another rate is currently the default — ticking this will replace it.</div>
        @endif
      </span>
    </label>
  </div>

  <div class="xfa">
    <a href="{{ route('admin.tax-rates.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      <span>{{ $mode === 'create' ? 'Create tax rate' : 'Save changes' }}</span>
    </button>
  </div>
</form>

<script>
function setRate(val) {
  document.getElementById('rate_percent').value = val.toFixed(2);
}
</script>
@endsection
