<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappRecipient extends Model
{
    protected $fillable = [
        'whatsapp_message_id', 'customer_id', 'user_id', 'name', 'phone',
        'status', 'attempts', 'response', 'sent_at',
    ];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function message()  { return $this->belongsTo(WhatsappMessage::class, 'whatsapp_message_id'); }
    public function customer() { return $this->belongsTo(Customer::class); }
}
