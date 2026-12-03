<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class CheckoutPaymentInvoiceTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    protected function addToCart(int $qty = 2): void
    {
        $this->postJson('/cart/add', ['product_id' => $this->product()->id, 'qty' => $qty])->assertOk();
    }

    public function test_catalog_search_and_cart(): void
    {
        $this->get('/katalog?q=beras')->assertOk()->assertSee('Beras Premium');
        $this->addToCart(2);
        $this->getJson('/cart')->assertOk()->assertJsonPath('count', 2);
    }

    public function test_offline_only_product_not_in_online_catalog(): void
    {
        $p = $this->product('HN-BRS-003');
        $p->update(['sell_online' => false]);
        $this->get('/katalog')->assertDontSee($p->name);
        $this->postJson('/cart/add', ['product_id' => $p->id, 'qty' => 1])->assertStatus(422);
    }

    public function test_checkout_requires_valid_buyer_data(): void
    {
        $this->addToCart();
        $this->post('/checkout', ['customer_name' => 'Budi', 'nik' => '12345', 'phone' => '123'])->assertSessionHasErrors(['nik', 'phone']);
        $this->assertSame(0, Order::count());
    }

    public function test_full_online_flow_pay_invoice_and_stock(): void
    {
        $product = $this->product();
        $before = $product->stock;
        $this->addToCart(3);
        $res = $this->post('/checkout', ['customer_name' => 'Budi Santoso', 'nik' => '3202011001900001', 'phone' => '081311110001', 'wa_consent' => '1']);
        $order = Order::firstOrFail();
        $res->assertRedirect(route('pay.show', [$order->order_number, $order->access_token]));
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('online', $order->channel);
        $this->assertNotNull($order->payment->qr_string);

        // NIK terenkripsi di database
        $c = Customer::firstOrFail();
        $this->assertNotSame('3202011001900001', $c->getRawOriginal('nik'));
        $this->assertSame('0001', $c->nik_last4);
        $this->assertTrue($c->wa_consent);

        // stok belum berkurang sebelum lunas
        $this->assertSame($before, $product->fresh()->stock);
        $this->get(route('pay.show', [$order->order_number, $order->access_token]))->assertOk()->assertSee('QRIS');
        // invoice belum tersedia sebelum lunas
        $this->get(route('invoice.public', [$order->order_number, $order->access_token]))->assertNotFound();

        // bayar (simulasi demo)
        $this->post(route('pay.simulate', [$order->order_number, $order->access_token]))->assertRedirect();
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($before - 3, $product->fresh()->stock);
        $this->assertNotNull($order->invoice);
        $this->assertDatabaseHas('transactions', ['order_id' => $order->id, 'status' => 'success']);

        // idempotent
        $this->post(route('pay.simulate', [$order->order_number, $order->access_token]));
        $this->assertSame($before - 3, $product->fresh()->stock);

        $this->get(route('invoice.public', [$order->order_number, $order->access_token]))->assertOk()->assertSee($order->invoice->invoice_number);
        $pdf = $this->get(route('invoice.public.pdf', [$order->order_number, $order->access_token]));
        $pdf->assertOk();
        $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('/Subtype /Image', $pdf->getContent());   // logo Hanura + GPH + GPN tertanam
        // token salah ditolak
        $this->get(route('invoice.public', [$order->order_number, 'salah']))->assertNotFound();
    }

    public function test_webhook_signature_is_verified(): void
    {
        config(['hanura.payment.driver' => 'midtrans', 'hanura.payment.server_key' => 'SB-KEY']);
        $this->addToCartDirect();
        $order = Order::firstOrFail();
        $payload = ['order_id' => $order->order_number, 'status_code' => '200', 'gross_amount' => number_format($order->grand_total, 2, '.', ''), 'transaction_status' => 'settlement', 'transaction_id' => 'TX1'];

        $this->postJson('/payment/webhook/midtrans', $payload + ['signature_key' => 'palsu'])->assertStatus(403);
        $this->assertSame('pending', $order->fresh()->payment_status);

        $sig = hash('sha512', $payload['order_id'] . '200' . $payload['gross_amount'] . 'SB-KEY');
        $this->postJson('/payment/webhook/midtrans', $payload + ['signature_key' => $sig])->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
    }

    public function test_webhook_rejects_wrong_amount(): void
    {
        config(['hanura.payment.driver' => 'midtrans', 'hanura.payment.server_key' => 'SB-KEY']);
        $this->addToCartDirect();
        $order = Order::firstOrFail();
        $payload = ['order_id' => $order->order_number, 'status_code' => '200', 'gross_amount' => '1.00', 'transaction_status' => 'settlement'];
        $sig = hash('sha512', $payload['order_id'] . '200' . '1.00' . 'SB-KEY');
        $this->postJson('/payment/webhook/midtrans', $payload + ['signature_key' => $sig])->assertOk();
        $this->assertSame('pending', $order->fresh()->payment_status);
    }

    protected function addToCartDirect(): void
    {
        $svc = app(\App\Services\OrderService::class);
        $priced = $svc->priceLines([$this->product()->id => 1], 0, 'online');
        $svc->create($priced, ['channel' => 'online', 'customer_name' => 'X', 'payment_method_id' => \App\Models\PaymentMethod::idFor('qris'), 'expires_at' => now()->addMinutes(15)], 'HN');
    }

    public function test_order_history_requires_otp_and_hides_others(): void
    {
        // pembeli A
        $this->addToCart(1);
        $this->post('/checkout', ['customer_name' => 'Budi Santoso', 'nik' => '3202011001900001', 'phone' => '081311110001']);
        $a = Order::firstOrFail();
        $this->post(route('pay.simulate', [$a->order_number, $a->access_token]));
        $this->flushSession();

        // pembeli B
        $this->addToCart(1);
        $this->post('/checkout', ['customer_name' => 'Siti Aminah', 'nik' => '3202015505920002', 'phone' => '081311110002']);
        $this->flushSession();

        // salah nama -> tidak ditemukan
        $this->post('/riwayat/cari', ['name' => 'Orang Lain', 'nik' => '3202011001900001'])->assertSessionHas('error');
        // hasil tanpa OTP ditolak
        $this->get('/riwayat/hasil')->assertRedirect(route('history.form'));

        $this->post('/riwayat/cari', ['name' => 'budi santoso', 'nik' => '3202011001900001'])->assertRedirect(route('history.verify'));
        $code = session('history_demo_code');
        $this->assertNotEmpty($code);
        $this->post('/riwayat/verifikasi', ['code' => '000000'])->assertSessionHas('error');
        $this->post('/riwayat/verifikasi', ['code' => $code])->assertRedirect(route('history.result'));
        $this->get('/riwayat/hasil')->assertOk()->assertSee($a->invoice->invoice_number)->assertDontSee('Siti Aminah')->assertDontSee('3202011001900001');
    }
}
