<?php

namespace Database\Seeders;

use App\Models\Bahan;
use Illuminate\Database\Seeder;

//DatabaseSeeder:  php artisan db:seed --class=DemoSeeder
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Stok Susu UHT menjadi 0,3 liter = 300 ml
        Bahan::where('nama_bahan', 'Susu UHT')->update(['stok' => 300]);
    }
}