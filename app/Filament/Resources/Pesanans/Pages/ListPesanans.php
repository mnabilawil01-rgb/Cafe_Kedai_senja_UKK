<?php

namespace App\Filament\Resources\Pesanans\Pages;

use App\Filament\Resources\Pesanans\PesananResource;
use App\Models\Pesanan;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPesanans extends ListRecords
{
    protected static string $resource = PesananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    // Tab di atas tabel supaya kasir mudah membedakan pesanan
    public function getTabs(): array
    {
        return [
            // Pesanan yang masih harus dikerjakan (angka = jumlahnya)
            'aktif' => Tab::make('Aktif')
                ->badge(Pesanan::whereIn('status', ['Baru', 'Diproses'])->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', ['Baru', 'Diproses'])),

            'selesai' => Tab::make('Selesai')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Selesai')),

            'dibatalkan' => Tab::make('Dibatalkan')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'Dibatalkan')),

            'semua' => Tab::make('Semua'),
        ];
    }

    // Tab yang terbuka pertama kali
    public function getDefaultActiveTab(): string | int | null
    {
        return 'aktif';
    }
}