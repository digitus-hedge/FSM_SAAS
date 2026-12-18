@extends('layouts.admin')
@section('title', ($mode === 'create' ? 'New' : 'Edit') . ' Vendor')
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:760px}
  .xsec{padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ln)}
  .xsec:last-of-type{border-bottom:0;margin-bottom:0;padding-bottom:0}
  .xsec-t{font:700 14px var(--font-display);color:var(--ink);margin-bottom:3px}
  .xsec-s{font:500 12px var(--font-body);color:var(--muted);margin-bottom:14px}
  .xf+.xf{margin-top:14px}
  .xr2{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:14px}
  .xr2 .xf+.xf{margin-top:0}
  @media (max-width:640px){.xr2{grid-template-columns:1fr}}
  textarea.xin{height:auto;min-height:90px;padding:10px 12px;resize:vertical}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New Vendor' : 'Edit Vendor' }}</h1>
    <div class="xsub">Record a subcontractor or supplier your field team works with.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.vendors.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST"
      action="{{ $mode === 'create'
                   ? route('admin.vendors.store')
                   : route('admin.vendors.update', $vendor) }}"
      class="xc xform">
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  <div class="xsec">
    <div class="xsec-t">Vendor identity</div>
    <div class="xsec-s">Who they are and how your tax records refer to them.</div>

    <div class="xf">
      <label for="name">Vendor name <span style="color:var(--red)">*</span></label>
      <input type="text" id="name" name="name" maxlength="180" required
             value="{{ old('name', $vendor->name) }}" class="xin {{ $errors->has('name') ? 'bad' : '' }}"
             placeholder="e.g. Siemens Industrial Services, Mehta Electricals, Rajesh Enterprises">
      @error('name') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
      <label for="tax_id">Tax ID / GSTIN</label>
      <input type="text" id="tax_id" name="tax_id" maxlength="60"
             value="{{ old('tax_id', $vendor->tax_id) }}" class="xin {{ $errors->has('tax_id') ? 'bad' : '' }}"
             placeholder="e.g. 29ABCDE1234F1Z5" style="text-transform:uppercase">
      <small>Optional. Shown on POs and reconciled against vendor invoices.</small>
      @error('tax_id') <small class="er">{{ $message }}</small> @enderror
    </div>
  </div>

  <div class="xsec">
    <div class="xsec-t">Primary contact</div>
    <div class="xsec-s">Who to call for quotes, scheduling and dispatch coordination.</div>

    <div class="xf">
      <label for="contact_name">Contact person</label>
      <input type="text" id="contact_name" name="contact_name" maxlength="150"
             value="{{ old('contact_name', $vendor->contact_name) }}" class="xin {{ $errors->has('contact_name') ? 'bad' : '' }}"
             placeholder="e.g. Rakesh Nair">
      @error('contact_name') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xr2">
      <div class="xf">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="190"
               value="{{ old('email', $vendor->email) }}" class="xin {{ $errors->has('email') ? 'bad' : '' }}"
               placeholder="sales@example.com">
        @error('email') <small class="er">{{ $message }}</small> @enderror
      </div>

      <div class="xf">
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" maxlength="40"
               value="{{ old('phone', $vendor->phone) }}" class="xin {{ $errors->has('phone') ? 'bad' : '' }}"
               placeholder="+91 98765 43210">
        @error('phone') <small class="er">{{ $message }}</small> @enderror
      </div>
    </div>
  </div>

  <div class="xsec">
    <div class="xsec-t">Status &amp; notes</div>
    <div class="xsec-s">Keep private remarks for your team — payment terms, past issues, speciality.</div>

    <div class="xf">
      <label for="status">Status <span style="color:var(--red)">*</span></label>
      <select id="status" name="status" class="xin {{ $errors->has('status') ? 'bad' : '' }}" required>
        <option value="active"    @selected(old('status', $vendor->status) === 'active')>Active — appears in vendor pickers</option>
        <option value="suspended" @selected(old('status', $vendor->status) === 'suspended')>Suspended — hidden from new SRs/POs</option>
      </select>
      @error('status') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
      <label class="xchk">
        <input type="hidden" name="default_may_log_expenses" value="0">
        <input type="checkbox" name="default_may_log_expenses" value="1" @checked(old('default_may_log_expenses', $vendor->default_may_log_expenses))>
        <span><b>New technicians of this vendor may log expenses</b><small>Each technician's own switch is on their user page.</small></span>
      </label>
    </div>

    <div class="xf">
      <label for="notes">Internal notes</label>
      <textarea id="notes" name="notes" class="xin {{ $errors->has('notes') ? 'bad' : '' }}" maxlength="5000"
                placeholder="e.g. Net-30 payment terms. Specializes in Siemens S7 PLCs and Schneider VFDs. Call Rakesh before 6pm.">{{ old('notes', $vendor->notes) }}</textarea>
      <small>Visible only to admins. Not shared with the vendor or shown on documents.</small>
      @error('notes') <small class="er">{{ $message }}</small> @enderror
    </div>
  </div>

  <div class="xfa">
    <a href="{{ route('admin.vendors.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
      <span>{{ $mode === 'create' ? 'Create vendor' : 'Save changes' }}</span>
    </button>
  </div>
</form>
@endsection
