@extends('layouts.admin')
@section('title', 'Company settings')

@section('content')
<h1 style="font-family:var(--font-display);font-size:28px;font-weight:700;margin-bottom:4px">Company settings</h1>
<p style="color:var(--muted);margin-bottom:24px">SLA defaults, currency and the reopen window.</p>

<form method="POST" action="{{ route('admin.company-settings.update') }}" style="background:#fff;border:1px solid var(--line);border-radius:18px;padding:26px;max-width:560px">
    @csrf
    @method('PUT')

    <div style="margin-bottom:20px">
        <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Company currency</label>
        @if ($currencyLocked)
            <input type="text" value="{{ $tenant->base_currency }}" disabled
                   style="height:44px;padding:0 14px;border:1px solid var(--line);border-radius:10px;background:var(--soft);color:var(--muted);width:100%">
            <span style="color:var(--muted);font-size:12px">Locked — this company has already sent a quote or invoice.</span>
        @else
            <input type="text" name="base_currency" maxlength="3" value="{{ old('base_currency', $tenant->base_currency) }}"
                   placeholder="e.g. AED" style="height:44px;padding:0 14px;border:1px solid var(--line);border-radius:10px;width:100%;text-transform:uppercase">
            @error('base_currency') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
        @endif
    </div>

    <div style="margin-bottom:20px">
        <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Reopen window (days)</label>
        <input type="number" name="reopen_window_days" min="0" max="365"
               value="{{ old('reopen_window_days', $setting->reopen_window_days ?? 14) }}"
               style="height:44px;padding:0 14px;border:1px solid var(--line);border-radius:10px;width:100%">
        <span style="color:var(--muted);font-size:12px">How many days after completion a job can be reopened. 0 = never.</span>
        @error('reopen_window_days') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
    </div>

    <div style="margin-bottom:20px">
        <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Feedback link validity (days)</label>
        <input type="number" name="feedback_link_days" min="1" max="90"
               value="{{ old('feedback_link_days', $setting->feedback_link_days ?? 7) }}"
               style="height:44px;padding:0 14px;border:1px solid var(--line);border-radius:10px;width:100%">
    </div>

    <div style="margin-bottom:20px">
        <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Client sign-in link validity (hours)</label>
        <input type="number" name="client_sign_in_link_hours" min="1" max="168"
               value="{{ old('client_sign_in_link_hours', $setting->client_sign_in_link_hours ?? 72) }}"
               style="height:44px;padding:0 14px;border:1px solid var(--line);border-radius:10px;width:100%">
    </div>

    <div style="margin-bottom:20px;display:flex;align-items:center;gap:10px">
        <input type="checkbox" name="require_two_factor" id="require_two_factor" value="1"
               {{ old('require_two_factor', $setting->require_two_factor ?? false) ? 'checked' : '' }}>
        <label for="require_two_factor" style="font-weight:600;font-size:13.5px">Require two-factor authentication for all staff</label>
    </div>

    <div style="border-top:1px solid var(--line);margin:8px 0 20px;padding-top:20px">
        <h2 style="font-size:16px;font-weight:700;margin-bottom:4px">Details printed on documents</h2>
        <p style="font-size:12.5px;color:var(--muted);margin-bottom:14px">Documents you have already sent keep the details they were sent with. The logo is on the Branding page.</p>
        @php $fieldCss = 'padding:10px 14px;border:1px solid var(--line);border-radius:10px;width:100%;font:inherit;font-size:14px'; @endphp
        <div style="margin-bottom:14px">
            <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Legal name</label>
            <input type="text" name="legal_name" maxlength="190" value="{{ old('legal_name', $setting->legal_name) }}" style="{{ $fieldCss }}">
            @error('legal_name') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
        </div>
        <div style="margin-bottom:14px">
            <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Address</label>
            <textarea name="company_address" rows="3" maxlength="1000" style="{{ $fieldCss }}">{{ old('company_address', $setting->company_address) }}</textarea>
            @error('company_address') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
        </div>
        <div style="display:flex;gap:12px;margin-bottom:14px">
            <div style="flex:1">
                <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Tax number</label>
                <input type="text" name="tax_number" maxlength="60" value="{{ old('tax_number', $setting->tax_number) }}" style="{{ $fieldCss }}">
                @error('tax_number') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
            </div>
            <div style="width:130px">
                <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Label</label>
                <input type="text" name="tax_number_label" maxlength="20" value="{{ old('tax_number_label', $setting->tax_number_label ?: 'TRN') }}" style="{{ $fieldCss }}">
            </div>
        </div>
        <div style="margin-bottom:6px">
            <label style="display:block;font-weight:700;font-size:13px;margin-bottom:6px">Bank details</label>
            <textarea name="bank_details" rows="4" maxlength="1000" placeholder="Bank name, account name, IBAN, account number..." style="{{ $fieldCss }}">{{ old('bank_details', $setting->bank_details) }}</textarea>
            @error('bank_details') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
        </div>
        <p style="font-size:12.5px"><a href="{{ route('admin.branding.documents') }}" style="color:var(--ink);font-weight:700">Document templates</a> — look, invoice title, footer and watermark.</p>
    </div>

    <button type="submit" style="background:var(--yellow);color:var(--ink);font-weight:700;font-size:14px;padding:12px 22px;border-radius:999px;border:0;cursor:pointer">
        Save changes
    </button>
</form>

@if ($tenant->hasFeature('multi_currency') || $tenant->hasFeature('billing_full'))
<div style="background:#fff;border:1px solid var(--line);border-radius:18px;padding:22px 26px;max-width:560px;margin-top:20px">
    <div style="font-weight:700;font-size:13px;margin-bottom:10px">Billing</div>
    <div style="display:flex;flex-direction:column;gap:8px;font-size:14px">
        @if ($tenant->hasFeature('multi_currency'))
            <a href="{{ route('admin.currencies.index') }}" style="color:var(--ink)">Currencies and rates</a>
        @endif
        @if ($tenant->hasFeature('billing_full'))
            <a href="{{ route('admin.reminder-settings.edit') }}" style="color:var(--ink)">Overdue reminders</a>
        @endif
    </div>
</div>
@endif
@endsection