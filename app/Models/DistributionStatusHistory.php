<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionStatusHistory extends Model
{
    protected $fillable = ['distribution_order_id', 'user_id', 'from_status', 'to_status', 'note'];

    public function user() { return $this->belongsTo(User::class); }
}
