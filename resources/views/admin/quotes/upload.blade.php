@extends('layouts.admin')
@section('title','Upload a quote')

@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:560px}
  .xform .xf{margin-bottom:16px}
  .xform .req{color:var(--red)}
  .xform input[type=file].xin{padding:8px 12px;height:auto}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:8px;border-top:1px solid var(--ln)}
</style>

@php
  $currencyCode = auth()->user()->tenant?->currency_code ?? 'AED';
@endphp

<div class="xph">
  <div class="xph-t">
    <div class="xcap"><a href="{{ route('admin.requests-review.index') }}" style="color:inherit;text-decoration:none">Quotes</a></div>
    <h1>Upload a quote</h1>
    <div class="xsub">{{ $sr->sr_number }} {{ $sr->title }}, {{ $sr->client?->name }}</div>
  </div>
</div>

<form method="POST" action="{{ route('admin.quotes.store-upload', $sr) }}" enctype="multipart/form-data" class="xc xform">
  @csrf
  <div class="xf">
    <label>Quote PDF <span class="req">*</span></label>
    <input type="file" name="pdf" accept="application/pdf" required class="xin">
    <small>PDF, up to 10 MB</small>
    @error('pdf')<small class="er">{{ $message }}</small>@enderror
  </div>

  <div class="xf">
    <label>Total <span class="req">*</span></label>
    <input type="number" step="0.01" min="0.01" name="total" value="{{ old('total') }}" required class="xin">
    <small>Above 0, in {{ $currencyCode }}</small>
    @error('total')<small class="er">{{ $message }}</small>@enderror
  </div>

  <div class="xf">
    <label>Tax included in the total</label>
    <input type="number" step="0.01" min="0" name="tax_included" value="{{ old('tax_included') }}" class="xin">
    <small>Optional</small>
  </div>

  <div class="xf">
    <label>Valid until <span class="req">*</span></label>
    <input type="date" name="valid_until" value="{{ old('valid_until', now()->addDays(10)->format('Y-m-d')) }}" required class="xin">
  </div>

  <div class="xfa">
    <button type="submit" class="xb">Save</button>
    <button type="submit" name="and_send" value="1" class="xb pri">Save and send</button>
  </div>
</form>
@endsection
