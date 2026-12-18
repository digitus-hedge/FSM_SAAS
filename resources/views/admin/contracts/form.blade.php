@extends('layouts.admin')

@php
    $mode = $mode ?? ($contract->exists ? 'edit' : 'create');
    $date = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->format('Y-m-d') : '';
    $locked = $contract->exists && $contract->isLocked();
    $isDraft = ! $contract->exists || $contract->status === 'draft';
    $showMoney = $showMoney ?? false;
    $statusClass = ['draft' => 't-mu', 'active' => 't-ok', 'expiring_soon' => 't-amb', 'expired' => 't-cor', 'renewed' => 't-mu', 'cancelled' => 't-mu'];
@endphp

@section('title', $mode === 'create' ? 'New ' . strtolower($label) : $contract->contract_number)
@section('hide_layout_errors', true)

@section('content')
@include('layouts._page_ui')
<style>
  .xb.dng{color:var(--red)}
  .xpill{display:inline-block;font:600 11.5px var(--font-body);color:var(--ink);background:var(--field);padding:3px 9px;border-radius:7px}
  .xcard{padding:22px;max-width:860px}
  #contract-form .xf{margin-bottom:16px}
  #contract-form .xf:last-child{margin-bottom:0}
  .xin.err{border-color:var(--red)}
  .errtxt{font:600 11px var(--font-body);color:var(--red)}
  textarea.xin{height:auto;min-height:88px;padding:10px 12px;resize:vertical;font-family:var(--font-body)}
  input[type=file].xin{height:auto;padding:8px 12px}
  .two{display:grid;grid-template-columns:1fr 1fr;gap:16px}
  .three{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px}
  @media (max-width:700px){.two,.three{grid-template-columns:1fr}}
  .formact{display:flex;gap:8px;align-items:center;margin-top:22px;padding-top:18px;border-top:1px solid var(--ln);flex-wrap:wrap}
  .checks{border:1px solid var(--ln);border-radius:10px;padding:8px 12px;max-height:220px;overflow-y:auto;background:var(--surface)}
  .checks label{display:flex;align-items:center;gap:10px;font:500 13px var(--font-body);margin:0;padding:5px 0;cursor:pointer;color:var(--ink)}
  .checks input{width:16px;height:16px;accent-color:var(--acc)}
  .sect{font:700 14px var(--font-display);margin:6px 0 14px;color:var(--ink)}
  .sepline{border:0;border-top:1px solid var(--ln);margin:8px 0 20px}
  .xnote,.xok{max-width:860px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $mode === 'create' ? 'New ' . strtolower($label) : $contract->contract_number }}</h1>
    @if ($mode === 'edit')
      <div class="xsub" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <span class="xpill">{{ $contract->contract_number }}</span>
        <span class="xsd {{ $statusClass[$contract->status] ?? 't-mu' }}"><i></i>{{ $contract->status_label }}</span>
        <span class="xpill">Calls used: {{ $contract->calls_used_current_period }}{{ $contract->max_calls ? ' of ' . $contract->max_calls : '' }}</span>
      </div>
    @else
      <div class="xsub"><a href="{{ route('admin.contracts.index') }}" style="color:inherit">{{ $plural }}</a> / New {{ strtolower($label) }}</div>
    @endif
  </div>
</div>

@if (session('error'))
  <div class="xnote t-cor">{{ session('error') }}</div>
@endif
@if (session('success'))
  <div class="xok">{{ session('success') }}</div>
@endif
@if ($errors->any())
  <div class="xnote t-cor">Please fix the highlighted fields and save again.</div>
@endif

