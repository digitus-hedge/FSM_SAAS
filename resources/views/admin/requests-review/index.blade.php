@extends('layouts.admin')
@section('title','Billing requests')

@section('content')
@php
  $tabs = ['waiting' => 'Waiting for quote', 'invoice' => 'Awaiting invoice', 'all' => 'All'];
  $statusMap = [
    'pending'          => ['mu',  'Pending'],
    'in_progress'      => ['blu', 'In Progress'],
    'pending_review'   => ['amb', 'Pending Review'],
    'completed'        => ['ok',  'Completed'],
    'quoted'           => ['blu', 'Quoted'],
    'awaiting_invoice' => ['amb', 'Awaiting Invoice'],
  ];
  $billMap = [
    'pending_invoice' => ['amb', 'Pending invoice'],
    'invoiced'        => ['blu', 'Invoiced'],
    'paid'            => ['ok',  'Paid'],
    'partially_paid'  => ['amb', 'Partially paid'],
    'written_off'     => ['mu',  'Written off'],
  ];
  $canQuote = \App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'quote.manage');
@endphp
<style>
  .br-head{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap;margin-bottom:16px}
  .br-head h1{margin:0;font-size:26px;font-weight:800;letter-spacing:-.02em;line-height:1.12;color:var(--ink)}
  .br-stats{display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:6px;font-size:12.5px;font-weight:500;color:var(--muted)}
  .br-stats span{white-space:nowrap}
  .br-stats b{color:var(--ink);font-weight:700}
  .br-stats b.amb{color:var(--amber)}
  .br-sub{font-size:12.5px;color:var(--muted);margin-top:4px;max-width:64ch;line-height:1.45}
  .br-bar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:14px}
  .br-tabs{display:flex;gap:2px;flex-wrap:wrap;background:var(--fill);border-radius:11px;padding:3px}
  .br-tabs a{height:30px;padding:0 11px;border-radius:8px;font-size:12px;font-weight:600;color:var(--muted);text-decoration:none;display:inline-flex;align-items:center;white-space:nowrap}
  .br-tabs a em{font-style:normal;margin-left:5px;color:var(--subtle);font-weight:600}
  .br-tabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .br-srch{display:flex;align-items:center;gap:8px;height:36px;padding:0 12px;border:1px solid var(--line);border-radius:10px;background:var(--surface);color:var(--subtle);min-width:250px}
  .br-srch input{border:0;outline:0;background:transparent;font-size:12.5px;font-weight:500;color:var(--ink);width:100%}
  .br-card{background:var(--surface);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow);padding:6px 6px 4px}
  .br-tw{overflow-x:auto}
  table.br{width:100%;border-collapse:collapse}
  table.br th{text-align:left;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:8px 10px 7px;white-space:nowrap}
  table.br td{padding:7px 10px;border-top:1px solid var(--line);font-size:12.5px;font-weight:500;line-height:1.3;color:var(--ink);vertical-align:middle}
  table.br td.b{font-weight:700;white-space:nowrap}
  table.br td.mu{color:var(--muted)}
  table.br td.r{text-align:right;white-space:nowrap}
  table.br tbody tr{cursor:pointer}
  table.br tbody tr:hover td{background:var(--fill2)}
  table.br tbody tr:hover td:first-child{border-radius:8px 0 0 8px}
  table.br tbody tr:hover td:last-child{border-radius:0 8px 8px 0}
  .br-t{font-weight:600}
  .br-sm{display:block;font-size:10.5px;font-weight:500;color:var(--subtle);margin-top:2px}
  .br-sd{display:inline-flex;align-items:center;gap:7px;font-size:12px;font-weight:600;color:var(--ink);white-space:nowrap}
  .br-sd i{width:7px;height:7px;border-radius:50%;flex:none;background:var(--subtle)}
  .br-sd.amb i{background:#D99A00}.br-sd.blu i{background:#4A6FD8}.br-sd.ok i{background:var(--green)}.br-sd.cor i{background:var(--red)}
  .br-btn{display:inline-flex;align-items:center;justify-content:center;height:32px;padding:0 12px;border-radius:10px;border:1px solid transparent;background:var(--btn);color:var(--btntx);font-size:12.5px;font-weight:600;text-decoration:none;cursor:pointer}
  .br-foot{display:flex;justify-content:space-between;padding:9px 10px 6px;font-size:11.5px;font-weight:500;color:var(--subtle)}
  .br-empty{display:flex;flex-direction:column;align-items:center;gap:6px;padding:30px 16px;text-align:center}
  .br-empty b{font-size:14px;font-weight:700;color:var(--ink)}
  .br-empty small{font-size:12px;color:var(--muted)}
  @media(max-width:600px){.br-srch{min-width:0;width:100%}}
  .swal-btn-primary-blue{background:var(--btn) !important;color:var(--btntx) !important}
</style>

<div class="br-head">
  <div>
    <h1>Billing requests</h1>
    <div class="br-stats">
      <span><b class="amb">{{ $counts['waiting'] }}</b> waiting for quote</span>
      <span><b>{{ $counts['invoice'] }}</b> awaiting invoice</span>
      <span><b>{{ $counts['all'] }}</b> requests in total</span>
    </div>
    <div class="br-sub">Requests waiting for a quote or an invoice.</div>
  </div>
</div>

<div class="br-bar">
  <div class="br-tabs">
    @foreach ($tabs as $key => $label)
      <a href="{{ route('admin.requests-review.index', array_filter(['tab' => $key, 'q' => $search])) }}" class="{{ $tab === $key ? 'on' : '' }}">{{ $label }}<em>{{ $counts[$key] }}</em></a>
    @endforeach
  </div>
  <form method="GET" action="{{ route('admin.requests-review.index') }}" role="search">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <label class="br-srch">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input type="search" name="q" value="{{ $search }}" placeholder="Search billing requests" aria-label="Search billing requests">
    </label>
  </form>
</div>

<section class="br-card">
  @if ($items->isEmpty())
    <div class="br-empty">
      <b>{{ $search !== '' ? 'Nothing matches' : 'Nothing here.' }}</b>
      <small>{{ $search !== '' ? 'Try another search.' : 'No requests in this tab.' }}</small>
    </div>
  @else
    <div class="br-tw">
    <table class="br">
      <thead>
        <tr>
          <th>Number</th>
          <th>Title</th>
          <th>Status</th>
          <th>Coverage</th>
          <th>Billing</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @foreach ($items as $sr)
          @php
            $st = $statusMap[$sr->status] ?? ['mu', ucfirst($sr->status)];
            $bl = $billMap[$sr->billing_status] ?? ['mu', 'Not applicable'];
            $draft = $sr->quotes()->where('status', 'draft')->latest('id')->first();
          @endphp
          <tr onclick="window.location='{{ route('admin.requests-review.show', $sr) }}'">
            <td class="b">{{ $sr->sr_number }}</td>
            <td>
              <span class="br-t">{{ $sr->title }}</span>
              <span class="br-sm">{{ $sr->client?->name }}, {{ $sr->site?->name }}</span>
            </td>
            <td><span class="br-sd {{ $st[0] }}"><i></i>{{ $st[1] }}</span></td>
            <td class="mu">{{ $sr->coverage_type ? ucwords(str_replace('_', ' ', $sr->coverage_type)) : '—' }}</td>
            <td><span class="br-sd {{ $bl[0] }}"><i></i>{{ $bl[1] }}</span></td>
            <td class="r" onclick="event.stopPropagation()">
              @if (in_array($tab, ['waiting', 'all']))
                @php
                  // Hide Make quote on these states: nothing to quote
                  $quotableStatus = ! in_array($sr->status, ['cancelled', 'completed', 'quoted', 'awaiting_invoice']);
                  $hasActiveQuote = $sr->quotes()->whereIn('status', ['sent', 'accepted'])->exists();
                @endphp
                @if ($draft)
                  <a href="{{ ($draft->source === 'builder' && $canQuote) ? route('admin.quotes.edit', $draft) : route('admin.quotes.show', $draft) }}" class="br-btn">Open quote</a>
                @elseif ($quotableStatus && ! $hasActiveQuote && $canQuote)
                  <button type="button" class="br-btn" onclick="openMakeQuote({{ $sr->id }})">Make quote</button>
                @endif
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    </div>
    <div class="br-foot"><span>Showing {{ $items->count() }} of {{ $counts[$tab] ?? $counts['all'] }}</span></div>
  @endif
</section>

<script>
    function openMakeQuote(srId) {
        Swal.fire({
            title: 'Make a quote',
            html: `
      <div style="text-align:left">
        <p style="color:var(--muted);margin-bottom:16px;font-size:13.5px">How do you want to make it?</p>
        <label style="display:flex;gap:12px;padding:14px 2px;cursor:pointer">
          <input type="radio" name="mq" value="build" checked style="margin-top:3px;accent-color:var(--amber)">
          <div>
            <div style="font-weight:800;font-size:14.5px">Build the quote</div>
            <div style="color:var(--muted);font-size:12.5px;margin-top:2px">Add lines, tax and a discount. A branded PDF is made when you send it.</div>
          </div>
        </label>
        <label style="display:flex;gap:12px;padding:14px 2px;cursor:pointer">
          <input type="radio" name="mq" value="upload" style="margin-top:3px;accent-color:var(--amber)">
          <div>
            <div style="font-weight:800;font-size:14.5px">Upload a PDF</div>
            <div style="color:var(--muted);font-size:12.5px;margin-top:2px">Use a quote you already made. You enter the total.</div>
          </div>
        </label>
      </div>
    `,
            showCancelButton: true,
            confirmButtonText: 'Continue',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
            customClass: {
                confirmButton: 'swal-btn-primary-blue'
            },
            preConfirm: () => document.querySelector('input[name="mq"]:checked').value
        }).then(r => {
            if (r.isConfirmed) {
                const url = r.value === 'build' ?
                    @json(\App\Support\Tenancy::url('/admin/quotes/build')) + '/' + srId :
                    @json(\App\Support\Tenancy::url('/admin/quotes/upload')) + '/' + srId;
                window.location = url;
            }
        });
    }
</script>
@endsection
