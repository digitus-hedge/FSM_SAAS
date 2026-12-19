@extends('layouts.admin')
@section('title', 'Overrides')

@section('content')
@include('layouts._page_ui')
@include('dashboard._style')
<div class="xph">
  <div class="xph-t"><h1>Overrides</h1><div class="xsub">Geofence override requests from your crew.</div></div>
</div>

<div class="xc xc-t">
  @if ($overrides->isEmpty())
    <div class="xempty">No pending override requests.</div>
  @else
    <table class="xtbl tl-stack">
      <thead><tr><th>{{ term_cap('service_request') }}</th><th>Technician</th><th>Reason</th><th>Distance from site</th><th class="r">Actions</th></tr></thead>
      <tbody>
        @foreach ($overrides as $o)
          <tr>
            <td data-l="{{ term_cap('service_request') }}"><b>{{ $o->serviceRequest?->sr_number }}</b><br><span style="color:var(--muted);font-size:12px">{{ $o->serviceRequest?->title }}</span></td>
            <td data-l="Technician">{{ $o->technician?->name }}</td>
            <td data-l="Reason" style="color:var(--muted)">{{ $o->reason ?: '—' }}</td>
            <td data-l="Distance" style="color:var(--muted)">{{ $o->site_distance_meters ? $o->site_distance_meters . 'm' : '—' }}</td>
            <td class="r">
              <div class="tl-f">
                <form method="POST" action="{{ route('technician.team.overrides.reject', $o) }}" class="note-reject-form">
                  @csrf
                  <input type="hidden" name="decision_note" class="note-field">
                  <button type="submit" class="xb">Decline</button>
                </form>
                <form method="POST" action="{{ route('technician.team.overrides.approve', $o) }}">
                  @csrf
                  <button type="submit" class="xb pri">Approve</button>
                </form>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>

<script>
document.querySelectorAll('.note-reject-form').forEach(form => {
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const note = prompt('Note for this decline (optional):', '');
        if (note === null) return;
        form.querySelector('.note-field').value = note.trim();
        form.submit();
    });
});
</script>
@include('technician.team._tl-style')
@endsection
