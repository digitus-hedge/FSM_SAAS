@extends('layouts.admin')
@section('title', 'Dispatch calendar')

@section('content')
<style>
  .cal-head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:16px}
  .cal-cap{font-size:11px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle);margin-bottom:4px}
  .cal-head h1{margin:0;font-family:var(--font-display);font-size:26px;font-weight:700;letter-spacing:-.3px;line-height:1.15}
  .cal-stats{display:flex;gap:16px;flex-wrap:wrap;margin-top:8px;font-size:12.5px;color:var(--muted)}
  .cal-stats b{color:var(--ink);font-weight:700;margin-right:3px}.cal-stats .amb b{color:#B7791F}
  .cal-acts{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
  .cal-rng{display:inline-flex;align-items:center;gap:2px;height:38px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);padding:0 4px}
  .cal-rng a{display:inline-grid;place-items:center;width:28px;height:28px;border-radius:8px;color:var(--muted);text-decoration:none}
  .cal-rng a:hover{background:var(--soft)}.cal-rng span{font-size:12.5px;font-weight:600;padding:0 6px;color:var(--ink);white-space:nowrap}
  .cal-this{font-size:12px;font-weight:600;color:var(--muted);text-decoration:none;padding:0 4px}
  .cal-links a{font-size:12.5px;font-weight:600;margin-left:12px;text-decoration:none;color:var(--acc,var(--brand))}
  .cal-assign{display:flex;align-items:center;gap:12px;background:var(--surface);border:1px solid var(--ln);border-radius:14px;box-shadow:var(--shadow);padding:12px 16px;margin-bottom:14px;flex-wrap:wrap}
  .cal-assign>b{font-size:13px;white-space:nowrap}.cal-assign>b em{font-style:normal;font-size:11px;background:#FFF3DC;color:#B7791F;border-radius:6px;padding:1px 7px;margin-left:6px}
  .cal-ach{flex:1;min-width:190px;display:block;text-decoration:none;color:var(--ink);border:1px dashed #E5B54B;background:#FFF8EA;border-radius:10px;padding:7px 11px;font-size:12.5px}
  .cal-ach .n{font:600 10.5px var(--font-body);color:#B7791F;margin-right:6px}.cal-ach b{font-weight:600}
  .cal-ach small{display:block;color:var(--muted);font-size:11px;margin-top:2px}.cal-ach small i{font-style:normal;color:#C2410C;font-weight:600}
  .cal-aw{margin-left:auto;font-size:12.5px;font-weight:600;color:var(--acc,var(--brand));text-decoration:none;white-space:nowrap}
  .cal-legend{display:flex;justify-content:flex-end;gap:14px;font-size:11.5px;color:var(--muted);margin:0 0 10px;flex-wrap:wrap}
  .cal-legend i{display:inline-block;width:3px;height:11px;border-radius:2px;margin-right:6px;vertical-align:-1px}
  .cal-scroll{overflow-x:auto;background:var(--surface);border:1px solid var(--ln);border-radius:14px;box-shadow:var(--shadow)}
  .cal-table{width:100%;min-width:1000px;border-collapse:collapse;table-layout:fixed}
  .cal-table th{font-size:12px;font-weight:700;color:var(--ink);padding:10px;border-bottom:1px solid var(--ln);background:var(--soft);text-align:left;text-transform:none;letter-spacing:0}
  .cal-table th small{display:block;font-size:11px;font-weight:500;color:var(--subtle);margin-top:2px}
  .cal-table th.today{box-shadow:inset 0 3px 0 var(--acc,var(--brand));background:color-mix(in srgb,var(--brand) 8%,var(--surface))}.cal-table th.today small{color:var(--acc,var(--brand))}
  .cal-table th.tech{width:158px;font-size:10px;letter-spacing:.1em;text-transform:uppercase;color:var(--subtle)}
  .cal-table td{vertical-align:top;border-bottom:1px solid var(--ln);border-left:1px solid var(--ln);padding:6px;height:56px}
  .cal-table tr:last-child td{border-bottom:0}
  .cal-table td.we{background:var(--soft)}
  .cal-table td.tech{border-left:0;padding:10px;background:var(--surface)}
  .tc{display:flex;gap:9px;align-items:center}
  .tc .av{width:30px;height:30px;border-radius:9px;background:var(--ink);color:var(--surface);display:grid;place-items:center;font-size:10px;font-weight:700;flex:none}
  .tc b{display:block;font-size:12.5px;font-weight:600}.tc small{display:block;font-size:11px;color:var(--subtle);margin-top:1px}
  .tc .bar{display:block;height:4px;width:46px;border-radius:3px;background:var(--soft);margin:4px 0 1px;overflow:hidden}.tc .bar i{display:block;height:100%;background:var(--acc,var(--brand))}.tc .bar i.hi{background:#F2B33D}
  .cal-cell.over{background:color-mix(in srgb,var(--brand) 12%,var(--surface));box-shadow:inset 0 0 0 2px var(--acc,var(--brand))}
  .cal-card{display:block;text-decoration:none;color:var(--ink);background:var(--soft);border:0;border-left:3px solid var(--acc,var(--brand));border-radius:8px;padding:5px 8px;margin-bottom:5px;font-size:11.5px;line-height:1.35;cursor:grab;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
  .cal-card.locked{cursor:default;border-left-color:#9AA0AA}
  .cal-card.emergency{border-left-color:#E36B6B;background:#FDECEC}
  .cal-card.drag{opacity:.4}
  .cal-card b{font-size:11.5px;font-weight:700;margin-right:4px}
  .cal-card span{display:inline;color:var(--muted)}
  .cal-card span+span{display:none}
  .cal-off{font-size:11px;font-weight:600;color:var(--subtle);text-align:center;border-radius:8px;padding:8px 6px;margin-bottom:5px;background:repeating-linear-gradient(135deg,var(--soft) 0 6px,var(--surface) 6px 12px)}
  .cal-empty{padding:28px;text-align:center;color:var(--muted);font-size:13px}
  .cal-key{font-size:12px;color:var(--muted);margin-top:10px}
  .cal-modal{position:fixed;inset:0;background:rgba(27,26,36,.45);display:none;align-items:center;justify-content:center;z-index:60;padding:16px}
  .cal-modal.show{display:flex}
  .cal-box{background:var(--surface);border-radius:16px;width:100%;max-width:400px;padding:22px;box-shadow:0 20px 60px rgba(0,0,0,.2)}
  .cal-box h2{font-size:17px;margin-bottom:4px}
  .cal-box .sub{font-size:12px;color:var(--muted);margin-bottom:14px}
  .cal-box label{font-size:12px;font-weight:600;display:block;margin-bottom:4px}
  .cal-box input{width:100%;font-size:13px;padding:10px 12px;border-radius:10px;border:1px solid var(--line);margin-bottom:12px}
  .cal-box .err{color:var(--red);font-size:12px;font-weight:600;margin-bottom:10px;display:none}
  .cal-box .row{display:flex;justify-content:flex-end;gap:8px}
  .cal-btn{font-size:13px;font-weight:600;padding:9px 18px;border-radius:10px;border:1px solid var(--line);background:var(--surface);cursor:pointer}
  .cal-btn.pri{background:var(--amber);border-color:var(--amber);color:#fff}
</style>

@php
  $jobsAll = collect($grid)->flatten(1)->flatten(1);
  $visits  = $jobsAll->count();
  $bookedH = round($visits * $jobMin / 60);
  $capH    = (int) round($techs->sum(fn ($t) => (int) ($t->daily_capacity_minutes ?: 480) * 5) / 60);
  $ws = $days[0]; $we = $days[6];
  $rangeTxt = $ws->format('j') . ($ws->format('M') === $we->format('M') ? '' : ' ' . $ws->format('M')) . ' – ' . $we->format('j M');
  $init = fn ($n) => collect(preg_split('/\s+/', trim($n)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<div class="cal-head">
  <div>
    <div class="cal-cap">Week {{ $ws->isoWeek }} · {{ $rangeTxt }}</div>
    <h1>Dispatch calendar</h1>
    <div class="cal-stats">
      <span><b>{{ $techs->count() }}</b>technicians</span>
      <span><b>{{ $bookedH }} h</b>of {{ $capH }} h booked</span>
      <span><b>{{ $visits }}</b>visits</span>
      <span class="amb"><b>{{ $toAssignCount }}</b>to assign</span>
    </div>
  </div>
  <div class="cal-acts">
    <span class="cal-links"><a href="{{ route('dispatch.workload') }}">Workload</a><a href="{{ route('dispatch.time-off') }}">Time off</a></span>
    <div class="cal-rng">
      <a href="{{ route('dispatch.calendar', ['week' => $prevWeek]) }}" aria-label="Previous week"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg></a>
      <span>{{ $rangeTxt }}</span>
      <a href="{{ route('dispatch.calendar', ['week' => $nextWeek]) }}" aria-label="Next week"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></a>
    </div>
    @unless ($isThis)<a class="cal-this" href="{{ route('dispatch.calendar', ['week' => $thisWeek]) }}">This week</a>@endunless
    @if (\App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'sr.assign'))
      <a class="btn btn-primary" href="{{ route('service-requests.index', ['stage' => 'assign']) }}"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>Schedule a job</a>
    @endif
  </div>
</div>

<div class="cal-assign">
  <b>To assign <em>{{ $toAssignCount }}</em></b>
  @forelse ($toAssign as $r)
    <a class="cal-ach" href="{{ route('service-requests.show', $r) }}">
      <span class="n">{{ $r->sr_number }}</span><b>{{ \Illuminate\Support\Str::limit($r->title, 30) }}</b>
      <small>{{ $r->client->name ?? '—' }} · {{ ucfirst($r->priority) }}@if ($r->sla_resolution_due_at) · <i>{{ $r->sla_resolution_due_at->isPast() ? $r->sla_resolution_due_at->diffForHumans(null, ['parts' => 1, 'syntax' => \Carbon\Carbon::DIFF_ABSOLUTE]) . ' over SLA' : $r->sla_resolution_due_at->diffForHumans(null, ['parts' => 1, 'syntax' => \Carbon\Carbon::DIFF_ABSOLUTE]) . ' left' }}</i>@endif</small>
    </a>
  @empty
    <span style="font-size:12.5px;color:var(--muted)">Nothing waiting to be assigned.</span>
  @endforelse
  @if ($waitingApproval)<a class="cal-aw" href="{{ route('service-requests.index', ['stage' => 'needs']) }}">{{ $waitingApproval }} waiting for approval ›</a>@endif
</div>

<div class="cal-legend">
  <span><i style="background:var(--acc,var(--brand))"></i>Scheduled</span><span><i style="background:#E36B6B"></i>Emergency</span><span><i style="background:#9AA0AA"></i>Started</span><span><i style="background:repeating-linear-gradient(135deg,#C9CDD4 0 3px,#fff 3px 6px)"></i>Time off</span>
</div>

<div class="cal-scroll">
@if ($techs->isEmpty())
  <div class="cal-empty">No active technicians or team leads yet.</div>
@else
  <table class="cal-table">
    <thead>
      <tr>
        <th class="tech">Technician</th>
        @foreach ($days as $d)
          @php $dk = $d->format('Y-m-d'); $dv = collect($grid)->sum(fn ($g) => count($g[$dk] ?? [])); @endphp
          <th class="{{ $d->isToday() ? 'today' : '' }}">{{ $d->format('D j') }}<small>{{ $d->isToday() ? 'Today · ' : '' }}{{ $dv ? $dv . ' ' . ($dv === 1 ? 'visit' : 'visits') : ($d->isWeekend() ? 'Free' : 'No visits') }}</small></th>
        @endforeach
      </tr>
    </thead>
    <tbody>
    @foreach ($techs as $t)
      @php $tj = collect($grid[$t->id] ?? [])->flatten(1)->count(); $th = round($tj * $jobMin / 60); $tc = max(1, (int) round((int) ($t->daily_capacity_minutes ?: 480) * 5 / 60)); @endphp
      <tr>
        <td class="tech"><div class="tc"><span class="av">{{ $init($t->name) }}</span><div><b>{{ $t->name }}</b><span class="bar"><i class="{{ $th / $tc > .9 ? 'hi' : '' }}" style="width:{{ min(100, $th / $tc * 100) }}%"></i></span><small>{{ $th }}/{{ $tc }} h @if ($t->role?->code === 'team_lead')· Team lead @endif</small></div></div></td>
        @foreach ($days as $d)
          @php $key = $d->format('Y-m-d'); @endphp
          <td class="cal-cell {{ $d->isWeekend() ? 'we' : '' }}" data-tech="{{ $t->id }}" data-date="{{ $key }}">
            @if (isset($off[$t->id][$key]))<div class="cal-off">{{ $off[$t->id][$key] }}</div>@endif
            @foreach (($grid[$t->id][$key] ?? []) as $j)
              @php $movable = $j->status === 'assigned'; @endphp
              <a href="{{ route('service-requests.show', $j) }}"
                 class="cal-card {{ $movable ? '' : 'locked' }} {{ $j->priority === 'emergency' ? 'emergency' : '' }}"
                 @if ($movable) draggable="true" @else draggable="false" title="Already started, cannot be moved" @endif
                 data-id="{{ $j->id }}" data-tech="{{ $t->id }}" data-time="{{ $j->scheduled_eta_at->format('H:i') }}" data-sr="{{ $j->sr_number }}">
                <b>{{ $j->scheduled_eta_at->format('g:i') }}</b><span>{{ $j->sr_number }} {{ $j->site->name ?? '—' }}</span>
                <span>{{ $j->title }}</span>
              </a>
            @endforeach
          </td>
        @endforeach
      </tr>
    @endforeach
    </tbody>
  </table>
@endif
</div>
<div class="cal-key">Drag an assigned job to another day for the same technician, then set the time. Each job is counted as {{ $jobMin }} minutes.</div>

<div class="cal-modal" id="cal-modal">
  <div class="cal-box">
    <h2 id="cal-title">Move job</h2>
    <div class="sub" id="cal-sub"></div>
    <label for="cal-time">Time</label>
    <input type="time" id="cal-time" required>
    <label for="cal-reason">Reason <span style="font-weight:400;color:var(--muted)">(optional)</span></label>
    <input type="text" id="cal-reason" maxlength="255">
    <div class="err" id="cal-err"></div>
    <div class="row">
      <button type="button" class="cal-btn" id="cal-cancel">Cancel</button>
      <button type="button" class="cal-btn pri" id="cal-ok">Move job</button>
    </div>
  </div>
</div>

<script>
(function () {
  const csrf   = @json(csrf_token());
  const urlTpl = @json(route('dispatch.calendar.reschedule', ['service_request' => '__ID__']));
  const modal = document.getElementById('cal-modal');
  const timeIn = document.getElementById('cal-time');
  const reasonIn = document.getElementById('cal-reason');
  const errBox = document.getElementById('cal-err');
  const okBtn = document.getElementById('cal-ok');
  let dragged = null, pending = null;

  function clearOver() { document.querySelectorAll('.cal-cell.over').forEach(c => c.classList.remove('over')); }

  document.querySelectorAll('.cal-card[draggable="true"]').forEach(function (c) {
    c.addEventListener('dragstart', function (e) { dragged = c; e.dataTransfer.setData('text/plain', c.dataset.id); c.classList.add('drag'); });
    c.addEventListener('dragend', function () { c.classList.remove('drag'); dragged = null; clearOver(); });
  });

  document.querySelectorAll('.cal-cell').forEach(function (cell) {
    cell.addEventListener('dragover', function (e) {
      if (!dragged || cell.dataset.tech !== dragged.dataset.tech) return;
      e.preventDefault(); cell.classList.add('over');
    });
    cell.addEventListener('dragleave', function () { cell.classList.remove('over'); });
    cell.addEventListener('drop', function (e) {
      if (!dragged || cell.dataset.tech !== dragged.dataset.tech) return;
      e.preventDefault(); clearOver();
      pending = { id: dragged.dataset.id, sr: dragged.dataset.sr, date: cell.dataset.date, confirm: false };
      document.getElementById('cal-title').textContent = 'Move ' + pending.sr;
      document.getElementById('cal-sub').textContent = 'New day: ' + pending.date;
      timeIn.value = dragged.dataset.time; reasonIn.value = ''; errBox.style.display = 'none';
      modal.classList.add('show'); timeIn.focus();
    });
  });

  document.getElementById('cal-cancel').addEventListener('click', function () { modal.classList.remove('show'); pending = null; });
  modal.addEventListener('click', function (e) { if (e.target === modal) { modal.classList.remove('show'); pending = null; } });

  function showErr(msg) { errBox.textContent = msg; errBox.style.display = 'block'; }

  function send() {
    if (!pending || !timeIn.value) { showErr('Choose a time.'); return; }
    okBtn.disabled = true;
    fetch(urlTpl.replace('__ID__', pending.id), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
      body: JSON.stringify({ new_eta: pending.date + 'T' + timeIn.value, reason: reasonIn.value || null, confirm_clash: pending.confirm ? 1 : 0 })
    }).then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
      .then(function (res) {
        okBtn.disabled = false;
        if (res.status === 200) { window.location.reload(); return; }
        if (res.status === 409 && res.body.needs_confirm) {
          const ask = (window.Swal)
            ? Swal.fire({ icon: 'warning', title: 'Another job nearby', text: res.body.message, showCancelButton: true, confirmButtonText: 'Move anyway', cancelButtonText: 'Cancel', reverseButtons: true }).then(r => r.isConfirmed)
            : Promise.resolve(window.confirm(res.body.message));
          ask.then(function (yes) { if (yes) { pending.confirm = true; send(); } });
          return;
        }
        const msg = (res.body && res.body.errors) ? Object.values(res.body.errors)[0][0] : ((res.body && res.body.message) || 'Could not move the job.');
        showErr(msg);
      })
      .catch(function () { okBtn.disabled = false; showErr('Could not reach the server. Try again.'); });
  }
  okBtn.addEventListener('click', function () { if (pending) { pending.confirm = false; send(); } });
})();
</script>
@endsection
