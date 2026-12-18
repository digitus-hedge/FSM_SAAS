@extends('layouts.admin')
@section('title', ($mode === 'create' ? 'New' : 'Edit') . ' Expense Category')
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
  .xpre{position:relative;display:flex;align-items:center}
  .xpre .pf{position:absolute;left:12px;font:600 12px var(--font-body);color:var(--subtle);pointer-events:none}
  .xpre .xin{padding-left:46px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New Expense Category' : 'Edit Expense Category' }}</h1>
    <div class="xsub">Define a type of expense technicians can log against a service request.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.expense-categories.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST"
      action="{{ $mode === 'create'
                   ? route('admin.expense-categories.store')
                   : route('admin.expense-categories.update', $category) }}"
      class="xc xform">
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  <div class="xsec">
    <div class="xsec-t">Basic</div>
    <div class="xsec-s">Give the category a short, recognizable name.</div>

    <div class="xf">
      <label for="name">Name <span style="color:var(--red)">*</span></label>
      <input type="text" id="name" name="name" maxlength="100"
             value="{{ old('name', $category->name) }}" class="xin {{ $errors->has('name') ? 'bad' : '' }}"
             placeholder="e.g. Travel, Food, Hotel, Taxi, Materials">
      @error('name') <small class="er">{{ $message }}</small> @enderror
    </div>

    @php($currencyCode = auth()->user()->tenant?->currency_code ?? config('app.currency', 'USD'))
    <div class="xf">
      <label for="default_unit_rate">Default unit rate</label>
      <div class="xpre">
        <span class="pf">{{ $currencyCode }}</span>
        <input type="number" id="default_unit_rate" name="default_unit_rate"
               step="0.01" min="0"
               value="{{ old('default_unit_rate', $category->default_unit_rate) }}" class="xin {{ $errors->has('default_unit_rate') ? 'bad' : '' }}"
               placeholder="0.00">
      </div>
      <small>Base currency: {{ $currencyCode }}</small>
      @error('default_unit_rate') <small class="er">{{ $message }}</small> @enderror
    </div>
  </div>

  <div class="xsec">
    <div class="xsec-t">Behavior</div>
    <div class="xsec-s">How this category behaves when added to a service request.</div>

    <label class="xsw">
      <input type="hidden" name="is_billable_default" value="0">
      <input type="checkbox" name="is_billable_default" value="1"
             {{ old('is_billable_default', $category->is_billable_default) ? 'checked' : '' }}>
      <span class="trk"></span>
      <span>
        <b>Billable to client by default</b>
        <small>Expenses added under this category are flagged as billable unless the technician unchecks it.</small>
      </span>
    </label>

    <label class="xsw">
      <input type="hidden" name="requires_receipt" value="0">
      <input type="checkbox" name="requires_receipt" value="1"
             {{ old('requires_receipt', $category->requires_receipt) ? 'checked' : '' }}>
      <span class="trk"></span>
      <span>
        <b>Requires receipt attachment</b>
        <small>Technicians must attach a photo or PDF of the receipt before the expense can be submitted.</small>
      </span>
    </label>
  </div>

  <div class="xfa">
    <a href="{{ route('admin.expense-categories.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      <span>{{ $mode === 'create' ? 'Create category' : 'Save changes' }}</span>
    </button>
  </div>
</form>
@endsection
