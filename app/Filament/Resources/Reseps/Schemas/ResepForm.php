<?php

namespace App\Filament\Resources\Reseps\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ResepForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('menu_id')
                ->label('Menu')
                ->relationship('menu', 'nama_menu')
                ->searchable()
                ->required(),

            Select::make('bahan_id')
                ->label('Bahan')
                ->relationship('bahan', 'nama_bahan')
                ->searchable()
                ->required(),

            TextInput::make('jumlah_bahan')
                ->label('Takaran / Jumlah Bahan')
                ->numeric()
                ->required(),
        ]);
    }
}