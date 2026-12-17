<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Fmt;
use App\Support\PdfBrand;
use App\Support\SimplePdf;

/**
 * PDF invoice (A4) dibuat langsung di server tanpa library tambahan.
 */
class InvoiceService
{
    public function pdf(Order $order, ?bool $withHanura = null): string
    {
        $order->loadMissing(['items', 'customer', 'paymentMethod', 'invoice', 'user.pacProfile.district', 'user.pacProfile.dapil', 'cashier']);
        $pdf = new SimplePdf();
        $green = [15, 61, 36];
        $gold = [245, 160, 33];
        $W = SimplePdf::W;
        $L = 40;
        $R = $W - 40;

        $kind = $order->channel === 'pac' ? 'INVOICE BORONGAN PAC' : ($order->channel === 'pos' ? 'STRUK KASIR (POS)' : ($order->channel === 'program' ? 'PENJUALAN PROGRAM' : 'PEMBELIAN ONLINE'));
        PdfBrand::header($pdf, 'INVOICE', $order->invoice_no, ($order->paid_at ?? $order->created_at)->format('d/m/Y H:i'), $kind, $withHanura);

        $y = PdfBrand::HEADER_H + 14;
        $info = [
            ['Tanggal', ($order->paid_at ?? $order->created_at)->format('d/m/Y H:i')],
            ['No. Pesanan', $order->order_number],
            ['Metode', strtoupper($order->paymentMethod?->code ?? '-')],
            ['Status', $order->payment_label],
        ];
        foreach ($info as [$k, $v]) {
            $pdf->text($L, $y, $k, 9, false, 'L', 0, [110, 110, 110]);
            $pdf->text($L + 80, $y, (string) $v, 9, true);
            $y += 14;
        }

        // Pembeli
        $bx = 330;
        $by = PdfBrand::HEADER_H + 14;
        $pdf->text($bx, $by, 'DITAGIHKAN KEPADA', 8, true, 'L', 0, [20, 83, 45]);
        $by += 13;
        if ($order->channel === 'pac' && $order->user?->pacProfile) {
            $p = $order->user->pacProfile;
            $lines = [$p->pac_name, 'Koordinator: ' . $p->coordinator_name, 'Telp: ' . Fmt::localPhone($p->phone),
                'Kec. ' . ($p->district?->name ?? '-') . ' / ' . ($p->dapil?->name ?? '-')];
        } else {
            $lines = [$order->customer_name ?: ($order->customer?->name ?: 'Pelanggan (walk-in)')];
            if ($order->customer) {
                if (!empty($order->customer->nik)) {
                    $lines[] = 'NIK: ' . $order->customer->nik;
                }
                $custPhone = $order->customer->phone ?? $order->customer_phone;
                if (!empty($custPhone)) {
                    $lines[] = 'Telp: ' . Fmt::localPhone($custPhone);
                }
            } elseif (!empty($order->customer_phone)) {
                $lines[] = 'Telp: ' . Fmt::localPhone($order->customer_phone);
            }
        }
        foreach ($lines as $l) {
            foreach ($pdf->wrap((string) $l, $R - $bx, 9) as $wl) {
                $pdf->text($bx, $by, $wl, 9, false);
                $by += 12;
            }
        }

        // Tabel
        $y = max($y, $by) + 14;
        $cols = ['No' => [$L, 24, 'L'], 'Produk' => [$L + 28, 215, 'L'], 'Qty' => [$L + 245, 50, 'R'], 'Harga' => [$L + 300, 90, 'R'], 'Subtotal' => [$L + 395, 120, 'R']];
        $pdf->rect($L, $y, $R - $L, 20, $green);
        foreach ($cols as $name => [$cx, $cw, $al]) {
            $pdf->text($cx + 3, $y + 5, $name, 9, true, $al, $cw - 6, [255, 255, 255]);
        }
        $y += 20;
        $i = 0;
        foreach ($order->items as $it) {
            $i++;
            $nameLines = $pdf->wrap($it->product_name, 208, 9);
            $h = max(20, count($nameLines) * 12 + 8);
            if ($y + $h > SimplePdf::H - 140) {
                $pdf->addPage();
                $y = 50;
            }
            if ($i % 2 === 0) {
                $pdf->rect($L, $y, $R - $L, $h, [247, 250, 244]);
            }
            $pdf->text($L + 3, $y + 5, (string) $i, 9, false, 'L');
            $ny = $y + 5;
            foreach ($nameLines as $nl) {
                $pdf->text($L + 31, $ny, $nl, 9);
                $ny += 12;
            }
            $pdf->text($L + 245, $y + 5, $it->qty . ' ' . $it->unit, 9, false, 'R', 44);
            $pdf->text($L + 300, $y + 5, Fmt::rp($it->unit_price), 9, false, 'R', 84);
            $pdf->text($L + 395, $y + 5, Fmt::rp($it->subtotal), 9, false, 'R', 114);
            $pdf->line($L, $y + $h, $R, $y + $h, [225, 225, 225]);
            $y += $h;
        }

        // Total
        $y += 12;
        if ($y > SimplePdf::H - 150) {
            $pdf->addPage();
            $y = 50;
        }
        $tx = $L + 300;
        $rows = [['Subtotal', Fmt::rp($order->subtotal)], ['Diskon / Promo', '- ' . Fmt::rp($order->discount_total)]];
        if ($order->extra_fee > 0) {
            $rows[] = ['Biaya layanan', Fmt::rp($order->extra_fee)];
        }
        foreach ($rows as [$k, $v]) {
            $pdf->text($tx, $y, $k, 9, false, 'L', 0, [90, 90, 90]);
            $pdf->text($tx, $y, $v, 9, false, 'R', $R - $tx);
            $y += 15;
        }
        $pdf->rect($tx - 6, $y - 3, $R - $tx + 6, 26, $gold);
        $pdf->text($tx, $y + 4, 'TOTAL', 11, true);
        $pdf->text($tx, $y + 4, Fmt::rp($order->grand_total), 12, true, 'R', $R - $tx - 6);
        if ($order->cash_received) {
            $y += 34;
            $pdf->text($tx, $y, 'Tunai', 9, false, 'L');
            $pdf->text($tx, $y, Fmt::rp($order->cash_received), 9, false, 'R', $R - $tx);
            $pdf->text($tx, $y + 13, 'Kembali', 9, false, 'L');
            $pdf->text($tx, $y + 13, Fmt::rp($order->change_amount), 9, false, 'R', $R - $tx);
        }

        if ($order->channel === 'pac' && $order->wargaImport) {
            $pdf->text($L, $y - 20, 'Dokumen warga: ' . $order->wargaImport->original_name, 8, false, 'L', 0, [110, 110, 110]);
            $pdf->text($L, $y - 8, 'Jumlah warga tervalidasi: ' . $order->wargaImport->valid_rows, 8, false, 'L', 0, [110, 110, 110]);
        }

        $pdf->line($L, SimplePdf::H - 60, $R, SimplePdf::H - 60, [200, 200, 200]);
        $pdf->text($L, SimplePdf::H - 50, 'Terima kasih telah berbelanja di ' . config('hanura.name') . '. Dokumen ini sah dan dibuat otomatis oleh sistem.', 8, false, 'C', $R - $L, [110, 110, 110]);
        $pdf->text($L, SimplePdf::H - 38, config('hanura.address') . '  |  WA ' . config('hanura.phone'), 8, false, 'C', $R - $L, [140, 140, 140]);

        return $pdf->output('Invoice ' . $order->invoice_no);
    }
}