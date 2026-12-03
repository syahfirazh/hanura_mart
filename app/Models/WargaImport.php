<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WargaImport extends Model
{
    protected $fillable = [
        'user_id', 'original_name', 'stored_path', 'file_type', 'status',
        'total_rows', 'valid_rows', 'invalid_rows', 'confirmed_at',
    ];

    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function rows() { return $this->hasMany(WargaImportRow::class)->orderBy('row_no'); }
    public function orders() { return $this->hasMany(Order::class, 'warga_import_id'); }
    public function warga() { return $this->hasMany(Warga::class); }
}
