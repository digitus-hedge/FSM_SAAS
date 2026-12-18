@extends('layouts.admin')

@php
    $asset   = $asset ?? new \App\Models\Asset();
    $mode    = $mode  ?? ($asset->exists ? 'edit' : 'create');
    $locked  = $mode === 'edit' && $asset->is_decommissioned;
    $statusLabels = ['active' => 'Active', 'under_repair' => 'Under repair', 'inactive' => 'Inactive'];
    // A decommissioned asset shows its true status (the field is locked anyway).
    $statusOptions = $locked ? $statusLabels + ['decommissioned' => 'Decommissioned'] : $statusLabels;
    $date = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '';
@endphp

@section('title', $mode === 'create' ? 'New ' . strtolower($label) : $asset->name)
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .xb.dng{color:var(--red)}
  .xb.dng:hover{background:color-mix(in srgb,var(--red) 8%,var(--surface))}
  .xb.sm{height:30px;padding:0 11px;font-size:12px}
  .xpill{display:inline-block;font:600 11.5px var(--font-body);color:var(--ink);background:var(--field);padding:3px 9px;border-radius:7px}
  .xcard{padding:22px;max-width:860px}
  #asset-form .xf{margin-bottom:16px}
  #asset-form .xf:last-child{margin-bottom:0}
  .xin::placeholder{color:var(--subtle)}
  .xin.err{border-color:var(--red)}
  .errtxt{font:600 11px var(--font-body);color:var(--red)}
  textarea.xin{height:auto;min-height:88px;padding:10px 12px;resize:vertical;font-family:var(--font-body)}
  input[type=file].xin{height:auto;padding:8px 12px}
  .two{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  @media (max-width:600px){.two{grid-template-columns:1fr}}
  .formact{display:flex;gap:8px;align-items:center;margin-top:22px;padding-top:18px;border-top:1px solid var(--ln);flex-wrap:wrap}
  fieldset{border:0;padding:0;margin:0;min-width:0}
  .xnote,.xok{max-width:860px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New ' . strtolower($label) : $asset->name }}</h1>
    @if ($mode === 'edit')
      <div class="xsub" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <span class="xpill">{{ $asset->asset_code }}</span>
        <span class="xsd {{ $asset->status === 'active' ? 't-ok' : ($asset->status === 'under_repair' ? 't-amb' : 't-mu') }}"><i></i>{{ ucfirst(str_replace('_', ' ', $asset->status)) }}</span>
      </div>
    @else
      <div class="xsub"><a href="{{ route('admin.assets.index') }}" style="color:inherit">{{ $plural }}</a> / New {{ strtolower($label) }}</div>
    @endif
  </div>
  <div class="xacts">
    @if ($mode === 'edit' && ! $locked)
      <a href="{{ route('admin.assets.label', $asset) }}" target="_blank" class="xb">Print label</a>
    @endif
    <a href="{{ route('admin.assets.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

@if (session('error'))
  <div class="xnote t-cor">{{ session('error') }}</div>
@endif
@if ($locked)
  <div class="xnote t-amb">This {{ strtolower($label) }} is decommissioned. It stays in the history of its requests and can no longer be edited.</div>
@endif

<form method="POST"
      action="{{ $mode === 'create' ? route('admin.assets.store') : route('admin.assets.update', $asset) }}"
      id="asset-form" enctype="multipart/form-data" novalidate>
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  <div class="xc xcard">
    <fieldset @disabled($locked)>

      <div class="two">
        <div class="xf">
          <label for="client_id">Client <span style="color:var(--red)">*</span></label>
          <select id="client_id" name="client_id" required class="xin @error('client_id') err @enderror">
            <option value="">Choose a client</option>
            @foreach ($clients as $c)
              <option value="{{ $c->id }}" @selected((string) old('client_id', $asset->client_id) === (string) $c->id)>{{ $c->name }}</option>
            @endforeach
          </select>
          @error('client_id')<div class="errtxt">{{ $message }}</div>@enderror
        </div>

        <div class="xf">
          <label for="project_site_id">Site <span style="color:var(--red)">*</span></label>
          <select id="project_site_id" name="project_site_id" required class="xin @error('project_site_id') err @enderror">
            <option value="">Choose a site</option>
            @foreach ($sites as $s)
              <option value="{{ $s->id }}" data-client="{{ $s->client_id }}"
                      @selected((string) old('project_site_id', $asset->project_site_id) === (string) $s->id)>{{ $s->name }}</option>
            @endforeach
          </select>
          @error('project_site_id')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="two">
        <div class="xf">
          <label for="service_category_id">Service category <span style="color:var(--red)">*</span></label>
          <select id="service_category_id" name="service_category_id" required class="xin @error('service_category_id') err @enderror">
            <option value="">Choose a category</option>
            @foreach ($categories as $cat)
              <option value="{{ $cat->id }}" @selected((string) old('service_category_id', $asset->service_category_id) === (string) $cat->id)>{{ $cat->name }}</option>
            @endforeach
          </select>
          @error('service_category_id')<div class="errtxt">{{ $message }}</div>@enderror
        </div>

        <div class="xf">
          <label for="parent_asset_id">Parent {{ strtolower($label) }}</label>
          <select id="parent_asset_id" name="parent_asset_id" class="xin @error('parent_asset_id') err @enderror">
            <option value="">None</option>
          </select>
          @error('parent_asset_id')<div class="errtxt">{{ $message }}</div>@else
            <small>Only assets at the same site can be a parent.</small>
          @enderror
        </div>
      </div>

      @php
        $formsOn = app(\App\Services\Forms\FormTemplates::class)->enabled(\App\Models\Tenant::current());
      @endphp
      @if ($formsOn)
      <div class="two">
        <div class="xf">
          <label for="form_template_id">Checklist template</label>
          <select id="form_template_id" name="form_template_id" class="xin @error('form_template_id') err @enderror">
            <option value="">Use the category's checklist</option>
            @foreach (\App\Models\FormTemplate::where('status', 'active')->orderBy('name')->get() as $tpl)
              <option value="{{ $tpl->id }}" @selected((string) old('form_template_id', $asset->form_template_id) === (string) $tpl->id)>{{ $tpl->name }}</option>
            @endforeach
          </select>
          @error('form_template_id')<div class="errtxt">{{ $message }}</div>@else
            <small>Overrides the category's checklist for this asset.</small>
          @enderror
        </div>
      </div>
      @endif

      <div class="xf">
        <label for="name">Name <span style="color:var(--red)">*</span></label>
        <input id="name" name="name" value="{{ old('name', $asset->name) }}" maxlength="180" required class="xin @error('name') err @enderror">
        @error('name')<div class="errtxt">{{ $message }}</div>@enderror
      </div>

      <div class="two">
        <div class="xf">
          <label for="manufacturer">Manufacturer</label>
          <input id="manufacturer" name="manufacturer" value="{{ old('manufacturer', $asset->manufacturer) }}" maxlength="120" class="xin @error('manufacturer') err @enderror">
          @error('manufacturer')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
        <div class="xf">
          <label for="model">Model</label>
          <input id="model" name="model" value="{{ old('model', $asset->model) }}" maxlength="120" class="xin @error('model') err @enderror">
          @error('model')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="two">
        <div class="xf">
          <label for="serial_number">Serial number</label>
          <input id="serial_number" name="serial_number" value="{{ old('serial_number', $asset->serial_number) }}" maxlength="120" class="xin @error('serial_number') err @enderror">
          @error('serial_number')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
        <div class="xf">
          <label for="location_within_site">Location within site</label>
          <input id="location_within_site" name="location_within_site" value="{{ old('location_within_site', $asset->location_within_site) }}" maxlength="255" placeholder="e.g. Plant room, level 2" class="xin @error('location_within_site') err @enderror">
          @error('location_within_site')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="two">
        <div class="xf">
          <label for="installation_date">Installation date</label>
          <input type="date" id="installation_date" name="installation_date" value="{{ old('installation_date', $date($asset->installation_date)) }}" class="xin @error('installation_date') err @enderror">
          @error('installation_date')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
        <div class="xf">
          <label for="warranty_expiry_date">Warranty expiry</label>
          <input type="date" id="warranty_expiry_date" name="warranty_expiry_date" value="{{ old('warranty_expiry_date', $date($asset->warranty_expiry_date)) }}" class="xin @error('warranty_expiry_date') err @enderror">
          @error('warranty_expiry_date')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="xf">
        <label for="status">Status <span style="color:var(--red)">*</span></label>
        <select id="status" name="status" class="xin @error('status') err @enderror">
          @foreach ($statusOptions as $k => $v)
            <option value="{{ $k }}" @selected(old('status', $asset->status ?: 'active') === $k)>{{ $v }}</option>
          @endforeach
        </select>
        @error('status')<div class="errtxt">{{ $message }}</div>@else
          <small>To retire an {{ strtolower($label) }}, use Decommission.</small>
        @enderror
      </div>

      @php
        $contractsOn = (bool) \App\Models\Tenant::current()?->hasFeature('contracts');
        // Spec 5.6: Active and Expiring soon contracts in date. The browser narrows the list to the chosen client and site (data-client, data-sites).
        $pinOptions  = $contractsOn
          ? \App\Models\Contract::pinnable(null, null)->with('sites:id')->orderBy('contract_number')->get()
          : collect();
        // A pin the asset already has but that no longer qualifies stays in the list, with a warning (CC-059), so saving does not drop it by accident.
        $pinNow   = $asset->default_contract_id;
        $pinStale = $contractsOn && $pinNow && ! \App\Models\Contract::pinnable($asset->client_id, $asset->project_site_id)->whereKey($pinNow)->exists();
        $stale    = $pinStale ? \App\Models\Contract::withTrashed()->with('sites:id')->find($pinNow) : null;
        if ($stale && ! $pinOptions->contains('id', $stale->id)) { $pinOptions = $pinOptions->push($stale); }
      @endphp
      @if ($contractsOn)
        <div class="xf">
          <label for="default_contract_id">Default contract</label>
          <select id="default_contract_id" name="default_contract_id" class="xin @error('default_contract_id') err @enderror">
            <option value="">None</option>
            @foreach ($pinOptions as $ct)
              <option value="{{ $ct->id }}" data-client="{{ $ct->client_id }}" data-sites="{{ $ct->sites->pluck('id')->join(',') }}"@if ($stale && $ct->id === $stale->id) data-stale="1"@endif
                      @selected((string) old('default_contract_id', $asset->default_contract_id) === (string) $ct->id)>
                {{ $ct->contract_number }} · {{ $ct->type_label }} · ends {{ $ct->end_date->format('d M Y') }}
              </option>
            @endforeach
          </select>
          @error('default_contract_id')<div class="errtxt">{{ $message }}</div>@else
            @if ($pinStale)
              <div class="errtxt">The pinned contract is no longer valid.</div>
            @endif
            <small>Used without asking while it is valid and covers the request. The manager can still change it.</small>
          @enderror
        </div>
      @endif

      {{-- AST-02: photo, meter settings and specifications --}}
      @php
        $photo    = $asset->photo_attachment_id ? \App\Models\Attachment::find($asset->photo_attachment_id) : null;
        $tracks   = session()->hasOldInput() ? (bool) old('tracks_meter') : (bool) $asset->tracks_meter;
        $specRows = session()->hasOldInput()
            ? (array) old('specs', [])
            : collect($asset->specifications_json ?? [])->map(fn ($r) => ['name' => $r['name'] ?? '', 'value' => $r['value'] ?? ''])->all();
        if (! $specRows) { $specRows = [['name' => '', 'value' => '']]; }
      @endphp

      <div class="xf">
        <label for="photo">Photo</label>
        @if ($photo)
          <div style="display:flex;align-items:center;gap:14px;margin-bottom:8px">
            <img src="{{ $photo->url }}" alt="Photo of {{ $asset->name }}" style="width:96px;height:72px;object-fit:cover;border-radius:10px;border:1px solid var(--ln)">
            <label style="font-weight:500"><input type="checkbox" name="remove_photo" value="1" @checked(old('remove_photo'))> Remove this photo</label>
          </div>
        @endif
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" class="xin @error('photo') err @enderror">
        @error('photo')<div class="errtxt">{{ $message }}</div>@else
          <small>JPG, PNG or WebP, up to 5 MB. {{ $photo ? 'A new photo replaces the current one.' : '' }}</small>
        @enderror
      </div>

      <div class="xf">
        <label style="display:flex;align-items:center;gap:8px;font-weight:600">
          <input type="checkbox" id="tracks_meter" name="tracks_meter" value="1" @checked($tracks)> Track a meter reading
        </label>
        <small>For equipment that is serviced by use, such as running hours or kilometres.</small>
      </div>

      <div class="two" id="meter-fields" @if (! $tracks) hidden @endif>
        <div class="xf">
          <label for="meter_unit">Meter unit <span style="color:var(--red)">*</span></label>
          <input id="meter_unit" name="meter_unit" value="{{ old('meter_unit', $asset->meter_unit) }}" maxlength="30" placeholder="e.g. hours, km" class="xin @error('meter_unit') err @enderror" @disabled(! $tracks)>
          @error('meter_unit')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
        <div class="xf">
          <label for="current_meter_reading">Current reading</label>
          <input type="number" step="0.01" min="0" id="current_meter_reading" name="current_meter_reading" value="{{ old('current_meter_reading', $asset->exists ? $asset->current_meter_reading : '') }}" class="xin @error('current_meter_reading') err @enderror" @disabled(! $tracks)>
          @error('current_meter_reading')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="xf" id="specs-box">
        <label>Specifications</label>
        <div id="spec-rows">
          @foreach ($specRows as $i => $row)
            <div class="two spec-row" style="margin-bottom:8px;align-items:center">
              <div>
                <input name="specs[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" maxlength="60" placeholder="Name, e.g. Capacity" class="xin @error('specs.' . $i . '.name') err @enderror">
                @error('specs.' . $i . '.name')<div class="errtxt">{{ $message }}</div>@enderror
              </div>
              <div style="display:flex;gap:8px">
                <input name="specs[{{ $i }}][value]" value="{{ $row['value'] ?? '' }}" maxlength="255" placeholder="Value, e.g. 500 kW" class="xin @error('specs.' . $i . '.value') err @enderror">
                <button type="button" class="xb spec-remove" aria-label="Remove this specification">Remove</button>
              </div>
            </div>
          @endforeach
        </div>
        <button type="button" class="xb sm" id="spec-add" style="align-self:flex-start">+ Add a specification</button>
        <small>Free-form name and value pairs, up to 30.</small>
      </div>

      <div class="xf">
        <label for="notes">Notes</label>
        <textarea id="notes" name="notes" rows="4" maxlength="5000" class="xin @error('notes') err @enderror">{{ old('notes', $asset->notes) }}</textarea>
        @error('notes')<div class="errtxt">{{ $message }}</div>@enderror
      </div>

    </fieldset>

    <div class="formact">
      @if ($mode === 'create')
        <button type="submit" class="xb pri">Create {{ strtolower($label) }}</button>
      @elseif (! $locked)
        <button type="submit" class="xb pri">Save changes</button>
        <button type="button" class="xb dng" id="decommission-btn">Decommission</button>
      @endif
      <a href="{{ route('admin.assets.index') }}" class="xb">{{ $locked ? 'Back' : 'Cancel' }}</a>
    </div>
  </div>
</form>

<script>
(function () {
  const box = document.getElementById('tracks_meter');
  const fields = document.getElementById('meter-fields');
  function meter() {
    if (!box || !fields) return;
    fields.hidden = !box.checked;
    fields.querySelectorAll('input').forEach(i => { i.disabled = !box.checked; });
  }
  if (box) { box.addEventListener('change', meter); meter(); }

  const rows = document.getElementById('spec-rows');
  const add = document.getElementById('spec-add');
  if (!rows || !add) return;
  function reindex() {
    rows.querySelectorAll('.spec-row').forEach((row, i) => {
      const inputs = row.querySelectorAll('input');
      inputs[0].name = 'specs[' + i + '][name]';
      inputs[1].name = 'specs[' + i + '][value]';
    });
  }
  add.addEventListener('click', () => {
    if (rows.querySelectorAll('.spec-row').length >= 30) return;
    const first = rows.querySelector('.spec-row');
    const copy = first.cloneNode(true);
    copy.querySelectorAll('input').forEach(i => { i.value = ''; i.classList.remove('err'); });
    copy.querySelectorAll('.errtxt').forEach(e => e.remove());
    rows.appendChild(copy);
    reindex();
  });
  rows.addEventListener('click', e => {
    if (!e.target.classList.contains('spec-remove')) return;
    const all = rows.querySelectorAll('.spec-row');
    if (all.length === 1) { all[0].querySelectorAll('input').forEach(i => { i.value = ''; }); return; }
    e.target.closest('.spec-row').remove();
    reindex();
  });
})();
</script>

@if ($mode === 'edit' && ! $locked)
  {{-- Kept outside the main form: forms cannot be nested. --}}
  <form method="POST" action="{{ route('admin.assets.decommission', $asset) }}"
        class="needs-confirm" id="decommission-form" style="display:none"
        data-confirm-title="Decommission {{ $asset->asset_code }}?"
        data-confirm-text="It can no longer be chosen for new service requests. Its history is kept and it cannot be edited afterwards."
        data-confirm-ok="Yes, decommission" data-confirm-ok-color="red">
    @csrf
  </form>
@endif

<script>
(function () {
  const client = document.getElementById('client_id');
  const site   = document.getElementById('project_site_id');
  const parent = document.getElementById('parent_asset_id');
  const parents = @json($parentOptions);
  let keep = @json((string) old('parent_asset_id', $asset->parent_asset_id));

  function filterSites() {
    const c = client.value;
    Array.from(site.options).forEach(o => {
      if (!o.value) return;
      const ok = !c || o.dataset.client === c;
      o.hidden = !ok; o.disabled = !ok;
    });
    if (site.selectedOptions[0] && site.selectedOptions[0].disabled) site.value = '';
  }

  function rebuildParents() {
    parent.innerHTML = '<option value="">None</option>';
    parents.filter(p => String(p.project_site_id) === site.value).forEach(p => {
      const o = document.createElement('option');
      o.value = p.id;
      o.textContent = p.asset_code + ' — ' + p.name;
      if (String(p.id) === keep) o.selected = true;
      parent.appendChild(o);
    });
    keep = '';
  }

  const pin = document.getElementById('default_contract_id');
  function filterPin() {
    if (!pin) return;
    Array.from(pin.options).forEach(o => {
      if (!o.value) return;
      const sites = (o.dataset.sites || '').split(',').filter(Boolean);
      const ok = o.dataset.stale === '1'
        || ((!client.value || o.dataset.client === client.value) && (!site.value || sites.length === 0 || sites.includes(site.value)));
      o.hidden = !ok; o.disabled = !ok;
    });
    if (pin.selectedOptions[0] && pin.selectedOptions[0].disabled) pin.value = '';
  }

  client.addEventListener('change', () => { filterSites(); filterPin(); keep = ''; rebuildParents(); });
  site.addEventListener('change', () => { keep = ''; rebuildParents(); filterPin(); });

  filterSites();
  filterPin();
  rebuildParents();

  // Clear a field's error as soon as it is changed
  document.querySelectorAll('#asset-form .err').forEach(el => {
    const clear = () => {
      el.classList.remove('err');
      const msg = el.parentElement.querySelector('.errtxt');
      if (msg) msg.remove();
    };
    el.addEventListener('input', clear);
    el.addEventListener('change', clear);
  });

  const btn = document.getElementById('decommission-btn');
  const dform = document.getElementById('decommission-form');
  if (btn && dform) {
    btn.addEventListener('click', () => dform.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true })));
  }
})();
</script>
@endsection
