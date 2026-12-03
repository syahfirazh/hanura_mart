<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsentRecord extends Model
{
    protected $fillable = ['customer_id', 'user_id', 'channel', 'granted', 'consent_text', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return ['granted' => 'boolean'];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
