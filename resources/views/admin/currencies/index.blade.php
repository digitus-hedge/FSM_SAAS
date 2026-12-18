@extends('layouts.admin')
@section('title', 'Currencies and rates')

@section('content')
@include('layouts._page_ui')
@php
  $base  = strtoupper($tenant->base_currency);
  $today = now($tenant->timezone ?: config('app.timezone'))->toDateString();
@endphp
<style>
  .cr-base{padding:14px 18px;display:flex;align-items:center;gap:12px;margin-bottom:12px}
  .cr-base strong{font:800 18px var(--font-display);color:var(--ink)}
  .cr-muted{color:var(--muted);font:500 12px var(--font-body)}
  .cr-add{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:14px}
  .cr-add select.xin{width:auto;min-width:200px}
  .cr-err{color:var(--red);font:600 12px var(--font-body);margin-top:6px}
  .xb:disabled{opacity:.45;cursor:not-allowed}
</style>

<div class="xph">
  <div class="xph-t">
    <h1>Currencies and rates</h1>
    <div class="xsub">Turn on the currencies you quote and invoice in. Rates are read once a day, and Finance can enter a rate for any date.</div>
  </div>
</div>

<section class="xc cr-base">
  <strong>{{ $base }}</strong>
  <span class="cr-muted">Base currency, locked</span>
</section>

<section class="xc xc-t">
  @if ($active->isEmpty())
    <div class="xempty">Only {{ $base }} is turned on. Add a currency to quote and invoice in it.</div>
  @else
    <table class="xtbl">
      <thead><tr><th>Currency</th><th>Rate</th><th>Date</th><th>Source</th><th class="r">Actions</th></tr></thead>
      <tbody>
      @foreach ($active as $c)
        <tr>
          <td class="b">{{ $c->currency_code }}</td>
          <td>
            @if ($c->latest)
              1 {{ $c->currency_code }} = {{ rtrim(rtrim(number_format((float) $c->latest->rate, 8, '.', ''), '0'), '.') }} {{ $base }}
            @else
              <span class="cr-muted">No rate yet</span>
            @endif
          </td>
          <td>
            @if ($c->latest)
              @if ($c->latest->rate_date->toDateString() === $today)
                {{ $c->latest->rate_date->format('d M Y') }}
              @else
                Rate from {{ $c->latest->rate_date->format('d M Y') }}
              @endif
            @endif
          </td>
          <td>{{ $c->latest ? ($c->latest->source === 'manual' ? 'Entered by hand' : 'Provider') : '' }}</td>
          <td class="r" style="white-space:nowrap">
            <a class="xb" href="{{ route('admin.currencies.history', $c->currency_code) }}">Rates</a>
            <form method="POST" action="{{ route('admin.currencies.destroy', $c->currency_code) }}" style="display:inline"
                  onsubmit="return confirm('Turn off {{ $c->currency_code }}? Its rate history is kept.')">
              @csrf @method('DELETE')
              <button class="xb" type="submit" @disabled($c->in_use)
                      title="{{ $c->in_use ? $c->currency_code . ' is used on open documents and cannot be turned off.' : '' }}">Turn off</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  @endif
</section>

<form method="POST" action="{{ route('admin.currencies.store') }}" class="cr-add">
  @csrf
  <select name="currency_code" class="xin" required>
    <option value="">Add currency…</option>
    @foreach ($addable as $code)
      <option value="{{ $code }}" @selected(old('currency_code') === $code)>{{ $code }}</option>
    @endforeach
  </select>
  <button type="submit" class="xb pri">Add currency</button>
</form>
@error('currency_code') <div class="cr-err">{{ $message }}</div> @enderror

@if ($showAttribution)
  <p class="cr-muted" style="margin-top:28px"><a href="{{ $attribution['url'] }}" target="_blank" rel="noopener" style="color:inherit">{{ $attribution['text'] }}</a></p>
@endif
@endsection
