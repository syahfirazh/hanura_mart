<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\NotificationLog;
use App\Models\OtpCode;
use Illuminate\Support\Facades\Log;

/**
 * OTP verifikasi nomor telepon sebelum riwayat pembelian dibuka.
 * Kode disimpan sebagai hash, berlaku singkat, dibatasi percobaan & frekuensi permintaan.
 */
class OtpService
{
    public const MAX_ATTEMPTS = 5;
    public const MAX_REQUESTS_PER_10_MIN = 3;

    public function __construct(protected WhatsappService $wa)
    {
    }

    /** @return array{sent:bool, demo_code:?string} */
    public function issue(Customer $customer): array
    {
        $recent = OtpCode::where('customer_id', $customer->id)->where('created_at', '>=', now()->subMinutes(10))->count();
        if ($recent >= self::MAX_REQUESTS_PER_10_MIN) {
            throw new \DomainException('Terlalu banyak permintaan kode. Coba lagi dalam beberapa menit.');
        }

        $code = (string) random_int(100000, 999999);
        OtpCode::create([
            'customer_id' => $customer->id,
            'code_hash'   => $this->hash($customer->id, $code),
            'expires_at'  => now()->addMinutes((int) config('hanura.otp.ttl', 5)),
        ]);

        $text = "Kode verifikasi Gerai Pangan HANURA Anda: {$code}. Berlaku " . config('hanura.otp.ttl', 5) . ' menit. Jangan bagikan kode ini kepada siapa pun.';
        $driver = config('hanura.otp.driver', 'log');
        if ($driver === 'whatsapp') {
            $this->wa->sendOtp($customer->phone, $code, $text);
        } else {
            Log::info("[OTP-DEMO] {$customer->phone}: {$code}");
            NotificationLog::create(['type' => 'otp', 'to' => $customer->phone, 'message' => 'OTP dibuat (mode demo, kode tidak disimpan di log DB).', 'status' => 'simulated']);
        }

        $showDemo = $driver !== 'whatsapp' && config('hanura.otp.demo_show') && app()->environment(['local', 'testing']);
        return ['sent' => true, 'demo_code' => $showDemo ? $code : null];
    }

    public function verify(Customer $customer, string $code): bool
    {
        $otp = OtpCode::where('customer_id', $customer->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
        if (!$otp || $otp->attempts >= self::MAX_ATTEMPTS) {
            return false;
        }
        $otp->increment('attempts');
        if (!hash_equals($otp->code_hash, $this->hash($customer->id, trim($code)))) {
            return false;
        }
        $otp->update(['used_at' => now()]);
        return true;
    }

    protected function hash(int $customerId, string $code): string
    {
        return hash_hmac('sha256', $customerId . '|' . $code, (string) config('app.key'));
    }
}
