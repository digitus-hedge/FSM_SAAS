<?php

namespace App\Services\Pdf;

use App\Models\Tenant;
use App\Services\Notifications\EmailContent;
use Dompdf\Canvas;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;

/**
 * The one PDF engine (docs/specs/Pdf-Templates.md PDT-01). Takes the array built by DocumentData and the company, returns PDF bytes.
 * Never reads Tenant::current(): the queue worker has none. The header after page one, the footer with "Page x of y" and the
 * watermark are drawn here on every page, not by each view. Font: DejaVu Sans (D2). English only (D1).
 */
class PdfRenderer
{
    public const TEMPLATES = ['classic', 'modern', 'minimal'];

    /** The invoice as PDF bytes. The company is the document's own, never the signed-in user's. */
    public function invoice(\App\Models\Invoice $invoice, bool $office = false): string
    {
        $invoice->loadMissing(['items.taxRate', 'serviceRequest.site', 'client']);
        $tenant = Tenant::findOrFail($invoice->tenant_id);

        return $this->document(DocumentData::invoice($invoice, $tenant, null, $office), $tenant);
    }

    public function quote(\App\Models\Quote $quote, bool $office = false): string
    {
        $quote->loadMissing(['items.taxRate', 'serviceRequest.site', 'client']);
        $tenant = Tenant::findOrFail($quote->tenant_id);

        return $this->document(DocumentData::quote($quote, $tenant, null, $office), $tenant);
    }

    /** @param array $data one array from DocumentData */
    public function document(array $data, Tenant $tenant, ?\App\Models\TenantSetting $setting = null): string
    {
        $setting ??= IssuerDetails::setting($tenant);
        $branded = $tenant->hasFeature('brand_pdf');
        $tpl     = $branded && in_array($setting->pdf_template, self::TEMPLATES, true) ? $setting->pdf_template : 'neutral';
        $accent  = $branded ? EmailContent::brand($tenant)['accent'] : '#555555';
        $ink     = $branded ? EmailContent::brand($tenant)['ink'] : '#FFFFFF';

        if (! $branded) {
            $data['issuer']['logo'] = null;   // D18: no logo or colour without the plan
        }

        $html = view('pdf.document', ['d' => $data, 'tpl' => $tpl, 'accent' => $accent, 'ink' => $ink])->render();

        return $this->output($html, [
            'company'   => $data['issuer']['name'],
            'title'     => $data['title'],
            'number'    => $data['number'],
            'footer'    => trim((string) $setting->pdf_footer_text),
            'generated' => $data['generated'],
            'mark'      => $this->watermark($data['watermark_status'] ?? null, $setting, $branded, $tenant),
        ]);
    }

    /**
     * One watermark for each page (D15): the status mark wins over the company's. PAID has a switch; DRAFT and VOID have none.
     * The company mark needs the plan key brand_pdf (D18).
     *
     * @return array{kind:string,text?:string,color:array,opacity:float,file?:string}|null
     */
    public function watermark(?string $status, $setting, bool $branded, Tenant $tenant): ?array
    {
        if ($status === 'PAID' && ! $setting->pdf_show_paid_watermark) {
            $status = null;
        }
        if ($status) {
            $color = ['DRAFT' => [0.45, 0.45, 0.45], 'VOID' => [0.76, 0.22, 0.11], 'PAID' => [0.0, 0.53, 0.44]][$status];

            return ['kind' => 'text', 'text' => $status, 'color' => $color, 'opacity' => $status === 'DRAFT' ? 0.14 : 0.16, 'size' => 110];
        }
        if (! $branded || $setting->pdf_watermark_mode === 'none') {
            return null;
        }
        $opacity = max(5, min(30, (int) $setting->pdf_watermark_opacity)) / 100;
        if ($setting->pdf_watermark_mode === 'text' && trim((string) $setting->pdf_watermark_text) !== '') {
            return ['kind' => 'text', 'text' => mb_substr(trim($setting->pdf_watermark_text), 0, 30), 'color' => [0.3, 0.3, 0.3], 'opacity' => $opacity, 'size' => 60];
        }
        if ($setting->pdf_watermark_mode === 'logo') {
            $logo = IssuerDetails::logoData($tenant->logo_path);   // the live logo; a snapshot only freezes the issuer block
            if ($logo) {
                return ['kind' => 'logo', 'data' => $logo, 'color' => [0, 0, 0], 'opacity' => $opacity];
            }
        }

        return null;
    }

