<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    // Segera ganti password ini sebelum atau tepat setelah deploy ke hosting
    public const PASSWORD = 'Hanura@2026!';

    public function run(): void
    {
        $role = fn (string $name) => Role::where('name', $name)->value('id');

        User::updateOrCreate([
            'email' => 'admin@hanura.test',
        ], [
            'role_id'   => $role('admin'),
            'name'      => 'Adi Wijaya',
            'username'  => 'admin',
            'phone'     => '6283187474308',
            'password'  => self::PASSWORD,
            'is_active' => true,
        ]);

        User::updateOrCreate([
            'email' => 'owner@hanura.test',
        ], [
            'role_id'   => $role('owner'),
            'name'      => 'Resna Oktaviana',
            'username'  => 'owner',
            'phone'     => '6283187474308',
            'password'  => self::PASSWORD,
            'is_active' => true,
        ]);
    }
}