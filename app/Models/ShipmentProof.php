<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShipmentProof extends Model
{
    protected $fillable = ['distribution_order_id', 'user_id', 'path', 'note'];

    public function user() { return $this->belongsTo(User::class); }
    public function distribution() { return $this->belongsTo(DistributionOrder::class, 'distribution_order_id'); }
}
