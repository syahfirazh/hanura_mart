<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Order;
use App\Models\Program;
use App\Models\ProgramItem;
use App\Models\ProgramPromo;
use App\Services\ProgramStockService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class ProgramTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
    }

    protected function makeProgram(array $over = []): Program
    {
        $d = District::where('name', 'Cibadak')->first();
        return Program::create($over + [
            'name' => 'Bazar Uji', 'starts_on' => today(), 'venue' => 'Lapangan Uji', 'district_id' => $d->id, 'dapil_id' => $d->dapil_id,
            'address' => 'Jl. Uji Coba No. 1, Cibadak', 'status' => 'active',
        ]);
    }

    /** Barang KHUSUS program (bukan produk toko). */
    protected function makeItem(Program $p, array $o = []): ProgramItem
    {
        $item = ProgramItem::create([
            'program_id' => $p->id, 'name' => $o['name'] ?? 'Beras Bazar 5 kg', 'unit' => 'pak', 'price' => $o['price'] ?? 50000,
            'stock' => 0, 'brought' => 0, 'is_active' => $o['is_active'] ?? true,
        ]);
        ProgramStockService::move($item, $o['stock'] ?? 100, 'initial', 'Stok awal uji');
        return $item->fresh();
    }

    protected function sell(Program $p, ProgramItem $item, string $method = 'cash', int $qty = 2)
    {
        $payload = ['items' => [['id' => $item->id, 'qty' => $qty]], 'method' => $method];
        if ($method === 'cash') {
            $payload['cash_received'] = 1000000;
        }
        return $this->postJson(route('admin.programs.pos.checkout', $p), $payload);
    }

    public function test_admin_creates_program_with_region_and_date(): void
    {
        $d = District::where('name', 'Surade')->first();
        $this->actingAs($this->u('admin@hanura.test'))->post(route('admin.programs.store'), [
            'name' => 'Bakti Sosial Surade', 'starts_on' => today()->addDays(3)->toDateString(), 'ends_on' => today()->addDays(4)->toDateString(),
            'start_time' => '09:00', 'venue' => 'Aula Kecamatan', 'district_id' => $d->id, 'address' => 'Jl. Surade Raya No. 3 Surade',
            'status' => 'active', 'pic_name' => 'Pak Asep', 'pic_phone' => '081234567890',
            'maps_url' => 'https://www.google.com/maps/place/X/@-7.35,106.55,17z',
        ])->assertRedirect();
        $p = Program::firstOrFail();
        $this->assertSame($d->dapil_id, $p->dapil_id);
        $this->assertEquals(-7.35, (float) $p->latitude);
        $this->assertSame('6281234567890', $p->pic_phone);
        $this->get(route('admin.programs.index'))->assertOk()->assertSee('Bakti Sosial Surade');
        $this->get(route('admin.programs.show', $p))->assertOk();
        $this->get(route('admin.programs.create'))->assertOk();
        $this->get(route('admin.programs.items', $p))->assertOk()->assertSee('Barang Program');
    }

    public function test_program_validation(): void
    {
        $this->actingAs($this->u('admin@hanura.test'))->post(route('admin.programs.store'), [
            'name' => 'x', 'starts_on' => '2026-05-10', 'ends_on' => '2026-05-01',
        ])->assertSessionHasErrors(['name', 'ends_on', 'venue', 'district_id', 'address']);
    }

    public function test_only_admin_manages_programs(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p);
        foreach (['pac@hanura.test', 'stokis@hanura.test', 'owner@hanura.test'] as $email) {
            $this->actingAs($this->u($email));
            $this->get(route('admin.programs.index'))->assertRedirect(route('admin.login'));
            $this->get(route('admin.programs.pos', $p))->assertRedirect(route('admin.login'));
            $this->get(route('admin.programs.items', $p))->assertRedirect(route('admin.login'));
            $this->postJson(route('admin.programs.items.store', $p), ['name' => 'X', 'unit' => 'pcs', 'price' => 1, 'stock' => 1])->assertUnauthorized();
            $this->postJson(route('admin.programs.pos.checkout', $p), [])->assertUnauthorized();
            $this->post(route('admin.programs.status', $p), ['status' => 'cancelled'])->assertRedirect(route('admin.login'));
        }
        $this->assertSame('active', $p->fresh()->status);
        $this->assertSame(1, ProgramItem::count());
    }

    // ------------------------------------------------------------------
    //  Barang program: CRUD & pemisahan dari produk toko
    // ------------------------------------------------------------------
    public function test_program_items_crud_and_stock_movements(): void
    {
        $p = $this->makeProgram();
        $this->actingAs($this->u('admin@hanura.test'));

        // tambah (JSON dari kasir) + validasi
        $this->postJson(route('admin.programs.items.store', $p), ['name' => 'a', 'unit' => '', 'price' => -1, 'stock' => 'x'])->assertStatus(422);
        $res = $this->postJson(route('admin.programs.items.store', $p), ['name' => 'Kerudung Bazar', 'unit' => 'pcs', 'price' => 35000, 'stock' => 20, 'sku' => 'KB-1', 'barcode' => '111'])->assertOk();
        $res->assertJsonPath('items.0.name', 'Kerudung Bazar')->assertJsonPath('items.0.stock', 20)->assertJsonPath('items.0.brought', 20)->assertJsonPath('products.0.price', 35000);
        $item = ProgramItem::firstOrFail();
        $this->assertDatabaseHas('program_stock_movements', ['program_item_id' => $item->id, 'type' => 'initial', 'quantity' => 20]);
        // nama ganda di program yang sama ditolak
        $this->postJson(route('admin.programs.items.store', $p), ['name' => 'Kerudung Bazar', 'unit' => 'pcs', 'price' => 1000, 'stock' => 1])->assertStatus(422);

        // ubah (harga & stok -> tercatat penyesuaian)
        $this->putJson(route('admin.programs.items.update', [$p, $item]), ['name' => 'Kerudung Bazar', 'unit' => 'pcs', 'price' => 40000, 'stock' => 15])->assertOk()->assertJsonPath('items.0.price', 40000);
        $item->refresh();
        $this->assertSame(15, $item->stock);
        $this->assertSame(20, $item->brought);                       // "dibawa" tidak berkurang karena penyesuaian turun
        $this->assertDatabaseHas('program_stock_movements', ['program_item_id' => $item->id, 'type' => 'out', 'quantity' => -5]);
        $this->putJson(route('admin.programs.items.update', [$p, $item]), ['name' => 'Kerudung Bazar', 'unit' => 'pcs', 'price' => 40000, 'stock' => 25, 'is_active' => 0])->assertOk();
        $this->assertSame(30, $item->fresh()->brought);              // tambah stok menambah "dibawa"
        $this->assertFalse($item->fresh()->is_active);
        $this->assertSame([], app(\App\Services\ProgramCatalogService::class)->products($p));   // nonaktif tidak tampil di kasir

        // form biasa dari halaman barang
        $this->post(route('admin.programs.items.store', $p), ['name' => 'Beras Bazar', 'unit' => 'pak', 'price' => 60000, 'stock' => 10])->assertSessionHas('success');
        $this->get(route('admin.programs.items', $p))->assertOk()->assertSee('Beras Bazar')->assertSee('Kerudung Bazar');

        // hapus: belum pernah terjual -> terhapus permanen
        $this->deleteJson(route('admin.programs.items.destroy', [$p, $item]))->assertOk();
        $this->assertNull(ProgramItem::withTrashed()->find($item->id));
    }

    public function test_program_items_are_isolated_from_store_products_and_other_programs(): void
    {
        $store = $this->product();                                   // Beras Premium Pulen 5 kg (produk toko)
        $storeStock = $store->stock;
        $a = $this->makeProgram(['name' => 'Program A']);
        $b = $this->makeProgram(['name' => 'Program B']);
        $itemA = $this->makeItem($a, ['name' => 'Barang Khusus Bazar A']);
        $this->actingAs($this->u('admin@hanura.test'));

        // kasir program hanya memuat barang program, bukan produk toko
        $page = $this->get(route('admin.programs.pos', $a))->assertOk();
        $page->assertSee('Barang Khusus Bazar A')->assertDontSee('Beras Premium Pulen 5 kg');
        $this->getJson(route('admin.programs.pos.items', $b))->assertOk()->assertJsonCount(0, 'products');   // program B kosong
        // toko online tidak melihat barang program
        $this->get('/katalog')->assertOk()->assertDontSee('Barang Khusus Bazar A');
        // id yang bukan barang program ini (mis. produk toko) tidak bisa dijual di kasir program
        $this->postJson(route('admin.programs.pos.checkout', $a), ['items' => [['id' => 99999, 'qty' => 1]], 'method' => 'cash', 'cash_received' => 500000])->assertStatus(422);
        // barang program A tidak bisa dijual di program B
        $this->postJson(route('admin.programs.pos.checkout', $b), ['items' => [['id' => $itemA->id, 'qty' => 1]], 'method' => 'cash', 'cash_received' => 500000])->assertStatus(422);
        $this->assertSame(0, Order::count());

        // penjualan program tidak menyentuh stok toko; mengurangi stok barang program
        $this->sell($a, $itemA, 'cash', 3)->assertOk();
        $this->assertSame($storeStock, $store->fresh()->stock);
        $this->assertSame(97, $itemA->fresh()->stock);
        $o = Order::firstOrFail();
        $line = $o->items->first();
        $this->assertSame($itemA->id, $line->program_item_id);
        $this->assertNull($line->product_id);
        $this->assertSame('Barang Khusus Bazar A', $line->product_name);
        $this->assertDatabaseHas('program_stock_movements', ['program_item_id' => $itemA->id, 'type' => 'sale', 'quantity' => -3]);
        $this->assertDatabaseMissing('stock_movements', ['reference_type' => 'order', 'reference_id' => $o->id]);

        // POS toko biasa & produk online tidak terpengaruh barang program
        $this->postJson('/admin/pos/checkout', ['items' => [['id' => $store->id, 'qty' => 1]], 'method' => 'cash', 'cash_received' => 500000])->assertOk();
        $this->assertSame($storeStock - 1, $store->fresh()->stock);
        $this->assertSame(97, $itemA->fresh()->stock);

        // laporan umum tidak memuat penjualan program
        $f = ReportService::resolveFilters(new Request(['preset' => 'month']));
        $sum = app(ReportService::class)->summary($f);
        $this->assertSame(1, $sum['transactions']);
        $this->assertSame(1, $sum['by_channel']['pos']['tx']);
    }

    public function test_inactive_or_insufficient_items_cannot_be_sold_and_sold_items_are_archived(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p, ['stock' => 5]);
        $off = $this->makeItem($p, ['name' => 'Barang Nonaktif', 'is_active' => false]);
        $this->actingAs($this->u('admin@hanura.test'));
        $this->sell($p, $off, 'cash', 1)->assertStatus(422);
        $this->sell($p, $item, 'cash', 6)->assertStatus(422);        // stok hanya 5
        $this->sell($p, $item, 'cash', 5)->assertOk();
        $this->assertSame(0, $item->fresh()->stock);
        $this->sell($p, $item, 'cash', 1)->assertStatus(422);        // habis

        // dihapus setelah terjual -> diarsipkan, riwayat tetap utuh
        $this->deleteJson(route('admin.programs.items.destroy', [$p, $item]))->assertOk();
        $this->assertSoftDeleted('program_items', ['id' => $item->id]);
        $this->assertDatabaseHas('order_items', ['program_item_id' => $item->id, 'product_name' => 'Beras Bazar 5 kg']);
        $s = app(\App\Services\ProgramReportService::class)->summary($p);
        $this->assertSame(5, $s['items_sold']);
        $this->assertEquals(5, $s['products']->first()->qty);
    }

    // ------------------------------------------------------------------
    //  Kasir program
    // ------------------------------------------------------------------
    public function test_program_cashier_cash_sale_creates_program_invoice(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p);
        $this->actingAs($this->u('admin@hanura.test'))->get(route('admin.programs.pos', $p))->assertOk()->assertSee('Kasir Program');
        $this->sell($p, $item)->assertOk()->assertJsonPath('status', 'paid');
        $o = Order::firstOrFail();
        $this->assertSame('program', $o->channel);
        $this->assertSame($p->id, $o->program_id);
        $this->assertSame(100000, (int) $o->grand_total);
        $this->assertStringStartsWith('INV-PRG-', $o->invoice->invoice_number);
        $this->assertStringStartsWith('PRG-', $o->order_number);
        $this->get(route('admin.programs.pos.receipt', [$p, $o]))->assertOk()->assertSee('Bazar Uji')->assertSee('Beras Bazar 5 kg');
        $this->get(route('admin.orders.invoice', $o))->assertOk();
    }

    public function test_program_qris_flow_with_simulation(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p);
        $this->actingAs($this->u('admin@hanura.test'));
        $res = $this->sell($p, $item, 'qris')->assertOk()->assertJsonPath('status', 'pending');
        $o = Order::firstOrFail();
        $this->assertSame('pending', $o->payment_status);
        $this->assertSame(100, $item->fresh()->stock);               // stok belum berkurang sebelum lunas
        $this->assertNotEmpty($res->json('simulate_url'));
        $this->getJson(route('admin.programs.pos.status', [$p, $o]))->assertOk()->assertJsonPath('status', 'pending');
        $this->postJson(route('admin.programs.pos.simulate', [$p, $o]))->assertOk()->assertJsonPath('status', 'paid');
        $this->assertSame('paid', $o->fresh()->payment_status);
        $this->assertSame(98, $item->fresh()->stock);
    }

    public function test_cashier_closed_unless_program_active_and_cannot_cross_programs(): void
    {
        $draft = $this->makeProgram(['status' => 'draft', 'name' => 'Draft']);
        $di = $this->makeItem($draft);
        $this->actingAs($this->u('admin@hanura.test'));
        $this->get(route('admin.programs.pos', $draft))->assertRedirect(route('admin.programs.show', $draft));
        $this->sell($draft, $di)->assertStatus(422);
        $this->assertSame(0, Order::count());

        $a = $this->makeProgram(['name' => 'A']);
        $b = $this->makeProgram(['name' => 'B']);
        $ia = $this->makeItem($a);
        $this->sell($a, $ia, 'qris');
        $o = Order::firstOrFail();
        $this->getJson(route('admin.programs.pos.status', [$b, $o]))->assertNotFound();
        $this->postJson(route('admin.programs.pos.simulate', [$b, $o]))->assertNotFound();
        $this->postJson('/admin/pos/checkout', ['items' => [['id' => $this->product()->id, 'qty' => 1]], 'method' => 'qris'])->assertOk();
        $pos = Order::where('channel', 'pos')->firstOrFail();
        $this->getJson(route('admin.programs.pos.status', [$a, $pos]))->assertNotFound();
    }

    public function test_status_rules_and_delete_protection(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p);
        $this->actingAs($this->u('admin@hanura.test'));
        $this->sell($p, $item, 'qris');
        $this->post(route('admin.programs.status', $p), ['status' => 'finished'])->assertSessionHas('error');
        $o = Order::firstOrFail();
        $this->postJson(route('admin.programs.pos.cancel', [$p, $o]))->assertOk();
        $this->post(route('admin.programs.status', $p), ['status' => 'finished'])->assertSessionHas('success');
        $this->assertSame('finished', $p->fresh()->status);
        $this->delete(route('admin.programs.destroy', $p))->assertSessionHas('error');
        $this->assertNotNull(Program::find($p->id));
        $empty = $this->makeProgram(['name' => 'Kosong']);
        $this->delete(route('admin.programs.destroy', $empty))->assertRedirect(route('admin.programs.index'));
        $this->assertNull(Program::find($empty->id));
    }

    // ------------------------------------------------------------------
    //  Promo program (menempel pada barang program)
    // ------------------------------------------------------------------
    public function test_program_promo_crud_and_pricing_is_isolated(): void
    {
        $p = $this->makeProgram();
        $other = $this->makeProgram(['name' => 'Program Lain']);
        $item = $this->makeItem($p);                                  // Rp 50.000
        $otherItem = $this->makeItem($other, ['name' => 'Barang Program Lain']);
        $store = $this->product();
        $this->actingAs($this->u('admin@hanura.test'));

        // validasi
        $this->postJson(route('admin.programs.promos.store', $p), ['program_item_id' => $item->id, 'type' => 'percent', 'value' => 150])->assertStatus(422);
        $this->postJson(route('admin.programs.promos.store', $p), ['program_item_id' => $item->id, 'type' => 'nominal', 'value' => 60000])->assertStatus(422);
        // barang toko / barang program lain tidak bisa diberi promo di program ini
        $this->postJson(route('admin.programs.promos.store', $p), ['program_item_id' => $store->id + 9999, 'type' => 'percent', 'value' => 10])->assertStatus(422);
        $this->postJson(route('admin.programs.promos.store', $p), ['program_item_id' => $otherItem->id, 'type' => 'percent', 'value' => 10])->assertStatus(422);

        $res = $this->postJson(route('admin.programs.promos.store', $p), ['program_item_id' => $item->id, 'type' => 'percent', 'value' => 10, 'note' => 'Bazar'])->assertOk();
        $res->assertJsonPath('promos.0.label', '10%')->assertJsonPath('promos.0.promo_price', 45000);
        $row = collect($res->json('products'))->firstWhere('id', $item->id);
        $this->assertSame(45000, $row['final_price']);
        $promo = ProgramPromo::firstOrFail();

        // tidak bocor ke program lain / toko
        $this->assertSame(50000, collect(app(\App\Services\ProgramCatalogService::class)->products($other))->firstWhere('id', $otherItem->id)['final_price']);
        $this->assertSame(72000, $store->fresh()->load('promotions')->final_price);

        // penjualan memakai harga promo
        $this->sell($p, $item, 'cash', 2)->assertOk();
        $o = Order::firstOrFail();
        $this->assertSame(90000, (int) $o->grand_total);
        $this->assertSame(10000, (int) $o->discount_total);

        // ubah, nonaktifkan, hapus
        $this->putJson(route('admin.programs.promos.update', [$p, $promo]), ['type' => 'nominal', 'value' => 2000])->assertOk()->assertJsonPath('promos.0.promo_price', 48000);
        $this->postJson(route('admin.programs.promos.toggle', [$p, $promo]))->assertOk()->assertJsonPath('promos.0.is_active', false);
        $this->postJson(route('admin.programs.promos.toggle', [$p, $promo]))->assertOk();
        $this->putJson(route('admin.programs.promos.update', [$other, $promo]), ['type' => 'percent', 'value' => 5])->assertNotFound();
        $this->deleteJson(route('admin.programs.promos.destroy', [$p, $promo]))->assertOk()->assertJsonCount(0, 'promos');
        $this->assertSame(90000, (int) $o->fresh()->grand_total);    // transaksi lama tetap utuh
        // form biasa dari halaman program
        $this->post(route('admin.programs.promos.store', $p), ['program_item_id' => $item->id, 'type' => 'percent', 'value' => 5])->assertSessionHas('success');
        $this->get(route('admin.programs.show', $p))->assertOk()->assertSee('Promo Program')->assertSee('Barang Program');
    }

    public function test_admin_can_cancel_program_transaction_and_program_stock_returns(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p);
        $store = $this->product();
        $storeStock = $store->stock;
        $this->actingAs($this->u('admin@hanura.test'));
        $this->sell($p, $item, 'cash', 4)->assertOk();
        $o = Order::firstOrFail();
        $this->assertSame(96, $item->fresh()->stock);
        $this->post(route('admin.programs.orders.cancel', [$p, $o]), ['reason' => 'Salah input'])->assertSessionHas('success');
        $this->assertSame('refunded', $o->fresh()->payment_status);
        $this->assertSame(100, $item->fresh()->stock);               // stok barang program kembali
        $this->assertSame($storeStock, $store->fresh()->stock);      // stok toko tidak tersentuh
        $this->assertDatabaseHas('program_stock_movements', ['program_item_id' => $item->id, 'type' => 'return', 'quantity' => 4]);
        $this->assertSame(0, app(\App\Services\ProgramReportService::class)->summary($p)['transactions']);
        $other = $this->makeProgram(['name' => 'Lain']);
        $this->post(route('admin.programs.orders.cancel', [$other, $o]))->assertNotFound();
    }

    // ------------------------------------------------------------------
    //  Laporan owner
    // ------------------------------------------------------------------
    public function test_owner_sees_program_report_with_items_and_promos_but_no_charts(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p, ['stock' => 40]);
        $this->actingAs($this->u('admin@hanura.test'));
        $this->postJson(route('admin.programs.promos.store', $p), ['program_item_id' => $item->id, 'type' => 'percent', 'value' => 10]);
        $this->sell($p, $item, 'cash', 2)->assertOk();
        $this->sell($p, $item, 'cash', 3)->assertOk();
        $other = $this->makeProgram(['name' => 'Program Lain']);

        $this->actingAs($this->u('owner@hanura.test'));
        $this->get(route('owner.programs.index'))->assertOk()->assertSee('Bazar Uji')->assertSee('Program Lain')->assertDontSee('<canvas', false);
        $show = $this->get(route('owner.programs.show', $p))->assertOk()
            ->assertSee('Total Pendapatan')->assertSee('Rincian Produk Terjual')->assertSee('Promo Program')->assertSee('Dibawa, Terjual, Sisa')->assertDontSee('<canvas', false);
        $show->assertSee(\App\Support\Fmt::rp(45000 * 5))->assertSee(\App\Support\Fmt::rp(5000 * 5));   // pendapatan & potongan promo
        $this->get(route('owner.programs.show', $other))->assertOk()->assertSee('Belum ada produk terjual');
        $this->get(route('owner.orders.invoice', Order::first()))->assertOk();
        $s = app(\App\Services\ProgramReportService::class)->summary($p);
        $this->assertSame(5, $s['stock']->first()->sold);
        $this->assertSame(35, $s['stock']->first()->left);
        $this->assertSame(40, $s['stock']->first()->brought);
        // hanya-lihat
        $this->post(route('admin.programs.store'), [])->assertRedirect(route('admin.login'));
        $this->postJson(route('admin.programs.items.store', $p), ['name' => 'X', 'unit' => 'pcs', 'price' => 1, 'stock' => 1])->assertUnauthorized();
        $this->postJson(route('admin.programs.promos.store', $p), ['program_item_id' => $item->id, 'type' => 'percent', 'value' => 50])->assertUnauthorized();
        $this->delete(route('admin.programs.destroy', $other))->assertRedirect(route('admin.login'));
        $this->get(route('admin.programs.pos', $p))->assertRedirect(route('admin.login'));
        $this->assertSame(10, ProgramPromo::first()->value);
    }

    public function test_program_report_summary_numbers(): void
    {
        $p = $this->makeProgram();
        $item = $this->makeItem($p);
        $this->actingAs($this->u('admin@hanura.test'));
        $this->sell($p, $item, 'cash', 2);
        $this->sell($p, $item, 'qris', 1);
        $o = Order::where('payment_method_id', \App\Models\PaymentMethod::idFor('qris'))->first();
        $this->postJson(route('admin.programs.pos.simulate', [$p, $o]));
        $s = app(\App\Services\ProgramReportService::class)->summary($p);
        $this->assertSame(2, $s['transactions']);
        $this->assertSame(3, $s['items_sold']);
        $this->assertSame(1, $s['cash']['tx']);
        $this->assertSame(1, $s['qris']['tx']);
        $this->assertSame($s['revenue'], $s['cash']['revenue'] + $s['qris']['revenue']);
        $this->assertSame(150000, $s['revenue']);
    }
}
