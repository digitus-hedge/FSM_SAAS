@extends('layouts.admin')
@section('title', 'Custom role')
@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:560px}
  .xform .xf{margin-bottom:16px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:6px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Custom role</h1>
    <div class="xsub">Based on one standard role. You can edit its permissions after creating.</div>
  </div>
  <div class="xacts">
    <a href="{{ route('tenant.roles.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Back</span>
    </a>
  </div>
</div>

<form method="POST" action="{{ route('tenant.roles.store') }}" class="xc xform">
    @csrf

    <div class="xf">
        <label for="role-name">Name</label>
        <input type="text" id="role-name" name="name" value="{{ old('name') }}" required class="xin {{ $errors->has('name') ? 'bad' : '' }}">
        @error('name') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xf">
        <label for="role-based-on">Based on</label>
        <select id="role-based-on" name="based_on" required class="xin {{ $errors->has('based_on') ? 'bad' : '' }}">
            <option value="">— choose a standard role —</option>
            @foreach ($standardRoles as $r)
                <option value="{{ $r->code }}" @selected(old('based_on') === $r->code)>{{ $r->name }}</option>
            @endforeach
        </select>
        @error('based_on') <small class="er">{{ $message }}</small> @enderror
    </div>

    <div class="xfa">
        <a href="{{ route('tenant.roles.index') }}" class="xb">Cancel</a>
        <button type="submit" class="xb pri">Create role</button>
    </div>
</form>
@endsection
