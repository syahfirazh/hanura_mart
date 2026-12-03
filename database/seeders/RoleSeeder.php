<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admin' => 'Admin DPC', 'owner' => 'Owner', 'stokis' => 'Stokis', 'pac' => 'PAC'] as $name => $label) {
            Role::updateOrCreate(['name' => $name], ['label' => $label]);
        }
        foreach (['cash' => 'Tunai', 'qris' => 'QRIS'] as $code => $name) {
            PaymentMethod::updateOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
