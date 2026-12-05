<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class OwnerRobbySeeder extends Seeder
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
            $ownerRoleId = User::where('email', '!=', 'robby@geraipangannurani.id')
                ->whereNotNull('role_id')
                ->orderBy('id')
                ->value('role_id');
        }

        User::updateOrCreate(
            ['email' => 'robby@geraipangannurani.id'],
            [
                'role_id'   => $ownerRoleId,
                'name'      => 'Robby',
                'username'  => 'Robby',
                'email'     => 'robby@geraipangannurani.id',
                'phone'     => '087878973985',
                'password'  => Hash::make('RobbyGPN2026!'),
                'is_active' => 1,
            ]
        );
    }
}