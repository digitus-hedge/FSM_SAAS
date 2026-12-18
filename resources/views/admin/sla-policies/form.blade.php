@extends('layouts.admin')
@section('title', $mode === 'create' ? 'New SLA Policy' : 'Edit SLA Policy')
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .form-card{padding:22px;max-width:820px}
  .section{padding-bottom:20px;margin-bottom:20px;border-bottom:1px solid var(--ln)}
  .section:last-of-type{border-bottom:0;padding-bottom:0;margin-bottom:0}
  .section-title{font:700 14px var(--font-display);color:var(--ink);margin-bottom:3px}
  .section-sub{font:500 12px var(--font-body);color:var(--muted);margin-bottom:14px}

  .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px 20px}
  .field{display:flex;flex-direction:column;gap:6px;min-width:0}
  .field label{font:600 12px var(--font-body);color:var(--ink)}
  .req{color:var(--red)}
  .hint{font:500 11px var(--font-body);color:var(--subtle);margin-top:2px}
  .hint.live{color:var(--acc);font-weight:700}
  .err{font:600 11px var(--font-body);color:var(--red);margin-top:2px}

  .input,select.input{width:100%;height:38px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);padding:0 12px;font:500 13px var(--font-body);color:var(--ink);outline:0;box-sizing:border-box}
  select.input{appearance:none;-webkit-appearance:none;padding-right:32px;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%238B89A0' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center}
  .input:focus,select.input:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
  .input.has-error{border-color:var(--red)}

  .quick-pills{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
  .quick-pill{font:600 11.5px var(--font-body);height:28px;padding:0 11px;border-radius:8px;border:1px solid var(--ln);background:var(--surface);cursor:pointer;color:var(--muted)}
  .quick-pill:hover{background:var(--field);color:var(--ink)}

  .active-row{display:flex;align-items:center;gap:10px;padding:12px 14px;border:1px solid var(--ln);border-radius:10px;background:var(--fill2)}
  .active-row input[type="checkbox"]{appearance:none;-webkit-appearance:none;width:18px;height:18px;border:1.5px solid var(--ln);border-radius:5px;background:var(--surface);cursor:pointer;position:relative;flex-shrink:0}
  .active-row input[type="checkbox"]:checked{background:var(--btn);border-color:var(--acc)}
  .active-row input[type="checkbox"]:checked::after{content:'';position:absolute;left:5px;top:1px;width:4px;height:9px;border:solid var(--btntx);border-width:0 2px 2px 0;transform:rotate(45deg)}
  .active-row label{font:600 12.5px var(--font-body);color:var(--ink);cursor:pointer}

  .form-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:22px;padding-top:18px;border-top:1px solid var(--ln)}
  @media (max-width:720px){.form-grid{grid-template-columns:1fr}}
</style>

<div class="xph">
  <div class="xph-t"><h1>{{ $mode === 'create' ? 'New SLA policy' : 'Edit SLA policy' }}</h1></div>
  <div class="xacts">
    <a href="{{ route('admin.sla-policies.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST"
      action="{{ $mode === 'create' ? route('admin.sla-policies.store') : route('admin.sla-policies.update', $policy) }}"
      class="xc form-card" novalidate id="sla-form">
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  {{-- SECTION 1 — Scope --}}
  <div class="section">
    <div class="section-title">Scope</div>
    <div class="section-sub">Which category and priority this policy applies to. One row per (category + priority) — tenant-wide defaults use "Any category".</div>

    <div class="form-grid">
      <div class="field">
        <label for="service_category_id">Service Category</label>
        <select id="service_category_id" name="service_category_id"
                class="input @error('service_category_id') has-error @enderror">
          <option value="">— Select Service Category —</option>
          @foreach ($categories as $cat)
            <option value="{{ $cat->id }}" @selected((string) old('service_category_id', $policy->service_category_id) === (string) $cat->id)>
              {{ $cat->name }} ({{ $cat->code }})
            </option>
          @endforeach
        </select>
        @error('service_category_id')<span class="err">{{ $message }}</span>
        @else<span class="hint">Leave empty to make this the tenant-wide default for this priority.</span>@enderror
      </div>

      <div class="field">
        <label for="priority">Priority <span class="req">*</span></label>
        <select id="priority" name="priority" required
                class="input @error('priority') has-error @enderror">
          @foreach ($priorities as $value => $label)
            <option value="{{ $value }}" @selected(old('priority', $policy->priority) === $value)>{{ $label }}</option>
          @endforeach
        </select>
        @error('priority')<span class="err">{{ $message }}</span>@enderror
      </div>
    </div>
  </div>

  {{-- SECTION 2 — Response time --}}
  <div class="section">
    <div class="section-title">Response time</div>
    <div class="section-sub">How long until a technician must punch in (first response).</div>

    <div class="field">
      <label for="response_minutes">Response time (minutes) <span class="req">*</span></label>
      <input type="number" id="response_minutes" name="response_minutes"
             min="1" max="525600" step="1" required
             value="{{ old('response_minutes', $policy->response_minutes) }}"
             class="input @error('response_minutes') has-error @enderror" />
      @error('response_minutes')
        <span class="err">{{ $message }}</span>
      @else
        <span class="hint live" id="response-human">—</span>
      @enderror
      <div class="quick-pills">
        <button type="button" class="quick-pill" onclick="setMin('response_minutes',30)">30 min</button>
        <button type="button" class="quick-pill" onclick="setMin('response_minutes',60)">1 hour</button>
        <button type="button" class="quick-pill" onclick="setMin('response_minutes',120)">2 hours</button>
        <button type="button" class="quick-pill" onclick="setMin('response_minutes',480)">8 hours</button>
        <button type="button" class="quick-pill" onclick="setMin('response_minutes',1440)">1 day</button>
      </div>
    </div>
  </div>

  {{-- SECTION 3 — Resolution time --}}
  <div class="section">
    <div class="section-title">Resolution time</div>
    <div class="section-sub">How long until the job must be marked complete. Must be ≥ response time.</div>

    <div class="field">
      <label for="resolution_minutes">Resolution time (minutes) <span class="req">*</span></label>
      <input type="number" id="resolution_minutes" name="resolution_minutes"
             min="1" max="525600" step="1" required
             value="{{ old('resolution_minutes', $policy->resolution_minutes) }}"
             class="input @error('resolution_minutes') has-error @enderror" />
      @error('resolution_minutes')
        <span class="err">{{ $message }}</span>
      @else
        <span class="hint live" id="resolution-human">—</span>
      @enderror
      <div class="quick-pills">
        <button type="button" class="quick-pill" onclick="setMin('resolution_minutes',120)">2 hours</button>
        <button type="button" class="quick-pill" onclick="setMin('resolution_minutes',240)">4 hours</button>
        <button type="button" class="quick-pill" onclick="setMin('resolution_minutes',480)">8 hours</button>
        <button type="button" class="quick-pill" onclick="setMin('resolution_minutes',1440)">1 day</button>
        <button type="button" class="quick-pill" onclick="setMin('resolution_minutes',2880)">2 days</button>
        <button type="button" class="quick-pill" onclick="setMin('resolution_minutes',10080)">1 week</button>
      </div>
    </div>
  </div>

  {{-- SECTION 4 — Clock --}}
  <div class="section">
    <div class="section-title">SLA clock behaviour</div>
    <div class="section-sub">Whether the clock pauses outside business hours and on holidays.</div>

    <div class="active-row">
      <input type="hidden" name="uses_business_hours" value="0">
      <input type="checkbox" name="uses_business_hours" id="uses_business_hours" value="1"
             @checked(old('uses_business_hours', $policy->exists ? $policy->uses_business_hours : true))>
      <label for="uses_business_hours">
        Only count time inside business hours and non-holidays
      </label>
    </div>
    <span class="hint" style="margin-top:8px;display:block">
      Off = 24 × 7 clock (used for Critical / Emergency). On = clock pauses evenings, weekends and holidays.
    </span>
  </div>

  <div class="form-actions">
    <a href="{{ route('admin.sla-policies.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">
      {{ $mode === 'create' ? 'Create policy' : 'Save changes' }}
    </button>
  </div>
</form>

<script>
function humanDuration(mins) {
  mins = parseInt(mins, 10);
  if (!mins || mins < 1) return '—';
  const d = Math.floor(mins / 1440);
  const h = Math.floor((mins % 1440) / 60);
  const m = mins % 60;
  const parts = [];
  if (d) parts.push(d + 'd');
  if (h) parts.push(h + 'h');
  if (m) parts.push(m + 'm');
  return '= ' + parts.join(' ');
}

function setMin(id, val) {
  const el = document.getElementById(id);
  el.value = val;
  el.dispatchEvent(new Event('input'));
}

['response_minutes', 'resolution_minutes'].forEach(id => {
  const el    = document.getElementById(id);
  const human = document.getElementById(id === 'response_minutes' ? 'response-human' : 'resolution-human');
  if (!el || !human) return;
  const sync = () => human.textContent = humanDuration(el.value);
  el.addEventListener('input', sync);
  sync();
});

document.getElementById('sla-form').addEventListener('submit', function (e) {
  const response   = parseInt(document.getElementById('response_minutes').value, 10);
  const resolution = parseInt(document.getElementById('resolution_minutes').value, 10);
  if (response && resolution && resolution < response) {
    e.preventDefault();
    if (window.Swal) {
      Swal.fire({
        icon: 'warning',
        title: 'Resolution time too short',
        text: 'Resolution time must be greater than or equal to response time.'
      });
    } else {
      alert('Resolution time must be greater than or equal to response time.');
    }
  }
});
</script>
@endsection