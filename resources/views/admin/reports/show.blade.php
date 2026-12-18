@extends('layouts.admin')
@section('title', $title)

@section('content')
@include('layouts._page_ui')
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>{{ $title }}</h1>
    <div class="xsub">{{ $month }}@if ($monthToDate) · Month to date, {{ now()->format('j M Y') }}.@endif</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.reports.index') }}" class="xb">Back</a>
    @if ($mayExport)
      <a href="{{ route('admin.reports.pdf', [$report, 'month' => $month]) }}" class="xb">PDF</a>
      <a href="{{ route('admin.reports.excel', [$report, 'month' => $month]) }}" class="xb">Excel</a>
    @endif
  </div>
</div>

<section class="xc xc-t">
  <table class="xtbl">
    <thead><tr>@foreach ($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($rows as $row)
      <tr>@foreach ($row as $cell)<td>{{ is_float($cell) ? number_format($cell, 2) : $cell }}</td>@endforeach</tr>
    @empty
      <tr><td colspan="{{ count($headings) }}" class="xempty">No data yet.</td></tr>
    @endforelse
    </tbody>
  </table>
</section>
@endsection