<form method="POST"
      action="{{ $mode === 'create' ? route('admin.contracts.store') : route('admin.contracts.update', $contract) }}"
      id="contract-form" enctype="multipart/form-data" novalidate>
  @csrf
  @if ($mode === 'edit') @method('PUT') @endif

  <div class="xc xcard">

    <div class="sect">Basics</div>
    <div class="two">
      <div class="xf">
        <label for="client_id">Client <span style="color:var(--red)">*</span></label>
        <select id="client_id" name="client_id" required @disabled($locked) class="xin @error('client_id') err @enderror">
          <option value="">Choose a client</option>
          @foreach ($clients as $c)
            <option value="{{ $c->id }}" @selected((string) old('client_id', $contract->client_id) === (string) $c->id)>{{ $c->name }}</option>
          @endforeach
        </select>
        @error('client_id')<div class="errtxt">{{ $message }}</div>@else
          @if ($locked)<small>The client and the type cannot be changed after the contract is active.</small>@endif
        @enderror
      </div>

      <div class="xf">
        <label>Number</label>
        <input class="xin" value="{{ $mode === 'edit' ? $contract->contract_number : 'Assigned when you save' }}" disabled>
        <small>Numbers come from the company's numbering sequence and do not change.</small>
      </div>
    </div>

    <div class="three">
      <div class="xf">
        <label for="contract_type">Type <span style="color:var(--red)">*</span></label>
        <select id="contract_type" name="contract_type" required @disabled($locked) class="xin @error('contract_type') err @enderror">
          @foreach (\App\Models\Contract::TYPES as $k => $v)
            <option value="{{ $k }}" @selected(old('contract_type', $contract->contract_type) === $k)>{{ $v }}</option>
          @endforeach
        </select>
        @error('contract_type')<div class="errtxt">{{ $message }}</div>@enderror
      </div>
      <div class="xf">
        <label>Status</label>
        <div style="padding:9px 0"><span class="xsd {{ $statusClass[$contract->status ?: 'draft'] ?? 't-mu' }}"><i></i>{{ \App\Models\Contract::STATUSES[$contract->status ?: 'draft'] }}</span></div>
        <small>Use Activate, Renew and Cancel to change the status.</small>
      </div>
      <div class="xf">
        <label>&nbsp;</label>
        <label style="display:flex;align-items:center;gap:10px;font-weight:600;margin:12px 0 0">
          <input type="hidden" name="auto_renew" value="0">
          <input type="checkbox" name="auto_renew" value="1" style="width:16px;height:16px;accent-color:var(--acc)" @checked(old('auto_renew', $contract->auto_renew))>
          Auto-renew
        </label>
        @error('auto_renew')<div class="errtxt">{{ $message }}</div>@enderror
      </div>
    </div>

    <div class="two">
        <div class="xf">
          <label for="start_date">Start date <span style="color:var(--red)">*</span></label>
          <input type="date" id="start_date" name="start_date" value="{{ $date(old('start_date', $contract->start_date)) }}"  class="xin @error('start_date') err @enderror">
          @error('start_date')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
        <div class="xf">
          <label for="end_date">End date <span style="color:var(--red)">*</span></label>
          <input type="date" id="end_date" name="end_date" value="{{ $date(old('end_date', $contract->end_date)) }}"  class="xin @error('end_date') err @enderror">
          @error('end_date')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
    </div>

    <hr class="sepline">
    <div class="sect">Service levels and call cap</div>
    <div class="two">
        <div class="xf">
          <label for="response_sla_minutes">Response SLA (minutes)</label>
          <input type="number" id="response_sla_minutes" name="response_sla_minutes" value="{{ old('response_sla_minutes', $contract->response_sla_minutes) }}" min="1" class="xin @error('response_sla_minutes') err @enderror">
          @error('response_sla_minutes')<div class="errtxt">{{ $message }}</div>@else<small>Leave empty to use the normal SLA policy.</small>@enderror
        </div>
        <div class="xf">
          <label for="resolution_sla_minutes">Resolution SLA (minutes)</label>
          <input type="number" id="resolution_sla_minutes" name="resolution_sla_minutes" value="{{ old('resolution_sla_minutes', $contract->resolution_sla_minutes) }}" min="1" class="xin @error('resolution_sla_minutes') err @enderror">
          @error('resolution_sla_minutes')<div class="errtxt">{{ $message }}</div>@else<small>Leave empty to use the normal SLA policy.</small>@enderror
        </div>
    </div>
    <div class="two">
        <div class="xf">
          <label for="max_calls">Call cap</label>
          <input type="number" id="max_calls" name="max_calls" value="{{ old('max_calls', $contract->max_calls) }}" min="1" class="xin @error('max_calls') err @enderror">
          @error('max_calls')<div class="errtxt">{{ $message }}</div>@else<small>Leave empty for no cap.</small>@enderror
        </div>
      <div class="xf">
        <label for="call_period">Call period <span style="color:var(--red)">*</span></label>
        <select id="call_period" name="call_period" class="xin @error('call_period') err @enderror">
          @foreach (\App\Models\Contract::CALL_PERIODS as $k => $v)
            <option value="{{ $k }}" @selected(old('call_period', $contract->call_period) === $k)>{{ $v }}</option>
          @endforeach
        </select>
        @error('call_period')<div class="errtxt">{{ $message }}</div>@enderror
      </div>
    </div>

    @if ($showMoney)
    <hr class="sepline">
    <div class="sect">Value and payment</div>
    <div class="two">
        <div class="xf">
          <label for="annual_value">Annual value</label>
          <input type="number" id="annual_value" name="annual_value" value="{{ old('annual_value', $contract->annual_value) }}" min="0" step="0.001" class="xin @error('annual_value') err @enderror">
          @error('annual_value')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
        <div class="xf">
          <label for="payment_terms">Payment terms</label>
          <input type="text" id="payment_terms" name="payment_terms" value="{{ old('payment_terms', $contract->payment_terms) }}" maxlength="120" class="xin @error('payment_terms') err @enderror">
          @error('payment_terms')<div class="errtxt">{{ $message }}</div>@enderror
        </div>
    </div>

    @endif

    <hr class="sepline">
    <div class="sect">What this {{ strtolower($label) }} covers</div>
    <div class="two">
      <div class="xf">
        <label>Covered sites</label>
        <div class="checks" id="site-checks">
          @forelse ($sites as $s)
            <label data-client="{{ $s->client_id }}">
              <input type="checkbox" name="site_ids[]" value="{{ $s->id }}" @checked(in_array($s->id, $coveredSites))>
              {{ $s->name }}@if ($s->site_code) <span class="cell-muted" style="color:var(--subtle)">· {{ $s->site_code }}</span>@endif
            </label>
          @empty
            <small>No client sites yet.</small>
          @endforelse
          <small id="site-empty" style="display:none">Choose a client to see its sites.</small>
        </div>
        @error('site_ids')<div class="errtxt">{{ $message }}</div>@else
          <small>Tick none to cover all of the client's sites.</small>
        @enderror
      </div>

      <div class="xf">
        <label>Covered categories</label>
        <div class="checks">
          @foreach ($categories as $cat)
            <label>
              <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}" @checked(in_array($cat->id, $coveredCats))>
              {{ $cat->name }}
            </label>
          @endforeach
        </div>
        @error('category_ids')<div class="errtxt">{{ $message }}</div>@else
          <small>Tick none to cover all categories.</small>
        @enderror
      </div>
    </div>

    <div class="xnoteg" id="cover-line" style="margin:-6px 0 18px"></div>

    <div class="xf">
      <label for="notes">Notes</label>
      <textarea id="notes" name="notes" rows="4" maxlength="5000" class="xin @error('notes') err @enderror">{{ old('notes', $contract->notes) }}</textarea>
      @error('notes')<div class="errtxt">{{ $message }}</div>@enderror
    </div>

    @if ($showMoney)
      <hr class="sepline">
      <div class="sect">Documents</div>
      <div class="xf">
        <label for="documents">Attach the signed contract</label>
        <input type="file" id="documents" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="xin @error('documents') err @enderror @error('documents.*') err @enderror">
        @error('documents')<div class="errtxt">{{ $message }}</div>@enderror
        @error('documents.*')<div class="errtxt">{{ $message }}</div>@enderror
        <small>PDF, JPG or PNG. Up to 5 files of 10 MB each.</small>
        @if ($documents->count())
          <small style="margin-top:6px"><strong>{{ $documents->count() }}</strong> already attached: {{ $documents->pluck('original_name')->implode(', ') }}. Remove files from the Documents tab of the contract.</small>
        @endif
      </div>
    @endif

    <div class="formact">
      @if ($isDraft)
        <button type="submit" name="action" value="save_draft" class="xb">Save draft</button>
        <button type="submit" name="action" value="activate" class="xb pri">Activate</button>
      @else
        <button type="submit" name="action" value="save" class="xb pri">Save changes</button>
      @endif
      <a href="{{ $contract->exists ? route('admin.contracts.show', $contract) : route('admin.contracts.index') }}" class="xb">Back</a>
    </div>
  </div>
