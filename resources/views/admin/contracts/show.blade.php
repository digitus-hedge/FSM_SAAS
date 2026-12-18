@extends('layouts.admin')

@php
    $statusClass = ['draft' => 't-mu', 'active' => 't-ok', 'expiring_soon' => 't-amb', 'expired' => 't-cor', 'renewed' => 't-mu', 'cancelled' => 't-mu'];
    $fmt   = fn ($d) => $d ? \Illuminate\Support\Carbon::parse($d)->format('d M Y') : '—';
    $used  = (int) $contract->calls_used_current_period;
    $cap   = $contract->max_calls;
    $pct   = $cap ? min(100, (int) round($used / $cap * 100)) : 0;
    $barBg = ! $cap ? 'var(--subtle)' : ($used > $cap ? 'var(--red)' : ($used >= $cap * 0.8 ? 'var(--amber)' : 'var(--green)'));
    $tabs  = ['details' => 'Details', 'calls' => 'Calls', 'requests' => 'Requests'] + ($showMoney ? ['documents' => 'Documents'] : []) + ['history' => 'History'];
    $money = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v, 3) : '—';
@endphp

@section('title', $contract->contract_number)

@section('content')
@include('layouts._page_ui')
<style>
  .xb.dng{color:var(--red)}
  .xb.dng:hover{background:color-mix(in srgb,var(--red) 8%,var(--surface))}
  .xpill{display:inline-block;font:600 11.5px var(--font-body);color:var(--ink);background:var(--field);padding:3px 9px;border-radius:7px}
  .acts{display:flex;gap:8px;flex-wrap:wrap;align-items:flex-start}
  .acts form{margin:0}
  .xtabs{display:inline-flex;margin-bottom:16px;max-width:100%}
  .xtabs a{display:inline-flex;align-items:center;height:30px;padding:0 11px;border-radius:8px;font:600 12px var(--font-body);color:var(--muted);text-decoration:none;white-space:nowrap}
  .xtabs a.on{background:var(--surface);color:var(--ink);box-shadow:0 1px 3px rgba(20,20,40,.08)}
  .xpad{padding:20px;margin-bottom:16px}
  .xc-t{margin-bottom:16px}
  .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:16px 24px}
  @media (max-width:760px){.grid{grid-template-columns:1fr 1fr}}
  .k{font:500 12px var(--font-body);color:var(--muted);margin-bottom:4px}.v{font:600 13.5px var(--font-body);color:var(--ink)}
  .sect{font:700 14px var(--font-display);margin:0 0 12px;color:var(--ink)}
  .muted{color:var(--muted)}
  .bar{height:10px;border-radius:999px;background:var(--field);overflow:hidden;margin:10px 0 6px}
  .bar>span{display:block;height:100%;border-radius:999px}
  .chips{display:flex;flex-wrap:wrap;gap:6px}
  .chip{background:var(--field);border-radius:999px;padding:4px 11px;font:600 12px var(--font-body);color:var(--ink)}
  details.cancel{border:1px solid var(--ln);border-radius:10px;padding:0;background:var(--surface)}
  details.cancel summary{list-style:none;cursor:pointer;padding:0 14px;height:36px;display:flex;align-items:center;font:600 12.5px var(--font-body);color:var(--red)}
  details.cancel summary::-webkit-details-marker{display:none}
  details.cancel[open]{padding-bottom:14px;min-width:300px}
  details.cancel .in{padding:0 14px}
  details.cancel textarea{width:100%;box-sizing:border-box;font:500 13px var(--font-body);color:var(--ink);background:var(--surface);padding:10px;border:1px solid var(--ln);border-radius:10px;min-height:70px;margin:8px 0}
  .errtxt{font:600 12px var(--font-body);color:var(--red);margin-bottom:8px}
  .xtbl td{vertical-align:top}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $contract->contract_number }}</h1>
    <div class="xsub" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;max-width:none">
      <span class="xsd {{ $statusClass[$contract->status] ?? 't-mu' }}"><i></i>{{ $contract->status_label }}</span>
      <span class="xpill">{{ $contract->type_label }}</span>
      <span><strong>{{ $contract->client?->name ?? '—' }}</strong></span>
      <span>· {{ $fmt($contract->start_date) }} to {{ $fmt($contract->end_date) }}</span>
    </div>
  </div>

  <div class="xacts">
    <a href="{{ route('admin.contracts.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>{{ $plural }}</span>
    </a>
    @if ($canManage)
    <div class="acts">
      @if (! in_array($contract->status, ['cancelled', 'renewed'], true))
        <a href="{{ route('admin.contracts.edit', $contract) }}" class="xb">Edit</a>
      @endif
      @if ($contract->status === 'draft')
        <form method="POST" action="{{ route('admin.contracts.activate', $contract) }}">@csrf<button class="xb pri">Activate</button></form>
      @endif
      @if ($contract->isRenewable())
        <form method="POST" action="{{ route('admin.contracts.renew', $contract) }}">@csrf<button class="xb">Renew</button></form>
      @endif
      @if ($contract->isCancellable())
        <details class="cancel" @if ($errors->has('cancel_reason')) open @endif>
          <summary>Cancel contract</summary>
          <form method="POST" action="{{ route('admin.contracts.cancel', $contract) }}" class="in">
            @csrf
            <label for="cancel_reason" style="font-size:12.5px;font-weight:600">Reason</label>
            <textarea id="cancel_reason" name="cancel_reason" maxlength="255">{{ old('cancel_reason') }}</textarea>
            @error('cancel_reason')<div class="errtxt">{{ $message }}</div>@enderror
            <button class="xb dng" type="submit" onclick="return confirm('Cancel this contract? It stops matching at once.')">Confirm cancel</button>
          </form>
        </details>
      @endif
      @if ($contract->isDeletable())
        <form method="POST" action="{{ route('admin.contracts.destroy', $contract) }}" onsubmit="return confirm('Delete this draft?')">@csrf @method('DELETE')<button class="xb dng">Delete</button></form>
      @endif
    </div>
    @endif
  </div>
