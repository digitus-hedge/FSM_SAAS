@extends('layouts.admin')
@section('title', $invoice->invoice_number)
@section('content')
@include('layouts._page_ui')
@php
  $currencyCode = strtoupper($invoice->currency_code ?: $base);
  $invTone = [
    'draft' => 't-mu', 'pending_approval' => 't-amb', 'approved' => 't-ok', 'sent' => 't-amb', 'partially_paid' => 't-amb',
    'paid' => 't-ok', 'overdue' => 't-cor', 'written_off' => 't-mu', 'void' => 't-mu',
  ];
@endphp
<style>
.xph h1 .xsd{margin-left:10px;vertical-align:middle;font-size:12.5px}
.xb.danger{background:var(--red);color:#fff;border-color:transparent}
.xb.danger:hover{filter:brightness(.95)}
.xmeta{display:flex;gap:6px 14px;flex-wrap:wrap;margin-top:4px;font:500 12.5px var(--font-body);color:var(--muted)}
.xmeta b{color:var(--ink);font-weight:600}
.xsum{display:grid;grid-template-columns:1fr auto;gap:20px;padding:20px 22px;margin-bottom:16px}
.xsum-t{text-align:right;min-width:180px}
.xsum-t .big{font:800 26px/1.1 var(--font-display);color:var(--ink)}
.xsum-t .big-lbl{font:600 10.5px var(--font-body);color:var(--subtle);text-transform:uppercase;letter-spacing:.12em;margin-bottom:4px}
.xsum-t .bal{color:var(--amber);font:700 14px var(--font-body);margin-top:10px}
.xsum-t .bal.paid{color:var(--green)}
.cols{display:grid;grid-template-columns:1fr 320px;gap:16px}
@media (max-width:900px){.cols{grid-template-columns:1fr;}.xsum{grid-template-columns:1fr}.xsum-t{text-align:left}}
.panel{margin-bottom:16px;overflow:hidden}
.panel-h{padding:14px 18px 10px;font:700 14px var(--font-display);color:var(--ink)}
.panel-b{padding:6px 18px 16px}
.lines{width:100%;border-collapse:collapse;font:500 13px var(--font-body)}
.lines th{text-align:left;padding:8px 16px;font:600 9.5px var(--font-body);color:var(--subtle);text-transform:uppercase;letter-spacing:.1em;background:var(--fill2)}
.lines td{padding:11px 16px;border-top:1px solid var(--ln);font-variant-numeric:tabular-nums;color:var(--ink)}
.lines .r{text-align:right}
.tot-row{display:flex;justify-content:space-between;padding:8px 18px;font:500 13.5px var(--font-body);font-variant-numeric:tabular-nums}
.tot-row.sub{border-top:1px solid var(--ln);padding-top:12px}
.tot-row.tot{font:800 16px var(--font-display);border-top:2px solid var(--ink);padding:14px 18px;margin-top:4px}
.tot-row.pay{color:var(--green)}
.tot-row.bal{color:var(--amber);font-weight:700}
.pay-tbl{width:100%;border-collapse:collapse;font:500 12.5px var(--font-body)}
.pay-tbl th{text-align:left;padding:8px 16px;color:var(--subtle);font:600 9.5px var(--font-body);text-transform:uppercase;letter-spacing:.1em;background:var(--fill2)}
.pay-tbl td{padding:10px 16px;border-top:1px solid var(--ln);font-variant-numeric:tabular-nums;color:var(--ink)}
.pay-tbl .r{text-align:right}
.pay-reversed{color:var(--muted);text-decoration:line-through}
.ev{padding:11px 18px;border-top:1px solid var(--ln);display:flex;gap:10px;font:500 12.5px var(--font-body);color:var(--ink)}
.panel-h + .ev{border-top:0}
.ev .dot{width:7px;height:7px;border-radius:50%;background:var(--acc);margin-top:6px;flex-shrink:0}
.xmodal{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;align-items:center;justify-content:center;padding:20px}
.xmodal-c{background:var(--surface);color:var(--ink);border-radius:16px;max-width:520px;width:100%;max-height:90vh;overflow:auto}
.xmodal-l{font:600 12px var(--font-body);color:var(--ink)}
</style>

<div class="xph">
  <div class="xph-t">
    <div class="xcap"><a href="{{ route('admin.invoices.index') }}" style="color:inherit;text-decoration:none">Invoices</a></div>
    <h1>{{ $invoice->invoice_number }}
      <span class="xsd {{ $invTone[$invoice->status] ?? 't-mu' }}"><i></i>{{ ucfirst(str_replace('_',' ',$invoice->status)) }}</span>
    </h1>
    <div class="xsub"><b style="color:var(--ink);font-weight:600">{{ $invoice->serviceRequest?->sr_number }}</b> · {{ $invoice->serviceRequest?->title ?? '—' }}</div>
  </div>

  <div class="xacts">
@if ($invoice->status === 'draft')
    <a href="{{ route('admin.invoices.edit', $invoice) }}" class="xb pri">Edit</a>
    <form method="POST" action="{{ route('admin.invoices.submit', $invoice) }}" style="display:inline">@csrf
      <button class="xb">Submit for approval</button>
    </form>
  @endif

  @if ($invoice->status === 'pending_approval')
    <form method="POST" action="{{ route('admin.invoices.approve', $invoice) }}" style="display:inline">@csrf
      <button class="xb pri">Approve</button>
    </form>

    <button type="button" class="xb" onclick="openSendBack()">Send back</button>
    <form id="sendback-form" method="POST" action="{{ route('admin.invoices.send-back', $invoice) }}" style="display:none">
      @csrf
      <input type="hidden" name="reason" id="sendback-reason">
    </form>
  @endif

  @if ($invoice->status === 'approved')
    <form method="POST" action="{{ route('admin.invoices.send', $invoice) }}" style="display:inline">@csrf
      @foreach (($invoice->client?->contacts ?? []) as $c)
        <input type="hidden" name="recipients[]" value="{{ $c->name }}">
      @endforeach
      <button class="xb pri">Send to client</button>
    </form>
  @endif

  @if (in_array($invoice->status, ['sent','partially_paid','overdue']))
    <button class="xb pri" onclick="document.getElementById('pay-modal').style.display='flex'">Record payment</button>
    <button type="button" class="xb" onclick="openWriteOff()">Write off balance</button>
    <form id="writeoff-form" method="POST" action="{{ route('admin.invoices.write-off', $invoice) }}" style="display:none">
      @csrf
      <input type="hidden" name="reason" id="writeoff-reason">
    </form>
    <form method="POST" action="{{ route('admin.invoices.send', $invoice) }}" style="display:inline">@csrf
      @foreach (($invoice->client?->contacts ?? []) as $c)
        <input type="hidden" name="recipients[]" value="{{ $c->name }}">
      @endforeach
      <button class="xb">Resend</button>
    </form>
  @endif

  @if ($invoice->status === 'written_off')
    <form method="POST" action="{{ route('admin.invoices.undo-write-off', $invoice) }}" style="display:inline">@csrf
      <button class="xb">Undo write-off</button>
    </form>
  @endif

  <a href="{{ route('admin.invoices.pdf', $invoice) }}" class="xb" target="_blank">Download PDF</a>

  @if ($invoice->status !== 'void')
    <button type="button" class="xb danger" onclick="openVoid()">Void</button>
    <form id="void-form" method="POST" action="{{ route('admin.invoices.void', $invoice) }}" style="display:none">
      @csrf
      <input type="hidden" name="reason" id="void-reason">
    </form>
  @endif
  </div>
</div>

<div class="xc xsum">
  <div>
    <div class="xmeta">
      <div><b>{{ $invoice->client?->name }}</b></div>
      @if ($invoice->due_date)<div>Due <b>{{ $invoice->due_date->format('d M Y') }}</b></div>@endif
      @if ($invoice->issued_at)<div>Issued {{ $invoice->issued_at->format('d M Y') }}</div>@endif
      @if ($invoice->legal_invoice_number)<div>Legal # {{ $invoice->legal_invoice_number }}</div>@endif
    </div>
  </div>
  <div class="xsum-t">
    <div class="big-lbl">Total</div>
    <div class="big">{{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->total, $invoice->currency_code) }}</div>
    @if ($currencyCode !== $base)
      <div style="color:var(--muted);font-size:13px">≈ {{ \App\Services\Currency\Money::format($invoice->base_total, $base) }} {{ $base }}</div>
      <div style="color:var(--muted);font-size:12px">1 {{ $currencyCode }} = {{ rtrim(rtrim(number_format((float) $invoice->exchange_rate, 8, '.', ''), '0'), '.') }} {{ $base }} · {{ $invoice->rate_source === 'manual' ? 'entered by hand' : 'from provider' }}</div>
    @endif
    @if ($invoice->balance > 0)
      <div class="bal">Balance {{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->balance, $invoice->currency_code) }}</div>
    @else
      <div class="bal paid">{{ $invoice->status === 'paid' ? 'Paid in full' : ($invoice->status === 'written_off' ? 'Written off' : '—') }}</div>
    @endif
  </div>
