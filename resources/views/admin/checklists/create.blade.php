@extends('layouts.admin')
@section('title', 'New checklist')

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:560px}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:22px;border-top:1px solid var(--ln)}
  .xarea{width:100%;min-height:80px;border:1px solid var(--ln);border-radius:10px;background:var(--surface);padding:10px 12px;font:500 13px var(--font-body);color:var(--ink);outline:0;box-sizing:border-box;resize:vertical}
  .xarea:focus{border-color:var(--acc);box-shadow:0 0 0 3px color-mix(in srgb,var(--acc) 16%,transparent)}
</style>
@if (session('error'))<div class="xnote t-cor"><span>{{ session('error') }}</span></div>@endif

<div class="xph">
  <div class="xph-t">
    <h1>New checklist</h1>
    <div class="xsub">You add the fields on the next page.</div>
  </div>
  <div class="xacts"><a href="{{ route('admin.checklists.index') }}" class="xb">Back</a></div>
</div>

<form method="POST" action="{{ route('admin.checklists.store') }}" class="xc xform">
  @csrf
  <div class="xf" style="margin-bottom:14px">
    <label for="name">Name</label>
    <input id="name" name="name" class="xin" maxlength="180" required value="{{ old('name') }}">
    @error('name')<small class="er">{{ $message }}</small>@enderror
  </div>
  <div class="xf">
    <label for="description">Description</label>
    <textarea id="description" name="description" class="xarea" maxlength="500">{{ old('description') }}</textarea>
  </div>
  <div class="xfa">
    <a href="{{ route('admin.checklists.index') }}" class="xb">Cancel</a>
    <button class="xb pri">Create</button>
  </div>
</form>
@endsection
