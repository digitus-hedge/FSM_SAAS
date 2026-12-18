@extends('layouts.admin')
@section('title', 'Import assets')

@section('content')
@include('layouts._page_ui')
@php $plural = $plural ?? 'Assets'; @endphp
<style>
  .xform{padding:22px;max-width:760px;margin-bottom:14px}
  .xform h3{font:700 14px var(--font-display);color:var(--ink);margin:0 0 10px}
  .xform p{font:500 12.5px/1.5 var(--font-body);color:var(--muted);margin:0 0 10px}
  .xdrop{border:2px dashed var(--ln);border-radius:14px;background:var(--fill2);padding:30px 20px;text-align:center;cursor:pointer;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:140px}
  .xdrop.hover{border-color:var(--acc);background:color-mix(in srgb,var(--acc) 6%,var(--surface))}
  .xdrop svg{color:var(--acc);margin-bottom:6px}
  .xdrop .main{font:700 14px var(--font-display);color:var(--ink)}
  .xdrop .sub{font:500 12px var(--font-body);color:var(--muted);margin-top:4px}
  .xdrop input[type=file]{display:none}
  .xchip{margin-top:12px;display:none;align-items:center;gap:8px;background:var(--field);color:var(--ink);padding:7px 14px;border-radius:999px;font:600 12.5px var(--font-body)}
  .xchip.show{display:inline-flex}
  .xcols{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:14px 0 0}
  .xcols .col{background:var(--fill2);border-radius:10px;padding:10px 14px;font:500 12.5px/1.5 var(--font-body);color:var(--muted)}
  .xcols .col b{color:var(--ink);display:block;margin-bottom:4px}
  @media (max-width:700px){.xcols{grid-template-columns:1fr}}
  .xfa{display:flex;gap:8px;align-items:center;margin-top:6px;flex-wrap:wrap}
  .xb:disabled{opacity:.5;cursor:not-allowed}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Import {{ strtolower($plural) }} from CSV</h1>
    <div class="xsub">Upload a CSV, review the preview, then create the valid rows. Rows with errors are left out and listed so you can fix and upload them again.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.assets.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>{{ $plural }}</span>
    </a>
  </div>
</div>

@if (session('error'))<div class="xnote t-cor">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="xnote t-cor">{{ $errors->first() }}</div>@endif

<form method="POST" action="{{ route('admin.assets.import.upload') }}" enctype="multipart/form-data" id="impForm">
  @csrf
  <div class="xc xform">
    <h3>1. Choose your file</h3>
    <label class="xdrop drop" id="drop">
      <div class="main">Click to choose a CSV file, or drop it here</div>
      <div class="sub">.csv, up to 2 MB and 2,000 rows</div>
      <input type="file" name="csv" id="csv" accept=".csv,text/csv,text/plain" required>
      <span class="xchip filechip" id="chip"></span>
    </label>

    <div class="xcols">
      <div class="col"><b>Required columns</b>name, client_code, site_code, category</div>
      <div class="col"><b>Optional columns</b>asset_code, parent_asset_code, manufacturer, model, serial_number, location_within_site, installation_date, warranty_expiry_date, status, notes</div>
    </div>
    <div class="xnote t-amb" style="margin:14px 0 0">
      <span>Category matches a category code or name. Dates use 2026-03-31. Status is active, under_repair or inactive (default active).
      Leave asset_code empty to have one generated. If an asset_code already exists, that row is skipped.
      A parent asset must already exist or appear earlier in the file, and must be at the same site.</span>
    </div>

    <div class="xfa" style="margin-top:18px">
      <button class="xb pri" type="submit" id="go" disabled>Validate file</button>
      <a class="xb" href="{{ route('admin.assets.import.sample') }}">Download sample CSV</a>
      <a class="xb" href="{{ route('admin.assets.index') }}">Cancel</a>
    </div>
  </div>
</form>

<script>
(function () {
  const input = document.getElementById('csv'), chip = document.getElementById('chip'),
        go = document.getElementById('go'), drop = document.getElementById('drop');
  function sync() {
    const f = input.files && input.files[0];
    chip.textContent = f ? f.name : '';
    chip.classList.toggle('show', !!f);
    go.disabled = !f;
  }
  input.addEventListener('change', sync);
  ['dragover', 'dragenter'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('hover'); }));
  ['dragleave', 'drop'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('hover'); }));
  drop.addEventListener('drop', ev => { if (ev.dataTransfer.files.length) { input.files = ev.dataTransfer.files; sync(); } });
})();
</script>
@endsection