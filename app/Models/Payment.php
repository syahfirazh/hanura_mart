<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'payment_method_id', 'provider', 'amount', 'status', 'provider_ref',
        'qr_string', 'qr_url', 'proof_path', 'proof_note', 'proof_submitted_at',
        'verified_at', 'verified_by', 'rejection_reason', 'expires_at', 'paid_at', 'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'amount'             => 'integer',
            'proof_submitted_at' => 'datetime',
            'verified_at'        => 'datetime',
            'expires_at'         => 'datetime',
            'paid_at'            => 'datetime',
            'raw_response'       => 'array',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}