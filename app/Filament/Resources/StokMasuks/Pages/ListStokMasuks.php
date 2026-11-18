<?php

namespace App\Filament\Resources\StokMasuks\Pages;

use App\Filament\Resources\StokMasuks\StokMasukResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListStokMasuks extends ListRecords
{
    protected static string $resource = StokMasukResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [];

        // Tombol Tambah hanya untuk manajer
        if (auth()->user()?->role === 'manajer') {
            $actions[] = Actions\CreateAction::make();
        }

        return $actions;
    }
}