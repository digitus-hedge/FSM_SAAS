{{-- Shared by the invoice, the quote, the certificate and the reports: page, body, header and title styles per template. Needs $tpl, $accent, $ink. --}}
@php
  $band = $tpl === 'classic';
  $modern = $tpl === 'modern';
  $heading = in_array($tpl, ['classic', 'modern'], true) ? $accent : '#222222';
@endphp
@page { margin: 40pt 40pt 50pt 40pt; }
  body { margin: 0; padding: 0; }
  body { font-family: 'DejaVu Sans', sans-serif; font-size: 8.5pt; color: #1b1a24; line-height: 1.25; }
  table { border-collapse: collapse; }
  .muted { color: #6a687a; }
  .r { text-align: right; }

  /* header */
  .hdr { width: 100%; }
  .hdr td { vertical-align: top; }
  .logo img { max-height: 38pt; max-width: 150pt; }
  .co { font-size: 13pt; font-weight: bold; }
  .co-legal { font-size: 9pt; margin-top: 1pt; }
  .co-line { font-size: 8pt; margin-top: 0; }

  @if ($band)
    .hdr-band { background: {{ $accent }}; color: {{ $ink }}; padding: 5pt 12pt; margin-bottom: 4pt; }
    .hdr-band .co, .hdr-band .co-legal, .hdr-band .co-line { color: {{ $ink }}; }
    .hdr-band .logo-cell { text-align: right; }
    .hdr-band .logo-cell img { background: #ffffff; padding: 4pt; }
  @elseif ($modern)
    .hdr-bar { border-left: 6pt solid {{ $accent }}; padding: 0 0 0 10pt; margin-bottom: 4pt; }
    .hdr-bar .co { color: {{ $accent }}; font-size: 14pt; }
  @else
    .hdr-rule { border-bottom: 1.2pt solid #222222; padding-bottom: 6pt; margin-bottom: 8pt; }
    .hdr-rule .co { color: #222222; }
  @endif

  .title { font-size: {{ $modern ? '19pt' : '16pt' }}; font-weight: bold; color: {{ $heading }}; }
  .title small { font-size: 10pt; font-weight: normal; color: #6a687a; }
  .meta td { padding: 0.5pt 0; font-size: 8.5pt; }
  .meta .l { color: #6a687a; padding-right: 10pt; }
  .meta .v { font-weight: bold; text-align: right; }

