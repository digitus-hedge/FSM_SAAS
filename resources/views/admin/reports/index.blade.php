@extends('layouts.admin')
@section('title', 'Reports')

@section('content')
@include('layouts._page_ui')
<style>
  .xrg{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;margin-bottom:22px}
  .xrc{padding:16px}
  .xrc h3{font:700 14px var(--font-display);color:var(--ink);margin:0 0 12px}
  .xrc .xrow{justify-content:flex-start;gap:8px;flex-wrap:wrap}
  .xrc p{font:500 12.5px/1.45 var(--font-body);color:var(--muted);margin:0}
  .xmon{width:auto;min-width:170px}
</style>
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>Reports</h1>
    <div class="xsub">Choose a month. Each report opens on screen, and downloads as PDF or Excel.</div>
  </div>
</div>

<div class="xbar">
  <form method="GET" id="period"><input type="month" name="month" class="xin xmon" value="{{ $month }}" max="{{ $month }}"></form>
</div>

<div class="xrg">
  @foreach ($reports as $key => $label)
    <div class="xc xrc">
      <h3>{{ $label }}</h3>
      <div class="xrow">
        <a class="xb pri" href="{{ route('admin.reports.show', $key) }}" onclick="this.href='{{ route('admin.reports.show', $key) }}?month=' + document.querySelector('[name=month]').value">Open</a>
        @if ($mayExport)
          <a class="xb" href="{{ route('admin.reports.pdf', $key) }}" onclick="this.href='{{ route('admin.reports.pdf', $key) }}?month=' + document.querySelector('[name=month]').value">PDF</a>
          <a class="xb" href="{{ route('admin.reports.excel', $key) }}" onclick="this.href='{{ route('admin.reports.excel', $key) }}?month=' + document.querySelector('[name=month]').value">Excel</a>
        @endif
      </div>
    </div>
  @endforeach
  <div class="xc xrc"><h3>Completion certificate</h3><p>Open a completed request and choose "Completion certificate".</p></div>
</div>

<div class="xcap">Recent downloads</div>
<section class="xc xc-t">
  <table class="xtbl"><thead><tr><th>When</th><th>Who</th><th>Report</th></tr></thead><tbody>
  @forelse ($recent as $r)
    <tr><td>{{ $r->created_at->format('j M Y H:i') }}</td><td>{{ $r->actor_name }}</td><td>{{ ($r->new_values['report'] ?? '') . ' (' . ($r->new_values['format'] ?? '') . ')' }}</td></tr>
  @empty
    <tr><td colspan="3" class="xempty">Nothing downloaded yet.</td></tr>
  @endforelse
  </tbody></table>
</section>
@endsection
