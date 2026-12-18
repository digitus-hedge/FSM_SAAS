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
<style>
  .ex-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .ex-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .ex-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .ex-stats span{white-space:nowrap}
  .ex-stats b{color:var(--ink);font-weight:700}
  .ex-sub{font-size:12.5px;color:var(--muted);margin-top:4px;max-width:64ch;line-height:1.45}
  .ex-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
  .ex-tabs{display:flex;gap:2px;flex-wrap:wrap;background:var(--fill);border-radius:11px;padding:3px}
  .ex-tabs a{height:30px;padding:0 11px;border-radius:8px;font-size:12px;font-weight:600;color:var(--muted);text-decoration:none;display:inline-flex;align-items:center;white-space:nowrap}
  .ex-tabs a em{font-style:normal;margin-left:5px;color:var(--subtle);font-weight:600}
  .ex-tabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .ex-srch{display:flex;align-items:center;gap:8px;height:36px;padding:0 12px;border:1px solid var(--line);border-radius:10px;background:var(--surface);color:var(--subtle);min-width:250px}
  .ex-srch input{border:0;outline:0;background:transparent;font-size:12.5px;font-weight:500;color:var(--ink);width:100%}
  .ex-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:6px 6px 4px}
  .ex-tw{overflow-x:auto}
  table.exp{width:100%;border-collapse:collapse;min-width:1100px}
  table.exp th{text-align:left;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  table.exp th.r,table.exp td.r{text-align:right}
  table.exp td{padding:8px 10px;border-top:1px solid var(--line);font-size:12.5px;font-weight:500;line-height:1.3;color:var(--ink);vertical-align:middle}
  table.exp td.b{font-weight:700;white-space:nowrap}
  table.exp td.num{font-variant-numeric:tabular-nums;white-space:nowrap}
  table.exp td.mu{color:var(--muted);white-space:nowrap}
  .ex-pp{display:inline-flex;align-items:center;gap:8px;white-space:nowrap}
  .ex-av{width:24px;height:24px;border-radius:7px;background:var(--fill);color:var(--acc);display:inline-grid;place-items:center;font-size:9px;font-weight:700;flex:none}
  .ex-sd{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:var(--ink);white-space:nowrap}
  .ex-sd i{width:7px;height:7px;border-radius:50%;flex:none;background:var(--subtle)}
  .ex-sd.amb i{background:#D99A00}.ex-sd.ok i{background:var(--green)}.ex-sd.cor i{background:var(--red)}
  .ex-vendor{display:inline-block;margin-top:4px;padding:2px 9px;border-radius:999px;font-size:10.5px;font-weight:700;background:var(--fill);color:var(--acc)}
  .reject-note{color:var(--red);font-size:11px;margin-top:4px;word-break:break-word;white-space:normal;max-width:220px}
  .approve-note{color:var(--muted);font-size:11px;margin-top:4px;word-break:break-word;white-space:normal;max-width:220px}
  .receipt-link{display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border:1px solid var(--line);border-radius:999px;color:var(--ink);font-size:12px;font-family:inherit;font-weight:600;background:var(--surface);cursor:pointer;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
  .receipt-link:hover{background:var(--fill)}
  .receipt-none{color:var(--subtle)}
  .bill-check{width:16px;height:16px;accent-color:var(--acc)}
  .act{display:flex;gap:6px;justify-content:flex-end;flex-wrap:nowrap}
  .act form{display:inline;margin:0}
  .act button{height:30px;padding:0 12px;border-radius:9px;border:1px solid var(--line);background:var(--surface);color:var(--ink);font-size:12px;font-weight:600;cursor:pointer;font-family:inherit;white-space:nowrap}
  .act button:hover{background:var(--fill)}
  .act .btn-approve:hover{background:var(--green-soft);color:var(--green);border-color:var(--green)}
  .act .btn-reject:hover{background:var(--red-soft);color:var(--red);border-color:var(--red)}
  .ex-foot{display:flex;justify-content:space-between;padding:9px 10px 6px;font-size:11.5px;font-weight:500;color:var(--subtle)}
  .ex-empty{display:flex;flex-direction:column;align-items:center;gap:6px;padding:30px 16px;text-align:center}
  .ex-empty b{font-size:14px;font-weight:700;color:var(--ink)}
  .ex-empty small{font-size:12px;color:var(--muted)}
  @media(max-width:600px){.ex-srch{min-width:0;width:100%}}
</style>

<div class="ex-head">
  <div>
    <h1>Expenses to review</h1>
    <div class="ex-stats">
      <span><b>{{ $counts['all'] }}</b> claims</span>
      <span><b>{{ $currencyCode }} {{ number_format($stats['pending_amount'], 2) }}</b> pending</span>
      <span><b>{{ $stats['approved_this_month'] }}</b> approved this month</span>
    </div>
    <div class="ex-sub">Approve or reject what technicians logged. Only approved billable expenses of a billable request can go on an invoice.</div>
  </div>
</div>

<div class="ex-bar">
  <div class="ex-tabs">
    @foreach ($tabs as $key => $label)
      <a href="{{ route('admin.expenses-review.index', array_filter(['tab' => $key, 'q' => $search])) }}" class="{{ $tab === $key ? 'on' : '' }}">{{ $label }}<em>{{ $counts[$key] }}</em></a>
    @endforeach
  </div>
  <form method="GET" action="{{ route('admin.expenses-review.index') }}" role="search">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label class="ex-srch">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search expenses to review" aria-label="Search expenses to review">
    </label>
  </form>
</div>

<section class="ex-card">
  @if ($items->isEmpty())
    <div class="ex-empty">
      <b>{{ $search !== '' ? 'Nothing matches' : 'Nothing here.' }}</b>
      <small>{{ $search !== '' ? 'Try another search.' : 'No expenses in this tab.' }}</small>
    </div>
  @else
    <div class="ex-tw">
      <table class="exp">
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
                  <span class="ex-sd ok"><i></i>Approved</span>
                  @if ($exp->approve_note ?? false)
                    <div class="approve-note">{{ $exp->approve_note }}</div>
                  @endif
                @elseif ($exp->approval_status === 'rejected')
                  <span class="ex-sd cor"><i></i>Rejected</span>
                  @if ($exp->rejected_reason)
                    <div class="reject-note">{{ $exp->rejected_reason }}</div>
                  @endif
                @else
                  <span class="ex-sd amb"><i></i>Waiting</span>
                @endif
              </td>

              {{-- ACTIONS --}}
              <td class="r">
                <div class="act">

                  @if ($exp->approval_status !== 'approved')
                    <button type="button" class="btn-approve"
                            onclick="approveExpense({{ $exp->id }})">Approve</button>
                    <form id="approve-form-{{ $exp->id }}" method="POST"
                          action="{{ route('admin.expenses-review.approve', $exp) }}"
                          style="display:none">
                      @csrf
                      <input type="hidden" name="note" id="approve-note-{{ $exp->id }}">
                    </form>
                  @endif

                  @if ($exp->approval_status !== 'rejected')
                    <button type="button" class="btn-reject"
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
    <div class="ex-foot"><span>Showing {{ $items->count() }} of {{ $counts[$tab] ?? $counts['all'] }}</span></div>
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
               style="max-width:100%;max-height:220px;border-radius:8px;border:1px solid var(--line);background:#fff;object-fit:contain"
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