</div>

<div class="cols">
  <div>
    <div class="xc panel">
      <div class="panel-h">Line items</div>
      <table class="lines">
        <thead><tr><th>#</th><th>Description</th><th class="r">Qty</th><th class="r">Rate</th><th class="r">Tax</th><th class="r">Line total</th></tr></thead>
        <tbody>
          @foreach ($invoice->items as $it)
            <tr>
              <td>{{ $it->line_no }}</td>
              <td>{{ $it->description }}</td>
              <td class="r">{{ number_format($it->quantity, 2) }}</td>
              <td class="r">{{ \App\Services\Currency\Money::format($it->unit_rate, $invoice->currency_code) }}</td>
              <td class="r">{{ $it->taxRate?->rate_percent ? rtrim(rtrim(number_format($it->taxRate->rate_percent, 2), '0'), '.') . '%' : '—' }}</td>
              <td class="r">{{ \App\Services\Currency\Money::format($it->line_total, $invoice->currency_code) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
      <div class="tot-row sub"><span>Subtotal</span><span>{{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->subtotal, $invoice->currency_code) }}</span></div>
      @if ($invoice->discount_total > 0)
        <div class="tot-row"><span>Discount</span><span>— {{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->discount_total, $invoice->currency_code) }}</span></div>
      @endif
      <div class="tot-row"><span>Tax</span><span>{{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->tax_total, $invoice->currency_code) }}</span></div>
      <div class="tot-row tot"><span>Total</span><span>{{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->total, $invoice->currency_code) }}</span></div>
      @php $paid = $invoice->payments->whereNull('reversed_at')->sum('amount'); @endphp
      <div class="tot-row pay"><span>Paid</span><span>{{ $currencyCode }} {{ \App\Services\Currency\Money::format($paid, $invoice->currency_code) }}</span></div>
      <div class="tot-row bal {{ $invoice->balance <= 0 ? 'paid' : '' }}">
        <span>Balance due</span><span>{{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->balance, $invoice->currency_code) }}</span>
      </div>
    </div>

    <div class="xc panel">
      <div class="panel-h">Payments</div>
      @if ($invoice->payments->isEmpty())
        <div style="padding:36px 20px;text-align:center;color:var(--muted);font-size:13px">No payments recorded yet.</div>
      @else
        <table class="pay-tbl">
          <thead><tr><th>Payment #</th><th>Received</th><th>Method</th><th>Reference</th><th class="r">Amount</th><th></th></tr></thead>
          <tbody>
            @foreach ($invoice->payments as $p)
              <tr class="{{ $p->reversed_at ? 'pay-reversed' : '' }}">
                <td style="font-family:'JetBrains Mono',monospace;font-size:12px">{{ $p->payment_number }}</td>
                <td>{{ $p->received_at->format('d M Y') }}</td>
                <td>{{ ucfirst(str_replace('_',' ',$p->method)) }}</td>
                <td style="color:var(--muted)">{{ $p->reference ?? '—' }}</td>
                <td class="r">{{ $currencyCode }} {{ \App\Services\Currency\Money::format($p->amount, $invoice->currency_code) }}
                  @if ($currencyCode !== $base && $p->base_amount !== null)<div style="color:var(--muted);font-size:11.5px">≈ {{ \App\Services\Currency\Money::format($p->base_amount, $base) }} {{ $base }}</div>@endif
                </td>
                <td style="text-align:right">
                  @if (! $p->reversed_at)
                    <button type="button" class="xb" style="height:28px;padding:0 10px;font-size:11px" onclick="openReverse({{ $p->id }}, '{{ $p->payment_number }}')">Reverse</button>
                    <form id="reverse-form-{{ $p->id }}" method="POST" action="{{ route('admin.invoices.payment.reverse', $p) }}" style="display:none">
                      @csrf
                      <input type="hidden" name="reason" id="reverse-reason-{{ $p->id }}">
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>

    @include('admin.invoices._reminders', ['invoice' => $invoice, 'reminders' => $reminders])

    @if ($invoice->notes)
      <div class="xc panel">
        <div class="panel-h">Notes</div>
        <div class="panel-b" style="font-size:13.5px;color:var(--muted);white-space:pre-line">{{ $invoice->notes }}</div>
      </div>
    @endif
  </div>

  <div>
    <div class="xc panel">
      <div class="panel-h">Event log</div>
      @foreach ($invoice->events as $e)
        <div class="ev"><div class="dot"></div>
          <div>
            <div><b>{{ ucfirst(str_replace('_',' ',$e->type)) }}</b>{{ $e->label ? ' — ' . $e->label : '' }}</div>
            <div style="color:var(--muted);font-size:11.5px;margin-top:2px">
              {{ $e->user?->name ?? 'System' }} · {{ $e->occurred_at->format('d M Y, H:i') }}
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </div>
</div>

