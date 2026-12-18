@extends('layouts.admin')
@section('title', $code . ' rates')

@section('content')
@include('layouts._page_ui')
@php $base = strtoupper($tenant->base_currency); @endphp
<style>
  .cr-form{display:flex;gap:12px;align-items:flex-start;flex-wrap:wrap;padding:16px 18px;margin-bottom:14px}
  .cr-form .xin{min-width:200px}
  .cr-err{color:var(--red);font:600 12px var(--font-body);margin-top:6px}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>{{ $code }} rates</h1>
  </div>
  <div class="xacts">
    <a href="{{ route('admin.currencies.index') }}" class="xb">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
      <span>Currencies and rates</span>
    </a>
  </div>
</div>

<form method="POST" action="{{ route('admin.currencies.rates.store', $code) }}" class="xc cr-form">
  @csrf
  <div class="xf">
    <label for="rate_date">Date</label>
    <input type="date" id="rate_date" name="rate_date" class="xin" max="{{ $today }}" value="{{ old('rate_date', $today) }}" required>
    @error('rate_date') <div class="cr-err">{{ $message }}</div> @enderror
  </div>
  <div class="xf">
    <label for="rate">1 {{ $code }} = ? {{ $base }}</label>
    <input type="text" id="rate" name="rate" inputmode="decimal" class="xin" value="{{ old('rate') }}" placeholder="e.g. 3.6725" required>
    @error('rate') <div class="cr-err">{{ $message }}</div> @enderror
  </div>
  <div style="align-self:flex-end"><button type="submit" class="xb pri">Add a rate for a date</button></div>
</form>

<section class="xc xc-t">
  @if ($history->isEmpty())
    <div class="xempty">No rates stored for {{ $code }} yet.</div>
  @else
    <table class="xtbl">
      <thead><tr><th>Date</th><th>Rate (1 {{ $code }} in {{ $base }})</th><th>Source</th></tr></thead>
      <tbody>
        @foreach ($history as $h)
          <tr>
            <td>{{ $h->rate_date->format('d M Y') }}</td>
            <td>{{ rtrim(rtrim(number_format((float) $h->rate, 8, '.', ''), '0'), '.') }}</td>
            <td>{{ $h->source === 'manual' ? 'Entered by hand' : 'Provider' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</section>
@endsection
