@extends('layouts.admin')
@section('title', 'Company settings')

@section('content')
@include('layouts._page_ui')
<style>
  .cs-wrap{max-width:820px}
  .cs-card{padding:14px 18px;margin-bottom:12px}
  .cs-card .xfr .xin{max-width:420px}
  .cs-card textarea.xin{height:auto;padding:10px 12px;font-family:var(--font-body);resize:vertical}
  .cs-err{color:var(--red);font:600 12px var(--font-body);margin-top:4px;display:block}
  .cs-links{display:flex;flex-direction:column;gap:8px;padding:2px 0 6px;font:500 13px var(--font-body)}
  .cs-links a{color:var(--ink);font-weight:600}
  .cs-taxrow{display:flex;gap:10px;max-width:420px}
  .cs-taxrow .xin{max-width:none}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Company settings</h1>
    <div class="xsub">SLA defaults, currency and the reopen window.</div>
  </div>
  <div class="xacts">
    <button type="submit" form="cs-form" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <span>Save changes</span>
    </button>
  </div>
</div>

<div class="cs-wrap">
<form method="POST" action="{{ route('admin.company-settings.update') }}" id="cs-form">
    @csrf
    @method('PUT')

    <section class="xc cs-card">
      <div class="xsf">
        <div class="xfr">
            <label>Company currency</label>
            <div>
              @if ($currencyLocked)
                  <input type="text" class="xin" value="{{ $tenant->base_currency }}" disabled>
                  <small style="display:block;margin-top:4px;color:var(--muted);font:500 11.5px var(--font-body)">Locked — this company has already sent a quote or invoice.</small>
              @else
                  <input type="text" class="xin" name="base_currency" maxlength="3" value="{{ old('base_currency', $tenant->base_currency) }}"
                         placeholder="e.g. AED" style="text-transform:uppercase">
                  @error('base_currency') <span class="cs-err">{{ $message }}</span> @enderror
              @endif
            </div>
        </div>

        <div class="xfr">
            <label>Reopen window (days)</label>
            <div>
              <input type="number" class="xin" name="reopen_window_days" min="0" max="365"
                     value="{{ old('reopen_window_days', $setting->reopen_window_days ?? 14) }}">
              <small style="display:block;margin-top:4px;color:var(--muted);font:500 11.5px var(--font-body)">How many days after completion a job can be reopened. 0 = never.</small>
              @error('reopen_window_days') <span class="cs-err">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="xfr">
            <label>Feedback link validity (days)</label>
            <input type="number" class="xin" name="feedback_link_days" min="1" max="90"
                   value="{{ old('feedback_link_days', $setting->feedback_link_days ?? 7) }}">
        </div>

        <div class="xfr">
            <label>Client sign-in link validity (hours)</label>
            <input type="number" class="xin" name="client_sign_in_link_hours" min="1" max="168"
                   value="{{ old('client_sign_in_link_hours', $setting->client_sign_in_link_hours ?? 72) }}">
        </div>

        <div class="xfr">
            <label for="require_two_factor">Require two-factor authentication for all staff</label>
            <label class="xtg">
              <input type="checkbox" name="require_two_factor" id="require_two_factor" value="1"
                     {{ old('require_two_factor', $setting->require_two_factor ?? false) ? 'checked' : '' }}>
              <i></i>
            </label>
        </div>
      </div>
    </section>

    <section class="xc cs-card">
      <div class="xch" style="padding:2px 0 8px">
        <div>
          <h3>Details printed on documents</h3>
          <small>Documents you have already sent keep the details they were sent with. The logo is on the Branding page.</small>
        </div>
      </div>
      <div class="xsf">
        <div class="xfr">
            <label>Legal name</label>
            <div>
              <input type="text" class="xin" name="legal_name" maxlength="190" value="{{ old('legal_name', $setting->legal_name) }}">
              @error('legal_name') <span class="cs-err">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="xfr">
            <label>Address</label>
            <div>
              <textarea class="xin" name="company_address" rows="3" maxlength="1000">{{ old('company_address', $setting->company_address) }}</textarea>
              @error('company_address') <span class="cs-err">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="xfr">
            <label>Tax number</label>
            <div>
              <div class="cs-taxrow">
                <input type="text" class="xin" name="tax_number" maxlength="60" value="{{ old('tax_number', $setting->tax_number) }}" style="flex:1">
                <input type="text" class="xin" name="tax_number_label" maxlength="20" value="{{ old('tax_number_label', $setting->tax_number_label ?: 'TRN') }}" style="width:110px" aria-label="Label" placeholder="Label">
              </div>
              @error('tax_number') <span class="cs-err">{{ $message }}</span> @enderror
            </div>
        </div>
        <div class="xfr">
            <label>Bank details</label>
            <div>
              <textarea class="xin" name="bank_details" rows="4" maxlength="1000" placeholder="Bank name, account name, IBAN, account number...">{{ old('bank_details', $setting->bank_details) }}</textarea>
              @error('bank_details') <span class="cs-err">{{ $message }}</span> @enderror
            </div>
        </div>
      </div>
      <p style="font:500 12.5px var(--font-body);margin:10px 0 2px"><a href="{{ route('admin.branding.documents') }}" style="color:var(--ink);font-weight:700">Document templates</a> — look, invoice title, footer and watermark.</p>
    </section>
</form>

@if ($tenant->hasFeature('multi_currency') || $tenant->hasFeature('billing_full'))
<section class="xc cs-card">
    <div class="xcap">Billing</div>
    <div class="cs-links">
        @if ($tenant->hasFeature('multi_currency'))
            <a href="{{ route('admin.currencies.index') }}">Currencies and rates</a>
        @endif
        @if ($tenant->hasFeature('billing_full'))
            <a href="{{ route('admin.reminder-settings.edit') }}">Overdue reminders</a>
        @endif
    </div>
</section>
@endif
</div>
@endsection
