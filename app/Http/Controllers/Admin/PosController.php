<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use App\Support\Audit;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PosController extends Controller
{
    public function __construct(protected OrderService $orders, protected PaymentGateway $gateway)
    {
    }

    public function index()
    {
        $products = Product::offline()->with(['category', 'promotions'])->orderBy('name')->get()
            ->map(fn ($p) => [
                'id'          => $p->id,
                'name'        => $p->name,
                'sku'         => $p->sku,
                'barcode'     => $p->barcode,
                'unit'        => $p->unit,
                'image'       => $p->image_url,
                'category_id' => $p->category_id,
                'price'       => $p->price,
                'final_price' => $p->final_price,
                'stock'       => $p->stock,
                'low'         => $p->is_low_stock,
            ])->values();

        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('admin.pos', [
            'products'     => $products,
            'categories'   => $categories,
            'isSimulation' => $this->gateway->isSimulation() && app()->environment(['local', 'testing']),
        ]);
    }

    public function checkout(Request $request)
    {
        $data = $request->validate([
            'items'             => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id'        => ['required', 'integer'],
            'items.*.qty'       => ['required', 'integer', 'min:1', 'max:10000'],
            'method'            => ['required', 'in:cash,qris'],
            'cash_received'     => ['nullable', 'integer', 'min:0'],
            'customer_name'     => ['nullable', 'string', 'max:120'],
            'customer_phone'    => ['nullable', 'string', 'max:20'],
        ]);

        $qtyMap = [];
        foreach ($data['items'] as $row) {
            $id = (int) $row['id'];
            $qtyMap[$id] = ($qtyMap[$id] ?? 0) + (int) $row['qty'];
        }

        try {
            $priced = $this->orders->priceLines($qtyMap, 0, 'pos');
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $method = $data['method'];
        $total  = $priced['total'];
        $received = (int) ($data['cash_received'] ?? 0);

        if ($method === 'cash' && $received < $total) {
            return response()->json(['message' => 'Uang diterima kurang ' . Fmt::rp($total - $received) . ' dari total.'], 422);
        }

        $order = $this->orders->create($priced, [
            'channel'           => 'pos',
            'cashier_id'        => auth()->id(),
            'customer_name'     => $data['customer_name'] ?? null,
            'customer_phone'    => $data['customer_phone'] ?? null,
            'payment_method_id' => PaymentMethod::idFor($method),
            'expires_at'        => $method === 'qris' ? now()->addMinutes((int) config('hanura.payment_expiry_minutes', 15)) : null,
        ], 'POS');

        if ($method === 'qris') {
            try {
                $payment = $this->gateway->createQris($order);
            } catch (\Throwable $e) {
                Log::error('POS QRIS gagal: ' . $e->getMessage());
                $this->orders->markFailed($order, 'failed');

                return response()->json(['message' => 'QRIS gagal dibuat: ' . $e->getMessage()], 422);
            }

            return response()->json([
                'status'       => 'pending',
                'order_id'     => $order->id,
                'order_number' => $order->order_number,
                'total'        => $total,
                'qr_string'    => $payment->qr_string,
                'qr_url'       => $payment->qr_url,
                'expires_at'   => $order->expires_at?->toIso8601String(),
                'status_url'   => route('admin.pos.status', $order),
                'cancel_url'   => route('admin.pos.cancel', $order),
                'simulate_url' => $this->gateway->isSimulation() && app()->environment(['local', 'testing']) ? route('admin.pos.simulate', $order) : null,
            ]);
        }

        $paid = $this->orders->markPaid($order, 'cash', null, [], [
            'cash_received' => $received,
            'change_amount' => $received - $total,
        ]);

        Audit::record('POS_SALE', "Penjualan kasir {$paid->order_number} ({$method}) " . Fmt::rp($total), 'order', $paid->id);

        return response()->json($this->paidPayload($paid));
    }

    public function status(Order $order)
    {
        abort_unless($order->channel === 'pos', 404);
        $order = $this->gateway->refresh($order);

        $body = ['status' => $order->payment_status, 'label' => $order->payment_label];
        if ($order->isPaid()) {
            $body += $this->paidPayload($order);
        }

        return response()->json($body);
    }

    public function cancel(Order $order)
    {
        abort_unless($order->channel === 'pos', 404);
        $this->orders->markFailed($order, 'failed');

        return response()->json(['status' => $order->fresh()->payment_status]);
    }

    public function simulate(Order $order)
    {
        abort_unless($order->channel === 'pos', 404);
        abort_unless($this->gateway->isSimulation() && app()->environment(['local', 'testing']), 403);

        $paid = $this->gateway->simulatePay($order);

        return response()->json($this->paidPayload($paid));
    }

    public function receipt(Order $order)
    {
        abort_unless($order->channel === 'pos', 404);
        $order->load(['items', 'paymentMethod', 'cashier', 'transaction']);

        return view('admin.receipt', compact('order'));
    }

    protected function paidPayload(Order $order): array
    {
        return [
            'status'       => 'paid',
            'order_id'     => $order->id,
            'order_number' => $order->order_number,
            'total'        => $order->grand_total,
            'change'       => (int) $order->change_amount,
            'receipt_url'  => route('admin.pos.receipt', $order),
        ];
    }
}
