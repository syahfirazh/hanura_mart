<?php

namespace App\Services;

use App\Models\WarehouseTransaction;
use App\Support\Fmt;
use App\Support\PdfBrand;
use App\Support\SimplePdf;

/** PDF "Invoice Stokis" (bukti barang masuk/keluar gudang) dengan kop berlogo. */
class WarehouseDocPdf
{
    public function pdf(WarehouseTransaction $tx): string
    {
        $tx->loadMissing(['items', 'warehouse.district', 'warehouse.dapil', 'warehouse.user', 'user', 'pac.pacProfile.district', 'pac.pacProfile.dapil', 'distribution.order.invoice']);
        $pdf = new SimplePdf();
        $W = SimplePdf::W;
        $L = 40;
        $R = $W - 40;
        $green = [15, 61, 36];
        $gold = [245, 160, 33];
        $gray = [110, 110, 110];

        PdfBrand::header($pdf, 'INVOICE STOKIS', $tx->number, $tx->created_at->format('d/m/Y H:i'), $tx->type === 'in' ? 'BARANG MASUK GUDANG' : 'BARANG KELUAR GUDANG');
        $y = PdfBrand::HEADER_H + 14;

        $w = $tx->warehouse;
        $left = [['Gudang', $w->name], ['Stokis', $w->user?->name ?? '-'], ['Telepon', Fmt::localPhone($w->phone)], ['Wilayah', ($w->district?->name ?? '-') . ' / ' . ($w->dapil?->name ?? '-')], ['Dibuat oleh', $tx->user?->name ?? '-']];
        $ly = $y;
        foreach ($left as [$k, $v]) {
            $pdf->text($L, $ly, $k, 9, false, 'L', 0, $gray);
            $pdf->text($L + 70, $ly, (string) $v, 9, true);
            $ly += 14;
        }

        $bx = 320;
        $by = $y;
        $pdf->text($bx, $by, $tx->type === 'in' ? 'ASAL BARANG' : 'DIKIRIM KE', 8, true, 'L', 0, $green);
        $by += 13;
        if ($tx->type === 'in') {
            $lines = [$tx->source_note ?: 'Penerimaan gudang'];
        } elseif ($tx->destination_type === 'dpc') {
            $lines = ['DPC (Toko / Sekretariat)', 'Stok toko DPC bertambah sesuai dokumen ini'];
        } else {
            $p = $tx->pac?->pacProfile;
            $lines = [$p?->pac_name ?? '-', 'Koordinator: ' . ($p?->coordinator_name ?? '-'), 'Telp: ' . Fmt::localPhone($p?->phone), 'Kec. ' . ($p?->district?->name ?? '-') . ' / ' . ($p?->dapil?->name ?? '-'), (string) $p?->address];
        }
        if ($tx->distribution) {
            $lines[] = 'Ref. pesanan borongan: ' . $tx->distribution->order->invoice_no;
        }
        foreach ($lines as $l) {
            foreach ($pdf->wrap((string) $l, $R - $bx, 9) as $wl) {
                $pdf->text($bx, $by, $wl, 9);
                $by += 12;
            }
        }

        $y = max($ly, $by) + 14;
        $pdf->rect($L, $y, $R - $L, 20, $green);
        $pdf->text($L + 4, $y + 5, 'No', 9, true, 'L', 0, [255, 255, 255]);
        $pdf->text($L + 34, $y + 5, 'Produk', 9, true, 'L', 0, [255, 255, 255]);
        $pdf->text($L + 330, $y + 5, 'Jumlah', 9, true, 'R', 80, [255, 255, 255]);
        $pdf->text($L + 420, $y + 5, 'Satuan', 9, true, 'L', 0, [255, 255, 255]);
        $y += 20;
        foreach ($tx->items as $i => $it) {
            $lines = $pdf->wrap($it->product_name, 280, 9);
            $h = max(20, count($lines) * 12 + 8);
            if ($y + $h > SimplePdf::H - 190) {
                $pdf->addPage();
                $y = 50;
            }
            if ($i % 2 === 1) {
                $pdf->rect($L, $y, $R - $L, $h, [247, 250, 244]);
            }
            $pdf->text($L + 4, $y + 5, (string) ($i + 1), 9);
            $ny = $y + 5;
            foreach ($lines as $l) {
                $pdf->text($L + 34, $ny, $l, 9);
                $ny += 12;
            }
            $pdf->text($L + 330, $y + 5, Fmt::num($it->qty), 9, true, 'R', 80);
            $pdf->text($L + 420, $y + 5, $it->unit, 9);
            $pdf->line($L, $y + $h, $R, $y + $h, [225, 225, 225]);
            $y += $h;
        }
        $y += 10;
        $pdf->rect($L + 280, $y, $R - $L - 280, 24, $gold);
        $pdf->text($L + 288, $y + 7, 'TOTAL BARANG', 10, true);
        $pdf->text($L + 280, $y + 7, Fmt::num($tx->total_qty), 11, true, 'R', $R - $L - 288);
        $y += 36;
        if ($tx->note) {
            foreach ($pdf->wrap('Catatan: ' . $tx->note, $R - $L, 9) as $l) {
                $pdf->text($L, $y, $l, 9, false, 'L', 0, $gray);
                $y += 12;
            }
            $y += 6;
        }

        // Tanda tangan
        $y = max($y + 14, SimplePdf::H - 150);
        foreach ([[$L, 'Pengirim (Stokis)', $tx->user?->name ?? $w->user?->name ?? ''], [$L + 300, $tx->type === 'in' ? 'Penerima (Gudang)' : 'Penerima', '']] as [$x, $label, $name]) {
            $pdf->text($x, $y, $label, 9, true, 'L', 0, $green);
            $pdf->line($x, $y + 62, $x + 190, $y + 62, [120, 120, 120]);
            $pdf->text($x, $y + 66, $name !== '' ? $name : '(nama jelas & tanda tangan)', 8, false, 'L', 0, $gray);
        }
        $pdf->line($L, SimplePdf::H - 48, $R, SimplePdf::H - 48, [200, 200, 200]);
        $pdf->text($L, SimplePdf::H - 40, 'Invoice Stokis ini dibuat otomatis oleh sistem ' . config('hanura.name') . ' sebagai bukti ' . ($tx->type === 'in' ? 'penerimaan' : 'pengeluaran') . ' barang gudang.', 7.5, false, 'C', $R - $L, $gray);

        return $pdf->output('Invoice Stokis ' . $tx->number);
    }
}
