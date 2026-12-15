@php
  // The report and the certificate use the same header and look as the invoice (docs/specs/Pdf-Templates.md PDT-01).
  // Variables from ReportPdf; a view that is rendered on its own (the older tests) gets the older ones: company, branded, logo, accent.
  $i      = $i ?? ['name' => $company ?? '', 'legal_name' => null, 'address' => [], 'tax' => null, 'email' => null, 'phone' => null, 'logo' => ! empty($branded) ? ($logo ?? null) : null];
  $tpl    = $tpl ?? (! empty($branded) ? 'classic' : 'neutral');
  $ink    = $ink ?? '#FFFFFF';
  $heading = in_array($tpl, ['classic', 'modern'], true) ? $accent : '#222222';
  $band   = $tpl === 'classic';
  $modern = $tpl === 'modern';
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
  @include('pdf._style')
  .sub { color: #6a687a; font-size: 8.5pt; }
  table.rp { width: 100%; margin-top: 6pt; }
  table.rp th { background: #f3f3f3; text-align: left; padding: 4pt; border: 0.6pt solid #ddd; font-size: 8pt; }
  table.rp td { padding: 4pt; border: 0.6pt solid #ddd; vertical-align: top; }
  table.rp tr { page-break-inside: avoid; }
</style>
</head>
<body>
@include('pdf._header')
<div class="title" style="margin-bottom:4pt">{{ $title }}</div>
@yield('body')
</body>
</html>
