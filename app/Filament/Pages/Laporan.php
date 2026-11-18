<?php

namespace App\Filament\Pages;

use App\Models\Bahan;
use App\Models\Menu;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class Laporan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $title = 'Laporan';

    protected string $view = 'laporan';

    public string $dari = '';
    public string $sampai = '';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public function mount(): void
    {
        $this->dari = now()->startOfMonth()->toDateString();
        $this->sampai = now()->toDateString();
    }

    protected function getViewData(): array
    {
        return [
            'penjualan' => $this->dataPenjualan(),
            'menipis' => Bahan::menipis()->orderBy('nama_bahan')->get(),
            'margin' => Menu::with('resep.bahan')->orderBy('nama_menu')->get(),
        ];
    }

    // Penjualan per menu pada periode terpilih. Pesanan dibatalkan tidak dihitung.
    // Angka diambil dari detail pesanan (harga saat transaksi), bukan dari harga menu sekarang.
    private function dataPenjualan()
    {
        return DB::table('detail_pesanan')
            ->join('pesanan', 'pesanan.id', '=', 'detail_pesanan.pesanan_id')
            ->join('menu', 'menu.id', '=', 'detail_pesanan.menu_id')
            ->where('pesanan.status', '!=', 'Dibatalkan')
            ->when($this->dari, fn ($q) => $q->whereDate('pesanan.tanggal', '>=', $this->dari))
            ->when($this->sampai, fn ($q) => $q->whereDate('pesanan.tanggal', '<=', $this->sampai))
            ->groupBy('menu.id', 'menu.nama_menu')
            ->selectRaw('menu.nama_menu, SUM(detail_pesanan.jumlah) as terjual, SUM(detail_pesanan.subtotal) as pendapatan')
            ->orderByDesc('terjual')
            ->get();
    }
}