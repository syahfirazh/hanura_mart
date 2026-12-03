<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class PosAndAdminTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    public function test_pos_cash_sale_reduces_stock_and_creates_receipt(): void
    {
        $p = $this->product();
        $before = $p->stock;
        $this->actingAs($this->u('admin@hanura.test'))->get('/admin/pos')->assertOk();
        $res = $this->postJson('/admin/pos/checkout', ['items' => [['id' => $p->id, 'qty' => 2]], 'method' => 'cash', 'cash_received' => 500000]);
        $res->assertOk();
        $order = Order::firstOrFail();
        $this->assertSame('pos', $order->channel);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($before - 2, $p->fresh()->stock);
        $this->assertGreaterThan(0, $order->change_amount);
        $this->assertNotNull($order->invoice);
        $this->get(route('admin.pos.receipt', $order))->assertOk();
    }

    public function test_pos_rejects_insufficient_cash_and_online_only_product(): void
    {
        $p = $this->product();
        $this->actingAs($this->u('admin@hanura.test'))->postJson('/admin/pos/checkout', ['items' => [['id' => $p->id, 'qty' => 2]], 'method' => 'cash', 'cash_received' => 1000])->assertStatus(422);
        $this->assertSame(0, Order::count());
        $p->update(['sell_offline' => false]);
        $this->postJson('/admin/pos/checkout', ['items' => [['id' => $p->id, 'qty' => 1]], 'method' => 'cash', 'cash_received' => 500000])->assertStatus(422);
    }

    public function test_pos_qris_is_pending_until_paid(): void
    {
        $p = $this->product();
        $this->actingAs($this->u('admin@hanura.test'))->postJson('/admin/pos/checkout', ['items' => [['id' => $p->id, 'qty' => 1]], 'method' => 'qris'])->assertOk();
        $o = Order::firstOrFail();
        $this->assertSame('pending', $o->payment_status);
        $this->postJson(route('admin.pos.simulate', $o))->assertOk();
        $this->assertSame('paid', $o->fresh()->payment_status);
    }

    public function test_admin_product_crud_and_soft_delete(): void
    {
        $admin = $this->actingAs($this->u('admin@hanura.test'));
        $cat = \App\Models\Category::first();
        $this->post('/admin/produk', [
            'category_id' => $cat->id, 'name' => 'Produk Uji', 'unit' => 'pcs', 'price' => 10000, 'stock' => 5, 'min_stock' => 2,
            'is_active' => '1', 'sell_online' => '1', 'sell_offline' => '',
        ])->assertRedirect();
        $p = \App\Models\Product::where('name', 'Produk Uji')->firstOrFail();
        $this->assertTrue($p->sell_online);
        $this->assertFalse($p->sell_offline);
        $this->get('/katalog')->assertSee('Produk Uji');
        // produk dengan riwayat -> soft delete
        $svc = app(\App\Services\OrderService::class);
        $o = $svc->create($svc->priceLines([$p->id => 1], 0, 'online'), ['channel' => 'online', 'customer_name' => 'X'], 'HN');
        $this->delete(route('admin.products.destroy', $p))->assertRedirect();
        $this->assertSoftDeleted('products', ['id' => $p->id]);
        $this->assertDatabaseHas('order_items', ['order_id' => $o->id, 'product_name' => 'Produk Uji']);
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs($this->u('admin@hanura.test'));
        foreach (['/admin', '/admin/produk', '/admin/kategori', '/admin/promo', '/admin/stok', '/admin/transaksi', '/admin/pelanggan', '/admin/program', '/admin/program/buat', '/admin/pac', '/admin/data-warga', '/admin/borongan', '/admin/stokis', '/admin/whatsapp', '/admin/laporan', '/admin/pengaturan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_whatsapp_queue_respects_consent(): void
    {
        $c1 = \App\Models\Customer::create(['name' => 'Setuju', 'nik' => '3202011001900001', 'nik_hash' => \App\Models\Customer::hashNik('3202011001900001'), 'nik_last4' => '0001', 'phone' => '6281311110001', 'wa_consent' => true]);
        \App\Models\Customer::create(['name' => 'Tidak', 'nik' => '3202011001900002', 'nik_hash' => \App\Models\Customer::hashNik('3202011001900002'), 'nik_last4' => '0002', 'phone' => '6281311110002', 'wa_consent' => false]);
        $this->actingAs($this->u('admin@hanura.test'));
        $this->postJson('/admin/whatsapp/pratinjau', ['target' => 'customers'])->assertOk()->assertJsonPath('count', 1);
        $this->post('/admin/whatsapp/kirim', ['target' => 'customers', 'body' => 'Promo beras hemat!'])->assertRedirect();
        $m = \App\Models\WhatsappMessage::firstOrFail();
        $this->assertSame(1, $m->total);
        $r = $m->recipients()->first();
        $this->assertSame($c1->id, $r->customer_id);
        $this->assertSame('simulated', $r->status);             // queue sync + driver log (demo)
        $this->assertSame(1, $m->fresh()->sent_count);
        // opt-out menghentikan pesan berikutnya
        $this->post(route('admin.customers.revoke', $c1));
        $this->postJson('/admin/whatsapp/pratinjau', ['target' => 'customers'])->assertJsonPath('count', 0);
        $this->post('/admin/whatsapp/kirim', ['target' => 'customers', 'body' => 'x'])->assertSessionHas('error');
    }
}
