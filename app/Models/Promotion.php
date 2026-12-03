<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = [
        'name', 'description', 'type', 'value', 'starts_at', 'ends_at',
        'usage_limit', 'used_count', 'is_active', 'audience',
    ];

    protected function casts(): array
    {
        return [
            'value'       => 'integer',
            'usage_limit' => 'integer',
            'used_count'  => 'integer',
            'starts_at'   => 'datetime',
            'ends_at'     => 'datetime',
            'is_active'   => 'boolean',
        ];
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'promotion_products');
    }

    public function scopeForAudience($q, string $audience = 'general')
    {
        $aud = $audience === 'pac' ? 'pac' : 'general';
        return $q->where('audience', $aud);
    }

    public function appliesToAudience(string $audience = 'general'): bool
    {
        $aud = $audience === 'pac' ? 'pac' : 'general';
        return ($this->audience ?: 'general') === $aud;
    }

    public function scopeRunning($q)
    {
        $now = now();
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $now))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $now))
            ->where(fn ($w) => $w->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    public function isRunning(): bool
    {
        if (!$this->is_active) {
            return false;
        }
        $now = now();
        if ($this->starts_at && $this->starts_at->gt($now)) {
            return false;
        }
        if ($this->ends_at && $this->ends_at->lt($now)) {
            return false;
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }
        return true;
    }

    public function applyTo(int $price): int
    {
        if ($this->type === 'percent') {
            $pct = min(100, max(0, $this->value));
            return max(0, $price - (int) floor($price * $pct / 100));
        }
        return max(0, $price - $this->value);
    }

    public function getAudienceLabelAttribute(): string
    {
        return ($this->audience ?: 'general') === 'pac' ? 'Khusus PAC' : 'Umum / Toko';
    }

    public function getValueLabelAttribute(): string
    {
        return $this->type === 'percent' ? $this->value . '%' : Fmt::rp($this->value);
    }

    public function getStatusLabelAttribute(): string
    {
        if (!$this->is_active) {
            return 'Nonaktif';
        }
        if ($this->starts_at && $this->starts_at->isFuture()) {
            return 'Akan Datang';
        }
        if ($this->ends_at && $this->ends_at->isPast()) {
            return 'Berakhir';
        }
        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return 'Kuota Habis';
        }
        return 'Berjalan';
    }
}