<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Admin PrintHub',
            'email' => 'admin@printhub.test',
            'no_hp' => '081234567890',
            'password' => 'password',
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'no_hp' => '081234567891',
            'password' => 'password',
            'role' => 'pelanggan',
        ]);

        User::create([
            'name' => 'Siti Rahayu',
            'email' => 'siti@example.com',
            'no_hp' => '081234567892',
            'password' => 'password',
            'role' => 'pelanggan',
        ]);
    }
}
