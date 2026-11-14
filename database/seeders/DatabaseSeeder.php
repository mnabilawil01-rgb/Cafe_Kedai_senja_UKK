<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Akun staf. Aman dijalankan berulang (tidak menggandakan akun).
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['username' => 'manajer'],
            ['password' => 'manajer123', 'role' => 'manajer']
        );

        User::updateOrCreate(
            ['username' => 'kasir'],
            ['password' => 'kasir123', 'role' => 'kasir']
        );
    }
}