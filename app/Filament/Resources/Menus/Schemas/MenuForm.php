<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_menu')
                    ->required(),
                TextInput::make('kategori')
                    ->required(),
                TextInput::make('harga')
                    ->required()
                    ->numeric(),
                Toggle::make('status_aktif')
                    ->required(),
            ]);
    }
}
