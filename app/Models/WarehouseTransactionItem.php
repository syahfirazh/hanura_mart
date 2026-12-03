<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarehouseTransactionItem extends Model
{
    protected $fillable = ['warehouse_transaction_id', 'product_id', 'product_name', 'unit', 'qty'];

    public function transaction() { return $this->belongsTo(WarehouseTransaction::class, 'warehouse_transaction_id'); }
    public function product()     { return $this->belongsTo(Product::class)->withTrashed(); }
}
