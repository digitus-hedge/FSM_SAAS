@extends('layouts.admin')
@section('title', 'Operations queue')

@section('content')
<style>
  .oq-head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:16px}
  .oq-cap{font-size:11px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);margin-bottom:4px}
  .oq-head h1{margin:0;font-family:var(--font-display);font-size:26px;font-weight:700;letter-spacing:-.3px;line-height:1.15}
  .oq-stats{display:flex;gap:16px;margin-top:8px;font-size:12.5px;color:var(--muted)}
  .oq-stats b{color:var(--ink);font-weight:700;margin-right:3px}.oq-stats .cor b{color:#D64545}
  .oq-acts{display:flex;gap:10px;align-items:center}
  .oq-tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:16px}
  .oq-tile{background:var(--surface);border:1px solid var(--ln);border-radius:14px;box-shadow:var(--shadow);padding:14px 18px}
  .oq-tile .lbl{color:var(--muted);font-size:12.5px;font-weight:500}
  .oq-tile .val{font-family:var(--font-display);font-size:26px;font-weight:700;color:var(--ink);line-height:1.1;margin-top:6px}
  .oq-tile .val.hot{color:#D64545}
  .xkb{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;align-items:start;margin-bottom:16px}
  .xkc{background:var(--soft);border-radius:14px;padding:10px;display:flex;flex-direction:column;gap:8px;min-width:0}
  .xkh{display:flex;align-items:center;gap:8px;padding:2px 4px}
  .xkh .ic{width:26px;height:26px;border-radius:8px;display:grid;place-items:center;background:color-mix(in srgb,var(--brand) 12%,var(--surface));color:var(--acc,var(--brand))}
  .xkh .ic svg{width:14px;height:14px}
  .xkh b{font-family:var(--font-display);font-size:13px;font-weight:700}
  .xkh em{margin-left:auto;font:700 11px var(--font-body);font-style:normal;background:var(--surface);color:var(--muted);border-radius:6px;padding:2px 7px}
  .xkh a{margin-left:8px;font-size:12px;font-weight:600;color:var(--acc,var(--brand));text-decoration:none}
  .xkcard{display:block;text-decoration:none;color:var(--ink);background:var(--surface);border:1px solid var(--ln);border-radius:12px;padding:10px 12px;box-shadow:var(--shadow)}
  .xkcard:hover{border-color:var(--acc,var(--brand))}
  .xkcard small{display:block;font-size:11px;color:var(--subtle)}
  .xkcard b{display:block;font-size:13px;font-weight:600;margin:3px 0 6px}
  .xkcard .r{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:12px;color:var(--muted)}
  .xkcard .s{display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--ln);margin-top:8px;padding-top:8px;font-size:11.5px;font-weight:600;color:var(--muted)}
  .xkcard .s .amb{color:#B7791F}.xkcard .s .cor{color:#D64545}
  .xkempty{font-size:12.5px;color:var(--subtle);text-align:center;padding:18px 8px}
  .pr-t{display:inline-block;font-size:11px;font-weight:700;padding:2px 9px;border-radius:6px;background:var(--soft);color:var(--muted)}
  .pr-t.emergency{background:#FDECEC;color:#D64545}.pr-t.critical{background:#FDEFE1;color:#C2410C}.pr-t.high{background:#FFF3DC;color:#B7791F}.pr-t.medium{background:#E8EEFD;color:#3F5BD6}
  .oq-card{background:var(--surface);border:1px solid var(--ln);border-radius:14px;box-shadow:var(--shadow);padding:16px 18px}
  .oq-card .oq-ch{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-bottom:12px}
  .oq-card h3{font-family:var(--font-display);font-size:15px;font-weight:700;margin:0}
  .oq-card .oq-ca{display:flex;gap:8px;align-items:center}
  .oq-card .oq-ca a.lnk{font-size:12.5px;font-weight:600;color:var(--acc,var(--brand));text-decoration:none}
  .oq-card table{width:100%;border-collapse:collapse;font-size:12.5px}
  .oq-card th{text-align:left;font-size:9.5px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);padding:6px 8px}
  .oq-card td{padding:9px 8px;border-top:1px solid var(--ln)}.oq-card td a{color:var(--ink);text-decoration:none;font-weight:600}
  .oq-card .num{text-align:right;font-variant-numeric:tabular-nums}
  .oq-sent{font-size:12px;font-weight:600;display:inline-flex;align-items:center;gap:7px}.oq-sent i{width:7px;height:7px;border-radius:50%;background:#6F86E8}
  @media (max-width:1000px){.xkb,.oq-tiles{grid-template-columns:1fr}}
</style>

@php
  $money = fn ($v) => number_format((float) $v, 2);
  $leftTxt = function ($sr) {
    $d = $sr->sla_resolution_due_at;
    if (! $d) return ['Any day', ''];
    $t = $d->diffForHumans(null, ['parts' => 2, 'syntax' => \Carbon\Carbon::DIFF_ABSOLUTE]);
    return $d->isPast() ? [$t . ' over SLA', 'cor'] : [$t . ' left', ($d->diffInMinutes(now()) < 240 ? 'amb' : '')];
  };
  $chev = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
  $icShield = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 6v6c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6z"/></svg>';
  $icUsers = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.5 3-6 7-6s7 2.5 7 6M16 4.5a3.5 3.5 0 0 1 0 7M22 20c0-2.5-1.5-4.5-4-5.5"/></svg>';
  $icCheck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
  $icClock = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>';
  $icDoc = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/></svg>';
  $waiting = $pendingApprovalTotal + $toAssignTotal + $pendingQcTotal;
@endphp

<div class="oq-head">
  <div>
    <div class="oq-cap">Everything waiting on someone in the office</div>
    <h1>Operations queue</h1>
    <div class="oq-stats"><span><b>{{ $waiting }}</b>waiting</span><span class="cor"><b>{{ $overdueTotal }}</b>overdue</span></div>
  </div>
  <div class="oq-acts">
    <a class="btn btn-ghost" href="{{ route('service-requests.index') }}"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>All {{ mb_strtolower(term('service_request', 'plural')) }}</a>
    @if (\App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'sr.create'))
      <a class="btn btn-primary" href="{{ route('service-requests.create') }}"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>New {{ term('service_request') }}</a>
    @endif
  </div>
</div>

{{-- ============== TOP METRIC TILES ============== --}}
<div class="oq-tiles">
  <div class="oq-tile"><div class="lbl">Geofence overrides waiting</div><div class="val {{ $geofenceWaiting ? 'hot' : '' }}">{{ $geofenceWaiting }}</div></div>
  <div class="oq-tile"><div class="lbl">Field conflicts to review</div><div class="val {{ $fieldConflicts ? 'hot' : '' }}">{{ $fieldConflicts }}</div></div>
  <div class="oq-tile"><div class="lbl">On hold for more than 24 hours</div><div class="val {{ $onHoldLong ? 'hot' : '' }}">{{ $onHoldLong }}</div></div>
</div>

@php
  $cols1 = [
    ['t' => 'Pending approval', 'ic' => $icShield, 'n' => $pendingApprovalTotal, 'list' => $pendingApproval, 'all' => route('service-requests.index', ['stage' => 'needs']), 'empty' => 'No pending approvals.', 'since' => fn ($s) => $s->created_at, 'mode' => 'sla'],
    ['t' => 'To assign', 'ic' => $icUsers, 'n' => $toAssignTotal, 'list' => $toAssign, 'all' => route('service-requests.index', ['stage' => 'assign']), 'empty' => 'Nothing to assign.', 'since' => fn ($s) => $s->created_at, 'mode' => 'sla'],
    ['t' => 'Pending QC review', 'ic' => $icCheck, 'n' => $pendingQcTotal, 'list' => $pendingQc, 'all' => route('service-requests.index', ['stage' => 'review']), 'empty' => 'No QC reviews pending.', 'since' => fn ($s) => $s->last_punch_out_at, 'mode' => 'wait'],
  ];
  $cols2 = [
    ['t' => 'Overdue', 'ic' => $icClock, 'n' => $overdueTotal, 'list' => $overdue, 'all' => route('service-requests.index', ['overdue' => 1]), 'empty' => 'Nothing overdue — nice.', 'since' => fn ($s) => $s->sla_resolution_due_at, 'mode' => 'sla'],
    ['t' => 'Awaiting invoice', 'ic' => $icDoc, 'n' => $awaitingInvoiceTotal, 'list' => $awaitingInvoice, 'all' => route('service-requests.index', ['stage' => 'invoice']), 'empty' => 'No invoices waiting.', 'since' => fn ($s) => $s->updated_at, 'mode' => 'wait'],
  ];
@endphp
@foreach ([$cols1, $cols2] as $cols)
<div class="xkb" @if (count($cols) === 2) style="grid-template-columns:repeat(2,1fr)" @endif>
  @foreach ($cols as $c)
    <div class="xkc">
      <div class="xkh"><span class="ic">{!! $c['ic'] !!}</span><b>{{ $c['t'] }}</b><em>{{ $c['n'] }}</em><a href="{{ $c['all'] }}">See all</a></div>
      @forelse ($c['list'] as $sr)
        @php [$lt, $lc] = $leftTxt($sr); @endphp
        <a class="xkcard" href="{{ route('service-requests.show', $sr) }}">
          <small>{{ $sr->sr_number }} · {{ $sr->category->name ?? ($sr->site->name ?? '—') }}</small>
          <b>{{ $sr->title ?? '—' }}</b>
          <div class="r"><span>{{ $sr->client->name ?? '—' }}</span><span class="pr-t {{ $sr->priority }}">{{ ucfirst($sr->priority) }}</span></div>
          <div class="s">
            <span class="{{ $c['mode'] === 'sla' ? $lc : '' }}">@if ($c['mode'] === 'sla'){{ $lt }}@else waited {{ \App\Http\Controllers\Admin\OperationsQueueController::waited($c['since']($sr)) }}@endif</span>{!! $chev !!}
          </div>
        </a>
      @empty
        <div class="xkempty">{{ $c['empty'] }}</div>
      @endforelse
    </div>
  @endforeach
</div>
@endforeach

@if (\App\Services\Permissions\PermissionLevel::canView(auth()->user(), 'quote.manage'))
<div class="oq-card">
  <div class="oq-ch">
    <h3>Quotes waiting for approval</h3>
    <div class="oq-ca">
      <a class="lnk" href="{{ route('admin.quotes.index', ['tab' => 'sent']) }}">All quotes</a>
      @if (\App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'quote.manage'))
        <a class="btn btn-primary" href="{{ route('service-requests.index', ['stage' => 'quote']) }}" title="A quote starts from a request that is waiting for one"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>New quote</a>
      @endif
    </div>
  </div>
  @if ($sentQuotes->isEmpty())
    <div class="xkempty">No quotes waiting.</div>
  @else
    <table>
      <thead><tr><th>Quote</th><th>{{ term_cap('client') }}</th><th>Subject</th><th class="num">Amount</th><th>Status</th></tr></thead>
      <tbody>
        @foreach ($sentQuotes as $q)
          <tr>
            <td><a href="{{ route('admin.quotes.show', $q) }}">{{ $q->quote_number }}</a></td>
            <td>{{ $q->client->name ?? '—' }}</td>
            <td>{{ $q->serviceRequest->title ?? '—' }}</td>
            <td class="num">{{ $q->currency_code }} {{ $money($q->total) }}</td>
            <td><span class="oq-sent"><i></i>Sent</span></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endif
@endsection
