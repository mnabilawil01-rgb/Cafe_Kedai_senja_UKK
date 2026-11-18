<?php

namespace App\Filament\Resources\Bahans\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BahanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama_bahan')
                ->label('Nama Bahan')
                ->required()
                ->unique(ignoreRecord: true), // Cukup pakai ini untuk mencegah nama ganda

            Select::make('satuan')
                ->label('Satuan Dasar')
                ->options([
                    'g'   => 'Gram (g)',
                    'ml'  => 'Milliliter (ml)',
                    'pcs' => 'Pieces (pcs)',
                ])
                ->required()
                ->disabledOn('edit'),

            TextInput::make('stok')
                ->label('Stok Awal')
                ->numeric()
                ->default(0)
                ->required()
                ->hiddenOn('edit'),

            TextInput::make('stok_minimum')
                ->label('Batas Minimum')
                ->numeric()
                ->default(0)
                ->required(),

            TextInput::make('harga_per_satuan')
                ->label('Harga per Satuan')
                ->numeric()
                ->prefix('Rp')
                ->default(0)
                ->required(),
        ]);
    }
}