<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

/** Promo untuk satu BARANG PROGRAM di satu program. */
class ProgramPromo extends Model
{
    protected $fillable = ['program_id', 'program_item_id', 'type', 'value', 'is_active', 'note'];

    protected function casts(): array
    {
        return ['value' => 'integer', 'is_active' => 'boolean'];
    }

    public function program() { return $this->belongsTo(Program::class); }
    public function item()    { return $this->belongsTo(ProgramItem::class, 'program_item_id')->withTrashed(); }

    public function applyTo(int $price): int
    {
        if ($this->type === 'percent') {
            return max(0, $price - (int) floor($price * min(100, max(0, $this->value)) / 100));
        }
        return max(0, $price - $this->value);
    }

    public function getValueLabelAttribute(): string
    {
        return $this->type === 'percent' ? $this->value . '%' : Fmt::rp($this->value);
    }
}
