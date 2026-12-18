@extends('layouts.admin')
@section('title', 'Expenses to review')

@section('content')
@php
  $currencyCode = auth()->user()->tenant?->currency_code ?? 'AED';
  $tabs = ['waiting' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
  $initials = function (?string $name) {
      $p = preg_split('/\s+/', trim((string) $name));
      return mb_strtoupper(mb_substr($p[0] ?? '', 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : ''));
  };
@endphp
@include('layouts._page_ui')
<style>
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a em{font-style:normal;margin-left:5px;color:var(--subtle);font-weight:600}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .ex-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font:500 12.5px var(--font-body);color:var(--muted)}
  .ex-stats span{white-space:nowrap}
  .ex-stats b{color:var(--ink);font-weight:700}
  table.exp{min-width:1100px}
  table.exp td.num{font-variant-numeric:tabular-nums;white-space:nowrap}
  table.exp td.mu{color:var(--muted);white-space:nowrap}
  table.exp td.b{white-space:nowrap}
  .ex-pp{display:inline-flex;align-items:center;gap:8px;white-space:nowrap}
  .ex-av{width:24px;height:24px;border-radius:7px;background:var(--fill);color:var(--acc);display:inline-grid;place-items:center;font:700 9px var(--font-body);flex:none}
  .ex-vendor{display:inline-block;margin-top:4px;padding:2px 9px;border-radius:999px;font:700 10.5px var(--font-body);background:var(--fill);color:var(--acc)}
  .reject-note{color:var(--red);font-size:11px;margin-top:4px;word-break:break-word;white-space:normal;max-width:220px}
  .approve-note{color:var(--muted);font-size:11px;margin-top:4px;word-break:break-word;white-space:normal;max-width:220px}
  .receipt-link{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border:1px solid var(--ln);border-radius:999px;color:var(--ink);font:600 12px var(--font-body);background:var(--surface);cursor:pointer;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .receipt-link:hover{background:var(--fill)}
  .receipt-none{color:var(--subtle)}
  .bill-check{width:16px;height:16px;accent-color:var(--acc)}
  .act{display:flex;gap:6px;justify-content:flex-end;flex-wrap:nowrap}
  .act form{display:inline;margin:0}
  .act .btn-approve:hover{background:var(--green-soft);color:var(--green);border-color:var(--green)}
  .act .btn-reject:hover{background:var(--red-soft);color:var(--red);border-color:var(--red)}
  .ex-empty b{display:block;font:700 14px var(--font-body);color:var(--ink);margin-bottom:4px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Expenses to review</h1>
    <div class="ex-stats">
      <span><b>{{ $counts['all'] }}</b> claims</span>
      <span><b>{{ $currencyCode }} {{ number_format($stats['pending_amount'], 2) }}</b> pending</span>
      <span><b>{{ $stats['approved_this_month'] }}</b> approved this month</span>
    </div>
    <div class="xsub">Approve or reject what technicians logged. Only approved billable expenses of a billable request can go on an invoice.</div>
  </div>
</div>

<div class="xbar">
  <div class="xtabs">
    @foreach ($tabs as $key => $label)
      <a href="{{ route('admin.expenses-review.index', array_filter(['tab' => $key, 'q' => $search])) }}" class="{{ $tab === $key ? 'on' : '' }}">{{ $label }}<em>{{ $counts[$key] }}</em></a>
    @endforeach
  </div>
  <form method="GET" action="{{ route('admin.expenses-review.index') }}" role="search">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label class="xsrch">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search expenses to review" aria-label="Search expenses to review">
    </label>
  </form>
</div>

<section class="xc xc-t">
  @if ($items->isEmpty())
    <div class="xempty ex-empty">
      <b>{{ $search !== '' ? 'Nothing matches' : 'Nothing here.' }}</b>
      <small>{{ $search !== '' ? 'Try another search.' : 'No expenses in this tab.' }}</small>
    </div>
  @else
    <div>
      <table class="xtbl exp">
        <thead>
          <tr>
            <th>Request</th>
            <th>Technician</th>
            <th>Category</th>
            <th>Description</th>
            <th>Date</th>
            <th>Quantity x rate</th>
            <th class="r">Total</th>
            <th>Receipt</th>
            <th>Billable</th>
            <th>Status</th>
            <th class="r">Actions</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $exp)
            <tr>
              <td class="b">{{ $exp->serviceRequest?->sr_number ?? ('SR-'.$exp->service_request_id) }}</td>
              <td>
                @if ($exp->loggedBy)
                  <span class="ex-pp"><span class="ex-av">{{ $initials($exp->loggedBy->name) }}</span>{{ $exp->loggedBy->name }}</span>
                @else
                  —
                @endif
              </td>
              <td>
                {{ $exp->category?->name ?? '—' }}
                @if (\Schema::hasColumn('expense_categories', 'is_vendor') && ($exp->category?->is_vendor ?? false))
                  <div><span class="ex-vendor">Vendor</span></div>
                @endif
              </td>
              <td>{{ $exp->description ?: '—' }}</td>
              <td class="mu">{{ $exp->created_at?->format('j M Y') ?? '—' }}</td>
              <td class="mu">{{ rtrim(rtrim(number_format($exp->quantity, 2), '0'), '.') }} x {{ number_format($exp->unit_rate, 2) }}</td>
              <td class="r num b">{{ $currencyCode }} {{ number_format($exp->total_amount, 2) }}</td>

              {{-- RECEIPT --}}
              <td>
                @if ($exp->receipt && $exp->receipt->storage_path)
                  <button type="button" class="receipt-link"
                          onclick="showReceipt(
                            {{ json_encode($exp->receipt->original_name ?: 'receipt') }},
                            {{ json_encode(asset('storage/'.$exp->receipt->storage_path)) }},
                            {{ json_encode(($exp->description ? 'Photo of the receipt for '.$exp->description : 'Receipt photo')) }}
                          )">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    {{ $exp->receipt->original_name ?: 'receipt' }}
                  </button>
                @else
                  <span class="receipt-none">None</span>
                @endif
              </td>

              {{-- BILLABLE --}}
              <td>
                <input type="checkbox" class="bill-check" {{ $exp->is_billable_to_client ? 'checked' : '' }} disabled>
              </td>

              {{-- STATUS --}}
              <td>
                @if ($exp->approval_status === 'approved')
                  <span class="xsd t-ok"><i></i>Approved</span>
                  @if ($exp->approve_note ?? false)
                    <div class="approve-note">{{ $exp->approve_note }}</div>
                  @endif
                @elseif ($exp->approval_status === 'rejected')
                  <span class="xsd t-cor"><i></i>Rejected</span>
                  @if ($exp->rejected_reason)
                    <div class="reject-note">{{ $exp->rejected_reason }}</div>
                  @endif
                @else
                  <span class="xsd t-amb"><i></i>Waiting</span>
                @endif
              </td>

              {{-- ACTIONS --}}
              <td class="r">
                <div class="act">

                  @if ($exp->approval_status !== 'approved')
                    <button type="button" class="xb btn-approve"
                            onclick="approveExpense({{ $exp->id }})">Approve</button>
                    <form id="approve-form-{{ $exp->id }}" method="POST"
                          action="{{ route('admin.expenses-review.approve', $exp) }}"
                          style="display:none">
                      @csrf
                      <input type="hidden" name="note" id="approve-note-{{ $exp->id }}">
                    </form>
                  @endif

                  @if ($exp->approval_status !== 'rejected')
                    <button type="button" class="xb btn-reject"
                            onclick="rejectExpense({{ $exp->id }})">Reject</button>
                    <form id="reject-form-{{ $exp->id }}" method="POST"
                          action="{{ route('admin.expenses-review.reject', $exp) }}"
                          style="display:none">
                      @csrf
                      <input type="hidden" name="reason" id="reason-{{ $exp->id }}">
                    </form>
                  @endif

                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    <div class="xfoot"><span>Showing {{ $items->count() }} of {{ $counts[$tab] ?? $counts['all'] }}</span></div>
  @endif
