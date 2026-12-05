<?php

namespace App\Support;

/**
 * Kop PDF berlogo: logo singa di atas, lalu ikon bulat hijau + GPH | ikon bulat emas + GPN
 * sejajar di bawahnya tanpa teks "Gerai Pangan Nurani".
 */
class PdfBrand
{
    /** Konten dokumen dimulai pada Y >= nilai ini. */
    public const HEADER_H = 108;

    /**
     * @param string      $title judul dokumen di kanan (mis. INVOICE / LAPORAN PENJUALAN)
     * @param string|null $line1 baris kanan 1 (mis. nomor dokumen / periode)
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

        $resolveAsset = static function (string $baseName) use ($dir): ?string {
            foreach ([$baseName . '.jpg', $baseName . '.jpeg', $baseName . '.png'] as $candidate) {
                $full = $dir . '/' . $candidate;
                if (is_file($full)) {
                    return $full;
                }
            }
            return null;
        };

        // Lebar total blok badge GPH | GPN di bawah logo singa
        $iconSize = 18;
        $gphTextW = $pdf->width('GPH', 9.5, true);
        $gpnTextW = $pdf->width('GPN', 9.5, true);
        $pipeW = $pdf->width('|', 11, true);

        $gapIconText = 4;
        $gapToPipe = 7;
        $gapAfterPipe = 7;

        $rowW = $iconSize + $gapIconText + $gphTextW
              + $gapToPipe + $pipeW + $gapAfterPipe
              + $iconSize + $gapIconText + $gpnTextW;

        $rowX = $L;
        $lionW = 36;
        $lionH = 38;
        $lionX = $rowX + ($rowW - $lionW) / 2;
        $lionY = 12;

        // 1. Logo Singa di atas (rata tengah terhadap baris GPH | GPN)
        $lionPath = $resolveAsset('pdf-hanura') ?? $resolveAsset('hanura');
        if ($lionPath) {
            $pdf->image($lionPath, $lionX, $lionY, $lionW, $lionH);
        }

        // 2. Baris bawah: [Ikon GPH] GPH | [Ikon GPN] GPN
        $rowY = $lionY + $lionH + 7;
        $cursorX = $rowX;

        $gphPath = $resolveAsset('pdf-gph') ?? $resolveAsset('gph');
        if ($gphPath) {
            $pdf->image($gphPath, $cursorX, $rowY - 2, $iconSize, $iconSize);
        }
        $cursorX += $iconSize + $gapIconText;
        $pdf->text($cursorX, $rowY + 1, 'GPH', 9.5, true, 'L', 0, $green);
        $cursorX += $gphTextW + $gapToPipe;

        $pdf->text($cursorX, $rowY, '|', 11, true, 'L', 0, $gold);
        $cursorX += $pipeW + $gapAfterPipe;

        $gpnPath = $resolveAsset('pdf-gpn') ?? $resolveAsset('gpn');
        if ($gpnPath) {
            $pdf->image($gpnPath, $cursorX, $rowY - 2, $iconSize, $iconSize);
        }
        $cursorX += $iconSize + $gapIconText;
        $pdf->text($cursorX, $rowY + 1, 'GPN', 9.5, true, 'L', 0, $green);

        // Bagian kanan header (judul & informasi dokumen)
        $pdf->text($L, 18, $title, 20, true, 'R', $boxW, $green);
        if ($line1) {
            $pdf->text($L, 46, $line1, 10, true, 'R', $boxW, $gray);
        }
        if ($line2) {
            $pdf->text($L, 60, $line2, 9, false, 'R', $boxW, $gray);
        }
        if ($tag) {
            $tw = $pdf->width($tag, 7.5, true) + 14;
            $pdf->rect($W - $L - $tw, 75, $tw, 14, $gold);
            $pdf->text($W - $L - $tw, 78, $tag, 7.5, true, 'C', $tw, $green);
        }

        // Garis pembatas hijau & emas
        $pdf->rect(0, 94, $W, 3, $green);
        $pdf->rect(0, 97, $W, 3, $gold);
    }
}