</div>

@if (session('success'))<div class="xok">{{ session('success') }}</div>@endif
@if (session('error'))<div class="xnote t-cor">{{ session('error') }}</div>@endif

<div class="xtabs">
  @foreach ($tabs as $k => $v)
    <a href="{{ route('admin.contracts.show', [$contract, 'tab' => $k]) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $v }}</a>
  @endforeach
</div>

{{-- ------------------------------------------------------------- Details --}}
@if ($tab === 'details')
  <div class="xc xpad">
    <div class="grid">
      <div><div class="k">Client</div><div class="v">{{ $contract->client?->name ?? '—' }}</div></div>
      <div><div class="k">Type</div><div class="v">{{ $contract->type_label }}</div></div>
      <div><div class="k">Auto-renew</div><div class="v">{{ $contract->auto_renew ? 'On' : 'Off' }}</div></div>
      <div><div class="k">Start date</div><div class="v">{{ $fmt($contract->start_date) }}</div></div>
      <div><div class="k">End date</div><div class="v">{{ $fmt($contract->end_date) }}</div></div>
      <div><div class="k">Activated</div><div class="v">{{ $fmt($contract->activated_at) }}</div></div>
      <div><div class="k">Response time</div><div class="v">{{ $contract->response_sla_minutes ? $contract->response_sla_minutes . ' min' : 'Normal SLA policy' }}</div></div>
      <div><div class="k">Resolution time</div><div class="v">{{ $contract->resolution_sla_minutes ? $contract->resolution_sla_minutes . ' min' : 'Normal SLA policy' }}</div></div>
      <div><div class="k">Call cap</div><div class="v">{{ $cap ? $cap . ' · ' . (\App\Models\Contract::CALL_PERIODS[$contract->call_period] ?? '') : 'No cap' }}</div></div>
      @if ($showMoney)
        <div><div class="k">Annual value</div><div class="v">{{ $money($contract->annual_value) }}</div></div>
        <div><div class="k">Payment terms</div><div class="v">{{ $contract->payment_terms ?: '—' }}</div></div>
      @endif
      @if ($contract->status === 'cancelled')
        <div><div class="k">Cancelled</div><div class="v">{{ $fmt($contract->cancelled_at) }}</div></div>
        <div style="grid-column:span 2"><div class="k">Reason</div><div class="v">{{ $contract->cancel_reason }}</div></div>
      @endif
      @if ($contract->auto_renewed_at)
        <div><div class="k">Auto-renewed</div><div class="v">{{ $fmt($contract->auto_renewed_at) }}</div></div>
      @endif
    </div>
  </div>

  <div class="xc xpad">
    <p class="sect">Coverage</p>
    <div class="k">Sites</div>
    <div class="chips" style="margin-bottom:14px">
      @forelse ($sites as $s)<span class="chip">{{ $s->name }}</span>@empty<span class="muted">Covers all of this client's sites</span>@endforelse
    </div>
    <div class="k">Categories</div>
    <div class="chips">
      @forelse ($cats as $c)<span class="chip">{{ $c->name }}</span>@empty<span class="muted">Covers all categories</span>@endforelse
    </div>
  </div>

  @if ($contract->notes)
    <div class="xc xpad"><p class="sect">Notes</p><div style="white-space:pre-wrap">{{ $contract->notes }}</div></div>
  @endif
