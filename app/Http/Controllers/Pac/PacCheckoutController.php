<?php

namespace App\Http\Controllers\Pac;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\WargaImport;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Checkout borongan: Keranjang -> (pilih dokumen warga tervalidasi) -> Pembayaran QRIS -> Invoice.
 */
class PacCheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected OrderService $orders,
        protected PaymentGateway $gateway
    ) {
    }

    protected function availableImports()
    {
        return WargaImport::where('user_id', auth()->id())
            ->where('status', 'confirmed')
            ->whereDoesntHave('orders', fn ($o) => $o->whereIn('payment_status', ['pending', 'waiting_approval', 'paid']))
            ->latest('id')
            ->get();
    }

    public function show()
    {
        $cart = $this->cart->payload();
        if ($cart['count'] < 1) {
            return redirect()->route('shop.index')->with('error', 'Keranjang borongan khusus PAC masih kosong. Pilih produk PAC terlebih dahulu.');
        }

        return view('pac.checkout', [
            'cart'    => $cart,
            'imports' => $this->availableImports(),
            'pac'     => auth()->user()->pacProfile,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'warga_import_id' => ['required', 'integer'],
            'notes'           => ['nullable', 'string', 'max:300'],
        ], ['warga_import_id.required' => 'Pilih dokumen daftar warga yang sudah dikonfirmasi, atau unggah dokumen baru.']);

        $import = $this->availableImports()->firstWhere('id', (int) $data['warga_import_id']);
        if (!$import) {
            return redirect()->route('pac.checkout')
                ->with('error', 'Dokumen warga tidak valid atau sudah dipakai pada pesanan lain.')
                ->withInput();
        }

        $cart = $this->cart->payload();
        if ($cart['count'] < 1) {
            return redirect()->route('shop.index')->with('error', 'Keranjang masih kosong.');
        }

        try {
            $priced = $this->orders->priceLines(
                collect($cart['items'])->pluck('qty', 'id')->all(),
                (int) config('hanura.extra_fee', 0),
                'pac'
            );
        } catch (\DomainException $e) {
            return redirect()->route('pac.checkout')->with('error', $e->getMessage());
        }

        $pac = auth()->user()->pacProfile;
        $order = $this->orders->create($priced, [
            'channel'           => 'pac',
            'user_id'           => auth()->id(),
            'warga_import_id'   => $import->id,
            'customer_name'     => $pac->pac_name,
            'customer_phone'    => $pac->phone,
            'shipping_address'  => $pac->address,
            'notes'             => $data['notes'] ?? null,
            'payment_method_id' => PaymentMethod::idFor('qris'),
            'expires_at'        => now()->addMinutes((int) config('hanura.payment_expiry_minutes', 60)),
        ], 'PAC');

        try {
            $this->gateway->createQris($order);
        } catch (\Throwable $e) {
            Log::error('QRIS PAC gagal: ' . $e->getMessage());
            $this->orders->markFailed($order, 'failed');

            return redirect()->route('pac.checkout')
                ->with('error', 'Pembayaran QRIS belum dapat dibuat. Coba lagi beberapa saat.');
        }

        $this->cart->clear();

        return redirect()
            ->route('pay.show', [$order->order_number, $order->access_token])
            ->with('success', 'Pesanan borongan PAC dibuat. Silakan lihat/download QRIS dan kirim bukti transaksi.');
    }
}