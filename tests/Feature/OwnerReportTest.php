<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\Seeded;
use Tests\TestCase;

class OwnerReportTest extends TestCase
{
    use RefreshDatabase, Seeded;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBase();
        $this->paidPacOrder('pac@hanura.test', 10);
        $this->paidPacOrder('pac@hanura.test', 3);
        $this->paidPacOrder('pac2@hanura.test', 4);
    }

    public function test_owner_sees_dashboard_ranking_and_reports(): void
    {
        $this->actingAs($this->u('owner@hanura.test'));
        $dash = $this->get('/owner')->assertOk();
        foreach (['Laba', 'Margin', 'HPP', 'Harga Modal'] as $forbidden) {
            $dash->assertDontSee($forbidden);
        }
        $this->get('/owner/ranking-pac')->assertOk()->assertSee('PAC Cibadak')->assertSee('fa-crown', false);
        $this->get('/owner/performa')->assertOk();
        $this->get('/owner/transaksi')->assertOk();
        $this->get('/owner/laporan')->assertOk()->assertSee('Total Penjualan');
        $this->get('/owner/laporan?preset=year&channel=pac&dapil_id=3')->assertOk();
        $this->getJson('/owner/api/penjualan?period=monthly')->assertOk()->assertJsonStructure(['labels', 'revenue']);
    }

    public function test_pac_ranking_is_ordered_by_total(): void
    {
        $svc = app(\App\Services\ReportService::class);
        $f = \App\Services\ReportService::resolveFilters(new \Illuminate\Http\Request(['preset' => 'month']));
        $r = $svc->pacRanking($f, 'total');
        $this->assertSame('PAC Cibadak', $r->first()->pac_name);
        $this->assertSame(1, $r->first()->rank);
        $this->assertCount(2, $r);
    }

    public function test_pdf_and_excel_exports(): void
    {
        $this->actingAs($this->u('owner@hanura.test'));
        $pdf = $this->get('/owner/laporan/pdf?preset=month');
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringEndsWith('%%EOF', trim($pdf->getContent()));
        $this->assertSame(3, substr_count($pdf->getContent(), '/Subtype /Image'));   // logo Hanura, GPH, GPN
        $xlsx = $this->get('/owner/laporan/excel?preset=month');
        $xlsx->assertOk();
        $this->assertSame('PK', file_get_contents($xlsx->baseResponse->getFile()->getPathname(), false, null, 0, 2));
        $this->get('/owner/laporan/cetak')->assertOk()->assertSee('LAPORAN PENJUALAN');
    }

    public function test_owner_is_read_only(): void
    {
        $o = \App\Models\Order::first();
        $owner = $this->actingAs($this->u('owner@hanura.test'));
        $this->post(route('admin.orders.cancel', $o))->assertRedirect(route('admin.login'));
        $this->post(route('admin.orders.status', $o), ['status' => 'completed'])->assertRedirect(route('admin.login'));
        $this->delete(route('admin.products.destroy', $this->product()))->assertRedirect(route('admin.login'));
        $this->post(route('admin.products.stock', $this->product()), ['type' => 'in', 'quantity' => 5])->assertRedirect(route('admin.login'));
        $this->post(route('admin.promos.store'), [])->assertRedirect(route('admin.login'));
        $this->post(route('admin.borongan.send', $o), [])->assertRedirect(route('admin.login'));
        $this->assertSame('paid', $o->fresh()->payment_status);
    }
}
