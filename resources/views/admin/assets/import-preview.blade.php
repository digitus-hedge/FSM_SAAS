@extends('layouts.admin')
@section('title', 'Import preview')

@section('content')
@include('layouts._page_ui')
@php $plural = $plural ?? 'Assets'; @endphp
<style>
  .xstats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:16px}
  .xstat{padding:14px 18px}
  .xstat .v{font:800 24px var(--font-display);color:var(--ink)}
  .xstat .l{font:500 12px var(--font-body);color:var(--muted);margin-top:2px}
  .xfa{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
  .xb:disabled{opacity:.5;cursor:not-allowed}
  .xtbl td{vertical-align:top}
  .msgs{color:var(--red);font-size:12px}.msgs.skip{color:var(--amber)}
  @media(max-width:700px){.xstats{grid-template-columns:repeat(2,1fr)}}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Import preview</h1>
    <div class="xsub">{{ $job->original_name }}</div>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.assets.import') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Import</span>
    </a>
  </div>
</div>

@if (session('error'))<div class="xnote t-cor">{{ session('error') }}</div>@endif

@if ($job->status === 'committed')
  <div class="xok">This import was committed on {{ $job->committed_at?->format('d M Y H:i') }}: {{ $job->valid_rows }} created, {{ $job->skipped_rows }} skipped, {{ $job->error_rows }} with errors.</div>
  <a class="xb" href="{{ route('admin.assets.index') }}">Back to {{ strtolower($plural) }}</a>
@elseif ($fileGone)
  <div class="xnote t-cor">The uploaded file is no longer available. Please upload it again.</div>
  <a class="xb pri" href="{{ route('admin.assets.import') }}">Upload again</a>
@else
  <div class="xstats">
    <div class="xc xstat"><div class="v">{{ $job->total_rows }}</div><div class="l">Rows in file</div></div>
    <div class="xc xstat"><div class="v" style="color:var(--green)">{{ $job->valid_rows }}</div><div class="l">Ready to create</div></div>
    <div class="xc xstat"><div class="v" style="color:var(--amber)">{{ $job->skipped_rows }}</div><div class="l">Skipped (already exist)</div></div>
    <div class="xc xstat"><div class="v" style="color:var(--red)">{{ $job->error_rows }}</div><div class="l">With errors</div></div>
  </div>

  <div class="xfa" style="margin:16px 0">
    <form method="POST" action="{{ route('admin.assets.import.commit', $job) }}" id="commitForm">
      @csrf
      <button class="xb pri" type="submit" id="commitBtn" @disabled($job->valid_rows < 1)>
        Create {{ $job->valid_rows }} valid {{ $job->valid_rows === 1 ? 'row' : 'rows' }}
      </button>
    </form>
    @if ($job->error_rows + $job->skipped_rows > 0)
      <a class="xb" href="{{ route('admin.assets.import.errors', $job) }}">Download issues CSV</a>
    @endif
    <a class="xb" href="{{ route('admin.assets.import') }}">Upload a different file</a>
  </div>
  @if ($job->error_rows > 0)
    <div class="xnote t-amb">Rows with errors will not be created. Fix them in your file and upload again, or create the valid rows now and import the rest later.</div>
  @endif

  <div class="xc xc-t">
    <table class="xtbl">
      <thead><tr><th>Row</th><th>Result</th><th>Code</th><th>Name</th><th>Client</th><th>Site</th><th>Category</th><th>Parent</th><th>Notes</th></tr></thead>
      <tbody>
      @foreach ($rows as $r)
        <tr>
          <td>{{ $r['n'] }}</td>
          <td>
            @if ($r['status'] === 'ok')<span class="xsd t-ok"><i></i>Ready</span>
            @elseif ($r['status'] === 'skip')<span class="xsd t-amb"><i></i>Skipped</span>
            @else<span class="xsd t-cor"><i></i>Error</span>@endif
          </td>
          <td>{{ $r['data']['code'] ?: 'auto' }}</td>
          <td>{{ $r['data']['name'] }}</td>
          <td>{{ $r['data']['client'] }}</td>
          <td>{{ $r['data']['site'] }}</td>
          <td>{{ $r['data']['category'] }}</td>
          <td>{{ $r['data']['parent'] }}</td>
          <td>@foreach ($r['messages'] as $m)<div class="msgs {{ $r['status'] === 'skip' ? 'skip' : '' }}">{{ $m }}</div>@endforeach</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  @if ($job->total_rows > $shown)
    <p class="xnoteg">Showing the first {{ $shown }} of {{ $job->total_rows }} rows. All rows are checked and created on commit; the issues CSV lists every problem.</p>
  @endif

  <script>
    document.getElementById('commitForm')?.addEventListener('submit', function () {
      const b = document.getElementById('commitBtn'); b.disabled = true; b.textContent = 'Creating…';
    });
  </script>
@endif
@endsection