<!-- Payment modal -->
<div id="pay-modal" class="xmodal">
  <div class="xmodal-c">
    <div style="padding:18px 24px;border-bottom:1px solid var(--ln);display:flex;justify-content:space-between;align-items:center">
      <h2 style="font:800 17px var(--font-display);margin:0;color:var(--ink)">Record payment · {{ $invoice->invoice_number }}</h2>
      <button onclick="document.getElementById('pay-modal').style.display='none'" style="background:none;border:0;font-size:22px;cursor:pointer;color:var(--muted)" aria-label="Close">×</button>
    </div>
    <form method="POST" action="{{ route('admin.invoices.payment', $invoice) }}">
      @csrf
      <div style="padding:20px 24px">
        <div style="padding:12px 14px;background:var(--fill2);border-radius:10px;margin-bottom:16px;display:flex;justify-content:space-between">
          <div><div class="xcap" style="margin:0">Balance due</div><div style="font-family:var(--font-display);font-weight:800;font-size:20px;color:var(--amber)">{{ $currencyCode }} {{ \App\Services\Currency\Money::format($invoice->balance, $invoice->currency_code) }}</div></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px">
          <div><label class="xmodal-l">Amount in {{ $currencyCode }} *</label><input type="number" step="{{ 1 / (10 ** \App\Services\Currency\Money::decimals($invoice->currency_code)) }}" min="0" name="amount" id="pay-amount" value="{{ \App\Services\Currency\Money::round($invoice->balance, $invoice->currency_code) }}" required class="xin" style="font-weight:700;text-align:right;margin-top:4px">
            @if ($currencyCode !== $base)
              <div id="pay-base-line" style="color:var(--muted);font-size:12.5px;margin-top:6px" data-rate="{{ rtrim(rtrim(number_format((float) $invoice->exchange_rate, 8, '.', ''), '0'), '.') }}" data-dec="{{ \App\Services\Currency\Money::decimals($base) }}"></div>
            @endif</div>
          <div><label class="xmodal-l">Received *</label><input type="date" name="received_at" value="{{ now()->format('Y-m-d') }}" required class="xin" style="margin-top:4px"></div>
        </div>
        <div style="margin-bottom:14px"><label class="xmodal-l">Method *</label>
          <select name="method" required class="xin" style="margin-top:4px">
            <option value="bank_transfer">Bank transfer</option><option value="cash">Cash</option><option value="cheque">Cheque</option><option value="card">Card</option><option value="other">Other</option>
          </select></div>
        <div style="margin-bottom:14px"><label class="xmodal-l">Reference</label><input name="reference" placeholder="UTR, cheque #, receipt ref" class="xin" style="margin-top:4px"></div>
        <div><label class="xmodal-l">Internal note</label><textarea name="note" class="xin" style="min-height:60px;height:auto;padding:10px 12px;margin-top:4px"></textarea></div>
      </div>
      <div style="padding:14px 24px;border-top:1px solid var(--ln);display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="xb" onclick="document.getElementById('pay-modal').style.display='none'">Cancel</button>
        <button type="submit" class="xb pri">Record payment</button>
      </div>
    </form>
  </div>
