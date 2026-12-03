<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionItem extends Model
{
    protected $fillable = ['distribution_order_id', 'product_id', 'product_name', 'unit', 'qty'];

    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
}
