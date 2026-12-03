<?php

namespace Tests\Feature;

use App\Models\DistributionOrder;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\WarehouseTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class WarehouseTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected Warehouse $w1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->w1 = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis@hanura.test'))->first();
    }

    protected function stock(Warehouse $w, Product $p): int
    {
        return (int) WarehouseStock::where('warehouse_id', $w->id)->where('product_id', $p->id)->value('qty');
    }

    protected function stokis()
    {
        return $this->actingAs($this->w1->user);
    }

    protected function stockIn(int $qty, ?Product $p = null)
    {
        $p ??= $this->product();
        return $this->postJson(route('stokis.gudang.store'), [
            'mode'        => 'in',
            'items'       => [['id' => $p->id, 'qty' => $qty]],
            'source_note' => 'Kiriman DPC',
        ]);
    }

    public function test_cashier_page_and_stock_in(): void
    {
        $p = $this->product();
        $this->stokis()->get(route('stokis.gudang'))->assertOk()->assertSee('Kasir Gudang')->assertSee('Pratinjau Barang');
        $res = $this->stockIn(50)->assertOk();
        $this->assertSame(50, $this->stock($this->w1, $p));
        $tx = WarehouseTransaction::firstOrFail();
        $this->assertStringStartsWith('GD-IN-', $tx->number);
        $this->assertSame('in', $tx->type);
        $this->assertDatabaseHas('stock_movements', ['warehouse_id' => $this->w1->id, 'type' => 'in', 'quantity' => 50]);
        $this->assertSame(route('stokis.gudang.doc', $tx), $res->json('print_url'));
    }

    public function test_barang_keluar_requires_destination_and_enough_stock(): void
    {
        $p = $this->product();
        $pac = $this->u('pac@hanura.test');
        $this->stokis();
        $this->stockIn(10);
        $items = [['id' => $p->id, 'qty' => 4]];

        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => $items])->assertStatus(422)->assertJsonPath('message', 'Pilih PAC tujuan yang valid.');
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => $items, 'destination_type' => 'pac'])->assertStatus(422);
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => [['id' => $p->id, 'qty' => 999]], 'destination_type' => 'pac', 'pac_user_id' => $pac->id])->assertStatus(422);
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => [], 'destination_type' => 'pac', 'pac_user_id' => $pac->id])->assertStatus(422);
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => [['id' => 999999, 'qty' => 1]], 'destination_type' => 'pac', 'pac_user_id' => $pac->id])->assertStatus(422);

        $this->assertSame(10, $this->stock($this->w1, $p));
        $this->assertSame(1, WarehouseTransaction::count());
    }

    public function test_out_to_dpc_is_rejected_because_supply_chain_is_unidirectional(): void
    {
        $p = $this->product();
        $central = $p->stock;
        $this->stokis();
        $this->stockIn(30);

        $this->postJson(route('stokis.gudang.store'), [
            'mode'             => 'out',
            'items'            => [['id' => $p->id, 'qty' => 12]],
            'destination_type' => 'dpc',
            'note'             => 'Retur ke DPC',
        ])->assertStatus(422);

        $this->assertSame(30, $this->stock($this->w1, $p));
        $this->assertSame($central, $p->fresh()->stock);
    }

    public function test_out_to_pac_directly(): void
    {
        $p = $this->product();
        $pac = $this->u('pac@hanura.test');
        $this->stokis();
        $this->stockIn(20);
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => [['id' => $p->id, 'qty' => 5]], 'destination_type' => 'pac', 'pac_user_id' => $pac->id])->assertOk();
        $tx = WarehouseTransaction::where('type', 'out')->firstOrFail();
        $this->assertSame($pac->id, $tx->pac_user_id);
        $this->assertSame(15, $this->stock($this->w1, $p));
        $this->assertSame('PAC PAC Cibadak', $tx->fresh()->load('pac.pacProfile')->destination_label);
    }

    public function test_order_linked_partial_then_complete_and_validations(): void
    {
        $order = $this->paidPacOrder('pac@hanura.test', 10);
        $this->actingAs($this->u('admin@hanura.test'));
        $this->post(route('admin.borongan.send', $order), ['warehouse_id' => $this->w1->id]);
        $d = DistributionOrder::firstOrFail();
        $beras = $this->product();
        $minyak = $this->product('HN-MYK-001');
        $this->stokis();
        $this->stockIn(50, $beras);
        $this->stockIn(50, $minyak);

        $link = fn (array $items, $pac = null) => $this->postJson(route('stokis.gudang.store'), [
            'mode'                  => 'out',
            'items'                 => $items,
            'destination_type'      => 'pac',
            'pac_user_id'           => $pac ?? $order->user_id,
            'distribution_order_id' => $d->id,
        ]);

        $link([['id' => $beras->id, 'qty' => 5]])->assertStatus(422);
        $this->post(route('stokis.orders.advance', $d));

        $link([['id' => $beras->id, 'qty' => 11]])->assertStatus(422);
        $link([['id' => $this->product('HN-GLA-001')->id, 'qty' => 1]])->assertStatus(422);
        $link([['id' => $beras->id, 'qty' => 5]], $this->u('pac2@hanura.test')->id)->assertStatus(422);
        $this->assertNull($d->fresh()->stock_deducted_at);

        $link([['id' => $beras->id, 'qty' => 6]])->assertOk();
        $this->assertNull($d->fresh()->stock_deducted_at);
        $link([['id' => $beras->id, 'qty' => 5]])->assertStatus(422);
        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('success');
        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('error');
        $link([['id' => $beras->id, 'qty' => 4], ['id' => $minyak->id, 'qty' => 2]])->assertOk();
        $this->assertNotNull($d->fresh()->stock_deducted_at);
        $this->assertSame(40, $this->stock($this->w1, $beras));
        $this->assertSame(48, $this->stock($this->w1, $minyak));
        $this->assertSame(2, WarehouseTransaction::where('distribution_order_id', $d->id)->count());
        $this->get(route('stokis.orders.show', $d))->assertOk()->assertSee('Invoice Stokis untuk pesanan ini');
        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('success');
        $this->assertSame('shipping', $d->fresh()->status);
    }

    public function test_admin_cannot_cancel_after_stokis_prepared_goods(): void
    {
        $order = $this->paidPacOrder();
        $this->actingAs($this->u('admin@hanura.test'))->post(route('admin.borongan.send', $order), ['warehouse_id' => $this->w1->id]);
        $d = DistributionOrder::firstOrFail();
        $this->stokis()->post(route('stokis.orders.advance', $d));
        foreach ($d->items as $it) {
            $this->stockIn($it->qty, Product::find($it->product_id));
        }
        $items = $d->items->map(fn ($it) => ['id' => $it->product_id, 'qty' => $it->qty])->all();
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => $items, 'destination_type' => 'pac', 'pac_user_id' => $order->user_id, 'distribution_order_id' => $d->id])->assertOk();
        $this->actingAs($this->u('admin@hanura.test'))->post(route('admin.borongan.cancel', $d))->assertSessionHas('error');
        $this->assertSame('received', $d->fresh()->status);
    }

    public function test_invoice_stokis_html_and_pdf_with_logos_and_access_control(): void
    {
        $this->stokis();
        $this->stockIn(5);
        $tx = WarehouseTransaction::firstOrFail();
        $this->get(route('stokis.gudang.doc', $tx))->assertOk()->assertSee('INVOICE STOKIS')->assertSee($tx->number)->assertSee('GPH')->assertSee('img/brand/hanura.png', false);
        $pdf = $this->get(route('stokis.gudang.doc.pdf', $tx));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertGreaterThanOrEqual(1, substr_count($pdf->getContent(), '/Subtype /Image'));

        $this->actingAs($this->u('stokis2@hanura.test'))->get(route('stokis.gudang.doc', $tx))->assertNotFound();
        $this->get(route('stokis.gudang.doc.pdf', $tx))->assertNotFound();
        $this->actingAs($this->u('admin@hanura.test'))->get(route('admin.gudang.doc', $tx))->assertOk();
        $this->get(route('admin.gudang.doc.pdf', $tx))->assertOk();
        $this->get(route('admin.stokis.show', $this->w1->user))->assertOk()->assertSee($tx->number);
        $this->actingAs($this->u('owner@hanura.test'))->get(route('admin.gudang.doc', $tx))->assertRedirect(route('admin.login'));
        $this->actingAs($this->u('pac@hanura.test'))->get(route('stokis.gudang.doc', $tx))->assertRedirect(route('stokis.login'));
    }

    public function test_history_filters_by_destination(): void
    {
        $p = $this->product();
        $pac1 = $this->u('pac@hanura.test');
        $pac2 = $this->u('pac2@hanura.test');
        $this->stokis();
        $this->stockIn(40);
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => [['id' => $p->id, 'qty' => 3]], 'destination_type' => 'pac', 'pac_user_id' => $pac1->id])->assertOk();
        $this->postJson(route('stokis.gudang.store'), ['mode' => 'out', 'items' => [['id' => $p->id, 'qty' => 4]], 'destination_type' => 'pac', 'pac_user_id' => $pac2->id])->assertOk();

        $tx1 = WarehouseTransaction::where('pac_user_id', $pac1->id)->firstOrFail();
        $tx2 = WarehouseTransaction::where('pac_user_id', $pac2->id)->firstOrFail();

        $this->get(route('stokis.gudang.history'))->assertOk()->assertSee($tx1->number)->assertSee($tx2->number);
        $this->get(route('stokis.gudang.history', ['dest' => 'pac']))->assertSee($tx1->number)->assertSee($tx2->number);
        $this->get(route('stokis.gudang.history', ['type' => 'in']))->assertDontSee($tx1->number)->assertDontSee($tx2->number);
        $this->actingAs($this->u('stokis2@hanura.test'))->get(route('stokis.gudang.history'))->assertOk()->assertDontSee($tx1->number);
    }
}