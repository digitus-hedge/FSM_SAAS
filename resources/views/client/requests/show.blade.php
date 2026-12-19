@extends('layouts.client-portal', ['active' => 'requests'])
@section('title', $sr->sr_number)
@section('content')
@php
    $key   = $sr->clientStatusKey();
    $order = ['pending', 'approved', 'assigned', 'in_progress', 'completed'];
    $labels = ['pending' => 'Pending', 'approved' => 'Approved', 'assigned' => 'Assigned', 'in_progress' => 'In Progress', 'completed' => 'Completed'];
    // Quoted and the review steps sit between the listed ones: show them at the nearest earlier step
    $pos = ['quoted' => 0, 'pending_review' => 3, 'awaiting_invoice' => 3][$key] ?? array_search($key, $order);
    $photos = $sr->attachmentsRel()->where('kind', 'sr_attachment')->get();
@endphp
<a class="bk" href="{{ route('portal.requests.index') }}">@include('client._icon', ['n' => 'back', 's' => 15]){{ term_title('service_request') }}</a>
<div class="tb">
    <div><div class="cap">{{ $sr->sr_number }}</div><h1 style="margin-top:5px">{{ $sr->title }}</h1>
        <div class="rs"><span>{{ $sr->site?->name }}</span><span>{{ $sr->category?->name }}</span><span>Raised {{ $sr->created_at->format('j M Y') }}</span></div></div>
    <div class="acts">@include('client._status', ['key' => $key, 'label' => $sr->clientStatusLabel()])
        @if ($sr->status === 'completed' && \App\Models\Tenant::current()?->hasFeature('reports_full'))<a class="btn" href="{{ route('portal.requests.certificate', $sr) }}">@include('client._icon', ['n' => 'dl', 's' => 16])Completion certificate</a>@endif
        @if ($canEdit)<button type="button" class="btn dng" data-dialog="cancel-dlg">Cancel request</button>@endif</div>
</div>
<div class="grid g2b">
<div style="display:flex;flex-direction:column;gap:14px">
    <div class="card" style="padding:18px;display:flex;flex-direction:column;gap:13px"><h2>Details</h2>
        <div class="kv"><span>Description</span><div style="white-space:pre-wrap;line-height:1.5">{{ $sr->description }}</div>
            @if ($photos->isNotEmpty())<span>Your photos</span><div style="display:flex;gap:8px;flex-wrap:wrap">@foreach ($photos as $p)<a class="ph" style="width:56px;height:56px" href="{{ $p->url }}" target="_blank" rel="noopener"><img src="{{ $p->url }}" alt="Photo you sent"></a>@endforeach</div>@endif
            @if ($sr->service_mode === 'depot' && $sr->depot_stage)<span>Workshop</span><div>{{ \App\Services\Trades\Depot::LABELS[$sr->depot_stage] }}</div>@endif
        </div></div>
    @if ($checklistVersion)
    <div class="card" style="padding:18px"><h2 style="margin-bottom:8px">Checklist</h2><p>{{ $sr->checklist_result === 'ok' ? 'All good' : 'Issues found' }}</p>
        @include('admin.service-requests._checklist_answers', ['version' => $checklistVersion, 'answers' => (array) $sr->sr_checklist_payload, 'clientOnly' => true])</div>
    @endif
    @if (! empty($sharedNotes))
    <div class="card" style="padding:18px"><h2 style="margin-bottom:8px">Updates from {{ $companyName }}</h2>
        @foreach ($sharedNotes as $n)<div style="padding:9px 0;border-top:1px solid var(--ln)"><div class="sub" style="font-size:12px">{{ $n['author'] }} &middot; {{ $n['at'] }}</div><div style="margin-top:3px;white-space:pre-wrap">{{ $n['body'] }}</div></div>@endforeach</div>
    @endif
    @if ($canEdit)
    <form method="POST" action="{{ route('portal.requests.update', $sr) }}" class="card" style="padding:18px;display:flex;flex-direction:column;gap:12px" data-once>
        @csrf @method('PUT')<h2>Edit while Pending</h2>
        <textarea name="description" class="in" required minlength="3" maxlength="2000" aria-label="Description">{{ old('description', $sr->description) }}</textarea>
        @error('description')<div class="err">{{ $message }}</div>@enderror
        <button class="btn pri" style="align-self:flex-end" type="submit">Save changes</button>
    </form>
    @endif
</div>
<div class="card" style="padding:18px"><h2 style="margin-bottom:14px">Progress</h2>
    <div class="tl">
    @if ($key === 'cancelled')
        <div class="dn"><i></i><span><b>Pending</b><small>{{ $sr->created_at->format('j M Y') }}</small></span></div>
        <div class="cu"><i></i><span><b>Cancelled</b></span></div>
    @else
        @foreach ($order as $i => $s)
            <div class="{{ $i < $pos ? 'dn' : ($i === $pos ? ($s === 'completed' ? 'dn' : 'cu') : '') }}"><i></i><span><b>{{ $labels[$s] }}</b>@if ($i === 0)<small>{{ $sr->created_at->format('j M Y') }}</small>@endif @if ($s === 'assigned' && $i <= $pos && $sr->scheduled_eta_at)<small>{{ $sr->scheduled_eta_at->format('D j M, g:i A') }}</small>@endif</span></div>
        @endforeach
    @endif
    </div></div>
</div>
@if ($canEdit)
@push('dialogs')
<dialog id="cancel-dlg"><form method="POST" action="{{ route('portal.requests.cancel', $sr) }}" data-once>@csrf<h2>Cancel this {{ strtolower(term('service_request')) }}?</h2><p class="mu">{{ \App\Models\Tenant::current()->name }}'s operations team will be told. You can raise a new one any time.</p>
<div class="acts" style="justify-content:flex-end"><button type="button" class="btn" data-close>Keep it</button><button type="submit" class="btn dng">Cancel request</button></div></form></dialog>
@endpush
@endif
@endsection
