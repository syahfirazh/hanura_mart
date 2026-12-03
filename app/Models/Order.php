<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'order_number', 'access_token', 'channel', 'customer_id', 'user_id', 'cashier_id', 'warga_import_id', 'program_id',
        'customer_name', 'customer_phone', 'shipping_address',
        'subtotal', 'discount_total', 'extra_fee', 'grand_total', 'payment_method_id',
        'payment_status', 'fulfillment_status', 'cash_received', 'change_amount',
        'expires_at', 'paid_at', 'stock_deducted_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal'          => 'integer',
            'discount_total'    => 'integer',
            'extra_fee'         => 'integer',
            'grand_total'       => 'integer',
            'cash_received'     => 'integer',
            'change_amount'     => 'integer',
            'expires_at'        => 'datetime',
            'paid_at'           => 'datetime',
            'stock_deducted_at' => 'datetime',
        ];
    }

    public const CHANNELS = ['online' => 'Online (Umum)', 'pos' => 'POS Kasir', 'pac' => 'Borongan PAC', 'program' => 'Program (Event)'];

    /** Jenis yang masuk laporan penjualan umum. Penjualan Program dilaporkan terpisah di menu Program. */
    public const REPORT_CHANNELS = ['online' => 'Online (Umum)', 'pos' => 'POS Kasir', 'pac' => 'Borongan PAC'];

    public const PAYMENT_LABELS = [
        'pending'          => 'Menunggu Pembayaran',
        'waiting_approval' => 'Pembayaran Belum Disetujui oleh Admin',
        'rejected'         => 'Bukti Pembayaran Ditolak',
        'paid'             => 'Pembayaran Sudah Disetujui oleh Admin',
        'failed'           => 'Gagal',
        'expired'          => 'Kedaluwarsa',
        'cancelled'        => 'Dibatalkan',
        'refunded'         => 'Dikembalikan',
    ];

    public const FULFILLMENT_LABELS = [
        'pending'    => 'Menunggu Pembayaran',
        'processing' => 'Diproses',
        'ready'      => 'Siap Diambil/Dikirim',
        'completed'  => 'Selesai',
        'cancelled'  => 'Dibatalkan',
    ];

    // ---------- Relasi ----------
    public function customer()      { return $this->belongsTo(Customer::class); }
    public function user()          { return $this->belongsTo(User::class); }
    public function cashier()       { return $this->belongsTo(User::class, 'cashier_id'); }
    public function items()         { return $this->hasMany(OrderItem::class); }
    public function payments()      { return $this->hasMany(Payment::class); }
    public function payment()       { return $this->hasOne(Payment::class)->latestOfMany(); }
    public function paymentMethod() { return $this->belongsTo(PaymentMethod::class); }
    public function transaction()   { return $this->hasOne(Transaction::class); }
    public function invoice()       { return $this->hasOne(Invoice::class); }
    public function wargaImport()   { return $this->belongsTo(WargaImport::class); }
    public function distribution()  { return $this->hasOne(DistributionOrder::class); }
    public function program()       { return $this->belongsTo(Program::class); }

    // ---------- Scope ----------
    public function scopePaid($q)
    {
        return $q->where('payment_status', 'paid');
    }

    // ---------- Helper ----------
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isWaitingApproval(): bool
    {
        return $this->payment_status === 'waiting_approval';
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENT_LABELS[$this->payment_status] ?? $this->payment_status;
    }

    public function getFulfillmentLabelAttribute(): string
    {
        return self::FULFILLMENT_LABELS[$this->fulfillment_status] ?? $this->fulfillment_status;
    }

    public function getChannelLabelAttribute(): string
    {
        return self::CHANNELS[$this->channel] ?? $this->channel;
    }

    public function getInvoiceNoAttribute(): string
    {
        return $this->invoice?->invoice_number ?? $this->order_number;
    }

    public function getPaymentBadgeAttribute(): string
    {
        return match ($this->payment_status) {
            'paid'             => 'bg-emerald-100 text-emerald-700',
            'waiting_approval' => 'bg-amber-100 text-amber-800',
            'rejected'         => 'bg-red-100 text-red-700',
            'pending'          => 'bg-amber-100 text-amber-700',
            'failed'           => 'bg-red-100 text-red-700',
            default            => 'bg-slate-200 text-slate-600',
        };
    }

    public function getChannelBadgeAttribute(): string
    {
        return match ($this->channel) {
            'pac'     => 'bg-amber-100 text-amber-800',
            'pos'     => 'bg-sky-100 text-sky-700',
            'program' => 'bg-violet-100 text-violet-700',
            default   => 'bg-emerald-100 text-emerald-700',
        };
    }
}