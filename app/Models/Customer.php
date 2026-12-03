<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'nik', 'nik_hash', 'nik_last4', 'phone', 'wa_consent', 'wa_consent_at'];

    // NIK & hash TIDAK PERNAH ikut ke JSON/array
    protected $hidden = ['nik', 'nik_hash'];

    protected function casts(): array
    {
        return [
            'nik'           => 'encrypted',
            'wa_consent'    => 'boolean',
            'wa_consent_at' => 'datetime',
        ];
    }

    public static function hashNik(string $nik): string
    {
        return hash_hmac('sha256', $nik, (string) config('app.key'));
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function consents()
    {
        return $this->hasMany(ConsentRecord::class);
    }

    public function getNikMaskedAttribute(): string
    {
        return Fmt::maskNik($this->nik_last4);
    }

    public function getPhoneMaskedAttribute(): string
    {
        return Fmt::maskPhone($this->phone);
    }
}
