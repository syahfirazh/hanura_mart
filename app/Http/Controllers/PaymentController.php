<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function __construct(protected PaymentGateway $gateway)
    {
    }

    /** Token akses harus cocok; pesanan PAC hanya dapat dibuka PAC pemiliknya. */
    protected function authorizeOrder(Order $order, string $token): void
    {
        abort_unless(hash_equals($order->access_token, $token), 404);
        abort_unless(in_array($order->channel, ['online', 'pac'], true), 404);
        if ($order->channel === 'pac') {
            abort_unless(auth()->check() && auth()->id() === $order->user_id, 403, 'Pesanan borongan hanya dapat dibuka oleh PAC pemiliknya.');
        }
    }

    public function show(Order $order, string $token)
    {
        $this->authorizeOrder($order, $token);
        $order = $this->gateway->refresh($order);
        $order->load(['items', 'payment', 'customer', 'paymentMethod', 'invoice', 'transaction']);

        $waNumber = preg_replace('/\D/', '', (string) config('hanura.whatsapp', env('STORE_WHATSAPP', '6281234567890')));
        $customerName = $order->customer_name ?: ($order->customer?->name ?: 'Konsumen');
        $totalFormatted = 'Rp ' . number_format((int) $order->grand_total, 0, ',', '.');
        $waMessage = "Halo Admin " . config('hanura.name', 'Gerai Pangan HANURA') . ", saya ingin menginfokan pengajuan pembayaran QRIS:\n"
            . "- Konsumen: {$customerName}\n"
            . "- No. Pesanan: {$order->order_number}\n"
            . "- Total Pembayaran: {$totalFormatted}\n"
            . "Mohon bantuannya untuk dicek dan disetujui. Terima kasih.";
        $waConfirmUrl = 'https://wa.me/' . $waNumber . '?text=' . urlencode($waMessage);

        return view('shop.payment', [
            'order'        => $order,
            'payment'      => $order->payment,
            'isSimulation' => $this->gateway->isSimulation(),
            'waConfirmUrl' => $waConfirmUrl,
        ]);
    }

    public function uploadProof(Request $request, Order $order, string $token)
    {
        $this->authorizeOrder($order, $token);
        abort_if(
            $order->isPaid() || in_array($order->payment_status, ['expired', 'cancelled', 'refunded'], true),
            422,
            'Pesanan tidak dapat mengunggah bukti pembayaran.'
        );

        $data = $request->validate([
            'proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'note'  => ['nullable', 'string', 'max:255'],
        ]);

        $payment = $order->payment ?: $this->gateway->createQris($order);

        if ($payment->proof_path && Storage::disk('local')->exists($payment->proof_path)) {
            Storage::disk('local')->delete($payment->proof_path);
        }

        $path = $request->file('proof')->store('payment-proofs', 'local');

        $payment->update([
            'provider'           => 'qris_manual',
            'qr_url'             => asset('img/qris.JPEG'),
            'proof_path'         => $path,
            'proof_note'         => $data['note'] ?? null,
            'proof_submitted_at' => now(),
            'rejection_reason'   => null,
            'status'             => 'waiting_approval',
        ]);

        $order->update([
            'payment_status' => 'waiting_approval',
        ]);

        return redirect()
            ->route('pay.show', [$order->order_number, $order->access_token])
            ->with('success', 'Bukti transaksi berhasil dikirim. Pembayaran belum disetujui oleh admin.');
    }

    public function status(Order $order, string $token)
    {
        $this->authorizeOrder($order, $token);
        $order = $this->gateway->refresh($order);
        return response()->json([
            'status' => $order->payment_status,
            'label'  => $order->payment_label,
            'paid'   => $order->isPaid(),
            'final'  => in_array($order->payment_status, ['paid', 'failed', 'expired', 'cancelled', 'refunded'], true),
        ]);
    }

    public function simulate(Request $request, Order $order, string $token)
    {
        $this->authorizeOrder($order, $token);
        abort_unless($this->gateway->isSimulation() && app()->environment(['local', 'testing']), 403);
        $this->gateway->simulatePay($order);
        return redirect()->route('pay.show', [$order->order_number, $order->access_token])
            ->with('success', 'Pembayaran ditandai sudah disetujui oleh admin.');
    }

    public function webhook(Request $request)
    {
        $ok = $this->gateway->handleWebhook($request->all());
        return response()->json(['ok' => $ok], $ok ? 200 : 403);
    }
}