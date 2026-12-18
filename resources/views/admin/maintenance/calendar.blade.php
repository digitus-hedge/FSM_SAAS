@extends('layouts.admin')
@section('title', 'Maintenance calendar')

@section('content')
@include('layouts._page_ui')
<style>
  .xfl .xin{width:auto;min-width:140px;height:36px;font-size:12.5px}
  .xcal{table-layout:fixed;min-width:860px}
  .xcal td{vertical-align:top;height:90px}
  .xcal td.out{background:var(--fill2);color:var(--subtle)}
  .xcal .dn{font:500 11px var(--font-body);color:var(--subtle)}
  .xcal a{display:block;font:500 11px var(--font-body);margin-top:3px;padding:2px 6px;border-radius:6px;text-decoration:none;color:var(--ink)}
  .xcal a[data-kind="request"]{background:color-mix(in srgb,var(--acc) 16%,var(--surface))}
  .xcal a:not([data-kind="request"]){border:1px dashed var(--ln)}
</style>
@php
    $weeks = [];
    $cursor = $from->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    while ($cursor->lte($to)) { $weeks[] = $cursor->copy(); $cursor->addWeek(); }
@endphp
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>Maintenance calendar</h1>
    <div class="xsub">Requests already made (filled) and due dates still to come (outlined).</div>
  </div>
  <div class="xacts"><a href="{{ route('admin.maintenance.index') }}" class="xb">Schedules</a></div>
</div>

<div class="xbar">
  <form method="GET" class="xfl">
    <input type="date" name="from" class="xin" value="{{ $from->toDateString() }}">
    <input type="date" name="to" class="xin" value="{{ $to->toDateString() }}">
    <select name="site" class="xin"><option value="">All sites</option>@foreach ($sites as $s)<option value="{{ $s->id }}" @selected(request('site') == $s->id)>{{ $s->name }}</option>@endforeach</select>
    <select name="category" class="xin"><option value="">All categories</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <select name="technician" class="xin"><option value="">Any technician</option>@foreach ($technicians as $t)<option value="{{ $t->id }}" @selected(request('technician') == $t->id)>{{ $t->name }}</option>@endforeach</select>
    <button class="xb">Show</button>
  </form>
</div>

<section class="xc xc-t">
  <table class="xtbl xcal">
    <thead><tr>@foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d)<th>{{ $d }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($weeks as $w)
      <tr>
      @for ($i = 0; $i < 7; $i++)
        @php($day = $w->copy()->addDays($i))
        <td class="{{ $day->lt($from) || $day->gt($to) ? 'out' : '' }}">
          <div class="dn">{{ $day->format('j M') }}</div>
          @foreach ($items[$day->toDateString()] ?? [] as $it)
            <a href="{{ $it['url'] }}" data-kind="{{ $it['kind'] }}">{{ $it['label'] }}</a>
          @endforeach
        </td>
      @endfor
      </tr>
    @endforeach
    </tbody>
  </table>
</section>
@endsection
