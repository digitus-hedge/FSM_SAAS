@extends('layouts.admin')
@section('title', 'Business hours and holidays')
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  /* weekly hours grid */
  .wh-head{display:grid;grid-template-columns:140px 70px 1fr 160px;gap:16px;padding:0 4px 8px;font:600 9.5px var(--font-body);letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);border-bottom:1px solid var(--ln)}
  .wh-row{display:grid;grid-template-columns:140px 70px 1fr 160px;gap:16px;align-items:center;padding:11px 4px;border-bottom:1px solid var(--ln)}
  .wh-row:last-of-type{border-bottom:0}
  .wh-day{font:700 13px var(--font-body);color:var(--ink)}
  .wh-row.is-closed .wh-day{color:var(--muted)}
  .wh-times{display:flex;align-items:center;gap:10px}
  .wh-times .to{color:var(--muted);font:500 12.5px var(--font-body)}
  .time-input{font:500 13px var(--font-body);height:36px;padding:0 12px;border-radius:10px;border:1px solid var(--ln);background:var(--surface);color:var(--ink);outline:none;font-variant-numeric:tabular-nums;min-width:120px;box-sizing:border-box}
  .time-input:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
  .closed-text{color:var(--muted);font:500 12.5px var(--font-body)}
  .hours-cell{display:flex;align-items:center;min-height:36px}
  .allday-chk{align-items:center;gap:8px;cursor:pointer;font:600 12.5px var(--font-body);color:var(--ink);user-select:none}
  .allday-chk input{appearance:none;-webkit-appearance:none;width:17px;height:17px;border:1.5px solid var(--ln);border-radius:5px;cursor:pointer;position:relative;flex-shrink:0;background:var(--surface);margin:0}
  .allday-chk input:checked{background:var(--btn);border-color:var(--acc)}
  .allday-chk input:checked::after{content:'';position:absolute;left:5px;top:1px;width:4px;height:9px;border:solid var(--btntx);border-width:0 2px 2px 0;transform:rotate(45deg)}

  .req-star{color:var(--red);font-weight:800;margin-left:2px}
  .xyear{width:auto;height:34px;min-width:100px}

  /* Form inside SweetAlert */
  .swal-form{text-align:left;display:flex;flex-direction:column;gap:14px;padding:4px 2px 2px}
  .swal-form label{display:block;font:600 12px var(--font-body);color:var(--ink);margin-bottom:6px}
  .swal-form input{width:100%;border:1px solid var(--ln);border-radius:10px;padding:0 12px;height:38px;font:500 13px var(--font-body);outline:none;transition:border-color .15s,box-shadow .15s;box-sizing:border-box}
  .swal-form input:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
  .swal-form input.has-err{border-color:var(--red)!important;box-shadow:0 0 0 3px color-mix(in srgb,var(--red) 14%,transparent)!important}
  .swal2-validation-message{background:color-mix(in srgb,var(--red) 10%,var(--surface))!important;color:var(--red)!important;border-radius:10px!important;font-weight:600!important;padding:10px 14px!important}
  .swal2-validation-message .val-ico{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;background:var(--red);color:#fff;border-radius:50%;font-size:11px;font-weight:800;margin-right:8px}
  .swal2-validation-message::before{display:none!important}
  .swal-btn-blue{background:var(--btn)!important;color:var(--btntx)!important;border-radius:10px!important;padding:10px 22px!important;font-weight:700!important}

  @media (max-width:720px){
    .wh-head{display:none}
    .wh-row{grid-template-columns:1fr auto;gap:10px}
    .wh-row .hours-cell,.wh-row .allday-chk{grid-column:1 / -1}
  }
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Business hours and holidays</h1>
    <div class="xsub">Hours and holidays count only for SLA policies that use business hours. Time zone: {{ config('app.timezone') }}.</div>
  </div>
  <div class="xacts">
    <button type="submit" form="bh-form" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <span>Save hours</span>
    </button>
  </div>
</div>

{{-- ===================== WEEKLY HOURS ===================== --}}
<form method="POST" action="{{ route('admin.tenant-business-hours.update') }}" id="bh-form">
  @csrf @method('PUT')

  <section class="xc" style="padding:16px 18px;margin-bottom:16px">
    <div class="xcap">Weekly hours</div>

    <div class="wh-head">
      <div>Day</div>
      <div>Open</div>
      <div>Hours</div>
      <div></div>
    </div>

    @php $order = [1, 2, 3, 4, 5, 6, 0]; @endphp

    @foreach ($order as $wd)
      @php
        $row = $hours[$wd] ?? null;
        if (!$row) continue;
        $isOpen = old("hours.$wd.is_open", $row->is_open) ? true : false;
        $opens  = old("hours.$wd.opens_at",  optional($row->opens_at)->format('H:i') ?? '09:00');
        $closes = old("hours.$wd.closes_at", optional($row->closes_at)->format('H:i') ?? '18:00');
        $isAllDay = $opens === '00:00' && ($closes === '23:59' || $closes === '00:00');
      @endphp

      <div class="wh-row {{ $isOpen ? '' : 'is-closed' }}" data-wd="{{ $wd }}">
        <input type="hidden" name="hours[{{ $wd }}][weekday]" value="{{ $wd }}">
        <input type="hidden" name="hours[{{ $wd }}][is_open]" value="{{ $isOpen ? '1' : '0' }}" class="hidden-isopen">

        <div class="wh-day">{{ $weekdays[$wd] }}</div>

        <label class="xtg">
          <input type="checkbox" class="toggle-open" {{ $isOpen ? 'checked' : '' }}>
          <i></i>
        </label>

        {{-- Hours column: one of 3 states: times / "Open all day" / "Closed" --}}
        <div class="hours-cell">
          <div class="wh-times state-times" style="display:none">
            <input type="time" name="hours[{{ $wd }}][opens_at]"  value="{{ $opens }}"  class="time-input input-opens">
            <span class="to">to</span>
            <input type="time" name="hours[{{ $wd }}][closes_at]" value="{{ $closes }}" class="time-input input-closes">
          </div>
          <div class="closed-text state-allday" style="display:none">Open all day</div>
          <div class="closed-text state-closed" style="display:none">Closed</div>
        </div>

        {{-- "Open all day" checkbox (hidden when toggle is off) --}}
        <label class="allday-chk" style="display:{{ $isOpen ? 'flex' : 'none' }}">
          <input type="checkbox" class="allday-input" {{ $isAllDay ? 'checked' : '' }}>
          Open all day
        </label>
      </div>
    @endforeach
  </section>
</form>

{{-- ===================== HOLIDAYS ===================== --}}
<div class="xbar" id="holidays">
  <div class="xcap" style="margin:0">Holidays</div>
  <div class="xacts">
    <select class="xin xyear" onchange="window.location = '?year=' + this.value" aria-label="Year">
      @foreach ($years as $y)
        <option value="{{ $y }}" @selected((int) $year === (int) $y)>{{ $y }}</option>
      @endforeach
    </select>
    <button type="button" class="xb pri" onclick="openHolidayModal()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
      <span>Add holiday</span>
    </button>
  </div>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead>
      <tr>
        <th style="width:150px">Date</th>
        <th>Name</th>
        <th class="r" style="width:110px">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($holidays as $h)
        <tr>
          <td class="b" style="font-variant-numeric:tabular-nums">{{ $h->holiday_date->format('d M Y') }}</td>
          <td>{{ $h->name }}</td>
          <td>
            <div class="xrow">
              <button type="button" class="xic" data-tip="Edit" aria-label="Edit"
                      onclick='openHolidayModal(@json(["id"=>$h->id,"name"=>$h->name,"holiday_date"=>$h->holiday_date->format("Y-m-d")]))'>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                </svg>
              </button>
              <form method="POST" action="{{ route('admin.tenant-holidays.destroy', $h) }}" style="margin:0" class="needs-confirm"
                    data-confirm-title="Remove this holiday?" data-confirm-ok="Yes, remove" data-confirm-ok-color="red">
                @csrf @method('DELETE')
                <button type="submit" class="xic" data-tip="Remove" aria-label="Remove">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                  </svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="3" class="xempty">No holidays recorded for {{ $year }}.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</section>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
<script>
// ===== Weekly hours UI =====
(function () {
  document.querySelectorAll('.wh-row').forEach(row => {
    const openInput    = row.querySelector('.toggle-open');
    const hiddenIsOpen = row.querySelector('.hidden-isopen');
    const stateTimes   = row.querySelector('.state-times');
    const stateAllday  = row.querySelector('.state-allday');
    const stateClosed  = row.querySelector('.state-closed');
    const alldayWrap   = row.querySelector('.allday-chk');
    const allChk       = row.querySelector('.allday-input');
    const oIn          = row.querySelector('.input-opens');
    const cIn          = row.querySelector('.input-closes');

    function render() {
      const isOpen   = openInput.checked;
      const isAllDay = allChk.checked;

      row.classList.toggle('is-closed', !isOpen);
      hiddenIsOpen.value = isOpen ? '1' : '0';

      stateTimes.style.display  = 'none';
      stateAllday.style.display = 'none';
      stateClosed.style.display = 'none';

      if (!isOpen)       stateClosed.style.display = 'block';
      else if (isAllDay) stateAllday.style.display = 'block';
      else               stateTimes.style.display  = 'flex';

      alldayWrap.style.display = isOpen ? 'flex' : 'none';
    }

    openInput.addEventListener('change', render);
    allChk.addEventListener('change', () => {
      if (allChk.checked) { oIn.value = '00:00'; cIn.value = '23:59'; }
      else                { oIn.value = oIn.value || '09:00'; cIn.value = cIn.value || '18:00'; }
      render();
    });

    render();
  });
})();

// ===== Holiday modal (add/edit) =====
const HOL_URLS = {
  store:  @json(route('admin.tenant-holidays.store')),
  update: id => `{{ url('admin/tenant-holidays') }}/${id}`,
};
const CSRF = @json(csrf_token());

function openHolidayModal(h = null) {
  const edit = !!h?.id;
  const esc  = s => (s ?? '').toString().replace(/&/g,'&amp;').replace(/"/g,'&quot;');

  Swal.fire({
    title: edit ? 'Edit holiday' : 'Add holiday',
    html: `
      <div class="swal-form">
        <div>
          <label>Name <span class="req-star">*</span></label>
          <input id="h-name" type="text" value="${esc(h?.name)}" placeholder="e.g. National Day">
        </div>
        <div>
          <label>Date <span class="req-star">*</span></label>
          <input id="h-date" type="date" value="${esc(h?.holiday_date)}">
        </div>
      </div>`,
    showCancelButton: true,
    confirmButtonText: 'Save',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    focusConfirm: false,
    customClass: { confirmButton: 'swal-btn-blue' },
    width: 480,
    didOpen: () => document.getElementById('h-name').focus(),
    preConfirm: () => {
      const name = document.getElementById('h-name').value.trim();
      const date = document.getElementById('h-date').value;
      const nameEl = document.getElementById('h-name');
      const dateEl = document.getElementById('h-date');

      // Clear previous error states
      nameEl.classList.remove('has-err');
      dateEl.classList.remove('has-err');

      if (!name) {
        nameEl.classList.add('has-err');
        Swal.showValidationMessage('<span class="val-ico">⚠</span> Name is required');
        nameEl.focus();
        return false;
      }
      if (!date) {
        dateEl.classList.add('has-err');
        Swal.showValidationMessage('<span class="val-ico">⚠</span> Date is required');
        dateEl.focus();
        return false;
      }
      return { name, holiday_date: date };
    }
  }).then(async r => {
    if (!r.isConfirmed) return;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = edit ? HOL_URLS.update(h.id) : HOL_URLS.store;
    form.innerHTML = `
      <input type="hidden" name="_token" value="${CSRF}">
      ${edit ? '<input type="hidden" name="_method" value="PUT">' : ''}
      <input type="hidden" name="name" value="${esc(r.value.name)}">
      <input type="hidden" name="holiday_date" value="${esc(r.value.holiday_date)}">
    `;
    document.body.appendChild(form);
    form.submit();
  });
}

// ===== Success toast =====
@if (session('success'))
  Swal.fire({
    toast: true, position: 'top-end', icon: 'success',
    title: @json(session('success')),
    showConfirmButton: false, timer: 2500
  });
@endif

// ===== Re-open the holiday modal when the save failed validation =====
@if ($errors->any() && (old('name') || old('holiday_date')))
  document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
      icon: 'error',
      title: 'Could not save holiday',
      text: @json($errors->first()),
      confirmButtonText: 'Fix it'
    }).then(() => {
      openHolidayModal({
        name: @json(old('name')),
        holiday_date: @json(old('holiday_date')),
      });
      document.getElementById('holidays')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });
@elseif ($errors->any())
  document.addEventListener('DOMContentLoaded', () => {
    Swal.fire({
      icon: 'error',
      title: 'Could not save business hours',
      text: @json($errors->first()),
      confirmButtonText: 'OK'
    });
  });
@endif
</script>
@endsection
