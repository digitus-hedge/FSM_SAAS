@extends('layouts.admin')
@section('title', 'Branding')
@section('content')
<style>
  .brand-card{background:var(--surface);border:1px solid var(--line);border-radius:16px;padding:26px;max-width:520px}
  .brand-field{margin-bottom:18px}
  .brand-field label{display:block;font-weight:700;font-size:13px;margin-bottom:6px}
  .brand-field select{width:100%;height:44px;padding:0 14px;border:1px solid var(--line);border-radius:10px;font:inherit;font-size:14px;background:var(--surface)}
  .color-row{display:flex;align-items:center;gap:12px}
  .color-row input[type=color]{width:52px;height:44px;padding:0;border:1px solid var(--line);border-radius:10px}
  .color-row input[type=text]{flex:1;height:44px;padding:0 14px;border:1px solid var(--line);border-radius:10px;font:inherit;font-size:14px}
  .btn-primary{background:var(--yellow);color:var(--ink);font-weight:700;font-size:14px;padding:12px 24px;border-radius:999px;border:0;cursor:pointer;font-family:inherit}
</style>

<h1 class="page-h1">Branding</h1>
<p class="sub-txt" style="margin-bottom:22px">Pick your company's color and font. This applies across every page.</p>

<form method="POST" action="{{ route('admin.branding.update') }}" class="brand-card">
  @csrf
  @method('PUT')

  <div class="brand-field">
    <label>Primary color</label>
    <div class="color-row">
      <input type="color" id="colorPicker" value="{{ old('primary_color', $tenant->primary_color ?? '#5E8A3C') }}"
             oninput="document.getElementById('colorText').value = this.value">
      <input type="text" name="primary_color" id="colorText" value="{{ old('primary_color', $tenant->primary_color ?? '#5E8A3C') }}"
             oninput="document.getElementById('colorPicker').value = this.value" maxlength="7">
    </div>
    @error('primary_color') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
  </div>

  <div class="brand-field">
    <label>Font</label>
    <select name="font_key">
      @foreach ($fonts as $font)
        <option value="{{ $font->key }}" {{ old('font_key', $tenant->font_key ?? 'dm_sans') === $font->key ? 'selected' : '' }}>
          {{ $font->name }}
        </option>
      @endforeach
    </select>
    @error('font_key') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
  </div>

  <button type="submit" class="btn-primary">Save branding</button>
</form>

<div class="brand-card" style="margin-top:18px">
  <div class="brand-field" style="margin-bottom:10px">
    <label>Logo</label>
    <p style="font-size:12.5px;color:var(--muted);margin-bottom:10px">Used in the app, in emails and on invoices, quotes and other PDFs. JPG or PNG, up to 2 MB, at most 1200 pixels wide.</p>
    @if ($tenant->logo_path)
      <img src="{{ \Illuminate\Support\Facades\Storage::url($tenant->logo_path) }}" alt="Current logo" style="max-height:60px;max-width:220px;display:block;margin-bottom:12px;border:1px solid var(--line);padding:6px;border-radius:8px">
    @endif
    <form method="POST" action="{{ route('admin.branding.logo') }}" enctype="multipart/form-data" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      @csrf
      <input type="file" name="logo" accept="image/png,image/jpeg" required>
      <button type="submit" class="btn-primary" style="padding:9px 18px">{{ $tenant->logo_path ? 'Replace logo' : 'Upload logo' }}</button>
    </form>
    @error('logo') <span style="color:var(--red);font-size:12px">{{ $message }}</span> @enderror
    @if ($tenant->logo_path)
      <form method="POST" action="{{ route('admin.branding.logo.remove') }}" style="margin-top:8px">@csrf @method('DELETE')
        <button type="submit" style="background:none;border:0;color:var(--red);cursor:pointer;font:inherit;font-size:13px;text-decoration:underline">Remove logo</button>
      </form>
    @endif
  </div>
</div>

<p style="margin-top:16px;font-size:13.5px"><a href="{{ route('admin.branding.documents') }}" style="color:var(--ink);font-weight:700">Document templates</a> — choose how invoices, quotes and other PDFs look.</p>
@endsection