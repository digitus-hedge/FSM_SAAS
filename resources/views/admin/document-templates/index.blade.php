@extends('layouts.admin')
@section('title', 'Document templates')
@section('content')
@php
  $tpls = ['classic' => ['Classic', 'Coloured band with the logo'], 'modern' => ['Modern', 'Bar on the left and larger type'], 'minimal' => ['Minimal', 'Thin rule, black and white']];
  $cur = old('pdf_template', $setting->pdf_template ?: 'classic');
  $mode = old('pdf_watermark_mode', $setting->pdf_watermark_mode ?: 'none');
@endphp
<style>
  .dt-card{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:24px;max-width:720px;margin-bottom:18px}
  .dt-card h2{font-size:16px;font-weight:700;margin-bottom:4px}
  .dt-card .help{font-size:12.5px;color:var(--muted);margin-bottom:14px}
  .dt-tpls{display:flex;gap:12px;flex-wrap:wrap}
  .dt-tpl{flex:1;min-width:170px;border:1.5px solid var(--line);border-radius:12px;padding:14px;cursor:pointer}
  .dt-tpl input{margin-right:6px}
  .dt-tpl.sel{border-color:var(--ink)}
  .dt-fld{margin-bottom:12px}
  .dt-fld label.t{display:block;font-weight:700;font-size:13px;margin-bottom:6px}
  .dt-in{padding:10px 14px;border:1px solid var(--line);border-radius:10px;width:100%;font:inherit;font-size:14px}
  .dt-err{color:var(--red);font-size:12px}
  .dt-btn{background:var(--yellow);color:var(--ink);font-weight:700;font-size:14px;padding:12px 24px;border-radius:999px;border:0;cursor:pointer;font-family:inherit}
</style>

<h1 class="page-h1">Document templates</h1>
<p class="sub-txt" style="margin-bottom:18px">How invoices, quotes and other PDFs look.
  Logo and colour: <a href="{{ route('admin.branding.index') }}" style="font-weight:700;color:var(--ink)">Branding</a>.
  Legal name, address, tax number and bank details: <a href="{{ route('admin.company-settings.index') }}" style="font-weight:700;color:var(--ink)">Company settings</a>.</p>

<div class="dt-card" style="padding:14px 24px;font-size:13px">
  <b>Now printed on documents:</b>
  {{ $setting->legal_name ?: $tenant->name }}@if ($setting->tax_number) · {{ $setting->tax_number_label ?: 'TRN' }} {{ $setting->tax_number }}@else · <span class="muted">no tax number yet</span>@endif
  @if (! $tenant->logo_path) · <span class="muted">no logo yet</span>@endif
</div>

<form method="POST" action="{{ route('admin.branding.documents.update') }}">
  @csrf @method('PUT')

  <div class="dt-card">
    <h2>Look</h2>
    @if ($branded)
      <p class="help">Choose one. Your company colour from Branding is used.</p>
      <div class="dt-tpls">
        @foreach ($tpls as $key => [$name, $desc])
          <label class="dt-tpl {{ $cur === $key ? 'sel' : '' }}">
            <input type="radio" name="pdf_template" value="{{ $key }}" {{ $cur === $key ? 'checked' : '' }}><b>{{ $name }}</b>
            <div style="font-size:12px;color:var(--muted);margin-top:4px">{{ $desc }}</div>
          </label>
        @endforeach
      </div>
    @else
      <p class="help">Template choice is not in your plan.</p>
    @endif
    <p style="margin-top:14px"><a href="{{ route('admin.branding.documents.preview') }}" target="_blank" style="font-weight:700;color:var(--ink)">Preview a sample invoice</a>
      <span class="muted" style="font-size:12px"> (save first to see your changes)</span></p>
  </div>

  <div class="dt-card">
    <h2>Invoice title</h2>
    <p class="help">A quote is always titled Quote. Sent invoices keep the title they were sent with.</p>
    @php $title = old('document_title', $setting->document_title ?: 'invoice'); @endphp
    <label style="display:block;margin-bottom:6px"><input type="radio" name="document_title" value="invoice" {{ $title === 'invoice' ? 'checked' : '' }}> Invoice</label>
    <label style="display:block"><input type="radio" name="document_title" value="tax_invoice" {{ $title === 'tax_invoice' ? 'checked' : '' }} {{ $hasTaxNumber ? '' : 'disabled' }}> Tax Invoice
      @unless ($hasTaxNumber)<span class="muted" style="font-size:12px"> — enter the company tax number in Company settings first</span>@endunless</label>
    @error('document_title')<div class="dt-err">{{ $message }}</div>@enderror
  </div>

  <div class="dt-card">
    <h2>Footer text</h2>
    <p class="help">Printed at the bottom of every page, for example a registration number, website or a thank-you line.</p>
    <textarea name="pdf_footer_text" rows="2" maxlength="300" class="dt-in">{{ old('pdf_footer_text', $setting->pdf_footer_text) }}</textarea>
    @error('pdf_footer_text')<div class="dt-err">{{ $message }}</div>@enderror
  </div>

  <div class="dt-card">
    <h2>Watermark</h2>
    <p class="help">DRAFT and VOID always show on the documents they belong to.</p>
    <label style="display:block;margin-bottom:12px"><input type="checkbox" name="pdf_show_paid_watermark" value="1" {{ old('pdf_show_paid_watermark', $setting->pdf_show_paid_watermark ?? true) ? 'checked' : '' }}> Show PAID on paid invoices</label>
    @if ($branded)
      <div class="dt-fld"><label class="t">Company watermark</label>
        <label><input type="radio" name="pdf_watermark_mode" value="none" {{ $mode === 'none' ? 'checked' : '' }}> None</label>
        <label style="margin-left:14px"><input type="radio" name="pdf_watermark_mode" value="text" {{ $mode === 'text' ? 'checked' : '' }}> Text</label>
        <label style="margin-left:14px"><input type="radio" name="pdf_watermark_mode" value="logo" {{ $mode === 'logo' ? 'checked' : '' }}> Logo</label>
      </div>
      <div class="dt-fld"><label class="t">Watermark text</label>
        <input class="dt-in" name="pdf_watermark_text" maxlength="30" value="{{ old('pdf_watermark_text', $setting->pdf_watermark_text) }}">
        @error('pdf_watermark_text')<div class="dt-err">{{ $message }}</div>@enderror</div>
      <div class="dt-fld"><label class="t">Opacity (5 to 30)</label>
        <input class="dt-in" type="number" name="pdf_watermark_opacity" min="5" max="30" style="width:120px" value="{{ old('pdf_watermark_opacity', $setting->pdf_watermark_opacity ?: 10) }}">
        @error('pdf_watermark_opacity')<div class="dt-err">{{ $message }}</div>@enderror</div>
    @endif
  </div>

  <button type="submit" class="dt-btn">Save</button>
</form>
@endsection
