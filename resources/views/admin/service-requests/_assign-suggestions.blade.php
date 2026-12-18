{{-- Dispatch step 1: ranked technician suggestions inside the assign modal. Suggestion only; the dropdown below stays. --}}
<style>
  .sg-box{border:1px solid var(--ln);border-radius:12px;margin-bottom:16px;overflow:hidden;background:var(--surface)}
  .sg-head{display:flex;justify-content:space-between;align-items:center;padding:9px 14px;background:var(--fill2);border-bottom:1px solid var(--ln);font-size:12px;font-weight:600}
  .sg-head span{color:var(--muted);font-weight:400}
  .sg-list{max-height:230px;overflow:auto}
  .sg-item{display:block;width:100%;text-align:left;background:var(--surface);border:0;border-bottom:1px solid var(--ln);padding:10px 14px;font-family:var(--font-body)}
  .sg-main{display:block;width:100%;text-align:left;background:none;border:0;padding:0;cursor:pointer;font-family:var(--font-body)}
  .sg-item:last-child{border-bottom:0}
  .sg-item:hover{background:var(--fill)}
  .sg-item.sel{background:var(--fill);box-shadow:inset 3px 0 0 var(--acc)}
  .sg-top{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--ink)}
  .sg-score{margin-left:auto;font-size:12px;font-weight:700;color:var(--acc)}
  .sg-pill{font-size:10px;font-weight:600;padding:1px 8px;border-radius:999px}
  .sg-pill.green{background:color-mix(in srgb,var(--green) 12%,var(--surface));color:var(--green)}
  .sg-pill.amber{background:color-mix(in srgb,var(--amber) 14%,var(--surface));color:var(--amber)}
  .sg-pill.red{background:color-mix(in srgb,var(--red) 12%,var(--surface));color:var(--red)}
  .sg-why{font-size:11px;color:var(--muted);margin-top:3px;line-height:1.5}
  .sg-jobs-btn{margin-top:6px;background:none;border:0;padding:0;font-size:11px;font-weight:600;color:var(--ink);text-decoration:underline;cursor:pointer;font-family:var(--font-body)}
  .sg-jobs{margin-top:6px;border-top:1px dashed var(--ln);padding-top:6px}
  .sg-job{display:flex;gap:8px;font-size:11px;color:var(--muted);padding:2px 0;line-height:1.5}
  .sg-job b{color:var(--ink);font-weight:600}
  .sg-job.clash{color:var(--red)}
  .sg-job.clash b{color:var(--red)}
  .sg-empty{padding:14px;font-size:12px;color:var(--muted)}
</style>

<div class="sg-box" id="sg-box">
  <div class="sg-head">Suggested technicians <span>Best match first. Click one to select, or choose anyone below.</span></div>
  <div class="sg-list" id="sg-list"></div>
</div>

<script>
(function () {
  const initial = @json($suggestions ?? []);
  const list    = document.getElementById('sg-list');
  const select  = document.getElementById('technician_id');
  const arrival = document.getElementById('arrival_time');
  const url     = @json(route('service-requests.suggestions', $sr));
  if (!list || !select) return;

  function render(items) {
    list.textContent = '';
    if (!items.length) {
      const e = document.createElement('div'); e.className = 'sg-empty';
      e.textContent = 'No active technicians to suggest.'; list.appendChild(e); return;
    }
    items.forEach(function (t) {
      const b = document.createElement('div'); b.className = 'sg-item';
      b.dataset.id = t.id;
      const main = document.createElement('button'); main.type = 'button'; main.className = 'sg-main';
      const top = document.createElement('div'); top.className = 'sg-top';
      const nm = document.createElement('span'); nm.textContent = t.name + (t.is_lead ? ' (Team Lead)' : '');
      const pill = document.createElement('span'); pill.className = 'sg-pill ' + t.workload_band;
      pill.textContent = 'Load ' + Math.round(t.workload_pct) + '%';
      const sc = document.createElement('span'); sc.className = 'sg-score'; sc.textContent = t.total + ' / 100';
      top.appendChild(nm); top.appendChild(pill); top.appendChild(sc);
      const why = document.createElement('div'); why.className = 'sg-why'; why.textContent = t.reasons.join(' · ');
      main.appendChild(top); main.appendChild(why);
      main.addEventListener('click', function () { select.value = String(t.id); mark(); });
      b.appendChild(main);

      // Jobs this technician already holds in the next 7 days.
      const jobs = t.jobs || [];
      const tog = document.createElement('button'); tog.type = 'button'; tog.className = 'sg-jobs-btn';
      const box = document.createElement('div'); box.className = 'sg-jobs'; box.hidden = true;
      if (!jobs.length) {
        const n = document.createElement('div'); n.className = 'sg-job'; n.textContent = 'No jobs in the next 7 days'; box.appendChild(n);
      }
      jobs.forEach(function (j) {
        const row = document.createElement('div'); row.className = 'sg-job' + (j.clash ? ' clash' : '');
        const when = document.createElement('b'); when.textContent = j.at;
        const what = document.createElement('span');
        what.textContent = j.number + ' · ' + j.site + ' · ' + j.priority + (j.clash ? ' · clashes with the arrival time' : '');
        row.appendChild(when); row.appendChild(what); box.appendChild(row);
      });
      const label = jobs.length + (jobs.length === 1 ? ' job' : ' jobs');
      tog.textContent = 'Show ' + label;
      tog.addEventListener('click', function () { box.hidden = !box.hidden; tog.textContent = (box.hidden ? 'Show ' : 'Hide ') + label; });
      b.appendChild(tog); b.appendChild(box);
      list.appendChild(b);
    });
    mark();
  }
  function mark() {
    list.querySelectorAll('.sg-item').forEach(function (b) { b.classList.toggle('sel', b.dataset.id === select.value); });
  }

  let timer = null;
  function refresh() {
    clearTimeout(timer);
    timer = setTimeout(function () {
      if (!arrival.value) return;
      fetch(url + '?arrival=' + encodeURIComponent(arrival.value), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.json() : Promise.reject(); })
        .then(render)
        .catch(function () {});
    }, 300);
  }

  select.addEventListener('change', mark);
  arrival.addEventListener('change', refresh);
  render(initial);
})();
</script>
