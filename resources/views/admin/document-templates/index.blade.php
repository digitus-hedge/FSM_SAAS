@extends('layouts.admin')
@section('title', 'Document templates')
@section('content')
@include('layouts._page_ui')
@php
  $tpls = ['classic' => ['Classic', 'Coloured band with the logo'], 'modern' => ['Modern', 'Bar on the left and larger type'], 'minimal' => ['Minimal', 'Thin rule, black and white']];
  $cur = old('pdf_template', $setting->pdf_template ?: 'classic');
  $mode = old('pdf_watermark_mode', $setting->pdf_watermark_mode ?: 'none');
@endphp
<style>
  .dt-wrap{max-width:760px}
  .dt-card{padding:16px 18px;margin-bottom:12px}
  .dt-card h2{font:700 14px var(--font-display);color:var(--ink);margin:0 0 3px}
  .dt-card .help{font:500 12px var(--font-body);color:var(--muted);margin:0 0 14px}
  .dt-tpls{display:flex;gap:12px;flex-wrap:wrap}
  .dt-tpl{flex:1;min-width:170px;border:1px solid var(--ln);border-radius:12px;padding:13px 14px;cursor:pointer;background:var(--surface);font:500 12.5px var(--font-body);color:var(--ink)}
  .dt-tpl:has(input:checked){border-color:var(--acc);background:color-mix(in srgb,var(--acc) 7%,var(--surface))}
  .dt-tpl input{margin-right:6px;accent-color:var(--acc)}
  .dt-tpl div{font:500 11.5px var(--font-body);color:var(--muted);margin-top:4px}
  .dt-fld{margin-bottom:12px}
  .dt-fld label.t{display:block;font:600 12px var(--font-body);color:var(--ink);margin-bottom:6px}
  .dt-opt{display:flex;align-items:center;gap:8px;font:500 12.5px var(--font-body);color:var(--ink);margin-bottom:8px;cursor:pointer}
  .dt-opt input{accent-color:var(--acc)}
  .dt-opt small{font:500 11.5px var(--font-body);color:var(--muted)}
  .dt-in{height:auto;padding:10px 12px;font:500 13px var(--font-body)}
  textarea.dt-in{display:block;width:100%;border:1px solid var(--ln);border-radius:10px;background:var(--surface);color:var(--ink);outline:0;box-sizing:border-box}
  textarea.dt-in:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
  .dt-err{color:var(--red);font:600 12px var(--font-body);margin-top:4px}
  .dt-link{font-weight:700;color:var(--ink)}
  .dt-now{padding:12px 18px;margin-bottom:12px;font:500 12.5px var(--font-body);color:var(--ink)}
  .dt-now .mu{color:var(--muted)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Document templates</h1>
    <div class="xsub">How invoices, quotes and other PDFs look.
      Logo and colour: <a href="{{ route('admin.branding.index') }}" class="dt-link">Branding</a>.
      Legal name, address, tax number and bank details: <a href="{{ route('admin.company-settings.index') }}" class="dt-link">Company settings</a>.</div>
  </div>
  <div class="xacts">
    <button type="submit" form="dt-form" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <span>Save</span>
    </button>
  </div>
</div>

<div class="dt-wrap">
<div class="xc dt-now">
  <b>Now printed on documents:</b>
  {{ $setting->legal_name ?: $tenant->name }}@if ($setting->tax_number) · {{ $setting->tax_number_label ?: 'TRN' }} {{ $setting->tax_number }}@else · <span class="mu">no tax number yet</span>@endif
  @if (! $tenant->logo_path) · <span class="mu">no logo yet</span>@endif
</div>

<form method="POST" action="{{ route('admin.branding.documents.update') }}" id="dt-form">
  @csrf @method('PUT')

  <section class="xc dt-card">
    <h2>Look</h2>
    @if ($branded)
      <p class="help">Choose one. Your company colour from Branding is used.</p>
      <div class="dt-tpls">
        @foreach ($tpls as $key => [$name, $desc])
          <label class="dt-tpl {{ $cur === $key ? 'sel' : '' }}">
            <input type="radio" name="pdf_template" value="{{ $key }}" {{ $cur === $key ? 'checked' : '' }}><b>{{ $name }}</b>
            <div>{{ $desc }}</div>
          </label>
        @endforeach
      </div>
    @else
      <p class="help">Template choice is not in your plan.</p>
    @endif
    <p style="margin:14px 0 0;font:500 12.5px var(--font-body)"><a href="{{ route('admin.branding.documents.preview') }}" target="_blank" class="dt-link">Preview a sample invoice</a>
      <span style="font-size:12px;color:var(--muted)"> (save first to see your changes)</span></p>
  </section>

  <section class="xc dt-card">
    <h2>Invoice title</h2>
    <p class="help">A quote is always titled Quote. Sent invoices keep the title they were sent with.</p>
    @php $title = old('document_title', $setting->document_title ?: 'invoice'); @endphp
    <label class="dt-opt"><input type="radio" name="document_title" value="invoice" {{ $title === 'invoice' ? 'checked' : '' }}> Invoice</label>
    <label class="dt-opt" style="margin-bottom:0"><input type="radio" name="document_title" value="tax_invoice" {{ $title === 'tax_invoice' ? 'checked' : '' }} {{ $hasTaxNumber ? '' : 'disabled' }}> Tax Invoice
      @unless ($hasTaxNumber)<small> — enter the company tax number in Company settings first</small>@endunless</label>
    @error('document_title')<div class="dt-err">{{ $message }}</div>@enderror
  </section>

  <section class="xc dt-card">
    <h2>Footer text</h2>
    <p class="help">Printed at the bottom of every page, for example a registration number, website or a thank-you line.</p>
    <textarea name="pdf_footer_text" rows="2" maxlength="300" class="dt-in">{{ old('pdf_footer_text', $setting->pdf_footer_text) }}</textarea>
    @error('pdf_footer_text')<div class="dt-err">{{ $message }}</div>@enderror
  </section>

  <section class="xc dt-card">
    <h2>Watermark</h2>
    <p class="help">DRAFT and VOID always show on the documents they belong to.</p>
    <label class="dt-opt" style="margin-bottom:12px"><input type="checkbox" name="pdf_show_paid_watermark" value="1" {{ old('pdf_show_paid_watermark', $setting->pdf_show_paid_watermark ?? true) ? 'checked' : '' }}> Show PAID on paid invoices</label>
    @if ($branded)
      <div class="dt-fld"><label class="t">Company watermark</label>
        <label class="dt-opt" style="display:inline-flex"><input type="radio" name="pdf_watermark_mode" value="none" {{ $mode === 'none' ? 'checked' : '' }}> None</label>
        <label class="dt-opt" style="display:inline-flex;margin-left:14px"><input type="radio" name="pdf_watermark_mode" value="text" {{ $mode === 'text' ? 'checked' : '' }}> Text</label>
        <label class="dt-opt" style="display:inline-flex;margin-left:14px"><input type="radio" name="pdf_watermark_mode" value="logo" {{ $mode === 'logo' ? 'checked' : '' }}> Logo</label>
      </div>
      <div class="dt-fld"><label class="t">Watermark text</label>
        <input class="xin" name="pdf_watermark_text" maxlength="30" value="{{ old('pdf_watermark_text', $setting->pdf_watermark_text) }}">
        @error('pdf_watermark_text')<div class="dt-err">{{ $message }}</div>@enderror</div>
      <div class="dt-fld"><label class="t">Opacity (5 to 30)</label>
        <input class="xin" type="number" name="pdf_watermark_opacity" min="5" max="30" style="width:120px" value="{{ old('pdf_watermark_opacity', $setting->pdf_watermark_opacity ?: 10) }}">
        @error('pdf_watermark_opacity')<div class="dt-err">{{ $message }}</div>@enderror</div>
    @endif
  </section>
</form>
</div>
@endsection
