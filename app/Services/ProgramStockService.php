<?php

namespace App\Services;

use App\Models\ProgramItem;
use App\Models\ProgramStockMovement;

/** Stok barang program (terpisah dari stok toko & gudang). Panggil di dalam DB::transaction. */
class ProgramStockService
{
    public static function move(ProgramItem $item, int $delta, string $type, ?string $note = null, ?int $orderId = null, ?int $userId = null): ProgramStockMovement
    {
        $before = (int) $item->stock;
        $after = max(0, $before + $delta);
        $item->stock = $after;
        if (in_array($type, ['initial', 'in'], true)) {
            $item->brought = (int) $item->brought + max(0, $delta);
        }
        $item->save();

        return ProgramStockMovement::create([
            'program_item_id' => $item->id, 'user_id' => $userId ?? auth()->id(), 'order_id' => $orderId,
            'type' => $type, 'quantity' => $after - $before, 'stock_before' => $before, 'stock_after' => $after, 'note' => $note,
        ]);
    }
}
