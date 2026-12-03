<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = [
        'user_id', 'name', 'phone', 'district_id', 'dapil_id', 'address',
        'latitude', 'longitude', 'maps_url',
    ];

    public function user()      { return $this->belongsTo(User::class); }
    public function district()  { return $this->belongsTo(District::class); }
    public function dapil()     { return $this->belongsTo(Dapil::class); }
    public function stocks()    { return $this->hasMany(WarehouseStock::class); }
    public function distributions() { return $this->hasMany(DistributionOrder::class); }

    public function getMapsLinkAttribute(): string
    {
        return \App\Support\Geo::link($this->latitude, $this->longitude, $this->maps_url, $this->address);
    }
}
