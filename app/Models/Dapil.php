<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dapil extends Model
{
    protected $fillable = ['regency', 'number', 'name', 'seats'];

    public function districts()
    {
        return $this->hasMany(District::class)->orderBy('name');
    }
}
