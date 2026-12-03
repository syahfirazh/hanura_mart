<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Barang yang dibawa ke satu program (bazar). Terpisah dari Product (toko online/POS). */
class ProgramItem extends Model
{
    use SoftDeletes;

    protected $fillable = ['program_id', 'name', 'sku', 'barcode', 'unit', 'price', 'stock', 'brought', 'image', 'is_active'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'stock' => 'integer', 'brought' => 'integer', 'is_active' => 'boolean'];
    }

    public function program()   { return $this->belongsTo(Program::class); }
    public function promo()     { return $this->hasOne(ProgramPromo::class); }
    public function movements() { return $this->hasMany(ProgramStockMovement::class); }
    public function orderItems() { return $this->hasMany(OrderItem::class); }

    public function getImageUrlAttribute(): string
    {
        return $this->image ? asset('storage/' . $this->image) : asset('img/products/placeholder.svg');
    }

    public function getIsLowStockAttribute(): bool
    {
        return $this->stock > 0 && $this->stock <= 5;
    }
}
