<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;

class MenuController extends Controller
{
    // Daftar menu aktif beserta statusnya. Resep, HPP, dan margin tidak dikirim.
    public function index()
    {
        $daftarMenu = Menu::with('resep.bahan')->where('status_aktif', true)->orderBy('nama_menu')->get();

        return $daftarMenu->map(fn ($menu) => [
            'id' => $menu->id,
            'nama_menu' => $menu->nama_menu,
            'kategori' => $menu->kategori,
            'harga' => (float) $menu->harga,
            'status' => $menu->statusStok(),
            'bisa_dipesan' => $menu->statusStok() === 'Tersedia',
        ]);
    }
}