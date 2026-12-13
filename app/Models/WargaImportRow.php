<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class WargaImportRow extends Model
{
    protected $fillable = [
        'warga_import_id',
        'row_no',
        'name',
        'nik',
        'nik_hash',
        'nik_last4',
        'phone',
        'ktp_path',
        'ktp_check_note',
        'status',
        'error',
    ];

    protected $hidden = ['nik', 'nik_hash'];

    protected function casts(): array
    {
        return ['nik' => 'encrypted'];
    }

    public function import()
    {
        return $this->belongsTo(WargaImport::class, 'warga_import_id');
    }

    public function getNikMaskedAttribute(): string
    {
        return $this->nik_last4 ? Fmt::maskNik($this->nik_last4) : '-';
    }

    public function getHasKtpAttribute(): bool
    {
        return filled($this->ktp_path);
    }
}