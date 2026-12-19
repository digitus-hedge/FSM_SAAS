@extends('layouts.client-portal', ['active' => 'requests'])
@section('title', 'Raise a ' . strtolower(term('service_request')))
@section('content')
<a class="bk" href="{{ route('portal.requests.index') }}">@include('client._icon', ['n' => 'back', 's' => 15]){{ term_title('service_request') }}</a>
<div><div class="cap">{{ term_title('service_request') }}</div><h1 style="margin-top:5px">Raise a {{ strtolower(term('service_request')) }}</h1><div class="mu" style="margin-top:6px">{{ \App\Models\Tenant::current()->name }} will review it and confirm the time.</div></div>
<div class="grid g2b">
<form method="POST" action="{{ route('portal.requests.raise.store') }}" enctype="multipart/form-data" class="card" style="padding:22px;display:flex;flex-direction:column;gap:16px" data-once>
    @csrf
    <div class="grid g2c">
        <div><label for="site">{{ term_cap('site') }}</label>
            <select id="site" name="project_site_id" class="in" required><option value="">Select</option>
                @foreach ($sites as $site)<option value="{{ $site->id }}" @selected(old('project_site_id') == $site->id)>{{ $site->name }}</option>@endforeach</select>
            @error('project_site_id')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label for="cat">Category</label>
            <select id="cat" name="service_category_id" class="in" required><option value="">Select</option>
                @foreach ($categories as $cat)<option value="{{ $cat->id }}" @selected(old('service_category_id') == $cat->id)>{{ $cat->name }}</option>@endforeach</select>
            @error('service_category_id')<div class="err">{{ $message }}</div>@enderror</div>
    </div>
    <div><label for="desc">What is happening?</label>
        <textarea id="desc" name="description" class="in" required minlength="3" maxlength="2000" placeholder="Describe the problem, any fault codes, and when it started">{{ old('description') }}</textarea>
        @error('description')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label for="photos">Photos (optional, up to 10)</label>
        <input id="photos" type="file" name="photos[]" accept="image/*" multiple class="in" style="padding-top:9px">
        <div class="sub" style="font-size:11.5px;margin-top:6px">Images only, 10 MB each.</div>
        @error('photos')<div class="err">{{ $message }}</div>@enderror @error('photos.*')<div class="err">{{ $message }}</div>@enderror</div>
    <div class="acts" style="justify-content:flex-end"><a class="btn" href="{{ route('portal.requests.index') }}">Cancel</a><button class="btn pri" type="submit">Send request</button></div>
</form>
<div style="display:flex;flex-direction:column;gap:14px">
    <div class="card" style="padding:18px"><h2 style="margin-bottom:12px">What happens next</h2>
        <div class="tl"><div class="cu"><i></i><span><b>Pending</b><small>We receive your request</small></span></div><div><i></i><span><b>Approved</b><small>The visit is confirmed and planned</small></span></div><div><i></i><span><b>Assigned</b><small>Your engineer and time are shown</small></span></div><div><i></i><span><b>Completed</b><small>Certificate and feedback link</small></span></div></div></div>
    <div class="note">@include('client._icon', ['n' => 'info'])<span>{{ \App\Models\Tenant::current()->name }} sets the priority. For a safety emergency, call the number on your service contract.</span></div>
</div>
</div>
@endsection
