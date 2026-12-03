<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class Warga extends Model
{
    protected $table = 'warga';

    protected $fillable = [
        'pac_user_id', 'warga_import_id', 'name', 'nik', 'nik_hash', 'nik_last4',
        'phone', 'source', 'validation_status', 'is_repeat', 'repeat_count',
    ];

    protected $hidden = ['nik', 'nik_hash'];

    protected function casts(): array
    {
        return [
            'nik'          => 'encrypted',
            'is_repeat'    => 'boolean',
            'repeat_count' => 'integer',
        ];
    }

    public function pac()
    {
        return $this->belongsTo(User::class, 'pac_user_id');
    }

    public function import()
    {
        return $this->belongsTo(WargaImport::class, 'warga_import_id');
    }

    public function getNikMaskedAttribute(): string
    {
        return Fmt::maskNik($this->nik_last4);
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_repeat
            ? 'Sudah Terdaftar (Berulang ke-' . max(2, (int) $this->repeat_count) . ')'
            : 'Warga Baru';
    }
}