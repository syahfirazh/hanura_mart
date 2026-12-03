<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentGateway
{
    public function __construct(protected OrderService $orders)
    {
    }

    public function driver(): string
    {
        return (string) config('hanura.payment.driver', 'qris_manual');
    }

    public function isSimulation(): bool
    {
        return in_array($this->driver(), ['simulation', 'qris_manual'], true);
    }

    protected function baseUrl(): string
    {
        return config('hanura.payment.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    protected function serverKey(): string
    {
        $key = config('hanura.payment.server_key');
        if (!$key) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY belum diisi pada file .env');
        }

        return (string) $key;
    }

    /** Membuat data pembayaran QRIS statis / gateway. */
    public function createQris(Order $order): Payment
    {
        $expires = $order->expires_at ?? now()->addMinutes((int) config('hanura.payment_expiry_minutes', 60));

        if ($this->driver() !== 'midtrans') {
            return Payment::create([
                'order_id'          => $order->id,
                'payment_method_id' => PaymentMethod::idFor('qris'),
                'provider'          => 'qris_manual',
                'amount'            => $order->grand_total,
                'status'            => 'pending',
                'provider_ref'      => 'QRIS-' . $order->order_number,
                'qr_url'            => asset('img/qris.JPEG'),
                'expires_at'        => $expires,
            ]);
        }

        $response = Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($this->baseUrl() . '/v2/charge', [
                'payment_type'        => 'qris',
                'transaction_details' => [
                    'order_id'     => $order->order_number,
                    'gross_amount' => (int) $order->grand_total,
                ],
                'qris'                => ['acquirer' => config('hanura.payment.acquirer', 'gopay')],
                'custom_expiry'       => [
                    'order_time'      => now()->format('Y-m-d H:i:s O'),
                    'expiry_duration' => (int) config('hanura.payment_expiry_minutes', 15),
                    'unit'            => 'minute',
                ],
            ]);

        $data = $response->json() ?? [];
        $code = (string) ($data['status_code'] ?? $response->status());
        if (!in_array($code, ['200', '201'], true)) {
            Log::error('Midtrans charge gagal', ['order' => $order->order_number, 'response' => $data]);
            throw new \RuntimeException('Gateway pembayaran menolak transaksi: ' . ($data['status_message'] ?? 'tidak diketahui'));
        }

        $qrUrl = collect($data['actions'] ?? [])->firstWhere('name', 'generate-qr-code')['url'] ?? asset('img/qris.JPEG');

        return Payment::create([
            'order_id'          => $order->id,
            'payment_method_id' => PaymentMethod::idFor('qris'),
            'provider'          => 'midtrans',
            'amount'            => $order->grand_total,
            'status'            => 'pending',
            'provider_ref'      => $data['transaction_id'] ?? null,
            'qr_string'         => $data['qr_string'] ?? null,
            'qr_url'            => $qrUrl,
            'expires_at'        => $expires,
            'raw_response'      => $data,
        ]);
    }

    /** Menyegarkan status pesanan tanpa menghanguskan pesanan yang sedang menunggu persetujuan admin. */
    public function refresh(Order $order): Order
    {
        if (in_array($order->payment_status, ['paid', 'waiting_approval', 'rejected'], true)) {
            return $order;
        }

        if ($this->driver() !== 'midtrans') {
            if ($order->payment_status === 'pending' && $order->expires_at && $order->expires_at->isPast()) {
                return $this->orders->markFailed($order, 'expired');
            }
            return $order;
        }

        try {
            $res = Http::withBasicAuth($this->serverKey(), '')
                ->acceptJson()
                ->timeout(15)
                ->get($this->baseUrl() . '/v2/' . $order->order_number . '/status');
            $order = $this->applyGatewayData($order, $res->json() ?? []);
        } catch (\Throwable $e) {
            Log::warning('Gagal cek status Midtrans: ' . $e->getMessage());
        }

        if ($order->payment_status === 'pending' && $order->expires_at && $order->expires_at->isPast()) {
            return $this->orders->markFailed($order, 'expired');
        }

        return $order->fresh();
    }

    public function handleWebhook(array $p): bool
    {
        if ($this->driver() !== 'midtrans') {
            return false;
        }

        $orderId = (string) ($p['order_id'] ?? '');
        $code    = (string) ($p['status_code'] ?? '');
        $gross   = (string) ($p['gross_amount'] ?? '');
        $sig     = (string) ($p['signature_key'] ?? '');

        $expected = hash('sha512', $orderId . $code . $gross . $this->serverKey());
        if (!hash_equals($expected, $sig)) {
            Log::warning('Webhook Midtrans: tanda tangan tidak valid', ['order_id' => $orderId]);
            return false;
        }

        $order = Order::where('order_number', $orderId)->first();
        if ($order) {
            $this->applyGatewayData($order, $p);
        }

        return true;
    }

    protected function applyGatewayData(Order $order, array $data): Order
    {
        $status = $data['transaction_status'] ?? null;
        if (!$status) {
            return $order;
        }

        $gross = (int) round((float) ($data['gross_amount'] ?? 0));
        if ($gross !== (int) $order->grand_total) {
            Log::warning('Nominal gateway tidak cocok', ['order' => $order->order_number, 'gross' => $gross]);
            return $order;
        }

        $fraud = $data['fraud_status'] ?? 'accept';

        if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
            return $this->orders->markPaid($order, 'midtrans', $data['transaction_id'] ?? null, $data);
        }
        if ($status === 'expire') {
            return $this->orders->markFailed($order, 'expired');
        }
        if (in_array($status, ['cancel', 'deny', 'failure'], true)) {
            return $this->orders->markFailed($order, 'failed');
        }

        return $order;
    }

    public function simulatePay(Order $order): Order
    {
        return $this->orders->markPaid($order, 'qris_manual', 'QRIS-' . $order->order_number, ['approved_by_simulation' => true]);
    }
}