</div>

<script>
(function () {
  // 5.4: "≈ {base amount} {base} at the invoice rate {rate}." under the amount, for an invoice in another currency.
  const line = document.getElementById('pay-base-line');
  const amt = document.getElementById('pay-amount');
  if (!line || !amt) return;
  const base = @json($base);
  const show = () => {
    const v = (parseFloat(amt.value) || 0) * parseFloat(line.dataset.rate);
    line.textContent = '≈ ' + v.toFixed(parseInt(line.dataset.dec)) + ' ' + base + ' at the invoice rate ' + line.dataset.rate + '.';
  };
  amt.addEventListener('input', show);
  show();
})();
</script>

<script>
const INV_NUMBER = @json($invoice->invoice_number);

/* ===== SEND BACK ===== */
function openSendBack() {
  Swal.fire({
    title: 'Send back',
    html: '<div style="color:var(--muted);font-size:13.5px;margin-bottom:4px">Finance will see the reason.</div>',
    input: 'textarea',
    inputLabel: 'Reason',
    inputPlaceholder: '',
    inputAttributes: { 'aria-label': 'Reason', style: 'min-height:120px;resize:vertical' },
    showCancelButton: true,
    confirmButtonText: 'Send back',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: { confirmButton: 'swal-btn-blue' },
    inputValidator: v => (!v || !v.trim()) ? 'Please give a reason.' : (v.trim().length < 3 ? 'At least 3 characters.' : null),
    width: 520,
  }).then(r => {
    if (r.isConfirmed) {
      document.getElementById('sendback-reason').value = r.value.trim();
      document.getElementById('sendback-form').submit();
    }
  });
}

