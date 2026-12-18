@extends('layouts.admin')
@section('title', 'Terminology')

@section('content')
@include('layouts._page_ui')
<style>
  .xtbl.term{min-width:760px}
  .xtbl.term td.dflt{font-weight:700}
  .xsample{margin:14px 0 0;padding:12px 16px;background:var(--field);border:1px solid var(--ln);border-radius:12px;font:500 12.5px var(--font-body);color:var(--ink)}
  .xsample strong{color:var(--acc);font-weight:700}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Terminology</h1>
    <div class="xsub">Rename the words your company uses. Roles, statuses and audit names are not renamed.</div>
  </div>
  <div class="xacts">
    <button type="submit" form="term-form" class="xb pri">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
      <span>Save</span>
    </button>
  </div>
</div>

<form method="POST" action="{{ route('admin.terminology.update') }}" id="term-form">
  @csrf @method('PUT')

  <section class="xc xc-t">
    <table class="xtbl term">
      <thead>
        <tr>
          <th style="width:200px">Default word</th>
          <th>Your singular word</th>
          <th>Your plural word</th>
          <th class="r" style="width:100px"></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($rows as $r)
          <tr data-key="{{ $r['key'] }}"
              data-default-singular="{{ $r['default_singular'] }}"
              data-default-plural="{{ $r['default_plural'] }}">
            <td class="dflt">{{ $r['default_singular'] }}</td>
            <td>
              <input type="text" name="terms[{{ $r['key'] }}][singular]"
                     value="{{ old('terms.'.$r['key'].'.singular', $r['singular']) }}"
                     class="xin inp inp-sing" maxlength="80" required>
            </td>
            <td>
              <input type="text" name="terms[{{ $r['key'] }}][plural]"
                     value="{{ old('terms.'.$r['key'].'.plural', $r['plural']) }}"
                     class="xin inp inp-plur" maxlength="80" required>
            </td>
            <td class="r">
              <button type="button" class="xb" onclick="resetRow(this)">Reset</button>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </section>

  {{-- Live preview sample --}}
  <div class="xsample">
    Example sentence using your words: "Create a <strong id="sample-sing">service request</strong>."
    and "e.g. 12 <strong id="sample-plur">service requests</strong> found."
  </div>
</form>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
<script>
function resetRow(btn) {
  const tr = btn.closest('tr');
  tr.querySelector('.inp-sing').value = tr.dataset.defaultSingular;
  tr.querySelector('.inp-plur').value = tr.dataset.defaultPlural;
  updateSample();
}

function updateSample() {
  // Keep the sample sentence in sync with the "service_request" row (the first row)
  const sr = document.querySelector('tr[data-key="service_request"]');
  if (!sr) return;
  document.getElementById('sample-sing').textContent =
    sr.querySelector('.inp-sing').value.toLowerCase();
  document.getElementById('sample-plur').textContent =
    sr.querySelector('.inp-plur').value.toLowerCase();
}

document.querySelectorAll('.inp').forEach(i => i.addEventListener('input', updateSample));
updateSample();

@if (session('success'))
  Swal.fire({toast:true,position:'top-end',icon:'success',title:@json(session('success')),showConfirmButton:false,timer:2500});
@endif

@if ($errors->any())
  Swal.fire({icon:'error',title:'Could not save',text:'Please check the highlighted rows.'});
@endif
</script>
@endsection
