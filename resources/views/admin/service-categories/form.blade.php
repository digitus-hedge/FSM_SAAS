@extends('layouts.admin')
@section('title', $mode === 'create' ? 'New Category' : 'Edit Category')
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:860px}
  .xsec{padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ln)}
  .xsec:last-of-type{border-bottom:0;margin-bottom:0;padding-bottom:0}
  .xsec-t{font:700 14px var(--font-display);color:var(--ink);margin-bottom:3px}
  .xsec-s{font:500 12px var(--font-body);color:var(--muted);margin-bottom:14px}
  .xsec .xf+.xf{margin-top:16px}
  .xgrid{display:grid;grid-template-columns:1fr 1fr;gap:18px 20px}
  .xgrid .wide{grid-column:span 2}
  .xfg{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:2px}
  .xfc{display:flex;gap:12px;padding:13px 14px;border:1px solid var(--ln);border-radius:10px;background:var(--fill2);cursor:pointer;transition:border-color .12s}
  .xfc:hover{border-color:var(--muted)}
  .xfc:has(input:checked){border-color:var(--acc);background:color-mix(in srgb,var(--acc) 7%,var(--surface))}
  .xfc input[type=checkbox]{appearance:none;-webkit-appearance:none;width:18px;height:18px;border:1.5px solid var(--ln);border-radius:5px;cursor:pointer;position:relative;flex-shrink:0;background:var(--surface);margin:1px 0 0}
  .xfc input:checked{background:var(--btn);border-color:var(--acc)}
  .xfc input:checked::after{content:'';position:absolute;left:5px;top:1px;width:4px;height:9px;border:solid var(--btntx);border-width:0 2px 2px 0;transform:rotate(45deg)}
  .xfc b{display:block;font:600 12.5px var(--font-body);color:var(--ink)}
  .xfc small{display:block;font:500 11.5px/1.4 var(--font-body);color:var(--muted);margin-top:2px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
  #service_domain::-webkit-calendar-picker-indicator{display:none!important;opacity:0}
  #service_domain::-webkit-list-button{display:none!important}
  @media (max-width:720px){.xgrid,.xfg{grid-template-columns:1fr}.xgrid .wide{grid-column:auto}}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New service category' : 'Edit '.$category->name }}</h1>
    <div class="xsub">Proof rules, approval mode and checklist for one type of work.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.service-categories.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST"
  action="{{ $mode === 'create' ? route('admin.service-categories.store') : route('admin.service-categories.update', $category) }}"
  class="xc xform" novalidate>
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  {{-- SECTION 1: Identity --}}
  <div class="xsec">
    <div class="xsec-t">Identity</div>
    <div class="xsec-s">What this category is called and what domain it belongs to.</div>

    <div class="xgrid">
      <div class="xf">
        <label for="name">Name <span style="color:var(--red)">*</span></label>
        <input id="name" name="name" value="{{ old('name', $category->name) }}"
          maxlength="120" required minlength="2"
          class="xin {{ $errors->has('name') ? 'bad' : '' }}" />
        @error('name')<small class="er">{{ $message }}</small>@enderror
      </div>

      <div class="xf wide">
        <label for="service_domain">Service domain</label>
        <input id="service_domain" name="service_domain" value="{{ old('service_domain', $category->service_domain) }}"
          maxlength="80" list="domain-suggestions"
          class="xin {{ $errors->has('service_domain') ? 'bad' : '' }}" />
        <datalist id="domain-suggestions">
          <option value="Industrial Automation">
          <option value="PLC Programming">
          <option value="VFD Services">
          <option value="Maintenance">
          <option value="Commissioning">
        </datalist>
        @error('service_domain')<small class="er">{{ $message }}</small>
        @else<small>Optional grouping. Example: Industrial Automation</small>@enderror
      </div>
    </div>
  </div>

  {{-- SECTION 2: Approval --}}
  <div class="xsec">
    <div class="xsec-t">Approval</div>
    <div class="xsec-s">How a service request of this category becomes Approved.</div>

    <div class="xf">
      <label for="approval_mode">Approval mode <span style="color:var(--red)">*</span></label>
      <select id="approval_mode" name="approval_mode" required @disabled(! $mayEditApproval)
              class="xin {{ $errors->has('approval_mode') ? 'bad' : '' }}">
        @foreach ($approvalModes as $value => $label)
          <option value="{{ $value }}" @selected(old('approval_mode', $category->approval_mode ?? 'manual') === $value)
                  @disabled(! ($allowedModes[$value] ?? false) && ($category->approval_mode ?? 'manual') !== $value)>{{ $label }}{{ ($allowedModes[$value] ?? false) ? '' : ' (Not in your plan)' }}</option>
        @endforeach
      </select>
      <small>@if ($mayEditApproval) Modes outside your plan are not available. @else Only the Company Admin changes the approval mode. @endif</small>
      @error('approval_mode')<small class="er">{{ $message }}</small>@enderror
    </div>
  </div>

  {{-- SECTION 3: Proof rules --}}
  <div class="xsec">
    <div class="xsec-t">Proof rules</div>
    <div class="xsec-s">What technicians must capture before a job can be marked complete. Frozen on each SR at creation.</div>

    <div class="xfg">
      <label class="xfc">
        <input type="hidden" name="require_before_photo" value="0">
        <input type="checkbox" name="require_before_photo" value="1"
          @checked(old('require_before_photo', $category->require_before_photo))>
        <span>
          <b>Before photo</b>
          <small>Technician must capture a before-work photo.</small>
        </span>
      </label>

      <label class="xfc">
        <input type="hidden" name="require_after_photo" value="0">
        <input type="checkbox" name="require_after_photo" value="1"
          @checked(old('require_after_photo', $category->require_after_photo))>
        <span>
          <b>After photo</b>
          <small>Technician must capture an after-work photo.</small>
        </span>
      </label>

      <label class="xfc">
        <input type="hidden" name="require_signature" value="0">
        <input type="checkbox" name="require_signature" value="1"
          @checked(old('require_signature', $category->require_signature))>
        <span>
          <b>Customer signature</b>
          <small>Customer must sign on completion.</small>
        </span>
      </label>

      <label class="xfc" @unless ($formsOn) style="opacity:.55;cursor:not-allowed" @endunless>
        <input type="hidden" name="require_checklist" value="0">
        <input type="checkbox" name="require_checklist" value="1" @checked(old('require_checklist', $category->require_checklist)) @disabled(! $formsOn)>
        <span>
          <b>Checklist required @unless ($formsOn)<span style="font-weight:400;color:var(--muted)">(Not in your plan)</span>@endunless</b>
          <small>The technician must complete the checklist before punching out.</small>
        </span>
      </label>

      <label class="xfc">
        <input type="hidden" name="invoice_mandatory" value="0">
        <input type="checkbox" name="invoice_mandatory" value="1"
          @checked(old('invoice_mandatory', $category->invoice_mandatory))>
        <span>
          <b>Invoice mandatory</b>
          <small>SR cannot be marked Completed until an invoice exists.</small>
        </span>
      </label>
    </div>
  </div>

  {{-- SECTION 4: Checklist and batch --}}
  <div class="xsec">
    <div class="xsec-t">Checklist and batch</div>
    <div class="xsec-s">The form technicians fill in, and whether one request may cover many assets of a site.</div>
    @if ($formsOn)
      <div class="xf">
        <label for="active_form_template_id">Checklist template</label>
        <select id="active_form_template_id" name="active_form_template_id" class="xin">
          <option value="">None</option>
          @foreach ($templates as $tpl)
            <option value="{{ $tpl->id }}" @selected(old('active_form_template_id', $category->active_form_template_id) == $tpl->id)>{{ $tpl->name }}</option>
          @endforeach
        </select>
        <small>A new request takes the published version of this template.</small>
      </div>
    @endif
    @if ($depotOn && $formsOn)
      <div class="xf">
        <label for="intake_form_template_id">Workshop: intake checklist</label>
        <select id="intake_form_template_id" name="intake_form_template_id" class="xin"><option value="">None</option>
          @foreach ($templates as $tpl)<option value="{{ $tpl->id }}" @selected(old('intake_form_template_id', $category->intake_form_template_id) == $tpl->id)>{{ $tpl->name }}</option>@endforeach
        </select>
      </div>
      <div class="xf">
        <label for="return_form_template_id">Workshop: return checklist</label>
        <select id="return_form_template_id" name="return_form_template_id" class="xin"><option value="">None</option>
          @foreach ($templates as $tpl)<option value="{{ $tpl->id }}" @selected(old('return_form_template_id', $category->return_form_template_id) == $tpl->id)>{{ $tpl->name }}</option>@endforeach
        </select>
      </div>
    @endif
    <div class="xfg" style="margin-top:16px">
      @if ($depotOn)
        <label class="xfc">
          <input type="hidden" name="allow_depot_mode" value="0">
          <input type="checkbox" name="allow_depot_mode" value="1" @checked(old('allow_depot_mode', $category->allow_depot_mode))>
          <span><b>Allow service at the workshop</b><small>Equipment can be brought to your workshop.</small></span>
        </label>
      @endif
      <label class="xfc">
        <input type="hidden" name="allow_multi_asset_batch" value="0">
        <input type="checkbox" name="allow_multi_asset_batch" value="1" @checked(old('allow_multi_asset_batch', $category->allow_multi_asset_batch))>
        <span><b>Allow batch requests</b><small>One request may cover 2 to 200 assets of one site.</small></span>
      </label>
      <label class="xfc" @unless ($formsOn) style="opacity:.55;cursor:not-allowed" @endunless>
        <input type="hidden" name="require_per_asset_checklist" value="0">
        <input type="checkbox" name="require_per_asset_checklist" value="1" @checked(old('require_per_asset_checklist', $category->require_per_asset_checklist)) @disabled(! $formsOn)>
        <span><b>Checklist for each asset of a batch</b><small>Every asset in a batch needs its own checklist result.</small></span>
      </label>
    </div>
  </div>

  <div class="xfa">
    <a href="{{ route('admin.service-categories.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      <span>{{ $mode === 'create' ? 'Create category' : 'Save changes' }}</span>
    </button>
  </div>
</form>
@endsection
