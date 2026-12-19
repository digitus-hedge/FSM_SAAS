@extends('layouts.client-portal', ['active' => 'requests', 'hideErrorSummary' => true])
@section('title', 'Report a problem')
@section('content')
<a class="bk" href="{{ route('portal.dashboard') }}">@include('client._icon', ['n' => 'back', 's' => 15])Your portal</a>
<div><div class="cap">Scanned from an asset label</div><h1 style="margin-top:5px">Report a problem</h1></div>
<div style="max-width:560px;display:flex;flex-direction:column;gap:14px">
    <div class="card" style="padding:14px;display:flex;gap:12px;align-items:center"><div class="sk s">@include('client._icon', ['n' => 'wrench', 's' => 16])</div>
        <div><b>{{ $asset->asset_code }} &middot; {{ $asset->name }}</b><div class="mu" style="font-size:12px">{{ $asset->client?->name }} &middot; {{ $asset->site?->name }}@if ($asset->location_within_site) &middot; {{ $asset->location_within_site }}@endif</div></div></div>
    <form method="POST" action="{{ route('portal.qr.report.store', $asset->qr_hash) }}" enctype="multipart/form-data" id="qr-report-form" class="card" style="padding:20px;display:flex;flex-direction:column;gap:16px" data-once>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if ($open->isNotEmpty())
            <div class="note" style="flex-direction:column">
                @foreach ($open as $o)<div>A problem was already reported for this asset and is still open: <a href="{{ route('portal.requests.show', $o) }}" style="text-decoration:underline">{{ $o->sr_number }}</a>, {{ ucfirst(str_replace('_', ' ', $o->status)) }}.</div>@endforeach
                <label class="chk"><input type="checkbox" name="confirm_different" value="1" @checked(old('confirm_different'))> Yes, this is a different problem.</label>
                @error('confirm_different')<div class="err">{{ $message }}</div>@enderror
            </div>
        @endif
        <div><label for="d">What's the problem?</label><textarea id="d" name="description" class="in" required minlength="3">{{ old('description') }}</textarea>@error('description')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label for="p">Photos (optional, up to 10)</label><input id="p" type="file" name="photos[]" accept="image/*" multiple class="in" style="padding-top:9px">@error('photos')<div class="err">{{ $message }}</div>@enderror @error('photos.*')<div class="err">{{ $message }}</div>@enderror</div>
        <button type="submit" class="btn pri lg">Send report</button>
    </form>
</div>
@endsection
