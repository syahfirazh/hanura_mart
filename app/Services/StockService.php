<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;

class StockService
{
    /**
     * Mengubah stok TOKO/DPC + mencatat riwayat. Panggil di dalam DB::transaction
     * dengan produk yang sudah di-lock (lockForUpdate) agar konsisten.
     */
    public static function move(
        Product $product,
        int $delta,
        string $type,
        ?string $note = null,
        ?string $refType = null,
        ?int $refId = null,
        ?int $userId = null
    ): StockMovement {
        $before = (int) $product->stock;
        $after  = max(0, $before + $delta);
        $product->stock = $after;
        $product->save();

        return StockMovement::create([
            'product_id'     => $product->id,
            'warehouse_id'   => null,
            'user_id'        => $userId ?? auth()->id(),
            'type'           => $type,
            'quantity'       => $after - $before,
            'stock_before'   => $before,
            'stock_after'    => $after,
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'note'           => $note,
        ]);
    }

    /**
     * Mengubah stok GUDANG stokis + mencatat riwayat. Wajib di dalam DB::transaction.
     * Stok gudang tidak boleh negatif.
     */
    public static function moveWarehouse(
        Warehouse|int $warehouse,
        Product $product,
        int $delta,
        string $type,
        ?string $note = null,
        ?string $refType = null,
        ?int $refId = null,
        ?int $userId = null
    ): StockMovement {
        $wid = $warehouse instanceof Warehouse ? $warehouse->id : (int) $warehouse;

        $ws = WarehouseStock::where('warehouse_id', $wid)->where('product_id', $product->id)->lockForUpdate()->first();
        if (!$ws) {
            $ws = WarehouseStock::create(['warehouse_id' => $wid, 'product_id' => $product->id, 'qty' => 0]);
        }
        $before = (int) $ws->qty;
        if ($before + $delta < 0) {
            throw new \DomainException("Stok gudang untuk {$product->name} tidak cukup (tersedia {$before} {$product->unit}).");
        }
        $after = $before + $delta;
        $ws->qty = $after;
        $ws->save();

        return StockMovement::create([
            'product_id'     => $product->id,
            'warehouse_id'   => $wid,
            'user_id'        => $userId ?? auth()->id(),
            'type'           => $type,
            'quantity'       => $delta,
            'stock_before'   => $before,
            'stock_after'    => $after,
            'reference_type' => $refType,
            'reference_id'   => $refId,
            'note'           => $note,
        ]);
    }
}
