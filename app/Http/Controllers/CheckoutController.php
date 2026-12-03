<?php

namespace App\Http\Controllers;

use App\Models\ConsentRecord;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PaymentGateway;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected OrderService $orders,
        protected PaymentGateway $gateway
    ) {
    }

    public function show()
    {
        if (auth()->user()?->isPac()) {
            return redirect()->route('pac.checkout');
        }
        $cart = $this->cart->payload();
        if ($cart['count'] < 1) {
            return redirect()->route('shop.index')->with('error', 'Keranjang Anda masih kosong. Pilih produk terlebih dahulu.');
        }

        return view('shop.checkout', [
            'cart'        => $cart,
            'consentText' => config('hanura.consent_text'),
        ]);
    }

    public function store(Request $request)
    {
        abort_if(auth()->user()?->isPac(), 403, 'Akun PAC menggunakan checkout borongan.');

        $request->merge([
            'nik'   => preg_replace('/\s+/', '', (string) $request->input('nik')),
            'phone' => preg_replace('/[\s\-]+/', '', (string) $request->input('phone')),
        ]);

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:3', 'max:120'],
            'nik'           => ['required', 'regex:/^[0-9]{16}$/'],
            'phone'         => ['required', 'regex:/^(\+62|62|0)8[1-9][0-9]{7,11}$/'],
            'wa_consent'    => ['nullable', 'boolean'],
        ], [
            'nik.regex'   => 'NIK harus terdiri dari 16 digit angka.',
            'phone.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
        ]);

        $cart = $this->cart->payload();
        if ($cart['count'] < 1) {
            return redirect()->route('shop.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        try {
            $qtyMap = collect($cart['items'])->pluck('qty', 'id')->all();
            $priced = $this->orders->priceLines($qtyMap, (int) config('hanura.extra_fee', 0));
        } catch (\DomainException $e) {
            return redirect()->route('checkout.show')->with('error', $e->getMessage());
        }

        $order = DB::transaction(function () use ($data, $priced, $request) {
            $customer = $this->upsertCustomer($data, $request);

            return $this->orders->create($priced, [
                'channel'           => 'online',
                'customer_id'       => $customer->id,
                'customer_name'     => $customer->name,
                'payment_method_id' => PaymentMethod::idFor('qris'),
                'expires_at'        => now()->addMinutes((int) config('hanura.payment_expiry_minutes', 60)),
            ], 'HN');
        });

        try {
            $this->gateway->createQris($order);
        } catch (\Throwable $e) {
            Log::error('Gagal membuat QRIS: ' . $e->getMessage());
            $this->orders->markFailed($order, 'failed');

            return redirect()->route('checkout.show')
                ->with('error', 'Pembayaran QRIS belum dapat dibuat saat ini. Silakan coba lagi beberapa saat.')
                ->withInput();
        }

        $this->cart->clear();

        return redirect()
            ->route('pay.show', [$order->order_number, $order->access_token])
            ->with('success', 'Pesanan dibuat. Silakan lihat/download QRIS dan kirim bukti transaksi.');
    }

    protected function upsertCustomer(array $data, Request $request): Customer
    {
        $hash     = Customer::hashNik($data['nik']);
        $customer = Customer::where('nik_hash', $hash)->first();
        $phone    = Fmt::normalizePhone($data['phone']);

        if ($customer) {
            $customer->fill(['name' => $data['customer_name'], 'phone' => $phone]);
        } else {
            $customer = new Customer([
                'name'      => $data['customer_name'],
                'nik'       => $data['nik'],
                'nik_hash'  => $hash,
                'nik_last4' => substr($data['nik'], -4),
                'phone'     => $phone,
            ]);
        }

        $wantsConsent = $request->boolean('wa_consent');
        $isNew = !$customer->exists;

        $grant = $wantsConsent && !$customer->wa_consent;
        if ($grant) {
            $customer->wa_consent    = true;
            $customer->wa_consent_at = now();
        }
        $customer->save();

        if ($grant) {
            $this->recordConsent($customer, true, $request);
        } elseif ($isNew) {
            $this->recordConsent($customer, false, $request);
        }

        return $customer;
    }

    protected function recordConsent(Customer $customer, bool $granted, Request $request): void
    {
        ConsentRecord::create([
            'customer_id'  => $customer->id,
            'channel'      => 'whatsapp',
            'granted'      => $granted,
            'consent_text' => (string) config('hanura.consent_text'),
            'ip_address'   => $request->ip(),
            'user_agent'   => mb_substr((string) $request->userAgent(), 0, 250),
        ]);
    }
}