<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    protected $fillable = ['regency', 'name', 'dapil_id'];

    public function dapil()
    {
        return $this->belongsTo(Dapil::class);
    }
}
