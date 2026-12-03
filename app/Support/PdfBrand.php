<?php

namespace App\Support;

/**
 * Kop PDF berlogo: logo Partai Hanura + identitas GPH | GPN (logo asli), dipakai
 * oleh invoice, laporan, dan invoice stokis.
 */
class PdfBrand
{
    /** Konten dokumen dimulai pada Y >= nilai ini. */
    public const HEADER_H = 106;

    /**
     * @param string      $title judul dokumen di kanan (mis. INVOICE)
     * @param string|null $line1 baris kanan 1 (mis. nomor dokumen)
     * @param string|null $line2 baris kanan 2
     * @param string|null $tag   label kecil (mis. INVOICE BORONGAN PAC)
     */
    public static function header(SimplePdf $pdf, string $title, ?string $line1 = null, ?string $line2 = null, ?string $tag = null): void
    {
        $W = SimplePdf::W;
        $L = 40;
        $boxW = $W - 2 * $L;
        $dir = public_path('img/brand');
        $green = [15, 61, 36];
        $gold = [245, 160, 33];
        $gray = [100, 110, 105];

        // Logo Partai Hanura (rasio asli 236x260)
        $pdf->image($dir . '/pdf-hanura.jpg', $L, 16, 52.6, 58);
        $x = $L + 52.6 + 10;
        $pdf->text($x, 20, 'HANURA', 24, true, 'L', 0, $green);
        // GPH | GPN (logo asli kecil)
        $pdf->image($dir . '/pdf-gph.jpg', $x, 52, 15, 15);
        $pdf->text($x + 19, 55, 'GPH', 9, true, 'L', 0, $green);
        $pdf->text($x + 47, 54, '|', 11, true, 'L', 0, $gold);
        $pdf->image($dir . '/pdf-gpn.jpg', $x + 58, 52, 15, 15);
        $pdf->text($x + 77, 55, 'GPN', 9, true, 'L', 0, $green);
        $pdf->text($x, 72, strtoupper((string) config('hanura.name')), 7, false, 'L', 0, $gray);

        $pdf->text($L, 18, $title, 21, true, 'R', $boxW, $green);
        if ($line1) {
            $pdf->text($L, 46, $line1, 10, true, 'R', $boxW, $gray);
        }
        if ($line2) {
            $pdf->text($L, 60, $line2, 9, false, 'R', $boxW, $gray);
        }
        if ($tag) {
            $tw = $pdf->width($tag, 7.5, true) + 14;
            $pdf->rect($W - $L - $tw, 74, $tw, 14, $gold);
            $pdf->text($W - $L - $tw, 77, $tag, 7.5, true, 'C', $tw, $green);
        }
        $pdf->rect(0, 92, $W, 3, $green);
        $pdf->rect(0, 95, $W, 3, $gold);
    }
}
