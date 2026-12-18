@extends('layouts.admin')
@section('title', 'Branding')
@section('content')
@include('layouts._page_ui')
<style>
  .br-wrap{max-width:760px}
  .br-card{padding:14px 18px;margin-bottom:12px}
  .color-row{display:flex;align-items:center;gap:10px;max-width:420px}
  .color-row input[type=color]{width:48px;height:38px;padding:2px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);cursor:pointer;flex:none}
  .color-row input[type=text]{flex:1;min-width:0}
  .br-logo{max-height:60px;max-width:220px;display:block;margin-bottom:12px;border:1px solid var(--ln);padding:6px;border-radius:8px;background:var(--surface)}
  .br-file{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
  .br-file input[type=file]{font:500 12.5px var(--font-body);color:var(--ink)}
  .br-rm{background:none;border:0;color:var(--red);cursor:pointer;font:600 12.5px var(--font-body);text-decoration:underline;padding:0;margin-top:10px}
  .br-err{color:var(--red);font:600 12px var(--font-body);margin-top:6px;display:block}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Branding</h1>
    <div class="xsub">Pick your company's color and font. This applies across every page.</div>
  </div>
  <div class="xacts">
    <button type="submit" form="brand-form" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <span>Save branding</span>
    </button>
  </div>
</div>

<div class="br-wrap">
  <section class="xc br-card">
    <form method="POST" action="{{ route('admin.branding.update') }}" id="brand-form" class="xsf">
      @csrf
      @method('PUT')

      <div class="xfr">
        <label>Primary color</label>
        <div>
          <div class="color-row">
            <input type="color" id="colorPicker" value="{{ old('primary_color', $tenant->primary_color ?? '#5E8A3C') }}"
                   oninput="document.getElementById('colorText').value = this.value">
            <input type="text" class="xin" name="primary_color" id="colorText" value="{{ old('primary_color', $tenant->primary_color ?? '#5E8A3C') }}"
                   oninput="document.getElementById('colorPicker').value = this.value" maxlength="7">
          </div>
          @error('primary_color') <span class="br-err">{{ $message }}</span> @enderror
        </div>
      </div>

      <div class="xfr">
        <label>Font</label>
        <div>
          <select name="font_key" class="xin">
            @foreach ($fonts as $font)
              <option value="{{ $font->key }}" {{ old('font_key', $tenant->font_key ?? 'dm_sans') === $font->key ? 'selected' : '' }}>
                {{ $font->name }}
              </option>
            @endforeach
          </select>
          @error('font_key') <span class="br-err">{{ $message }}</span> @enderror
        </div>
      </div>
    </form>
  </section>

  <section class="xc br-card">
    <div class="xcap">Logo</div>
    <p style="font:500 12px var(--font-body);color:var(--muted);margin:0 0 12px">Used in the app, in emails and on invoices, quotes and other PDFs. JPG or PNG, up to 2 MB, at most 1200 pixels wide.</p>
    @if ($tenant->logo_path)
      <img src="{{ \Illuminate\Support\Facades\Storage::url($tenant->logo_path) }}" alt="Current logo" class="br-logo">
    @endif
    <form method="POST" action="{{ route('admin.branding.logo') }}" enctype="multipart/form-data" class="br-file">
      @csrf
      <input type="file" name="logo" accept="image/png,image/jpeg" required>
      <button type="submit" class="xb">{{ $tenant->logo_path ? 'Replace logo' : 'Upload logo' }}</button>
    </form>
    @error('logo') <span class="br-err">{{ $message }}</span> @enderror
    @if ($tenant->logo_path)
      <form method="POST" action="{{ route('admin.branding.logo.remove') }}" style="margin:0">@csrf @method('DELETE')
        <button type="submit" class="br-rm">Remove logo</button>
      </form>
    @endif
  </section>

  <p class="xnoteg" style="margin-top:4px"><a href="{{ route('admin.branding.documents') }}" style="color:var(--ink);font-weight:700">Document templates</a> — choose how invoices, quotes and other PDFs look.</p>
</div>
@endsection
