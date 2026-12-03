<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'product_id', 'warehouse_id', 'user_id', 'type', 'quantity', 'stock_before', 'stock_after',
        'reference_type', 'reference_id', 'note',
    ];

    public const TYPE_LABELS = [
        'initial'      => 'Stok Awal',
        'in'           => 'Barang Masuk',
        'out'          => 'Barang Keluar',
        'adjustment'   => 'Penyesuaian',
        'sale_online'  => 'Penjualan Online',
        'sale_pos'     => 'Penjualan Kasir',
        'sale_program' => 'Penjualan Program',
        'return'       => 'Pengembalian',
        'distribution' => 'Distribusi Borongan',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? $this->type;
    }
}
