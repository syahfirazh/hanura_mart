<?php

namespace App\Models;

use App\Support\Geo;
use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $fillable = [
        'name', 'description', 'starts_on', 'ends_on', 'start_time', 'end_time', 'venue',
        'district_id', 'dapil_id', 'address', 'latitude', 'longitude', 'maps_url',
        'pic_name', 'pic_phone', 'status', 'notes', 'created_by',
    ];

    public const STATUS = [
        'draft'     => 'Draft',
        'active'    => 'Aktif',
        'finished'  => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function district() { return $this->belongsTo(District::class); }
    public function dapil()    { return $this->belongsTo(Dapil::class); }
    public function creator()  { return $this->belongsTo(User::class, 'created_by'); }
    public function orders()   { return $this->hasMany(Order::class); }
    public function promos()   { return $this->hasMany(ProgramPromo::class); }
    public function items()    { return $this->hasMany(ProgramItem::class); }

    /** Kasir program hanya dapat dipakai saat status Aktif. */
    public function isOpen(): bool
    {
        return $this->status === 'active';
    }

    /** Apakah hari ini di luar rentang tanggal program (hanya peringatan, tidak memblokir). */
    public function isOutsideDates(): bool
    {
        $end = $this->ends_on ?? $this->starts_on;
        return today()->lt($this->starts_on) || today()->gt($end);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active'    => 'bg-emerald-100 text-emerald-700',
            'finished'  => 'bg-sky-100 text-sky-700',
            'cancelled' => 'bg-red-100 text-red-600',
            default     => 'bg-slate-200 text-slate-600',
        };
    }

    public function getDateLabelAttribute(): string
    {
        $a = $this->starts_on->translatedFormat('d M Y');
        if ($this->ends_on && !$this->ends_on->isSameDay($this->starts_on)) {
            return $a . ' – ' . $this->ends_on->translatedFormat('d M Y');
        }
        return $a;
    }

    public function getTimeLabelAttribute(): ?string
    {
        if (!$this->start_time) {
            return null;
        }
        $s = substr((string) $this->start_time, 0, 5);
        $e = $this->end_time ? substr((string) $this->end_time, 0, 5) : null;
        return $s . ($e ? ' – ' . $e : '') . ' WIB';
    }

    public function getMapsLinkAttribute(): string
    {
        return Geo::link($this->latitude, $this->longitude, $this->maps_url, $this->address . ', ' . $this->venue);
    }
}
