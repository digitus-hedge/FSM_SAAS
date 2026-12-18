@extends('layouts.admin')
@section('title', $quote->quote_number)

@section('content')
@include('layouts._page_ui')
<style>
  .pill-oc{display:inline-block;background:var(--field);color:var(--muted);padding:3px 10px;border-radius:999px;font:700 11.5px var(--font-body);margin-left:6px}
  .card{padding:22px}
  .fld{margin-bottom:18px;display:flex;flex-direction:column;gap:6px}
  .fld label{display:block;font:600 12px var(--font-body);color:var(--ink)}
  .fld .req{color:var(--red)}
  .fld input, .fld select, .fld textarea{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid var(--ln);border-radius:10px;font:500 13px var(--font-body);background:var(--surface);color:var(--ink);outline:none}
  .fld input:focus, .fld select:focus, .fld textarea:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb, var(--acc) 16%, transparent)}

  .lines-head{display:grid;grid-template-columns:1fr 90px 90px 120px 140px 90px 32px;gap:10px;padding:0 2px 8px;font:600 9.5px var(--font-body);color:var(--subtle);text-transform:uppercase;letter-spacing:.1em;border-bottom:1px solid var(--ln)}
  .line-row{display:grid;grid-template-columns:1fr 90px 90px 120px 140px 90px 32px;gap:10px;align-items:flex-start;padding:12px 2px;border-bottom:1px solid var(--ln)}
  .line-row .cell{display:flex;flex-direction:column;gap:3px}
  .line-row input, .line-row select{padding:9px 12px;border:1px solid var(--ln);border-radius:10px;font:500 13px var(--font-body);background:var(--surface);color:var(--ink);width:100%;box-sizing:border-box}
  .line-row input.has-err, .line-row select.has-err{border-color:var(--red);background:color-mix(in srgb,var(--red) 10%,var(--surface))}
  .line-row input.has-err:focus{box-shadow:0 0 0 3px color-mix(in srgb, var(--red) 15%, transparent)}
  .line-err{color:var(--red);font-size:11.5px;font-weight:600;line-height:1.3;margin-top:1px}
  .line-row .line-total{text-align:right;font-weight:600;padding-top:12px;font-variant-numeric:tabular-nums}
  .line-row .btn-rm{align-self:flex-start;margin-top:4px}

  .btn-rm{background:var(--surface);border:1px solid var(--ln);border-radius:50%;width:28px;height:28px;cursor:pointer;color:var(--muted)}
  .btn-rm:hover{background:color-mix(in srgb,var(--red) 10%,var(--surface));color:var(--red)}
  .btn-add{margin-top:16px;background:var(--surface);border:1px solid var(--ln);border-radius:10px;height:34px;padding:0 14px;font:600 12.5px var(--font-body);color:var(--ink);cursor:pointer;display:inline-flex;gap:6px;align-items:center}
  .totals{display:flex;justify-content:flex-end;margin-top:20px}
  .totals table{min-width:300px;font:500 13.5px var(--font-body)}
  .totals td{padding:6px 0}
  .totals .big{font:800 16px var(--font-display);border-top:1px solid var(--ln);padding-top:10px}
  .footer-btns{display:flex;gap:8px;margin-top:22px;padding-top:18px;border-top:1px solid var(--ln);justify-content:flex-end}
  .btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;height:36px;padding:0 14px;border-radius:10px;font:600 12.5px var(--font-body);text-decoration:none;cursor:pointer;border:1px solid var(--ln);background:var(--surface);color:var(--ink)}
  .btn.ghost{background:var(--surface)}
  .btn.sm{height:32px;padding:0 12px;font-size:12px}
  .btn-primary{background:var(--btn);color:var(--btntx);border-color:transparent}
  .err{color:var(--red);font-size:12px;margin-top:4px}

  .err-summary{background:color-mix(in srgb,var(--red) 10%,var(--surface));border:1px solid var(--ln);color:var(--red);padding:14px 16px;border-radius:12px;margin-bottom:16px;font-size:13.5px}
  .err-summary strong{display:block;margin-bottom:4px}
  .err-summary ul{margin:4px 0 0 18px;padding:0}
</style>

@php
  $currencyCode = strtoupper($quote->currency_code ?: $base);
@endphp

<div class="xph">
  <div class="xph-t">
    <div class="xcap"><a href="{{ route('admin.requests-review.index') }}" style="color:inherit;text-decoration:none">Quotes</a> / {{ $quote->quote_number }}</div>
    <h1>Quote {{ $quote->quote_number }}</h1>
    <div class="xsub">
      {{ $sr->sr_number }} {{ $sr->title }}<br>
      {{ $sr->client?->name }}, {{ $sr->site?->name }}
      @if ($sr->coverage_type === 'needs_quote')
        <span class="pill-oc">Out of coverage</span>
      @else
        <span class="pill-oc">{{ ucwords(str_replace('_',' ', $sr->coverage_type ?? '—')) }}</span>
      @endif
    </div>
  </div>
