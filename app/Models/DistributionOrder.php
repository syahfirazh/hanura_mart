<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionOrder extends Model
{
    protected $fillable = [
        'order_id', 'warehouse_id', 'sent_by', 'status', 'admin_note',
        'sent_at', 'received_at', 'processing_at', 'shipping_at', 'delivered_at', 'stock_deducted_at',
    ];

    public const LABELS = [
        'unsent'               => 'Belum Dikirim ke Stokis',
        'pending_confirmation' => 'Menunggu Konfirmasi Stokis',
        'received'             => 'Diterima Stokis',
        'processing'           => 'Diproses',
        'shipping'             => 'Dalam Pengiriman',
        'delivered'            => 'Selesai Dikirim',
        'cancelled'            => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime', 'received_at' => 'datetime', 'processing_at' => 'datetime',
            'shipping_at' => 'datetime', 'delivered_at' => 'datetime', 'stock_deducted_at' => 'datetime',
        ];
    }

    public function order()     { return $this->belongsTo(Order::class); }
    public function warehouse() { return $this->belongsTo(Warehouse::class); }
    public function sender()    { return $this->belongsTo(User::class, 'sent_by'); }
    public function items()     { return $this->hasMany(DistributionItem::class); }
    public function histories() { return $this->hasMany(DistributionStatusHistory::class)->orderBy('id'); }
    public function proofs()    { return $this->hasMany(ShipmentProof::class); }

    public static function labelFor(?string $status): string
    {
        return self::LABELS[$status ?? 'unsent'] ?? (string) $status;
    }

    public static function badgeFor(?string $status): string
    {
        return match ($status ?? 'unsent') {
            'unsent'               => 'bg-slate-200 text-slate-600',
            'pending_confirmation' => 'bg-amber-100 text-amber-700',
            'received'             => 'bg-sky-100 text-sky-700',
            'processing'           => 'bg-indigo-100 text-indigo-700',
            'shipping'             => 'bg-orange-100 text-orange-700',
            'delivered'            => 'bg-emerald-100 text-emerald-700',
            default                => 'bg-red-100 text-red-700',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return self::labelFor($this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::badgeFor($this->status);
    }
}