/* ===== WRITE OFF ===== */
function openWriteOff() {
  Swal.fire({
    icon: 'warning',
    title: 'Write off balance',
    html: '<div style="color:var(--muted);font-size:13.5px;margin-bottom:4px">The remaining balance will be marked as written off.</div>',
    input: 'textarea',
    inputLabel: 'Reason',
    inputPlaceholder: 'e.g. Client declared bankruptcy',
    inputAttributes: { style: 'min-height:120px;resize:vertical' },
    showCancelButton: true,
    confirmButtonText: 'Write off',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: { confirmButton: 'swal-btn-amber' },
    inputValidator: v => (!v || !v.trim()) ? 'Please give a reason.' : (v.trim().length < 3 ? 'At least 3 characters.' : null),
    width: 520,
  }).then(r => {
    if (r.isConfirmed) {
      document.getElementById('writeoff-reason').value = r.value.trim();
      document.getElementById('writeoff-form').submit();
    }
  });
}

/* ===== VOID ===== */
function openVoid() {
  Swal.fire({
    icon: 'error',
    title: 'Void ' + INV_NUMBER,
    html: '<div style="color:var(--red);font-size:13.5px;margin-bottom:4px;font-weight:600">This cannot be undone.</div>',
    input: 'textarea',
    inputLabel: 'Reason',
    inputPlaceholder: 'e.g. Issued in error',
    inputAttributes: { style: 'min-height:120px;resize:vertical' },
    showCancelButton: true,
    confirmButtonText: 'Void invoice',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: { confirmButton: 'swal-btn-red' },
    inputValidator: v => (!v || !v.trim()) ? 'Please give a reason.' : (v.trim().length < 3 ? 'At least 3 characters.' : null),
    width: 520,
  }).then(r => {
    if (r.isConfirmed) {
      document.getElementById('void-reason').value = r.value.trim();
      document.getElementById('void-form').submit();
    }
  });
}

