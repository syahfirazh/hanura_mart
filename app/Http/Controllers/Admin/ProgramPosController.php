<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Program;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use App\Support\Audit;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProgramPosController extends Controller
{
    public function __construct(protected OrderService $orders, protected PaymentGateway $gateway)
    {
    }

    /** Kasir program hanya untuk program yang masih Aktif. */
    protected function ensureOpen(Program $program): ?\Illuminate\Http\RedirectResponse
    {
        return $program->isOpen() ? null : redirect()->route('admin.programs.show', $program)
            ->with('error', 'Kasir hanya dapat dipakai saat program berstatus Aktif (saat ini: ' . $program->status_label . ').');
    }

    protected function ownOrder(Program $program, Order $order): void
    {
        abort_unless($order->channel === 'program' && $order->program_id === $program->id, 404);
    }

    public function index(Program $program)
    {
        if ($r = $this->ensureOpen($program)) {
            return $r;
        }
        $program->load('district', 'dapil');
        $products = app(\App\Services\ProgramCatalogService::class)->products($program);

        return view('admin.programs.pos', [
            'program'      => $program,
            'promos'       => app(\App\Services\ProgramCatalogService::class)->promos($program),
            'products'     => $products,
            'categories'   => [],
            'items'        => app(\App\Services\ProgramCatalogService::class)->items($program),
            'isSimulation' => $this->gateway->isSimulation() && app()->environment(['local', 'testing']),
        ]);
    }

    public function checkout(Request $request, Program $program)
    {
        if (!$program->isOpen()) {
            return response()->json(['message' => 'Program tidak aktif. Kasir ditutup.'], 422);
        }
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
            $priced = $this->orders->priceProgramLines($program->id, $qtyMap);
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
            'channel'           => 'program',
            'program_id'        => $program->id,
            'cashier_id'        => auth()->id(),
            'customer_name'     => $data['customer_name'] ?? null,
            'customer_phone'    => $data['customer_phone'] ?? null,
            'payment_method_id' => PaymentMethod::idFor($method),
            'expires_at'        => $method === 'qris' ? now()->addMinutes((int) config('hanura.payment_expiry_minutes', 15)) : null,
        ], 'PRG');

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
                'status_url'   => route('admin.programs.pos.status', [$program, $order]),
                'cancel_url'   => route('admin.programs.pos.cancel', [$program, $order]),
                'simulate_url' => $this->gateway->isSimulation() && app()->environment(['local', 'testing']) ? route('admin.programs.pos.simulate', [$program, $order]) : null,
            ]);
        }

        $paid = $this->orders->markPaid($order, 'cash', null, [], [
            'cash_received' => $received,
            'change_amount' => $received - $total,
        ]);

        Audit::record('PROGRAM_SALE', "Penjualan program \"{$program->name}\" {$paid->order_number} ({$method}) " . Fmt::rp($total), 'order', $paid->id);

        return response()->json($this->paidPayload($paid, $program));
    }

    public function status(Program $program, Order $order)
    {
        $this->ownOrder($program, $order);
        $order = $this->gateway->refresh($order);

        $body = ['status' => $order->payment_status, 'label' => $order->payment_label];
        if ($order->isPaid()) {
            $body += $this->paidPayload($order, $program);
        }

        return response()->json($body);
    }

    public function cancel(Program $program, Order $order)
    {
        $this->ownOrder($program, $order);
        $this->orders->markFailed($order, 'failed');

        return response()->json(['status' => $order->fresh()->payment_status]);
    }

    public function simulate(Program $program, Order $order)
    {
        $this->ownOrder($program, $order);
        abort_unless($this->gateway->isSimulation() && app()->environment(['local', 'testing']), 403);

        $paid = $this->gateway->simulatePay($order);

        return response()->json($this->paidPayload($paid, $program));
    }

    public function receipt(Program $program, Order $order)
    {
        $this->ownOrder($program, $order);
        $order->load(['items', 'paymentMethod', 'cashier', 'transaction', 'program']);

        return view('admin.receipt', compact('order'));
    }

    protected function paidPayload(Order $order, Program $program): array
    {
        return [
            'status'       => 'paid',
            'order_id'     => $order->id,
            'order_number' => $order->order_number,
            'total'        => $order->grand_total,
            'change'       => (int) $order->change_amount,
            'receipt_url'  => route('admin.programs.pos.receipt', [$program, $order]),
        ];
    }
}
