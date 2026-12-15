<?php

namespace App\Services\Pdf;

use Illuminate\Http\Response;

/** One way to send a PDF out: inline, named {number}.pdf, never cached (spec 6.7, D21). */
class PdfResponse
{
    public static function fileName(string $number): string
    {
        return preg_replace('/[^A-Za-z0-9._-]/', '-', $number) . '.pdf';
    }

    public static function inline(string $bytes, string $number): Response
    {
        return response($bytes, 200, [
            'Content-Type'           => 'application/pdf',
            'Content-Disposition'    => 'inline; filename="' . self::fileName($number) . '"',
            'Cache-Control'          => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
