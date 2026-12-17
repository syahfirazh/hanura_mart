<?php

namespace App\Support;

/**
 * Kop PDF berlogo:
 * - Admin & Owner: logo singa di atas, lalu ikon bulat hijau + GPH | ikon bulat emas + GPN sejajar di bawahnya.
 * - Umum / Non-Admin / Non-Owner: hanya ikon bulat hijau + GPH | ikon bulat emas + GPN.
 */
class PdfBrand
{
    /** Konten dokumen dimulai pada Y >= nilai ini. */
    public const HEADER_H = 108;

    /**
     * @param string      $title      judul dokumen di kanan (mis. INVOICE / LAPORAN PENJUALAN)
     * @param string|null $line1      baris kanan 1 (mis. nomor dokumen / periode)
     * @param string|null $line2      baris kanan 2
     * @param string|null $tag        label kecil (mis. INVOICE BORONGAN PAC)
     * @param bool|null   $withHanura tampilkan logo singa (null = otomatis dari role admin/owner)
     */
    public static function header(SimplePdf $pdf, string $title, ?string $line1 = null, ?string $line2 = null, ?string $tag = null, ?bool $withHanura = null): void
    {
        $W = SimplePdf::W;
        $L = 40;
        $boxW = $W - 2 * $L;
        $dir = public_path('img/brand');
        $green = [15, 61, 36];
        $gold = [245, 160, 33];
        $gray = [100, 110, 105];

        $userRole = strtolower((string) (auth()->user()?->role?->name ?? ''));
        $showHanura = $withHanura ?? in_array($userRole, ['admin', 'owner'], true);

        $resolveAsset = static function (string $baseName) use ($dir): ?string {
            foreach ([$baseName . '.jpg', $baseName . '.jpeg', $baseName . '.png'] as $candidate) {
                $full = $dir . '/' . $candidate;
                if (is_file($full)) {
                    return $full;
                }
            }
            return null;
        };

        $gphPath = $resolveAsset('pdf-gph') ?? $resolveAsset('gph');
        $gpnPath = $resolveAsset('pdf-gpn') ?? $resolveAsset('gpn');
        $rowX = $L;

        if ($showHanura) {
            // Mode Admin & Owner: Logo Singa di atas + baris [Ikon GPH] GPH | [Ikon GPN] GPN di bawah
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

            $lionW = 36;
            $lionH = 38;
            $lionX = $rowX + ($rowW - $lionW) / 2;
            $lionY = 12;

            $lionPath = $resolveAsset('pdf-hanura') ?? $resolveAsset('hanura');
            if ($lionPath) {
                $pdf->image($lionPath, $lionX, $lionY, $lionW, $lionH);
            }

            $rowY = $lionY + $lionH + 7;
            $cursorX = $rowX;

            if ($gphPath) {
                $pdf->image($gphPath, $cursorX, $rowY - 2, $iconSize, $iconSize);
            }
            $cursorX += $iconSize + $gapIconText;
            $pdf->text($cursorX, $rowY + 1, 'GPH', 9.5, true, 'L', 0, $green);
            $cursorX += $gphTextW + $gapToPipe;

            $pdf->text($cursorX, $rowY, '|', 11, true, 'L', 0, $gold);
            $cursorX += $pipeW + $gapAfterPipe;

            if ($gpnPath) {
                $pdf->image($gpnPath, $cursorX, $rowY - 2, $iconSize, $iconSize);
            }
            $cursorX += $iconSize + $gapIconText;
            $pdf->text($cursorX, $rowY + 1, 'GPN', 9.5, true, 'L', 0, $green);
        } else {
            // Mode Publik / Non-Admin / Non-Owner: Tanpa Singa, emblem GPH | GPN lebih tegas & proporsional
            $iconSize = 34;
            $gphTextW = $pdf->width('GPH', 13, true);
            $pipeW = $pdf->width('|', 15, true);

            $gapIconText = 7;
            $gapToPipe = 12;
            $gapAfterPipe = 12;

            $iconY = 30;
            $textY = 41;
            $cursorX = $rowX;

            if ($gphPath) {
                $pdf->image($gphPath, $cursorX, $iconY, $iconSize, $iconSize);
            }
            $cursorX += $iconSize + $gapIconText;
            $pdf->text($cursorX, $textY, 'GPH', 13, true, 'L', 0, $green);
            $cursorX += $gphTextW + $gapToPipe;

            $pdf->text($cursorX, $textY - 1, '|', 15, true, 'L', 0, $gold);
            $cursorX += $pipeW + $gapAfterPipe;

            if ($gpnPath) {
                $pdf->image($gpnPath, $cursorX, $iconY, $iconSize, $iconSize);
            }
            $cursorX += $iconSize + $gapIconText;
            $pdf->text($cursorX, $textY, 'GPN', 13, true, 'L', 0, $green);
        }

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