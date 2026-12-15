@php
  $i = $d['issuer'];
  $c = $d['customer'];
  $cur = $d['currency'];
  $isQuote = $d['type'] === 'quote';
  $band = $tpl === 'classic';
  $modern = $tpl === 'modern';
  $heading = in_array($tpl, ['classic', 'modern'], true) ? $accent : '#222222';
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $d['number'] }}</title>
<style>
  @include('pdf._style')
  .to { margin: 4pt 0 5pt 0; padding: 3pt 8pt; border: 0.8pt solid #dcdae6; {{ $tpl === 'minimal' || $tpl === 'neutral' ? '' : 'background:#faf9fd;' }} }
  .to .lbl { font-size: 7.2pt; text-transform: uppercase; letter-spacing: 1pt; color: #6a687a; margin-bottom: 2pt; }
  .to .nm { font-size: 10.5pt; font-weight: bold; }

  /* lines */
  table.ln { width: 100%; margin-top: 4pt; }
  table.ln th { text-align: left; font-size: 7.8pt; padding: 4pt 4pt; border-bottom: 1.2pt solid {{ $heading }}; {{ $band ? 'background:' . $accent . ';color:' . $ink . ';border-bottom:0;' : '' }} }
  table.ln td { padding: 0.8pt 4pt; border-bottom: 0.6pt solid #e6e4ee; vertical-align: top; }
  table.ln tr { page-break-inside: avoid; }
  table.ln th.r, table.ln td.r { text-align: right; }
  table.ln td.n { color: #6a687a; width: 18pt; }

  /* totals */
  table.tot { width: 52%; margin-left: 48%; margin-top: 6pt; page-break-inside: avoid; }
  table.tot td { padding: 0.7pt 0; color: #6a687a; }
  table.tot td.v { text-align: right; color: #1b1a24; font-weight: bold; }
  table.tot tr.big td { border-top: 1.4pt solid #1b1a24; padding-top: 3pt; font-size: 11pt; color: #1b1a24; font-weight: bold; }
  table.tot tr.base td { font-size: 8pt; }
  table.tot tr.bal td { border-top: 0.6pt dashed #aaa; padding-top: 5pt; font-weight: bold; color: #8a5a00; }
  table.tot tr.bal.paid td { color: #00866f; }

  .box { margin-top: 5pt; padding: 4pt 9pt; border: 0.8pt solid #dcdae6; page-break-inside: avoid; }
  .box .t { font-weight: bold; margin-bottom: 0; color: {{ $heading }}; }
  .copy { margin-top: 5pt; text-align: center; font-size: 7.5pt; color: #8b89a0; }
</style>
</head>
<body>

@include('pdf._header')

<table style="width:100%"><tr>
  <td style="vertical-align:top; width:56%">
    <div class="title">{{ $d['title'] }} <small>{{ $d['number'] }}</small></div>
    <div class="to">
      <div class="lbl">{{ $isQuote ? 'Prepared for' : 'Bill to' }}</div>
      <div class="nm">{{ $c['name'] }}</div>
      @if ($c['address'])<div>{{ implode(', ', $c['address']) }}</div>@endif
      @if ($c['tax'])<div>{{ $c['tax'] }}</div>@endif
      @if ($c['site'])<div class="muted">{{ $c['site'] }}</div>@endif
    </div>
  </td>
  <td style="vertical-align:top">
    <table class="meta" style="margin-left:auto">
      @foreach ($d['meta'] as [$l, $v])
        <tr><td class="l">{{ $l }}</td><td class="v">{{ $v }}</td></tr>
      @endforeach
    </table>
  </td>
</tr></table>

<table class="ln">
  <thead>
    <tr>
      <th style="width:18pt">#</th>
      <th>Description</th>
      <th class="r">Qty</th>
      @if ($d['show_unit'])<th>Unit</th>@endif
      <th class="r">Rate</th>
      <th class="r">Tax</th>
      @if ($d['show_vat'])<th class="r">VAT</th>@endif
      <th class="r">Line total</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($d['lines'] as $ln)
      <tr>
        <td class="n">{{ $ln['no'] }}</td>
        <td>{{ $ln['desc'] }}</td>
        <td class="r">{{ $ln['qty'] }}</td>
        @if ($d['show_unit'])<td>{{ $ln['unit'] }}</td>@endif
        <td class="r">{{ $ln['rate'] }}</td>
        <td class="r">{{ $ln['tax'] }}</td>
        @if ($d['show_vat'])<td class="r">{{ $ln['vat'] }}</td>@endif
        <td class="r">{{ $ln['total'] }}</td>
      </tr>
    @endforeach
  </tbody>
</table>

<table class="tot">
  <tr><td>Subtotal</td><td class="v">{{ $cur }} {{ $d['totals']['subtotal'] }}</td></tr>
  @if ($d['totals']['discount'])<tr><td>Discount</td><td class="v">-{{ $cur }} {{ $d['totals']['discount'] }}</td></tr>@endif
  <tr><td>Tax</td><td class="v">{{ $cur }} {{ $d['totals']['tax'] }}</td></tr>
  <tr class="big"><td>Total</td><td class="v">{{ $cur }} {{ $d['totals']['total'] }}</td></tr>
  @if ($d['base_lines'])
    <tr class="base"><td>Tax in {{ $d['base_lines']['base'] }}</td><td class="v">{{ $d['base_lines']['base'] }} {{ $d['base_lines']['tax'] }}</td></tr>
    <tr class="base"><td>Total in {{ $d['base_lines']['base'] }}</td><td class="v">{{ $d['base_lines']['base'] }} {{ $d['base_lines']['total'] }}</td></tr>
    <tr class="base"><td colspan="2" class="muted">{{ $d['base_lines']['rate'] }}</td></tr>
  @endif
  @if ($d['paid'])<tr><td>Paid</td><td class="v">{{ $cur }} {{ $d['paid'] }}</td></tr>@endif
  @if ($d['balance'] !== null)<tr class="bal {{ $d['balance_paid'] ? 'paid' : '' }}"><td>Balance due</td><td class="v">{{ $cur }} {{ $d['balance'] }}</td></tr>@endif
</table>

@if ($d['payment'])
  <div class="box">
    <div class="t">Payment information</div>
    @if ($d['payment']['details'])
      @foreach ($d['payment']['details'] as $ln)<div>{{ $ln }}</div>@endforeach
      <div><b>Reference:</b> {{ $d['payment']['reference'] }}</div>
    @else
      <div>{{ $d['payment']['fallback'] }}</div>
    @endif
  </div>
@endif

@if ($d['notes'])
  <div class="box" style="background:#faf9fd">
    <div class="t">{{ $d['notes_label'] }}</div>
    @foreach ($d['notes'] as $ln)<div>{{ $ln }}</div>@endforeach
  </div>
@endif

@if ($d['copy_line'])<div class="copy">{{ $d['copy_line'] }}</div>@endif
</body>
</html>
