<?php

namespace App\Filament\Resources\Reseps\Schemas;

use App\Models\Bahan;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ResepForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('menu_id')
                    ->label('Menu')
                    ->relationship('menu', 'nama_menu')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('bahan_id')
                    ->label('Bahan')
                    ->relationship('bahan', 'nama_bahan')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),
                TextInput::make('jumlah_bahan')
                    ->label('Takaran')
                    ->required()
                    ->numeric()
                    ->minValue(0.01)
                    // menampilkan satuan dasar bahan yang dipilih (g / ml / pcs)
                    ->suffix(fn ($get) => Bahan::find($get('bahan_id'))?->satuan),
            ]);
    }
}