</div>

<form method="POST" action="{{ route('admin.quotes.update', $quote) }}" id="qform">
  @csrf @method('PUT')

  {{-- ===== ERROR SUMMARY ===== --}}


  <div class="xc card">
    @include('admin.billing._currency', ['doc' => $quote, 'currencyFixed' => false])

    <div class="fld" style="max-width:260px">
      <label>Valid until <span class="req">*</span></label>
      <input type="date" name="valid_until"
             value="{{ old('valid_until', optional($quote->valid_until)->format('Y-m-d')) }}"
             required
             class="@error('valid_until') has-err @enderror">
      @error('valid_until')<div class="err">{{ $message }}</div>@enderror
    </div>

    <div class="lines-head">
      <div>Description </div>
      <div>Quantity</div>
      <div>Unit</div>
      <div>Unit rate</div>
      <div>Tax rate</div>
      <div style="text-align:right">Line total</div>
      <div></div>
    </div>

    <div id="lines">
      @php
        $existingLines = $quote->items->isNotEmpty()
          ? $quote->items
          : collect([(object)[
              'description'=>'','quantity'=>1,'unit'=>'',
              'unit_rate'=>0,'tax_rate_id'=>null,'line_total'=>0
          ]]);
      @endphp

      @foreach ($existingLines as $i => $ln)
        <div class="line-row">
          {{-- Description --}}
          <div class="cell">
            <input type="text"
                   name="lines[{{ $i }}][description]"
                   value="{{ old('lines.'.$i.'.description', $ln->description) }}"
                   placeholder="Description"
                    minlength="2" maxlength="255"
                   class="@error('lines.'.$i.'.description') has-err @enderror">
            @error('lines.'.$i.'.description')
              <div class="line-err">{{ $message }}</div>
            @enderror
          </div>

          {{-- Quantity --}}
          <div class="cell">
            <input type="number" step="0.01" min="0.01"
                   name="lines[{{ $i }}][quantity]"
                   value="{{ old('lines.'.$i.'.quantity', $ln->quantity) }}"
                   placeholder="1"

                   class="qty @error('lines.'.$i.'.quantity') has-err @enderror">
            @error('lines.'.$i.'.quantity')
              <div class="line-err">{{ $message }}</div>
            @enderror
          </div>

          {{-- Unit (optional) --}}
          <div class="cell">
            <input type="text"
                   name="lines[{{ $i }}][unit]"
                   value="{{ old('lines.'.$i.'.unit', $ln->unit) }}"
                   placeholder="pc">
          </div>

          {{-- Unit rate --}}
          <div class="cell">
            <input type="number" step="0.01" min="0"
                   name="lines[{{ $i }}][unit_rate]"
                   value="{{ old('lines.'.$i.'.unit_rate', $ln->unit_rate) }}"
                   placeholder="0.00"
                   class="rate @error('lines.'.$i.'.unit_rate') has-err @enderror">
            @error('lines.'.$i.'.unit_rate')
              <div class="line-err">{{ $message }}</div>
            @enderror
          </div>

          {{-- Tax rate --}}
          <div class="cell">
            <select name="lines[{{ $i }}][tax_rate_id]" class="tax">
              <option value="">No tax</option>
              @foreach ($taxRates as $tr)
                <option value="{{ $tr->id }}"
                        data-rate="{{ $tr->rate_percent }}"
                        @selected(old('lines.'.$i.'.tax_rate_id', $ln->tax_rate_id) == $tr->id)>
                  {{ $tr->name }} {{ rtrim(rtrim(number_format($tr->rate_percent,2),'0'),'.') }}%
                </option>
              @endforeach
            </select>
          </div>

          <div class="line-total">0.00</div>
          <button type="button" class="btn-rm" onclick="rmLine(this)">×</button>
        </div>
      @endforeach
    </div>

    <button type="button" class="btn-add" onclick="addLine()">+ Add line</button>

    <div class="fld" style="margin-top:22px;max-width:200px">
      <label>Discount</label>
      <select name="discount_type" id="dtype">
        <option value="none"    @selected($quote->discount_type==='none')>None</option>
        <option value="percent" @selected($quote->discount_type==='percent')>Percent %</option>
        <option value="amount"  @selected($quote->discount_type==='amount')>Amount ({{ $currencyCode }})</option>
      </select>
      <input type="number" step="0.01" min="0" name="discount_value" value="{{ $quote->discount_value }}" id="dval" style="margin-top:8px" placeholder="0">
    </div>

    <div class="totals">
      <table>
        <tr><td style="color:var(--muted)">Subtotal</td><td style="text-align:right"><span id="t-sub">{{ $currencyCode }} 0.00</span></td></tr>
        <tr><td style="color:var(--muted)">Tax</td><td style="text-align:right"><span id="t-tax">{{ $currencyCode }} 0.00</span></td></tr>
        <tr><td style="color:var(--muted)">Discount</td><td style="text-align:right"><span id="t-disc">{{ $currencyCode }} 0.00</span></td></tr>
        <tr><td class="big">Total</td><td class="big" style="text-align:right"><span id="t-total">{{ $currencyCode }} 0.00</span></td></tr>
        <tr><td></td><td style="text-align:right;color:var(--muted);font-size:13px"><span id="base-total-line"></span></td></tr>
      </table>
    </div>

    <div class="fld" style="margin-top:22px">
      <label>Terms</label>
      <textarea name="terms" rows="3">{{ old('terms', $quote->terms) }}</textarea>
    </div>

    <div class="footer-btns">
      <button type="submit" class="btn">Save Draft</button>
      <a href="{{ route('admin.quotes.pdf', $quote) }}" target="_blank" class="btn">Preview PDF</a>
      <button type="submit" class="btn btn-primary" name="and_send" value="1">Send Quote</button>
    </div>
  </div>
