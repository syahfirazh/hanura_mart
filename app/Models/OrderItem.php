<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'program_item_id', 'product_name', 'product_sku', 'unit',
        'base_price', 'unit_price', 'qty', 'discount_total', 'subtotal',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function programItem()
    {
        return $this->belongsTo(ProgramItem::class)->withTrashed();
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
