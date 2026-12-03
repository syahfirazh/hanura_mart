<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders, protected PaymentGateway $gateway)
    {
    }

    public function index(Request $request)
    {
        $this->orders->expireStale();
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $query = Order::with(['customer', 'paymentMethod', 'invoice', 'user.pacProfile', 'program'])
            ->withSum('items as items_qty', 'qty')
            ->latest('id');

        if ($ch = $request->query('channel')) {
            $query->where('channel', $ch);
        }
        if ($ps = $request->query('payment')) {
            $query->where('payment_status', $ps);
        }
        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('order_number', 'like', "%{$q}%")
                ->orWhere('customer_name', 'like', "%{$q}%")
                ->orWhereHas('invoice', fn ($i) => $i->where('invoice_number', 'like', "%{$q}%")));
        }
        if ($from = $request->query('from')) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to = $request->query('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        return view('admin.orders.index', [
            'orders' => $query->paginate($perPage)->withQueryString(),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['items', 'customer', 'payments.verifier', 'payment', 'paymentMethod', 'transaction', 'cashier', 'invoice', 'user.pacProfile.district', 'user.pacProfile.dapil', 'distribution.warehouse', 'wargaImport']);
        return view('admin.orders.show', compact('order'));
    }

    public function approvePayment(Order $order)
    {
        if ($order->isPaid()) {
            return redirect()->route('admin.orders.show', $order)
                ->with('success', 'Pembayaran sudah disetujui oleh admin.');
        }
        if (in_array($order->payment_status, ['cancelled', 'refunded'], true)) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Pesanan sudah dibatalkan atau dikembalikan.');
        }

        $payment = $order->payment;
        if ($payment) {
            $payment->update([
                'verified_at'      => now(),
                'verified_by'      => auth()->id(),
                'rejection_reason' => null,
            ]);
        }

        $this->orders->markPaid(
            $order,
            'qris_manual',
            $payment?->provider_ref ?? ('QRIS-' . $order->order_number),
            ['approved_by' => auth()->id(), 'approved_at' => now()->toIso8601String()]
        );

        Audit::record('PAYMENT_APPROVED', "Pembayaran QRIS {$order->order_number} disetujui oleh admin.", 'order', $order->id);

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Pembayaran sudah disetujui oleh admin. Invoice telah diterbitkan.');
    }

    public function rejectPayment(Request $request, Order $order)
    {
        if ($order->isPaid()) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Pembayaran yang sudah disetujui tidak dapat ditolak langsung.');
        }

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $reason = $data['reason'] ?: 'Bukti pembayaran belum sesuai atau kurang jelas.';

        $order->payment?->update([
            'status'           => 'rejected',
            'rejection_reason' => $reason,
        ]);

        $order->update([
            'payment_status' => 'rejected',
        ]);

        Audit::record('PAYMENT_REJECTED', "Bukti pembayaran {$order->order_number} ditolak: {$reason}", 'order', $order->id);

        return redirect()->route('admin.orders.show', $order)
            ->with('warning', 'Bukti pembayaran ditolak. Konsumen dapat mengirim ulang bukti transaksi.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['processing', 'ready', 'completed'])]]);
        if ($order->channel === 'pac') {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Status pesanan borongan mengikuti proses distribusi stokis.');
        }
        if (!$order->isPaid() || $order->fulfillment_status === 'cancelled') {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', 'Status hanya dapat diubah untuk pesanan yang sudah dibayar.');
        }
        $order->update(['fulfillment_status' => $data['status']]);
        Audit::record('ORDER_STATUS', "Status {$order->order_number} menjadi {$data['status']}.", 'order', $order->id);
        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Status pesanan diperbarui.');
    }

    public function checkPayment(Order $order)
    {
        $fresh = $this->gateway->refresh($order);
        return redirect()->route('admin.orders.show', $order)
            ->with($fresh->isPaid() ? 'success' : 'error', 'Status pembayaran saat ini: ' . $fresh->payment_label . '.');
    }

    public function cancel(Request $request, Order $order)
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        try {
            $this->orders->cancel($order, $data['reason'] ?? null);
        } catch (\DomainException $e) {
            return redirect()->route('admin.orders.show', $order)
                ->with('error', $e->getMessage());
        }
        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Pesanan dibatalkan.');
    }
}