</form>

<script>
const cc = () => window.billingCurrency || { code: @json($currencyCode), dec: 2, updateBase() {} };
let lineIdx = {{ $existingLines->count() }};

function addLine() {
  const first = document.querySelector('.line-row');
  const tpl = first.cloneNode(true);

  // Reindex every name attribute
  tpl.querySelectorAll('[name]').forEach(el => {
    el.name = el.name.replace(/lines\[\d+\]/, `lines[${lineIdx}]`);

    if (el.tagName === 'SELECT') {
      el.selectedIndex = 0;
    } else if (el.type === 'number') {
      el.value = el.classList.contains('qty') ? 1 : 0;
    } else {
      el.value = '';
    }
    el.classList.remove('has-err');
  });

  // Strip any inline error messages that were cloned
  tpl.querySelectorAll('.line-err').forEach(e => e.remove());
  tpl.querySelector('.line-total').textContent = '0.00';

  document.getElementById('lines').appendChild(tpl);
  lineIdx++;
  recalc();
}

function rmLine(btn) {
  const rows = document.querySelectorAll('.line-row');
  if (rows.length <= 1) return;
  btn.closest('.line-row').remove();
  recalc();
}

function recalc() {
  // Same steps as the server (blueprint 7.7a): lines, one discount shared by line total, tax on each line after its share.
  const lines = [];
  let sub = 0;
  document.querySelectorAll('.line-row').forEach(r => {
    const q = parseFloat(r.querySelector('.qty').value) || 0;
    const u = parseFloat(r.querySelector('.rate').value) || 0;
    const t = r.querySelector('.tax');
    const rate = t.selectedIndex > 0 ? parseFloat(t.options[t.selectedIndex].dataset.rate) || 0 : 0;
    const line = q * u;
    sub += line;
    lines.push([line, rate]);
    r.querySelector('.line-total').textContent = line.toFixed(cc().dec);
  });
  const dtype = document.getElementById('dtype').value;
  const dval = parseFloat(document.getElementById('dval').value) || 0;
  let disc = 0;
  if (dtype === 'percent') disc = sub * dval / 100;
  if (dtype === 'amount')  disc = dval;
  disc = Math.min(Math.max(disc, 0), sub);
  let tax = 0;
  lines.forEach(([line, rate]) => { tax += (line - (sub > 0 ? disc * line / sub : 0)) * rate / 100; });
  const total = Math.max(0, sub + tax - disc);
  const d = cc().dec, c = cc().code;
  document.getElementById('t-sub').textContent = c + ' ' + sub.toFixed(d);
  document.getElementById('t-tax').textContent = c + ' ' + tax.toFixed(d);
  document.getElementById('t-disc').textContent = c + ' ' + disc.toFixed(d);
  document.getElementById('t-total').textContent = c + ' ' + total.toFixed(d);
  if (cc().updateBase) cc().updateBase(total);
}
document.addEventListener('input', e => {
  if (e.target.closest('.line-row') || e.target.id === 'dtype' || e.target.id === 'dval') recalc();
});
document.addEventListener('change', e => {
  if (e.target.classList.contains('tax') || e.target.id === 'dtype') recalc();
});

// Clear red border on a field once the user starts typing in it
document.addEventListener('input', e => {
  if (e.target.classList.contains('has-err')) e.target.classList.remove('has-err');
});

recalc();
</script>
@endsection