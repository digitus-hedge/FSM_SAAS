@extends('layouts.admin')
@section('title', 'Upload invoice PDF')
@section('content')
@include('layouts._page_ui')
<style>
  .xform{padding:22px;max-width:640px}
  .xrow2{display:grid;grid-template-columns:1fr 1fr;gap:14px}
  .xform .xf{margin-bottom:14px}
  .xform textarea.xin{height:auto;min-height:80px;padding:12px;resize:vertical}
  .xform input[type=file].xin{padding:8px 12px;height:auto}
  .xfa{display:flex;gap:8px;align-items:center;justify-content:flex-end;padding-top:18px;margin-top:8px;border-top:1px solid var(--ln)}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Upload invoice PDF</h1>
    <div class="xsub">{{ $sr->sr_number }} · {{ $sr->title ?? '' }} · {{ $sr->client?->name }}</div>
  </div>
</div>

<form method="POST" action="{{ route('admin.invoices.store-upload', $sr) }}" enctype="multipart/form-data" class="xc xform">
  @csrf
  <div class="xf"><label>Invoice PDF *</label><input type="file" name="pdf" accept="application/pdf" required class="xin"></div>
  <div class="xrow2">
    <div class="xf"><label>Total *</label><input type="number" step="0.01" min="0.01" name="total" value="0.00" required style="text-align:right" class="xin"></div>
    <div class="xf"><label>Tax included</label><input type="number" step="0.01" min="0" name="tax_included" value="0.00" style="text-align:right" class="xin"></div>
  </div>
  <div class="xf"><label>Due date *</label><input type="date" name="due_date" value="{{ now()->addDays(20)->format('Y-m-d') }}" required class="xin"></div>
  <div class="xf"><label>Notes</label><textarea name="notes" maxlength="500" class="xin"></textarea></div>
  <div class="xfa">
    <a href="{{ route('admin.invoices.index') }}" class="xb">Cancel</a>
    <button type="submit" class="xb pri">Save invoice</button>
  </div>
</form>
@endsection
