<?php

namespace App\Services;

use App\Support\Fmt;
use App\Support\PdfBrand;
use App\Support\SimplePdf;

/** Laporan penjualan PDF (A4) langsung dari server. */
class ReportPdf
{
    public function build(array $f, array $s, $rows, $ranking): string
    {
        $pdf = new SimplePdf();
        $W = SimplePdf::W; $L = 36; $R = $W - 36;
        $green = [20, 83, 45]; $gold = [245, 160, 33];

        $header = function () use ($pdf, $f) {
            PdfBrand::header($pdf, 'LAPORAN PENJUALAN', 'Periode ' . $f['from']->format('d/m/Y') . ' - ' . $f['to']->format('d/m/Y'), 'Dicetak ' . now()->format('d/m/Y H:i'));
        };
        $header();

        $y = PdfBrand::HEADER_H + 10;
        $cards = [
            ['Total Penjualan', Fmt::rp($s['revenue'])], ['Transaksi', Fmt::num($s['transactions'])],
            ['Produk Terjual', Fmt::num($s['items_sold'])], ['Rata-rata', Fmt::rp($s['avg'])],
        ];
        $cw = ($R - $L - 18) / 4;
        foreach ($cards as $i => [$k, $v]) {
            $x = $L + $i * ($cw + 6);
            $pdf->rect($x, $y, $cw, 44, [247, 250, 244], [200, 220, 190]);
            $pdf->text($x + 8, $y + 8, $k, 8, false, 'L', 0, [90, 90, 90]);
            $pdf->text($x + 8, $y + 22, $v, 11, true);
        }
        $y += 58;
        $pdf->text($L, $y, 'Per Jenis Transaksi', 10, true, 'L', 0, $green);
        $y += 15;
        foreach (['online' => 'Online (Umum)', 'pos' => 'POS Kasir', 'pac' => 'Borongan PAC'] as $k => $l) {
            $pdf->text($L, $y, $l, 9);
            $pdf->text($L + 140, $y, $s['by_channel'][$k]['tx'] . ' transaksi', 9);
            $pdf->text($L + 240, $y, Fmt::rp($s['by_channel'][$k]['revenue']), 9, true);
            $y += 13;
        }
        $y += 8;
        $pdf->text($L, $y, 'Ranking PAC Paling Aktif', 10, true, 'L', 0, $green);
        $y += 15;
        foreach ($ranking->take(5) as $r) {
            $pdf->text($L, $y, '#' . $r->rank . '  ' . $r->pac_name, 9, $r->rank === 1);
            $pdf->text($L + 230, $y, $r->dapil . ' / ' . $r->district, 8, false, 'L', 0, [100, 100, 100]);
            $pdf->text($L + 400, $y, $r->tx . ' trx', 9, false, 'R', 40);
            $pdf->text($L + 440, $y, Fmt::rp($r->total), 9, true, 'R', 83);
            $y += 13;
        }
        $y += 10;

        $cols = [['Invoice', 0, 118, 'L'], ['Tanggal', 118, 62, 'L'], ['Jenis', 180, 62, 'L'], ['Pembeli', 242, 120, 'L'], ['Item', 362, 30, 'R'], ['Total', 392, 95, 'R']];
        $drawHead = function () use ($pdf, &$y, $L, $R, $cols, $green) {
            $pdf->rect($L, $y, $R - $L, 18, $green);
            foreach ($cols as [$n, $ox, $w, $al]) {
                $pdf->text($L + $ox + 3, $y + 4, $n, 8, true, $al, $w - 6, [255, 255, 255]);
            }
            $y += 18;
        };
        $drawHead();
        $i = 0;
        foreach ($rows as $o) {
            if ($y > SimplePdf::H - 70) {
                $pdf->addPage();
                $header();
                $y = PdfBrand::HEADER_H + 10;
                $drawHead();
            }
            if ($i++ % 2) {
                $pdf->rect($L, $y, $R - $L, 16, [247, 250, 244]);
            }
            $pp = $o->user?->pacProfile;
            $buyer = $o->channel === 'pac' ? ($pp?->pac_name ?? '-') : ($o->customer_name ?: 'Walk-in');
            $vals = [$o->invoice_no, $o->paid_at?->format('d/m/y H:i'), $o->channel_label, mb_strimwidth($buyer, 0, 24, '..'), (string) $o->items_qty, Fmt::rp($o->grand_total)];
            foreach ($cols as $k => [$n, $ox, $w, $al]) {
                $pdf->text($L + $ox + 3, $y + 3, (string) $vals[$k], 8, false, $al, $w - 6);
            }
            $y += 16;
        }
        $pdf->line($L, $y + 2, $R, $y + 2, $green, 1);
        $pdf->text($L, $y + 8, 'TOTAL PENJUALAN', 10, true);
        $pdf->text($L, $y + 8, Fmt::rp($s['revenue']), 10, true, 'R', $R - $L);

        // Footer di setiap halaman
        $pdf->text($L, SimplePdf::H - 30, 'Laporan ini dibuat otomatis oleh sistem ' . config('hanura.name') . '. Hanya memuat data penjualan & performa operasional.', 7, false, 'C', $R - $L, [130, 130, 130]);
        return $pdf->output('Laporan Penjualan');
    }
}
