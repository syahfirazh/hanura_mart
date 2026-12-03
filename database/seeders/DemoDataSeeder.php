<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Warga;
use App\Models\WargaImport;
use App\Services\DistributionService;
use App\Services\OrderService;
use App\Services\StockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data contoh agar semua dashboard & laporan terisi. Seluruhnya dibuat lewat service
 * yang sama dengan alur sungguhan (bukan angka palsu langsung di tabel).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (Order::count() > 0) {
            return;
        }
        $orders = app(OrderService::class);
        $admin = User::where('email', 'admin@hanura.test')->first();
        $kasir = User::where('email', 'admin2@hanura.test')->first();
        $sku = fn ($s) => Product::where('sku', $s)->value('id');

        // Stok gudang stokis aktif
        foreach (Warehouse::whereHas('user', fn ($u) => $u->where('is_active', true))->get() as $w) {
            DB::transaction(function () use ($w) {
                foreach (Product::all() as $p) {
                    StockService::moveWarehouse($w, $p, 150, 'in', 'Stok awal gudang (demo)', null, null, $w->user_id);
                }
            });
        }

        // Pembeli umum (online)
        $people = [['Budi Santoso', '3202011001900001', '081311110001'], ['Siti Aminah', '3202015505920002', '081311110002'], ['Agus Salim', '3202012003850003', '081311110003'], ['Dewi Lestari', '3202014408950004', '081311110004']];
        $n = 0;
        foreach ($people as $i => [$name, $nik, $phone]) {
            $c = Customer::create(['name' => $name, 'nik' => $nik, 'nik_hash' => Customer::hashNik($nik), 'nik_last4' => substr($nik, -4), 'phone' => $phone, 'wa_consent' => $i < 3, 'wa_consent_at' => $i < 3 ? now() : null]);
            for ($k = 0; $k < 2; $k++) {
                $n++;
                $priced = $orders->priceLines([$sku('HN-BRS-001') => 1 + $k, $sku('HN-MYK-001') => 1, $sku('HN-GLA-001') => 2], 0, 'online');
                $o = $orders->create($priced, ['channel' => 'online', 'customer_id' => $c->id, 'customer_name' => $name, 'customer_phone' => $phone, 'payment_method_id' => PaymentMethod::idFor('qris'), 'expires_at' => now()->addMinutes(15)], 'HN');
                $orders->markPaid($o, 'simulation', 'DEMO-' . $n);
                $this->backdate($o, 1 + ($n * 3) % 25);
            }
        }

        // POS kasir (tunai & QRIS)
        foreach ([[1, 'cash'], [2, 'cash'], [3, 'qris'], [4, 'cash']] as [$i, $m]) {
            $priced = $orders->priceLines([$sku('HN-MNM-001') => $i, $sku('HN-TPG-002') => 1, $sku('HN-PRO-001') => 1], 0, 'pos');
            $o = $orders->create($priced, ['channel' => 'pos', 'cashier_id' => ($i % 2 ? $admin : $kasir)->id, 'customer_name' => 'Pelanggan Toko', 'payment_method_id' => PaymentMethod::idFor($m)], 'POS');
            $extra = $m === 'cash' ? ['cash_received' => (int) (ceil($priced['total'] / 50000) * 50000), 'change_amount' => (int) (ceil($priced['total'] / 50000) * 50000) - $priced['total']] : [];
            $orders->markPaid($o, $m === 'cash' ? 'cash' : 'simulation', null, [], $extra);
            $this->backdate($o, $i * 2);
        }

        // Borongan PAC
        $dist = app(DistributionService::class);
        $wh = app(\App\Services\WarehouseService::class);
        $stokis1 = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis@hanura.test'))->first();
        $stokis2 = Warehouse::whereHas('user', fn ($u) => $u->where('email', 'stokis2@hanura.test'))->first();
        $this->warehouseDemo($stokis1);
        $plan = [['pac@hanura.test', 3, 40], ['pac@hanura.test', 2, 25], ['pac2@hanura.test', 2, 30], ['pac3@hanura.test', 1, 15]];
        foreach ($plan as $j => [$email, $times, $qty]) {
            $pac = User::where('email', $email)->with('pacProfile')->first();
            $import = WargaImport::where('user_id', $pac->id)->first() ?? $this->makeImport($pac);
            for ($t = 0; $t < $times; $t++) {
                $priced = $orders->priceLines([$sku('HN-BRS-001') => $qty, $sku('HN-MYK-001') => $qty, $sku('HN-GLA-001') => (int) ($qty / 2)], 0, 'pac');
                $o = $orders->create($priced, ['channel' => 'pac', 'user_id' => $pac->id, 'warga_import_id' => $import->id, 'customer_name' => $pac->pacProfile->pac_name, 'customer_phone' => $pac->pacProfile->phone, 'shipping_address' => $pac->pacProfile->address, 'payment_method_id' => PaymentMethod::idFor('qris'), 'expires_at' => now()->addMinutes(15)], 'PAC');
                $orders->markPaid($o, 'simulation', 'DEMO-PAC-' . $j . $t);
                $this->backdate($o, 2 + $j * 4 + $t * 3);
                // contoh status distribusi bervariasi
                if ($j === 0 && $t === 0) {
                    $d = $dist->send($o, $stokis1, $admin, 'Mohon prioritas, stok tersedia.');
                    $dist->advance($d, $stokis1->user, null, 'Pesanan diterima.');
                    $dist->advance($d->fresh(), $stokis1->user, null, 'Sedang disiapkan.');
                } elseif ($j === 2) {
                    $dist->send($o, $stokis2, $admin);
                }
            }
        }
    }

    protected function warehouseDemo(Warehouse $w): void
    {
        $wh = app(\App\Services\WarehouseService::class);
        $pid = Product::where('sku', 'HN-BRS-001')->value('id');
        $wh->issue($w, $w->user, ['mode' => 'in', 'items' => [['id' => $pid, 'qty' => 40]], 'source_note' => 'Kiriman DPC (contoh)']);
        $wh->issue($w, $w->user, ['mode' => 'out', 'items' => [['id' => $pid, 'qty' => 10]], 'destination_type' => 'dpc', 'note' => 'Contoh kiriman ke DPC']);
    }

    protected function makeImport(User $pac): WargaImport
    {
        $import = WargaImport::create(['user_id' => $pac->id, 'original_name' => 'daftar-warga-demo.xlsx', 'stored_path' => 'warga/demo-' . $pac->id . '.xlsx', 'file_type' => 'xlsx', 'status' => 'confirmed', 'total_rows' => 5, 'valid_rows' => 5, 'confirmed_at' => now()]);
        for ($i = 1; $i <= 5; $i++) {
            $nik = '32020' . str_pad((string) ($pac->id * 100 + $i), 11, '0', STR_PAD_LEFT);
            Warga::create(['pac_user_id' => $pac->id, 'warga_import_id' => $import->id, 'name' => 'Warga Contoh ' . $i . ' (' . Str::before($pac->pacProfile->pac_name, ' ') . ')', 'nik' => $nik, 'nik_hash' => Customer::hashNik($nik), 'nik_last4' => substr($nik, -4), 'phone' => '6281399' . $pac->id . '000' . $i, 'source' => 'daftar-warga-demo.xlsx', 'validation_status' => 'valid']);
        }
        return $import;
    }

    protected function backdate(Order $o, int $daysAgo): void
    {
        $ts = now()->subDays($daysAgo)->setTime(9 + ($o->id % 8), ($o->id * 7) % 60);
        Order::whereKey($o->id)->update(['created_at' => $ts, 'paid_at' => $ts]);
        DB::table('transactions')->where('order_id', $o->id)->update(['occurred_at' => $ts, 'created_at' => $ts]);
        DB::table('invoices')->where('order_id', $o->id)->update(['issued_at' => $ts]);
    }
}
