<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WarehouseTransaction extends Model
{
    protected $fillable = [
        'number', 'warehouse_id', 'user_id', 'type', 'destination_type', 'pac_user_id',
        'distribution_order_id', 'source_note', 'note', 'total_qty',
    ];

    public function warehouse()    { return $this->belongsTo(Warehouse::class); }
    public function user()         { return $this->belongsTo(User::class); }
    public function pac()          { return $this->belongsTo(User::class, 'pac_user_id'); }
    public function distribution() { return $this->belongsTo(DistributionOrder::class, 'distribution_order_id'); }
    public function items()        { return $this->hasMany(WarehouseTransactionItem::class); }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'in' ? 'Barang Masuk' : 'Barang Keluar';
    }

    public function getDestinationLabelAttribute(): string
    {
        if ($this->type === 'in') {
            return $this->source_note ?: 'Penerimaan gudang';
        }
        return $this->destination_type === 'dpc' ? 'DPC' : ('PAC ' . ($this->pac?->pacProfile?->pac_name ?? '-'));
    }
}