</section>

<script>
/* ===== APPROVE MODAL — optional note ===== */
function approveExpense(id) {
  Swal.fire({
    icon: 'question',
    title: 'Approve this expense?',
    input: 'textarea',
    inputLabel: 'Reason (optional)',
    inputPlaceholder: 'Any note for the record — e.g., "Verified against vendor invoice."',
    inputAttributes: { 'aria-label': 'Approval note' },
    showCancelButton: true,
    confirmButtonText: 'Approve',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: { confirmButton: 'swal-btn-green' }
    // No validator — note is optional
  }).then((r) => {
    if (r.isConfirmed) {
      document.getElementById('approve-note-' + id).value = r.value || '';
      document.getElementById('approve-form-' + id).submit();
    }
  });
}

/* ===== REJECT MODAL — required reason ===== */
function rejectExpense(id) {
  Swal.fire({
    icon: 'warning',
    title: 'Reject this expense?',
    input: 'textarea',
    inputLabel: 'Reason',
    inputPlaceholder: 'Why is this being rejected?',
    inputAttributes: { 'aria-label': 'Rejection reason' },
    showCancelButton: true,
    confirmButtonText: 'Reject',
    cancelButtonText: 'Cancel',
    reverseButtons: true,
    customClass: { confirmButton: 'swal-btn-red' },
    inputValidator: (v) => (!v || !v.trim()) ? 'Please give a reason.' : null,
  }).then((r) => {
    if (r.isConfirmed) {
      document.getElementById('reason-' + id).value = r.value;
      document.getElementById('reject-form-' + id).submit();
    }
  });
}

/* ===== RECEIPT PREVIEW MODAL ===== */
function showReceipt(filename, imageUrl, description) {
  Swal.fire({
    title: 'Receipt',
    html: `
      <div style="text-align:left;background:var(--soft);border-radius:12px;padding:14px;margin-top:6px">
        <div style="font-family:var(--font-display);font-weight:800;font-size:14px;color:var(--ink);text-align:center;margin-bottom:2px">
          ${filename}
        </div>
        <div style="color:var(--muted);font-size:12px;text-align:center;margin-bottom:10px">
          ${description}
        </div>
        <div style="text-align:center">
          <img src="${imageUrl}"
               alt="${filename}"
               style="max-width:100%;max-height:220px;border-radius:8px;border:1px solid var(--ln);background:#fff;object-fit:contain"
               onerror="this.style.display='none';this.nextElementSibling.style.display='block'">
          <div style="display:none;color:var(--red);padding:20px;background:#fff;border-radius:8px;font-size:13px">
            Could not load the receipt image.
          </div>
        </div>
      </div>
    `,
    showCloseButton: true,
    showConfirmButton: true,
    confirmButtonText: 'Close',
    width: 460,
    padding: '18px',
    customClass: {
      confirmButton: 'swal2-cancel'
    }
  });
}
</script>

@endsection