<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokisProfile extends Model
{
    protected $fillable = ['user_id', 'stokis_name', 'phone', 'verified_at', 'verified_by'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }
}
