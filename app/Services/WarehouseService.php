<?php

namespace App\Services;

use App\Models\DistributionOrder;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseTransaction;
use App\Models\WarehouseTransactionItem;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Kasir Gudang: barang masuk / keluar gudang stokis.
 * Barang masuk dapat berasal dari tarik kiriman DPC (INV-DPC-...) dan menambah stok gudang stokis.
 * Barang keluar hanya ditujukan ke PAC (pengiriman stokis -> DPC ditiadakan).
 */
class WarehouseService
{
    /**
     * @param array{mode:string,items:array,destination_type?:?string,pac_user_id?:?int,distribution_order_id?:?int,dpc_shipment_id?:?int,note?:?string,source_note?:?string} $d
     */
    public function issue(Warehouse $w, User $by, array $d): WarehouseTransaction
    {
        $mode = $d['mode'] ?? 'out';
        if (!in_array($mode, ['in', 'out'], true)) {
            throw new \DomainException('Jenis transaksi tidak valid.');
        }
        $qty = [];
        foreach ($d['items'] ?? [] as $it) {
            $id = (int) ($it['id'] ?? 0);
            $q = (int) ($it['qty'] ?? 0);
            if ($id < 1 || $q < 1) {
                throw new \DomainException('Jumlah setiap barang minimal 1.');
            }
            $qty[$id] = ($qty[$id] ?? 0) + $q;
        }
        if (!$qty) {
            throw new \DomainException('Tambahkan minimal satu barang terlebih dahulu.');
        }
        ksort($qty);

        return DB::transaction(function () use ($w, $by, $d, $mode, $qty) {
            $products = Product::withTrashed()->whereIn('id', array_keys($qty))->orderBy('id')->get()->keyBy('id');
            if ($products->count() !== count($qty)) {
                throw new \DomainException('Ada barang yang tidak ditemukan.');
            }

            $dist = null;
            $pac = null;
            $destType = null;
            $dpcShipment = null;
            $sourceNote = null;

            if ($mode === 'in') {
                if (!empty($d['dpc_shipment_id'])) {
                    $dpcShipment = WarehouseTransaction::where('warehouse_id', $w->id)
                        ->where('type', 'in')
                        ->where('number', 'like', 'INV-DPC-%')
                        ->lockForUpdate()
                        ->find((int) $d['dpc_shipment_id']);

                    if (!$dpcShipment) {
                        throw new \DomainException('Invoice kiriman DPC tidak ditemukan untuk gudang ini.');
                    }

                    $alreadyPulled = WarehouseTransaction::where('warehouse_id', $w->id)
                        ->where('type', 'in')
                        ->where('number', 'like', 'GD-IN-%')
                        ->where('source_note', 'like', '%' . $dpcShipment->number . '%')
                        ->exists();

                    if ($alreadyPulled) {
                        throw new \DomainException("Kiriman DPC {$dpcShipment->number} sudah pernah dimasukkan ke stok gudang ini.");
                    }

                    $sourceNote = 'Kiriman DPC (' . $dpcShipment->number . ')';
                } else {
                    $rawSource = trim((string) ($d['source_note'] ?? ''));
                    if ($rawSource !== '' && preg_match('/\b(INV-DPC-[A-Z0-9\-]+)\b/i', $rawSource, $m)) {
                        $invCode = strtoupper($m[1]);
                        $alreadyPulled = WarehouseTransaction::where('warehouse_id', $w->id)
                            ->where('type', 'in')
                            ->where('number', 'like', 'GD-IN-%')
                            ->where('source_note', 'like', '%' . $invCode . '%')
                            ->exists();

                        if ($alreadyPulled) {
                            throw new \DomainException("Kiriman DPC {$invCode} sudah pernah dimasukkan ke stok gudang ini.");
                        }
                    }
                    $sourceNote = Str::limit($rawSource, 150, '');
                }
            }

            if ($mode === 'out') {
                $destType = $d['destination_type'] ?? 'pac';
                if ($destType !== 'pac') {
                    throw new \DomainException('Pengiriman barang dari stokis hanya dapat ditujukan ke PAC.');
                }
                $pac = User::whereHas('role', fn ($r) => $r->where('name', 'pac'))->where('is_active', true)->find((int) ($d['pac_user_id'] ?? 0));
                if (!$pac) {
                    throw new \DomainException('Pilih PAC tujuan yang valid.');
                }
                if (!empty($d['distribution_order_id'])) {
                    $dist = DistributionOrder::with(['items', 'order'])->where('warehouse_id', $w->id)->lockForUpdate()->find((int) $d['distribution_order_id']);
                    if (!$dist || !in_array($dist->status, ['received', 'processing'], true)) {
                        throw new \DomainException('Pesanan borongan tidak valid, atau belum/ sudah tidak dalam tahap penyiapan barang.');
                    }
                    if (!$pac || $pac->id !== $dist->order->user_id) {
                        throw new \DomainException('Tujuan harus PAC pemilik pesanan borongan tersebut.');
                    }
                    $rem = $this->remaining($dist);
                    foreach ($qty as $pid => $q) {
                        if (!isset($rem[$pid])) {
                            throw new \DomainException('Barang "' . $products[$pid]->name . '" tidak ada di pesanan ini.');
                        }
                        if ($q > $rem[$pid]['remaining']) {
                            throw new \DomainException(sprintf('Jumlah %s melebihi sisa pesanan (%d %s).', $products[$pid]->name, $rem[$pid]['remaining'], $rem[$pid]['unit']));
                        }
                    }
                }
            }

            $tx = WarehouseTransaction::create([
                'number'                => $this->number($mode),
                'warehouse_id'          => $w->id,
                'user_id'               => $by->id,
                'type'                  => $mode,
                'destination_type'      => $destType,
                'pac_user_id'           => $pac?->id,
                'distribution_order_id' => $dist?->id,
                'source_note'           => $mode === 'in' ? $sourceNote : null,
                'note'                  => isset($d['note']) ? Str::limit((string) $d['note'], 500, '') : null,
                'total_qty'             => array_sum($qty),
            ]);

            foreach ($qty as $pid => $q) {
                $p = $products[$pid];
                WarehouseTransactionItem::create([
                    'warehouse_transaction_id' => $tx->id,
                    'product_id'               => $pid,
                    'product_name'             => $p->name,
                    'unit'                     => $p->unit,
                    'qty'                      => $q,
                ]);
                if ($mode === 'in') {
                    $moveNote = $dpcShipment
                        ? "Masuk stok gudang dari kiriman DPC {$dpcShipment->number} ({$tx->number})"
                        : 'Barang masuk ' . $tx->number;
                    StockService::moveWarehouse($w, $p, $q, 'in', $moveNote, 'warehouse_tx', $tx->id, $by->id);
                    continue;
                }
                StockService::moveWarehouse($w, $p, -$q, $dist ? 'distribution' : 'out', 'Barang keluar ' . $tx->number . ' -> ' . $tx->destination_label, 'warehouse_tx', $tx->id, $by->id);
            }

            if ($dist && $this->isFullyIssued($dist)) {
                $dist->update(['stock_deducted_at' => now()]);
            }
            Audit::record('WAREHOUSE_TX', "{$tx->type_label} {$tx->number} ({$tx->total_qty} item) - {$w->name}", 'warehouse_tx', $tx->id);
            return $tx;
        });
    }

