@extends('layouts.admin')
@section('title', 'Team Lead categories')

@section('content')
@include('layouts._page_ui')
<style>
  .tlc-card{padding:16px 18px;margin-bottom:12px}
  .tlc-head{display:flex;align-items:center;gap:12px;margin-bottom:14px}
  .tlc-avatar{width:36px;height:36px;border-radius:50%;background:var(--field);color:var(--ink);border:1px solid var(--ln);font:700 12.5px var(--font-display);display:flex;align-items:center;justify-content:center;flex-shrink:0}
  .tlc-name{font:700 14px var(--font-display);color:var(--ink);line-height:1.2}
  .tlc-sub{color:var(--muted);font:500 11.5px var(--font-body);margin-top:1px}
  .tlc-count{margin-left:auto;font:600 11.5px var(--font-body);color:var(--subtle);white-space:nowrap}

  .tlc-chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
  .tlc-chip{position:relative}
  .tlc-chip input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
  .tlc-chip span{display:inline-flex;align-items:center;height:32px;padding:0 14px;border-radius:999px;border:1px solid var(--ln);background:var(--surface);color:var(--ink);font:500 12.5px var(--font-body);transition:background .12s,border-color .12s}
  .tlc-chip input:checked + span{background:var(--btn);border-color:transparent;color:var(--btntx);font-weight:700}
  .tlc-chip input:focus-visible + span{outline:2px solid var(--acc);outline-offset:1px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Team Lead categories</h1>
    <div class="xsub">Pick which service categories each Team Lead covers. A new request in that category is routed straight to them for approval.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.dashboard') }}" class="xb">Master data</a>
  </div>
</div>

@forelse ($teamLeads as $teamLead)
  @php $checkedCount = $teamLead->coveredCategories->count(); @endphp
  <section class="xc tlc-card">
    <div class="tlc-head">
      <span class="tlc-avatar">{{ strtoupper(substr($teamLead->name, 0, 2)) }}</span>
      <div>
        <div class="tlc-name">{{ $teamLead->name }}</div>
        <div class="tlc-sub">Team Lead</div>
      </div>
      <span class="tlc-count">{{ $checkedCount }} of {{ $categories->count() }} covered</span>
    </div>

    <form method="POST" action="{{ route('admin.team-lead-categories.update', $teamLead) }}">
      @csrf
      <div class="tlc-chips">
        @foreach ($categories as $cat)
          <label class="tlc-chip">
            <input type="checkbox" name="category_ids[]" value="{{ $cat->id }}"
              {{ $teamLead->coveredCategories->contains('id', $cat->id) ? 'checked' : '' }}>
            <span>{{ $cat->name }}</span>
          </label>
        @endforeach
      </div>
      <button type="submit" class="xb pri">Save</button>
    </form>
  </section>
@empty
  <section class="xc"><div class="xempty">No Team Leads found for this company yet. Add one under People &amp; access → Users.</div></section>
@endforelse
@endsection
