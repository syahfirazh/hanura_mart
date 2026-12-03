<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramStockMovement extends Model
{
    protected $fillable = ['program_item_id', 'user_id', 'order_id', 'type', 'quantity', 'stock_before', 'stock_after', 'note'];

    public const TYPE_LABELS = [
        'initial' => 'Stok Awal', 'in' => 'Tambah Stok', 'out' => 'Kurang Stok',
        'adjustment' => 'Penyesuaian', 'sale' => 'Penjualan', 'return' => 'Pengembalian',
    ];

    public function item() { return $this->belongsTo(ProgramItem::class, 'program_item_id')->withTrashed(); }
    public function user() { return $this->belongsTo(User::class); }
}
