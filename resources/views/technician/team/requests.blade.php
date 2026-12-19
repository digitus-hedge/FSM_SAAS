@extends('layouts.admin')
@section('title', 'Requests')

@section('content')
@include('layouts._page_ui')
@include('dashboard._style')
<div class="xph">
  <div class="xph-t"><h1>Requests</h1><div class="xsub">Pending, quoted or approved jobs waiting on you.</div></div>
  <div class="xacts"><a href="{{ route('technician.team.desktop.requests.create') }}" class="xb pri">+ New {{ term('service_request') }}</a></div>
</div>

<div class="xc xc-t">
  @if ($needsAction->isEmpty())
    <div class="xempty">Nothing needs your approval right now.</div>
  @else
    <table class="xtbl tl-stack">
      <thead><tr><th>{{ term_cap('service_request') }}</th><th>{{ term_cap('client') }} · site</th><th>Status</th><th class="r">Actions</th></tr></thead>
      <tbody>
        @foreach ($needsAction as $job)
          @php $isPending = in_array($job->status, ['pending', 'quoted']); @endphp
          <tr>
            <td data-l="{{ term_cap('service_request') }}"><b>{{ $job->sr_number }}</b><br><span style="color:var(--muted);font-size:12px">{{ $job->title }}</span></td>
            <td data-l="{{ term_cap('client') }}" style="color:var(--muted)">{{ $job->client?->name }}@if ($job->site?->name), {{ $job->site->name }}@endif</td>
            <td data-l="Status">
              @if ($job->status === 'quoted')
                <span class="xsd t-amb"><i></i>Waiting for quote</span>
              @else
                <span class="xsd t-{{ $isPending ? 'amb' : 'ok' }}"><i></i>{{ $isPending ? ucfirst($job->status) : 'Needs assigning' }}</span>
              @endif
            </td>
            <td class="r">
              @if ($job->status === 'pending')
                <div class="tl-f">
                  <form method="POST" action="{{ route('technician.team.reject', $job) }}" class="reason-reject-form tl-f">
                    @csrf
                    <input type="hidden" name="reason" class="reason-field">
                    <button type="submit" class="xb">Decline</button>
                  </form>
                  <form method="POST" action="{{ route('technician.team.approve', $job) }}" class="tl-f">
                    @csrf
                    <select name="coverage_type" class="xin" required>
                      <option value="">Coverage…</option>
                      <option value="in_warranty">In warranty</option>
                      <option value="out_of_coverage">Out of coverage</option>
                    </select>
                    <button type="submit" class="xb pri">Approve</button>
                  </form>
                </div>
              @elseif ($job->status === 'quoted')
                <span style="color:var(--muted);font-size:12px">Sent to the office — the client needs to accept the quote before this can be assigned.</span>
              @else
                <form method="POST" action="{{ route('technician.team.assign', $job) }}" class="tl-f">
                  @csrf
                  <select name="assigned_tech_user_id" class="xin" required>
                    <option value="">Assign to…</option>
                    @foreach ($teamMembers as $tm)<option value="{{ $tm->id }}">{{ $tm->name }}</option>@endforeach
                  </select>
                  <input type="datetime-local" name="scheduled_eta_at" class="xin" required min="{{ now()->format('Y-m-d\TH:i') }}">
                  <button type="submit" class="xb pri">Assign</button>
                </form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>

<script>
document.querySelectorAll('.reason-reject-form').forEach(form => {
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const reason = prompt('Reason for declining this?', '');
        if (reason === null) return;
        if (! reason.trim()) { alert('Please give a reason.'); return; }
        form.querySelector('.reason-field').value = reason.trim();
        form.submit();
    });
});
</script>
@include('technician.team._tl-style')
@endsection
