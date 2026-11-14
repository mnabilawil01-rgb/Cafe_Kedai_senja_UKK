<?php

namespace App\Filament\Resources\Bahans\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BahanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_bahan')
                    ->required(),
                TextInput::make('stok')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('stok_minimum')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                Select::make('satuan')
                    ->options(['g' => 'G', 'ml' => 'Ml', 'pcs' => 'Pcs'])
                    ->required(),
                TextInput::make('harga_per_satuan')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                DateTimePicker::make('harga_diperbarui_pada'),
            ]);
    }
}