    /** @param array{company:string,title:string,number:string,footer:string,generated:string,mark:?array} $page */
    public function output(string $html, array $page): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4');
        $pdf->render();

        $tmp = null;
        $mark = $page['mark'] ?? null;
        if ($mark && $mark['kind'] === 'logo') {
            $raw = base64_decode(substr($mark['data'], strpos($mark['data'], ',') + 1));
            $tmp = tempnam(sys_get_temp_dir(), 'wm');
            file_put_contents($tmp, $raw);
            [$iw, $ih] = @getimagesizefromstring($raw) ?: [1, 1];
            $mark['ratio'] = $ih > 0 ? $iw / $ih : 1;
        }

        $pdf->getCanvas()->page_script(function (int $n, int $count, Canvas $c, FontMetrics $fm) use ($page, $mark, $tmp) {
            $font = $fm->getFont('DejaVu Sans');
            $w = $c->get_width();
            $h = $c->get_height();
            $grey = [0.45, 0.45, 0.45];

            if ($n > 1) {   // the short header after the first page
                $c->text(40, 26, $page['company'], $font, 8.5, [0.15, 0.15, 0.15]);
                $right = trim($page['title'] . ' ' . $page['number']);
                $c->text($w - 40 - $fm->getTextWidth($right, $font, 8.5), 26, $right, $font, 8.5, $grey);
                $c->line(40, 34, $w - 40, 34, [0.82, 0.82, 0.82], 0.6);
            }

            // footer on every page
            $c->line(40, $h - 46, $w - 40, $h - 46, [0.82, 0.82, 0.82], 0.6);
            $y = $h - 36;
            $left = $page['footer'] !== '' ? mb_substr($page['footer'], 0, 300) : $page['company'];
            foreach (array_slice(explode("\n", wordwrap($left, 95, "\n", true)), 0, 3) as $ln) {
                $c->text(40, $y, $ln, $font, 7.5, $grey);
                $y += 9.5;
            }
            $right = 'Page ' . $n . ' of ' . $count;
            $c->text($w - 40 - $fm->getTextWidth($right, $font, 7.5), $h - 36, $right, $font, 7.5, $grey);
            $gen = ($page['number'] !== '' ? $page['number'] . ' · ' : '') . 'Generated ' . $page['generated'];
            $c->text($w - 40 - $fm->getTextWidth($gen, $font, 7), $h - 26.5, $gen, $font, 7, $grey);

            if ($mark) {
                $c->save();
                $c->set_opacity($mark['opacity']);
                if ($mark['kind'] === 'text') {
                    $size = $mark['size'];
                    $text = $mark['text'];
                    $tw   = $fm->getTextWidth($text, $font, $size);
                    while ($tw > $w * 0.78 && $size > 20) {
                        $size -= 4;
                        $tw = $fm->getTextWidth($text, $font, $size);
                    }
                    $a = deg2rad(45);   // text runs up and to the right; start so that its middle is the page's middle
                    $c->text($w / 2 - ($tw / 2) * cos($a) + ($size * 0.35) * sin($a), $h / 2 + ($tw / 2) * sin($a) + ($size * 0.35) * cos($a), $text, $font, $size, $mark['color'], 0, 0, -45);
                } elseif ($tmp) {
                    $iw = $w * 0.5;
                    $ih = $iw / max(0.1, $mark['ratio']);
                    if ($ih > $h * 0.5) {
                        $ih = $h * 0.5;
                        $iw = $ih * $mark['ratio'];
                    }
                    $c->image($tmp, ($w - $iw) / 2, ($h - $ih) / 2, $iw, $ih);
                }
                $c->restore();
            }
        });

        $bytes = $pdf->output();
        if ($tmp) {
            @unlink($tmp);
        }

        return $bytes;
    }
}
