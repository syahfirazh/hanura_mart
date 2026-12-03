<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\ProgramItem;
use App\Models\ProgramPromo;
use App\Models\Program;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ProgramStockService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Contoh Program (event) beserta penjualan kasir program. Aman dijalankan terpisah:
 *   php artisan db:seed --class=ProgramDemoSeeder
 */
class ProgramDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Program::count() > 0) {
            return;
        }
        $admin = User::where('email', 'admin@hanura.test')->first();
        $kasir = User::where('email', 'admin2@hanura.test')->first() ?? $admin;
        if (!$admin) {
            return;
        }
        $kec = fn ($n) => District::where('name', $n)->first();

        $finished = Program::create([
            'name' => 'Bazar Pangan Murah Cicurug', 'description' => 'Bazar pangan hemat bersama warga Kecamatan Cicurug.',
            'starts_on' => today()->subDays(9), 'ends_on' => today()->subDays(8), 'start_time' => '08:00', 'end_time' => '15:00',
            'venue' => 'Lapangan Desa Cicurug', 'district_id' => $kec('Cicurug')->id, 'dapil_id' => $kec('Cicurug')->dapil_id,
            'address' => 'Jl. Raya Cicurug, Lapangan Desa Cicurug, Kec. Cicurug', 'latitude' => -6.7870, 'longitude' => 106.7870,
            'pic_name' => 'Bapak Yusuf', 'pic_phone' => '6281322220002', 'status' => 'finished', 'created_by' => $admin->id,
        ]);
        $active = Program::create([
            'name' => 'Pasar Murah Ramadhan Cibadak', 'description' => 'Paket sembako hemat untuk warga.',
            'starts_on' => today(), 'ends_on' => today()->addDay(), 'start_time' => '09:00', 'end_time' => '16:00',
            'venue' => 'Halaman Kantor Kecamatan Cibadak', 'district_id' => $kec('Cibadak')->id, 'dapil_id' => $kec('Cibadak')->dapil_id,
            'address' => 'Jl. Raya Cibadak No. 1, Kec. Cibadak', 'latitude' => -6.8890, 'longitude' => 106.7790,
            'pic_name' => 'Ibu Rina Marlina', 'pic_phone' => '6281322220001', 'status' => 'active', 'created_by' => $admin->id,
        ]);
        Program::create([
            'name' => 'Bakti Sosial Surade', 'description' => 'Rencana kegiatan bulan depan.',
            'starts_on' => today()->addDays(20), 'venue' => 'Aula Kecamatan Surade', 'district_id' => $kec('Surade')->id, 'dapil_id' => $kec('Surade')->dapil_id,
            'address' => 'Jl. Surade Raya No. 3, Kec. Surade', 'status' => 'draft', 'created_by' => $admin->id,
        ]);

        $svc = app(OrderService::class);

        // Barang KHUSUS tiap program (berbeda dari produk toko / POS) + promo program
        $catalog = [
            [$finished, [
                ['Paket Sembako Bazar', 'paket', 85000, 60], ['Beras Bazar 5 kg', 'pak', 62000, 80], ['Minyak Goreng Bazar 1 L', 'pouch', 15500, 100],
                ['Gula Bazar 1 kg', 'kg', 14000, 70], ['Kaos Program HANURA', 'pcs', 45000, 30],
            ], [['Beras Bazar 5 kg', 'percent', 10], ['Gula Bazar 1 kg', 'nominal', 2000]]],
            [$active, [
                ['Paket Hemat Ramadhan', 'paket', 99000, 50], ['Beras Bazar 5 kg', 'pak', 60000, 80], ['Telur Bazar 1 kg', 'kg', 27000, 40], ['Minyak Goreng Bazar 1 L', 'pouch', 15000, 90],
            ], [['Paket Hemat Ramadhan', 'percent', 8], ['Minyak Goreng Bazar 1 L', 'nominal', 1500]]],
        ];
        foreach ($catalog as [$prog, $rows, $promos]) {
            foreach ($rows as [$name, $unit, $price, $stock]) {
                $item = ProgramItem::create(['program_id' => $prog->id, 'name' => $name, 'unit' => $unit, 'price' => $price, 'stock' => 0, 'brought' => 0, 'is_active' => true]);
                ProgramStockService::move($item, $stock, 'initial', 'Stok awal (dibawa ke program)', null, $admin->id);
            }
            foreach ($promos as [$name, $type, $val]) {
                $it = ProgramItem::where('program_id', $prog->id)->where('name', $name)->first();
                ProgramPromo::create(['program_id' => $prog->id, 'program_item_id' => $it->id, 'type' => $type, 'value' => $val, 'is_active' => true, 'note' => 'Promo event']);
            }
        }
        $itemId = fn ($prog, $name) => ProgramItem::where('program_id', $prog->id)->where('name', $name)->value('id');

        $plans = [
            [$finished, 8, [['Beras Bazar 5 kg', 2, 'Minyak Goreng Bazar 1 L', 1], ['Gula Bazar 1 kg', 3, 'Paket Sembako Bazar', 1], ['Kaos Program HANURA', 1, 'Minyak Goreng Bazar 1 L', 2]], 8],
            [$active, 4, [['Beras Bazar 5 kg', 1, 'Minyak Goreng Bazar 1 L', 2], ['Paket Hemat Ramadhan', 1, 'Telur Bazar 1 kg', 1]], 0],
        ];
        $n = 0;
        foreach ($plans as [$program, $count, $bundles, $daysAgo]) {
            for ($i = 0; $i < $count; $i++) {
                $b = $bundles[$i % count($bundles)];
                $method = $i % 3 === 2 ? 'qris' : 'cash';
                $priced = $svc->priceProgramLines($program->id, [$itemId($program, $b[0]) => $b[1] + ($i % 2), $itemId($program, $b[2]) => $b[3]]);
                $o = $svc->create($priced, [
                    'channel' => 'program', 'program_id' => $program->id, 'cashier_id' => ($i % 2 ? $kasir : $admin)->id,
                    'customer_name' => 'Pengunjung ' . (++$n), 'payment_method_id' => PaymentMethod::idFor($method),
                ], 'PRG');
                $received = (int) (ceil($priced['total'] / 50000) * 50000);
                $svc->markPaid($o, $method === 'cash' ? 'cash' : 'simulation', null, [], $method === 'cash' ? ['cash_received' => $received, 'change_amount' => $received - $priced['total']] : []);
                $ts = ($program->ends_on && $daysAgo ? today()->subDays($daysAgo - ($i % 2)) : today())->setTime(9 + $i, 10 * ($i % 5));
                Order::whereKey($o->id)->update(['created_at' => $ts, 'paid_at' => $ts]);
                DB::table('transactions')->where('order_id', $o->id)->update(['occurred_at' => $ts, 'created_at' => $ts]);
                DB::table('invoices')->where('order_id', $o->id)->update(['issued_at' => $ts]);
            }
        }
    }
}