</form>

<script>
(function () {
  const client = document.getElementById('client_id');
  const labels = Array.from(document.querySelectorAll('#site-checks label[data-client]'));
  const empty  = document.getElementById('site-empty');

  function filterSites() {
    const c = client.value;
    let shown = 0;
    labels.forEach(l => {
      const ok = c && l.dataset.client === c;
      l.style.display = ok ? '' : 'none';
      if (!ok) l.querySelector('input').checked = false;
      if (ok) shown++;
    });
    empty.style.display = (!c && labels.length) ? '' : 'none';
    if (c && !shown && labels.length) { empty.textContent = 'This client has no sites yet.'; empty.style.display = ''; }
  }
  const line = document.getElementById('cover-line');
  function coverLine() {
    const n = document.querySelectorAll('#site-checks input:checked').length;
    line.textContent = n ? ('Covers ' + n + (n === 1 ? ' site' : ' sites')) : "Covers all of this client's sites";
  }
  document.getElementById('site-checks').addEventListener('change', coverLine);
  client.addEventListener('change', () => { filterSites(); coverLine(); });
  filterSites(); coverLine();

  document.querySelectorAll('#contract-form .err').forEach(el => {
    const clear = () => { el.classList.remove('err'); const m = el.parentElement.querySelector('.errtxt'); if (m) m.remove(); };
    el.addEventListener('input', clear); el.addEventListener('change', clear);
  });
})();
</script>
@endsection