@endif

{{-- --------------------------------------------------------------- Calls --}}
@if ($tab === 'calls')
  <div class="xc xpad">
    <p class="sect">Current period</p>
    <div style="font-size:15px"><strong>{{ $used }}</strong> {{ $cap ? 'of ' . $cap . ' calls used' : 'calls used · no cap' }}</div>
    @if ($cap)
      <div class="bar"><span style="width:{{ $pct }}%;background:{{ $barBg }}"></span></div>
      <div class="muted" style="font-size:13px">
        @if ($used > $cap) Over the cap @elseif ($used >= $cap * 0.8) Near the cap @else {{ $cap - $used }} left @endif
        · period started {{ $fmt($contract->period_started_on) }}
      </div>
    @endif
  </div>

  <div class="xc xc-t">
    <div>
      <table class="xtbl">
        <thead><tr><th>Request</th><th>Date</th><th>Action</th><th>By</th><th>Over cap</th></tr></thead>
        <tbody>
          @forelse ($calls as $row)
            <tr>
              <td>{{ $row->sr_number ?? '—' }}</td>
              <td class="muted">{{ $fmt($row->created_at) }}</td>
              <td>{{ $row->action === 'counted' ? 'Counted' : 'Given back' }}</td>
              <td class="muted">{{ $row->user_name ?? 'System' }}</td>
              <td>{{ $row->over_cap ? 'Yes' : '—' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="xempty">No calls recorded yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- ------------------------------------------------------------ Requests --}}
@if ($tab === 'requests')
  <div class="xc xc-t">
    <div>
      <table class="xtbl">
        <thead><tr><th>Request</th><th>Status</th><th>Coverage</th><th>Created</th></tr></thead>
        <tbody>
          @forelse ($requests as $r)
            <tr>
              <td>{{ $r->sr_number }}</td>
              <td>{{ ucwords(str_replace('_', ' ', (string) $r->status)) }}</td>
              <td class="muted">{{ ucwords(str_replace('_', ' ', (string) $r->coverage_type)) ?: '—' }}</td>
              <td class="muted">{{ $fmt($r->created_at) }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="xempty">No requests under this contract yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- ----------------------------------------------------------- Documents --}}
@if ($tab === 'documents' && $showMoney)
  <div class="xc xc-t">
    <div>
      <table class="xtbl">
        <thead><tr><th>File</th><th>Size</th><th>Added</th><th></th></tr></thead>
        <tbody>
          @forelse ($documents as $d)
            <tr>
              <td><a href="{{ route('admin.contracts.documents.download', [$contract, $d->id]) }}">{{ $d->original_name }}</a></td>
              <td class="muted">{{ number_format($d->size_bytes / 1048576, 2) }} MB</td>
              <td class="muted">{{ $fmt($d->created_at) }}</td>
              <td style="text-align:right">
                @if ($canManage)
                  <form method="POST" action="{{ route('admin.contracts.documents.destroy', [$contract, $d->id]) }}" onsubmit="return confirm('Remove this file?')">@csrf @method('DELETE')<button class="xb dng" style="height:30px">Remove</button></form>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="xempty">No files attached.@if ($canManage) Add them from Edit.@endif</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- ------------------------------------------------------------- History --}}
@if ($tab === 'history')
  <div class="xc xc-t">
    <div>
      <table class="xtbl">
        <thead><tr><th>When</th><th>Who</th><th>What</th><th>Change</th></tr></thead>
        <tbody>
          @forelse ($history as $h)
            <tr>
              <td class="muted" style="white-space:nowrap">{{ \Illuminate\Support\Carbon::parse($h->created_at)->format('d M Y H:i') }}</td>
              <td>{{ $h->actor_name ?: 'System' }}</td>
              <td>{{ ucwords(str_replace(['contract.', '_'], ['', ' '], $h->action)) }}</td>
              <td class="muted" style="font-size:13px">
                @foreach (array_diff_key($h->new_values ?? [], ['contract_number' => 1]) as $key => $val)
                  <div>{{ str_replace('_', ' ', $key) }}:
                    @if (array_key_exists($key, $h->old_values ?? []))
                      {{ is_array($h->old_values[$key]) ? implode(', ', $h->old_values[$key]) : $h->old_values[$key] }} →
                    @endif
                    {{ is_array($val) ? implode(', ', $val) : $val }}
                  </div>
                @endforeach
              </td>
            </tr>
          @empty
            <tr><td colspan="4" class="xempty">No history yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endif
@endsection