/* ===== REVERSE PAYMENT ===== */
function openReverse(paymentId, paymentNumber) {
  Swal.fire({
    icon: 'warning',
    title: 'Reverse ' + paymentNumber,
    html: '<div style="color:var(--muted);font-size:13.5px;margin-bottom:4px">The payment will be marked as reversed and the invoice balance will go back up.</div>',
    input: 'textarea',
    inputLabel: 'Reason',
    inputPlaceholder: 'e.g. Bounced cheque',
    inputAttributes: { style: 'min-height:110px;resize:vertical' },
    showCancelButton: true,
    confirmButtonText: 'Reverse payment',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: { confirmButton: 'swal-btn-red' },
    inputValidator: v => (!v || !v.trim()) ? 'Please give a reason.' : (v.trim().length < 3 ? 'At least 3 characters.' : null),
    width: 520,
  }).then(r => {
    if (r.isConfirmed) {
      document.getElementById('reverse-reason-' + paymentId).value = r.value.trim();
      document.getElementById('reverse-form-' + paymentId).submit();
    }
  });
}
</script>

<style>
  .swal-btn-blue{background:var(--btn) !important;color:var(--btntx) !important;border-radius:10px !important;padding:10px 22px !important;font-weight:700 !important}
  .swal-btn-amber{background:var(--amber) !important;color:#fff !important;border-radius:10px !important;padding:10px 22px !important;font-weight:700 !important}
  .swal-btn-red{background:var(--red) !important;color:#fff !important;border-radius:10px !important;padding:10px 22px !important;font-weight:700 !important}
  .swal2-popup{border-radius:16px !important;padding:24px !important}
  .swal2-title{font-family:var(--font-display),sans-serif !important;font-weight:800 !important;font-size:19px !important;text-align:left !important;padding:0 0 2px !important}
  .swal2-html-container{text-align:left !important;padding:0 !important;margin-top:0 !important}
  .swal2-input-label{text-align:left !important;font-weight:700 !important;font-size:13px !important;color:var(--ink) !important;margin-top:14px !important}
  .swal2-textarea{border:1.5px solid var(--acc) !important;border-radius:10px !important;font-family:inherit !important;font-size:14px !important;padding:12px 14px !important;box-shadow:0 0 0 3px color-mix(in srgb, var(--acc) 15%, transparent) !important}
  .swal2-actions{justify-content:flex-end !important;margin-top:18px !important}
  .swal2-cancel.swal2-styled{background:var(--surface) !important;color:var(--ink) !important;border:1px solid var(--ln) !important;border-radius:10px !important;padding:10px 22px !important;font-weight:600 !important}
</style>
@endsection
