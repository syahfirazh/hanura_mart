<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\InvoiceService;

class InvoiceController extends Controller
{
    public function __construct(protected InvoiceService $pdf)
    {
    }

    /** Pelanggan umum (token akses) / PAC pemilik. */
    public function customer(Order $order, string $token, ?string $format = null)
    {
        abort_unless(hash_equals($order->access_token, $token), 404);
        abort_unless($order->isPaid(), 404);
        if ($order->channel === 'pac') {
            abort_unless(auth()->check() && auth()->id() === $order->user_id, 403);
        }
        return $format === 'pdf' ? $this->download($order) : $this->render($order, 'public');
    }

    public function customerPdf(Order $order, string $token)
    {
        return $this->customer($order, $token, 'pdf');
    }

    /** Pengguna login: akses dibatasi per role. */
    public function staff(Order $order, ?string $format = null)
    {
        $u = auth()->user();
        $allowed = match ($u->role->name) {
            'admin', 'owner' => true,
            'pac'            => $order->user_id === $u->id,
            'stokis'         => $order->distribution()->whereHas('warehouse', fn ($w) => $w->where('user_id', $u->id))->exists(),
            default          => false,
        };
        abort_unless($allowed, 403);
        abort_unless($order->isPaid(), 404);
        return $format === 'pdf' ? $this->download($order) : $this->render($order, $u->role->name);
    }

    public function staffPdf(Order $order)
    {
        return $this->staff($order, 'pdf');
    }

    protected function download(Order $order)
    {
        $bin = $this->pdf->pdf($order);
        return response($bin, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $order->invoice_no . '.pdf"',
            'Cache-Control'       => 'no-store, private',
        ]);
    }

    protected function render(Order $order, string $viewer)
    {
        $order->load(['items', 'customer', 'paymentMethod', 'transaction', 'cashier', 'invoice', 'user.pacProfile.district', 'user.pacProfile.dapil', 'wargaImport']);
        $pdfUrl = $viewer === 'public'
            ? route('invoice.public.pdf', [$order->order_number, $order->access_token])
            : route($viewer . '.orders.invoice.pdf', $order);
        return view('shop.invoice', compact('order', 'viewer', 'pdfUrl'));
    }
}
