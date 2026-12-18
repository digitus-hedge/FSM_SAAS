@extends('layouts.admin')
@section('title', 'Import sites')

@section('content')
@include('layouts._page_ui')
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
  .xrowerr{padding-left:18px;font:500 12.5px var(--font-body);color:var(--red);margin:0}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Import sites from CSV</h1>
    <div class="xsub">Upload a CSV file to create multiple sites at once. The <strong>name</strong> is required; for a client site, <strong>client_code</strong> must match an existing client in your workspace.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.sites.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Sites</span>
    </a>
  </div>
</div>

@if (session('error'))
  <div class="xnote t-cor">{{ session('error') }}</div>
@endif

<form method="POST" action="{{ route('admin.sites.import.store') }}" enctype="multipart/form-data" id="import-form">
  @csrf

  {{-- 1. SAMPLE --}}
  <div class="xc xform">
    <h3>1. Download the template</h3>
    <p>Fill in your rows and save as CSV. All columns are optional except <b>name</b>.</p>
    <a href="{{ route('admin.sites.import.sample') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
      <span>Download sample CSV</span>
    </a>

    <div class="xcols">
      <div class="col"><b>Required</b>name</div>
      <div class="col"><b>Required for client_site</b>client_code (must match an existing client code like CL-1001)</div>
    </div>
    <div class="xcols">
      <div class="col"><b>Optional</b>site_type (client_site or tenant_workshop), address, city, lat, lng, geofence_radius_meters, always_enforce_geofence, contact_name, contact_phone, access_instructions, is_active</div>
    </div>

    <div class="xnote t-amb" style="margin:14px 0 0">
      <span><strong>site_type</strong> accepts <code>client_site</code> (default) or <code>tenant_workshop</code>.
      Workshops don't need a <code>client_code</code>. Each site's code is generated automatically — you don't need to supply one.</span>
    </div>
  </div>

  {{-- 2. UPLOAD --}}
  <div class="xc xform">
    <h3>2. Upload your CSV</h3>

    <label class="xdrop drop" id="drop">
      <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
      <div class="main">Click to choose a file, or drag and drop</div>
      <div class="sub">CSV, up to 2 MB</div>
      <input type="file" name="csv" id="csvfile" accept=".csv,text/csv">
    </label>

    <span class="xchip filechip" id="chip">
      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
      <span id="chipname">—</span>
    </span>

    @error('csv')<div class="xnote t-cor" style="margin:10px 0 0">{{ $message }}</div>@enderror
  </div>

  {{-- 3. OPTIONS --}}
  <div class="xc xform">
    <h3>3. Options</h3>
    <label class="xchk">
      <input type="hidden" name="update_existing" value="0">
      <input type="checkbox" name="update_existing" value="1">
      <span>
        <b>Update existing sites</b>
        <small>If a row matches an existing site by site_code or by (client + name), update it instead of skipping.</small>
      </span>
    </label>
  </div>

  {{-- 4. ACTIONS --}}
  <div class="xfa">
    <button type="submit" class="xb pri" id="submit-btn">Import sites</button>
    <a href="{{ route('admin.sites.index') }}" class="xb">Cancel</a>
  </div>
</form>

{{-- Row-level errors from the last import --}}
@if (session('import_errors') && count(session('import_errors')))
  <div class="xc xform" style="margin-top:18px">
    <h3>Row issues</h3>
    <ul class="xrowerr">
      @foreach (session('import_errors') as $err)
        <li>{{ $err }}</li>
      @endforeach
    </ul>
  </div>
@endif

<script>
const drop     = document.getElementById('drop');
const file     = document.getElementById('csvfile');
const chip     = document.getElementById('chip');
const chipN    = document.getElementById('chipname');
const form     = document.getElementById('import-form');
const submitBtn = document.getElementById('submit-btn');

file.addEventListener('change', e => {
  if (e.target.files.length) {
    chipN.textContent = e.target.files[0].name;
    chip.classList.add('show');
  }
});

['dragenter','dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('hover'); }));
['dragleave','drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('hover'); }));
drop.addEventListener('drop', e => {
  if (e.dataTransfer.files.length) {
    file.files = e.dataTransfer.files;
    chipN.textContent = e.dataTransfer.files[0].name;
    chip.classList.add('show');
  }
});

form.addEventListener('submit', function (e) {
  if (!file.files.length) {
    e.preventDefault();
    Swal.fire({
      icon: 'warning',
      title: 'Choose a CSV file',
      text: 'Pick a file to import before continuing.',
      confirmButtonText: 'Got it'
    });
    return;
  }
  submitBtn.disabled = true;
  submitBtn.textContent = 'Importing…';
});
</script>
@endsection