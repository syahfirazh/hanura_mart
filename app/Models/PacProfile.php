<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PacProfile extends Model
{
    protected $fillable = [
        'user_id', 'pac_name', 'coordinator_name', 'phone', 'district_id', 'dapil_id',
        'address', 'latitude', 'longitude', 'maps_url', 'wa_consent', 'terms_accepted_at',
    ];

    protected function casts(): array
    {
        return ['wa_consent' => 'boolean', 'terms_accepted_at' => 'datetime'];
    }

    public function user()     { return $this->belongsTo(User::class); }
    public function district() { return $this->belongsTo(District::class); }
    public function dapil()    { return $this->belongsTo(Dapil::class); }

    /** Tautan Google Maps: koordinat > URL yang diisi > pencarian alamat. */
    public function getMapsLinkAttribute(): string
    {
        return \App\Support\Geo::link($this->latitude, $this->longitude, $this->maps_url, $this->address);
    }
}
