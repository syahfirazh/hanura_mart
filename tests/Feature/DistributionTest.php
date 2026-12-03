<?php

namespace Tests\Feature;

use App\Models\DistributionOrder;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class DistributionTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        Storage::fake('local');
    }

    public function test_full_distribution_flow_with_proof_and_stock(): void
    {
        $order = $this->paidPacOrder();
        $admin = $this->u('admin@hanura.test');
        $w1 = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis@hanura.test'))->first();
        $s1 = $w1->user;
        $s2 = $this->u('stokis2@hanura.test');

        $inactive = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis3@hanura.test'))->first();
        $this->actingAs($admin)->post(route('admin.borongan.send', $order), ['warehouse_id' => $inactive->id])->assertSessionHas('error');

        $this->post(route('admin.borongan.send', $order), ['warehouse_id' => $w1->id, 'note' => 'Prioritas'])->assertSessionHas('success');
        $d = DistributionOrder::firstOrFail();
        $this->assertSame('pending_confirmation', $d->status);
        $this->assertSame(2, $d->items()->count());
        $this->post(route('admin.borongan.send', $order), ['warehouse_id' => $w1->id])->assertSessionHas('error');

        $this->actingAs($s2)->get(route('stokis.orders.show', $d))->assertNotFound();
        $this->post(route('stokis.orders.advance', $d))->assertNotFound();

        $this->actingAs($s1)->get(route('stokis.orders.show', $d))->assertOk()->assertSee('Konfirmasi Pesanan');
        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('success');   // received
        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('success');   // processing
        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('error');
        $this->assertSame('processing', $d->fresh()->status);

        foreach ($d->items as $it) {
            $this->post(route('stokis.stock.adjust', $it->product_id), ['type' => 'in', 'quantity' => 100])->assertSessionHas('success');
        }
        $this->assertSame(100, WarehouseStock::where('warehouse_id', $w1->id)->where('product_id', $d->items->first()->product_id)->value('qty'));

        // Kasir Gudang: otomatis ke PAC, Invoice Stokis terbit & stok gudang berkurang
        $items = $d->items->map(fn ($it) => ['id' => $it->product_id, 'qty' => $it->qty])->all();
        $base = ['mode' => 'out', 'items' => $items, 'distribution_order_id' => $d->id, 'pac_user_id' => $order->user_id];
        $this->postJson(route('stokis.gudang.store'), $base)->assertOk()->assertJsonStructure(['print_url', 'number']);
        $this->assertSame('processing', $d->fresh()->status);
        $this->assertNotNull($d->fresh()->stock_deducted_at);

        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('success');   // shipping
        $this->assertSame('shipping', $d->fresh()->status);
        $first = $d->items->first();
        $this->assertSame(100 - $first->qty, WarehouseStock::where('warehouse_id', $w1->id)->where('product_id', $first->product_id)->value('qty'));
        $this->assertDatabaseHas('stock_movements', ['warehouse_id' => $w1->id, 'type' => 'distribution', 'product_id' => $first->product_id]);

        $this->post(route('stokis.orders.advance', $d))->assertSessionHas('error');
        $this->assertSame('shipping', $d->fresh()->status);
        $this->post(route('stokis.orders.advance', $d), ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertSessionHas('success');
        $d->refresh();
        $this->assertSame('delivered', $d->status);
        $this->assertSame(1, $d->proofs()->count());
        $this->assertSame('completed', $order->fresh()->fulfillment_status);
        $this->assertGreaterThanOrEqual(5, $d->histories()->count());
        Storage::disk('local')->assertExists($d->proofs->first()->path);

        $proof = $d->proofs->first();
        $this->get(route('stokis.proof', $proof))->assertOk();
        $this->actingAs($admin)->get(route('admin.proof', $proof))->assertOk();
        $this->actingAs($this->u('owner@hanura.test'))->get(route('owner.proof', $proof))->assertOk();
        $this->actingAs($s2)->get(route('stokis.proof', $proof))->assertForbidden();
        $this->actingAs($this->u('pac@hanura.test'))->get(route('stokis.proof', $proof))->assertRedirect(route('stokis.login'));
    }

    public function test_stokis_cannot_touch_other_warehouse_stock(): void
    {
        $p = $this->product();
        $this->actingAs($this->u('stokis@hanura.test'))->post(route('stokis.stock.adjust', $p), ['type' => 'in', 'quantity' => 10]);
        $this->actingAs($this->u('stokis2@hanura.test'))->post(route('stokis.stock.adjust', $p), ['type' => 'out', 'quantity' => 5])->assertSessionHas('error');
        $own = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis@hanura.test'))->first();
        $this->assertSame(10, WarehouseStock::where('warehouse_id', $own->id)->where('product_id', $p->id)->value('qty'));
    }

    public function test_cancel_and_resend(): void
    {
        $order = $this->paidPacOrder();
        $w1 = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis@hanura.test'))->first();
        $w2 = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis2@hanura.test'))->first();
        $admin = $this->actingAs($this->u('admin@hanura.test'));
        $this->post(route('admin.borongan.send', $order), ['warehouse_id' => $w1->id]);
        $d = DistributionOrder::firstOrFail();
        $this->post(route('admin.borongan.cancel', $d))->assertSessionHas('success');
        $this->assertSame('cancelled', $d->fresh()->status);
        $this->post(route('admin.borongan.send', $order), ['warehouse_id' => $w2->id])->assertSessionHas('success');
        $this->assertSame($w2->id, $d->fresh()->warehouse_id);
        $this->assertSame('pending_confirmation', $d->fresh()->status);
        $this->assertSame(1, DistributionOrder::count());
    }
}