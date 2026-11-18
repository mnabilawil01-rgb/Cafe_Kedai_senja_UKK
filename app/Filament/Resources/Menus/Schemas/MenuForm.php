<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama_menu')
                ->label('Nama Menu')
                ->required()
                ->unique(ignoreRecord: true),

            TextInput::make('kategori')
                ->label('Kategori')
                ->required(),

            TextInput::make('harga')
                ->label('Harga Jual')
                ->numeric()
                ->prefix('Rp')
                ->required(),

            Toggle::make('status_aktif')
                ->label('Status Aktif')
                ->default(true),
        ]);
    }
}