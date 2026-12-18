@extends('layouts.admin')
@section('title', 'Maintenance')

@section('content')
@include('layouts._page_ui')
<style>
  .xfl .xin{width:auto;min-width:140px;height:36px;font-size:12.5px}
  .xlnk{color:var(--ink);font-weight:700;text-decoration:none}
  .xlnk:hover{color:var(--acc)}
</style>
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>Maintenance schedules</h1>
    <div class="xsub">Routine jobs the system creates by itself, at 06:00 company time.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.maintenance.calendar') }}" class="xb">Calendar</a>
    @if ($canManage)
      <a href="{{ route('admin.maintenance.create') }}" class="xb pri">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        <span>New schedule</span>
      </a>
    @endif
  </div>
</div>

<div class="xbar">
  <form method="GET" class="xfl">
    <select name="site" class="xin"><option value="">All sites</option>@foreach ($sites as $s)<option value="{{ $s->id }}" @selected(request('site') == $s->id)>{{ $s->name }}</option>@endforeach</select>
    <select name="category" class="xin"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="technician" class="xin"><option value="">Any technician</option>@foreach ($technicians as $t)<option value="{{ $t->id }}" @selected(request('technician') == $t->id)>{{ $t->name }}</option>@endforeach</select>
    <select name="status" class="xin"><option value="">Any status</option>@foreach (['active', 'paused', 'ended'] as $st)<option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>@endforeach</select>
    <button class="xb">Filter</button>
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead><tr><th>Name</th><th>Site</th><th>Assets</th><th>Category</th><th>Frequency</th><th>Next due</th><th>Default technician</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($schedules as $s)
      <tr>
        <td class="b"><a href="{{ route('admin.maintenance.show', $s) }}" class="xlnk">{{ $s->name }}</a></td>
        <td>{{ $s->site?->name }}</td>
        <td>{{ $s->asset_rows_count }}</td>
        <td>{{ $s->category?->name }}</td>
        <td>{{ $s->frequency_label }}</td>
        <td>{{ $s->next_due_date?->format('j M Y') }}</td>
        <td>{{ $s->technician?->name ?? '—' }}</td>
        <td><span class="xsd {{ $s->status === 'active' ? 't-ok' : ($s->status === 'paused' ? 't-amb' : 't-mu') }}"><i></i>{{ ucfirst($s->status) }}</span></td>
      </tr>
    @empty
      <tr><td colspan="8" class="xempty">No schedules yet.</td></tr>
    @endforelse
    </tbody>
  </table>
</section>
<div style="margin-top:14px">{{ $schedules->links() }}</div>
@endsection
