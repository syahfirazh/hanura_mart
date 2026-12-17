<?php

namespace App\Models;

use App\Support\Fmt;
use Illuminate\Database\Eloquent\Model;

class Warga extends Model
{
    protected $table = 'warga';

    protected $fillable = [
        'pac_user_id',
        'warga_import_id',
        'name',
        'nik',
        'nik_hash',
        'nik_last4',
        'phone',
        'category',
        'source',
        'validation_status',
        'ktp_path',
        'ktp_status',
        'ktp_note',
        'ktp_verified_by',
        'ktp_verified_at',
        'is_repeat',
        'repeat_count',
    ];

    protected $hidden = ['nik', 'nik_hash'];

    protected function casts(): array
    {
        return [
            'nik'             => 'encrypted',
            'ktp_verified_at' => 'datetime',
            'is_repeat'       => 'boolean',
            'repeat_count'    => 'integer',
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

    public function verifier()
    {
        return $this->belongsTo(User::class, 'ktp_verified_by');
    }

    public function getNikMaskedAttribute(): string
    {
        return Fmt::maskNik($this->nik_last4);
    }

    public function getCategoryLabelAttribute(): string
    {
        return match ($this->category) {
            'personal'   => 'Personal / Pribadi',
            'membership' => 'Keanggotaan',
            default      => 'Masuk ke PAC',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->is_repeat
            ? 'Sudah Terdaftar (Berulang ke-' . max(2, (int) $this->repeat_count) . ')'
            : 'Warga Baru';
    }

    public function getKtpStatusLabelAttribute(): string
    {
        return match ($this->ktp_status) {
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default    => 'Menunggu Cek',
        };
    }
}