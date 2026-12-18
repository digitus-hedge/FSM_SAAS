@extends('layouts.admin')
@section('title', ucfirst($slot) . ' checklist')

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:720px}
  .sec{font-weight:700;margin:14px 0 6px}
  .chk-field{border:1px solid var(--ln);border-radius:10px;padding:12px;margin-bottom:10px;background:var(--surface)}
  .txt{width:100%;padding:8px;border:1px solid var(--ln);border-radius:8px}
  .inp,.sel{padding:8px;border:1px solid var(--ln);border-radius:8px}
  .sub,.muted{color:var(--muted);font-size:12px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:18px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ ucfirst($slot) }} checklist</h1>
    <div class="xsub">{{ $sr->sr_number }} · {{ $sr->site?->name }}</div>
  </div>
  <div class="xacts">
    <a href="{{ route('service-requests.show', $sr) }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST" action="{{ route('service-requests.depot.checklist.save', [$sr, $slot]) }}" enctype="multipart/form-data" class="xc xform">
  @csrf
  @if ($result)
    <div class="xsd {{ $result === 'ok' ? 't-ok' : 't-amb' }}" style="margin-bottom:10px"><i></i>{{ $result === 'ok' ? 'All good' : 'Issues found' }}</div>
  @endif
  @include('technician.jobs._checklist_form', ['editable' => true, 'draftKey' => 'depot-' . $slot . '-' . $sr->id, 'eventUuid' => (string) \Illuminate\Support\Str::uuid()])
  <div class="xfa">
    <button class="xb pri">Save checklist</button>
  </div>
</form>
@endsection
