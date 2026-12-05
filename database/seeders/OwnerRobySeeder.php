<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class OwnerRobySeeder extends Seeder
{
    public function run(): void
    {
        $ownerRoleId = null;

        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'name')) {
            $ownerRoleId = DB::table('roles')
                ->whereRaw('LOWER(name) = ?', ['owner'])
                ->value('id');
        }

        if (!$ownerRoleId) {
            $ownerRoleId = User::where('email', '!=', 'roby@geraipangannurani.id')
                ->whereNotNull('role_id')
                ->orderBy('id')
                ->value('role_id');
        }

        User::updateOrCreate(
            ['email' => 'roby@geraipangannurani.id'],
            [
                'role_id'   => $ownerRoleId,
                'name'      => 'Roby',
                'username'  => 'roby',
                'email'     => 'roby@geraipangannurani.id',
                'phone'     => '081200000002',
                'password'  => Hash::make('RobyGPN2026!'),
                'is_active' => 1,
            ]
        );
    }
}