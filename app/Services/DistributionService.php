<?php

namespace App\Services;

use App\Models\DistributionOrder;
use App\Models\DistributionStatusHistory;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShipmentProof;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Audit;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Alur borongan: invoice PAC (lunas) -> admin kirim ke stokis -> stokis konfirmasi ->
 * proses -> pengiriman (stok gudang berkurang) -> selesai (wajib foto bukti).
 */
class DistributionService
{
    /** Transisi yang diizinkan untuk stokis (berurutan, tidak boleh lompat). */
    public const STOKIS_FLOW = [
        'pending_confirmation' => 'received',
        'received'             => 'processing',
        'processing'           => 'shipping',
        'shipping'             => 'delivered',
    ];

    public function __construct(protected WhatsappService $wa)
    {
    }

    /** Admin mengirim invoice PAC ke stokis. */
    public function send(Order $order, Warehouse $warehouse, User $admin, ?string $note = null): DistributionOrder
    {
        if ($order->channel !== 'pac' || !$order->isPaid()) {
            throw new \DomainException('Hanya invoice PAC yang sudah dibayar yang dapat dikirim ke stokis.');
        }
        if (!$warehouse->user?->is_active) {
            throw new \DomainException('Akun stokis tujuan belum aktif / belum diverifikasi.');
        }

        return DB::transaction(function () use ($order, $warehouse, $admin, $note) {
            $o = Order::with(['items', 'distribution'])->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $existing = $o->distribution;
            if ($existing && $existing->status !== 'cancelled') {
                throw new \DomainException('Invoice ini sudah dikirim ke stokis.');
            }
            if ($o->fulfillment_status === 'cancelled') {
                throw new \DomainException('Pesanan sudah dibatalkan.');
            }

            if ($existing) { // kirim ulang setelah dibatalkan
                $existing->items()->delete();
                $existing->update([
                    'warehouse_id' => $warehouse->id, 'sent_by' => $admin->id, 'status' => 'pending_confirmation',
                    'admin_note' => $note, 'sent_at' => now(), 'received_at' => null, 'processing_at' => null,
                    'shipping_at' => null, 'delivered_at' => null, 'stock_deducted_at' => null,
                ]);
                $d = $existing;
                $from = 'cancelled';
            } else {
                $d = DistributionOrder::create([
                    'order_id' => $o->id, 'warehouse_id' => $warehouse->id, 'sent_by' => $admin->id,
                    'status' => 'pending_confirmation', 'admin_note' => $note, 'sent_at' => now(),
                ]);
                $from = null;
            }
            foreach ($o->items as $it) {
                $d->items()->create([
                    'product_id' => $it->product_id, 'product_name' => $it->product_name,
                    'unit' => $it->unit, 'qty' => $it->qty,
                ]);
            }
            $this->history($d, $admin->id, $from, 'pending_confirmation', 'Dikirim admin ke ' . $warehouse->name);
            Audit::record('DIST_SENT', "Invoice {$o->order_number} dikirim ke stokis {$warehouse->name}.", 'distribution', $d->id);
            $this->wa->notify('distribution', $warehouse->phone, "Pesanan borongan baru {$o->order_number} menunggu konfirmasi Anda.");
            return $d;
        });
    }

    /** Stokis memajukan status satu langkah. Foto bukti wajib saat menyelesaikan pengiriman. */
    public function advance(DistributionOrder $d, User $stokis, ?UploadedFile $proof = null, ?string $note = null): DistributionOrder
    {
        return DB::transaction(function () use ($d, $stokis, $proof, $note) {
            $d = DistributionOrder::with(['items', 'order', 'warehouse'])->whereKey($d->id)->lockForUpdate()->firstOrFail();
            if ($d->warehouse->user_id !== $stokis->id) {
                throw new \DomainException('Pesanan ini bukan milik gudang Anda.');
            }
            $to = self::STOKIS_FLOW[$d->status] ?? null;
            if (!$to) {
                throw new \DomainException('Status pesanan tidak dapat diubah lagi.');
            }

            if ($to === 'shipping' && !$d->stock_deducted_at) {
                throw new \DomainException('Siapkan barang sesuai pesanan di menu Kasir Gudang dan terbitkan Invoice Stokis terlebih dahulu.');
            }
            if ($to === 'delivered') {
                if (!$proof) {
                    throw new \DomainException('Foto bukti pengiriman wajib diunggah untuk menyelesaikan pesanan.');
                }
                $path = $proof->store('shipments', 'local'); // private
                ShipmentProof::create([
                    'distribution_order_id' => $d->id, 'user_id' => $stokis->id, 'path' => $path, 'note' => $note,
                ]);
            }

            $from = $d->status;
            $d->status = $to;
            $stamp = ['received' => 'received_at', 'processing' => 'processing_at', 'shipping' => 'shipping_at', 'delivered' => 'delivered_at'][$to];
            $d->{$stamp} = now();
            $d->save();

            $d->order->update(['fulfillment_status' => match ($to) {
                'shipping'  => 'ready',
                'delivered' => 'completed',
                default     => 'processing',
            }]);

            $this->history($d, $stokis->id, $from, $to, $note);
            Audit::record('DIST_' . strtoupper($to), "Distribusi {$d->order->order_number} -> " . DistributionOrder::labelFor($to), 'distribution', $d->id);
            return $d;
        });
    }

    /** Pembatalan (admin) - hanya sebelum pengiriman dimulai. */
    public function cancel(DistributionOrder $d, ?string $note = null): DistributionOrder
    {
        if (in_array($d->status, ['shipping', 'delivered', 'cancelled'], true)) {
            throw new \DomainException('Distribusi yang sudah dikirim / selesai tidak dapat dibatalkan.');
        }
        if ($d->stock_deducted_at || \App\Models\WarehouseTransaction::where('distribution_order_id', $d->id)->exists()) {
            throw new \DomainException('Stokis sudah menyiapkan barang (ada Invoice Stokis) untuk pesanan ini, sehingga tidak dapat dibatalkan.');
        }
        $from = $d->status;
        $d->update(['status' => 'cancelled']);
        $this->history($d, auth()->id(), $from, 'cancelled', $note);
        Audit::record('DIST_CANCELLED', "Distribusi #{$d->id} dibatalkan.", 'distribution', $d->id);
        return $d;
    }

    protected function history(DistributionOrder $d, ?int $userId, ?string $from, string $to, ?string $note = null): void
    {
        DistributionStatusHistory::create([
            'distribution_order_id' => $d->id, 'user_id' => $userId,
            'from_status' => $from, 'to_status' => $to, 'note' => $note ? mb_substr($note, 0, 250) : null,
        ]);
    }
}