    /** @return array<int,array{name:string,unit:string,ordered:int,issued:int,remaining:int}> per product_id */
    public function remaining(DistributionOrder $dist): array
    {
        $dist->loadMissing('items');
        $issued = WarehouseTransactionItem::query()
            ->whereHas('transaction', fn ($q) => $q->where('distribution_order_id', $dist->id)->where('type', 'out'))
            ->selectRaw('product_id, SUM(qty) as q')->groupBy('product_id')->pluck('q', 'product_id');
        $out = [];
        foreach ($dist->items as $it) {
            $i = (int) ($issued[$it->product_id] ?? 0);
            $out[$it->product_id] = [
                'name' => $it->product_name, 'unit' => $it->unit, 'ordered' => (int) $it->qty,
                'issued' => $i, 'remaining' => max(0, (int) $it->qty - $i),
            ];
        }
        return $out;
    }

    public function isFullyIssued(DistributionOrder $dist): bool
    {
        foreach ($this->remaining($dist) as $r) {
            if ($r['remaining'] > 0) {
                return false;
            }
        }
        return true;
    }

    protected function number(string $mode): string
    {
        $prefix = $mode === 'in' ? 'GD-IN' : 'GD-OUT';
        do {
            $n = $prefix . '-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (WarehouseTransaction::where('number', $n)->exists());
        return $n;
    }
}