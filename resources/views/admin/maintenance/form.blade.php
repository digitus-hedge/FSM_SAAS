@extends('layouts.admin')
@section('title', $schedule->exists ? 'Edit schedule' : 'New schedule')

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:820px}
  .xsec{padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ln)}
  .xsec:last-of-type{border-bottom:0;margin-bottom:0;padding-bottom:0}
  .xsec-t{font:700 14px var(--font-display);color:var(--ink);margin-bottom:14px}
  .xg{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
  .xarea{width:100%;min-height:80px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);padding:10px 12px;font:500 13px var(--font-body);color:var(--ink);outline:0;box-sizing:border-box;resize:vertical}
  .xarea:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
  #assets{max-height:240px;overflow:auto;border:1px solid var(--ln);border-radius:10px;padding:10px;font:500 12.5px var(--font-body);color:var(--ink)}
</style>
@php($old = fn ($k, $d = null) => old($k, $d))
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>{{ $schedule->exists ? 'Edit ' . $schedule->name : 'New maintenance schedule' }}</h1>
    <div class="xsub">@if ($schedule->exists) Changes apply to requests created after you save. @else A request is created a few days (the lead days) before each due date. @endif</div>
  </div>
  <div class="xacts"><a href="{{ route('admin.maintenance.index') }}" class="xb">Back</a></div>
</div>

<form method="POST" action="{{ $schedule->exists ? route('admin.maintenance.update', $schedule) : route('admin.maintenance.store') }}" class="xc xform">
  @csrf @if ($schedule->exists) @method('PUT') @endif

  <div class="xsec">
    <div class="xsec-t">What and where</div>
    <div class="xf" style="margin-bottom:14px"><label>Name</label>
      <input name="name" class="xin" maxlength="180" required value="{{ $old('name', $schedule->name) }}">
      @error('name')<small class="er">{{ $message }}</small>@enderror</div>

    <div class="xg" style="margin-bottom:14px">
      <div class="xf"><label>Site</label>
        <select name="project_site_id" id="site" class="xin" required>
          <option value="">Choose a site</option>
          @foreach ($sites as $s)<option value="{{ $s->id }}" data-client="{{ $s->client_id }}" @selected($old('project_site_id', $schedule->project_site_id) == $s->id)>{{ $s->name }}</option>@endforeach
        </select>@error('project_site_id')<small class="er">{{ $message }}</small>@enderror</div>
      <div class="xf"><label>Service category</label>
        <select name="service_category_id" id="category" class="xin" required>
          <option value="">Choose a category</option>
          @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($old('service_category_id', $schedule->service_category_id) == $c->id)>{{ $c->name }}</option>@endforeach
        </select>@error('service_category_id')<small class="er">{{ $message }}</small>@enderror</div>
    </div>

    <div class="xf"><label>Assets <small style="display:inline">(one asset, or 2 to 200 for a batch that makes one request)</small></label>
      <div id="assets">Choose a site and category first.</div>
      @error('asset_ids')<small class="er">{{ $message }}</small>@enderror</div>
  </div>

  <div class="xsec">
    <div class="xsec-t">When</div>
    <div class="xg">
      <div class="xf"><label>Frequency</label>
        <select name="frequency" id="frequency" class="xin">
          @foreach ($frequencies as $k => $l)<option value="{{ $k }}" @selected($old('frequency', $schedule->frequency) === $k)>{{ $l }}</option>@endforeach
        </select></div>
      <div class="xf" id="interval-box"><label>N</label>
        <input type="number" name="interval_value" class="xin" value="{{ $old('interval_value', $schedule->interval_value) }}">
        <small>Days 7 to 730, months 1 to 36</small></div>
      <div class="xf"><label>First due date</label>
        <input type="date" name="first_due_date" class="xin" required value="{{ $old('first_due_date', optional($schedule->first_due_date)->format('Y-m-d')) }}">
        @error('first_due_date')<small class="er">{{ $message }}</small>@enderror</div>
      <div class="xf"><label>Lead days</label>
        <input type="number" name="lead_days" class="xin" min="0" max="60" required value="{{ $old('lead_days', $schedule->lead_days) }}"></div>
      <div class="xf"><label>Priority</label>
        <select name="priority" class="xin">@foreach ($priorities as $k => $l)<option value="{{ $k }}" @selected($old('priority', $schedule->priority) === $k)>{{ $l }}</option>@endforeach</select></div>
      <div class="xf"><label>End date <small style="display:inline">(optional)</small></label>
        <input type="date" name="end_date" class="xin" value="{{ $old('end_date', optional($schedule->end_date)->format('Y-m-d')) }}"></div>
      @if ($schedule->exists)
      <div class="xf"><label>Next due date</label>
        <input type="date" name="next_due_date" class="xin" value="{{ $old('next_due_date', optional($schedule->next_due_date)->format('Y-m-d')) }}"></div>
      @endif
    </div>
  </div>

  <div class="xsec">
    <div class="xsec-t">Who and how</div>
    <div class="xg" style="margin-bottom:14px">
      <div class="xf"><label>Default technician</label>
        <select name="default_technician_user_id" class="xin"><option value="">None</option>
          @foreach ($technicians as $t)<option value="{{ $t->id }}" @selected($old('default_technician_user_id', $schedule->default_technician_user_id) == $t->id)>{{ $t->name }}</option>@endforeach
        </select></div>
      @if ($templates->isNotEmpty())
      <div class="xf"><label>Checklist template</label>
        <select name="form_template_id" class="xin"><option value="">Use the asset's or category's</option>
          @foreach ($templates as $t)<option value="{{ $t->id }}" @selected($old('form_template_id', $schedule->form_template_id) == $t->id)>{{ $t->name }}</option>@endforeach
        </select></div>
      @endif
      @if ($contracts->isNotEmpty())
      <div class="xf"><label>Pinned contract</label>
        <select name="contract_id" class="xin"><option value="">None</option>
          @foreach ($contracts as $c)<option value="{{ $c->id }}" data-client="{{ $c->client_id }}" @selected($old('contract_id', $schedule->contract_id) == $c->id)>{{ $c->contract_number }}</option>@endforeach
        </select></div>
      @endif
    </div>

    <div class="xf" style="margin-bottom:14px">
      <label class="xchk"><input type="hidden" name="skip_if_open" value="0"><input type="checkbox" name="skip_if_open" value="1" @checked($old('skip_if_open', $schedule->skip_if_open))> <b>Skip a due date while an earlier request of this schedule is still open</b></label>
    </div>
    <div class="xf"><label>Notes</label><textarea name="notes" class="xarea" maxlength="2000">{{ $old('notes', $schedule->notes) }}</textarea></div>
  </div>

  <div class="xfa">
    <a href="{{ route('admin.maintenance.index') }}" class="xb">Cancel</a>
    <button class="xb pri">{{ $schedule->exists ? 'Save changes' : 'Create schedule' }}</button>
  </div>
