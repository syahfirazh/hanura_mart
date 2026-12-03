<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappMessage extends Model
{
    protected $fillable = [
        'user_id', 'kind', 'body', 'image_path', 'audience', 'status',
        'total', 'sent_count', 'failed_count', 'skipped_count',
    ];

    public function user()       { return $this->belongsTo(User::class); }
    public function recipients() { return $this->hasMany(WhatsappRecipient::class); }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . $this->image_path) : null;
    }
}
