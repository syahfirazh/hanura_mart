<?php

namespace Tests\Concerns;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RegionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\UserSeeder;

/** Menyiapkan master data + akun demo untuk setiap tes (tanpa data transaksi demo). */
trait Seeded
{
    protected function seedBase(): void
    {
        $this->seed([RoleSeeder::class, RegionSeeder::class, UserSeeder::class, CatalogSeeder::class]);
    }

    protected function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    protected function product(string $sku = 'HN-BRS-001'): Product
    {
        return Product::where('sku', $sku)->firstOrFail();
    }

    protected function pacProduct(?string $sku = null): Product
    {
        if ($sku) {
            $p = Product::where('sku', $sku)->firstOrFail();
            $p->forceFill(['is_active' => true, 'sell_pac' => true])->save();
            return $p;
        }

        $p = Product::where('is_active', true)->where('sell_pac', true)->first();
        if (!$p) {
            $p = $this->product();
            $p->forceFill(['is_active' => true, 'sell_pac' => true])->save();
        }
        return $p;
    }

    /** Pesanan PAC lunas (dibuat lewat service yang sama dengan alur nyata). */
    protected function paidPacOrder(string $email = 'pac@hanura.test', int $qty = 5): Order
    {
        $svc = app(OrderService::class);
        $pac = $this->u($email)->load('pacProfile');
        $p1 = $this->pacProduct('HN-BRS-001');
        $p2 = $this->pacProduct('HN-MYK-001');

        $priced = $svc->priceLines([
            $p1->id => $qty,
            $p2->id => 2,
        ], 0, 'pac');

        $o = $svc->create($priced, [
            'channel'           => 'pac',
            'user_id'           => $pac->id,
            'customer_name'     => $pac->pacProfile->pac_name,
            'customer_phone'    => $pac->pacProfile->phone,
            'payment_method_id' => PaymentMethod::idFor('qris'),
            'expires_at'        => now()->addMinutes(15),
        ], 'PAC');

        return $svc->markPaid($o, 'simulation', 'T-' . $o->id);
    }
}