</form>

<script>
(function () {
  var selected = @json(array_map('intval', (array) old('asset_ids', $selectedAssets)));
  var site = document.getElementById('site'), cat = document.getElementById('category'), box = document.getElementById('assets');
  var freq = document.getElementById('frequency'), interval = document.getElementById('interval-box');
  function showInterval() { interval.style.display = (freq.value === 'every_n_days' || freq.value === 'every_n_months') ? '' : 'none'; }
  freq.addEventListener('change', showInterval); showInterval();
  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function load() {
    if (!site.value || !cat.value) { box.textContent = 'Choose a site and category first.'; return; }
    fetch(@json(route('admin.maintenance.assets')) + '?site_id=' + site.value + '&category_id=' + cat.value, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}})
      .then(function (r) { return r.json(); }).then(function (list) {
        box.innerHTML = list.length ? list.map(function (a) {
          return '<label style="display:block;padding:2px 0"><input type="checkbox" name="asset_ids[]" value="' + a.id + '"' + (selected.indexOf(a.id) > -1 ? ' checked' : '') + '> ' + esc(a.label) + '</label>';
        }).join('') : 'No assets of this category at this site.';
      });
  }
  // Only the contracts of the site's client can be pinned.
  var pin = document.querySelector('select[name=contract_id]');
  function filterContracts() {
    if (!pin) return;
    var cl = site.options[site.selectedIndex] ? site.options[site.selectedIndex].getAttribute('data-client') : '';
    Array.prototype.forEach.call(pin.options, function (o) {
      var ok = !o.value || !cl || o.getAttribute('data-client') === cl;
      o.hidden = !ok; o.disabled = !ok;
      if (!ok && o.selected) pin.value = '';
    });
  }
  site.addEventListener('change', filterContracts); filterContracts();
  site.addEventListener('change', function () { selected = []; load(); }); cat.addEventListener('change', function () { selected = []; load(); }); load();
})();
</script>
@endsection
