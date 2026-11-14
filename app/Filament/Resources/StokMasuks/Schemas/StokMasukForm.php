<?php

namespace App\Filament\Resources\StokMasuks\Schemas;

use App\Models\Bahan;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StokMasukForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bahan_id')
                    ->label('Bahan')
                    ->relationship('bahan', 'nama_bahan')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),
                DateTimePicker::make('tanggal')
                    ->default(now())
                    ->required(),
                TextInput::make('jumlah')
                    ->label('Jumlah')
                    ->required()
                    ->numeric()
                    ->minValue(0.01)
                    // satuan dasar bahan yang dipilih (g / ml / pcs)
                    ->suffix(fn ($get) => Bahan::find($get('bahan_id'))?->satuan),
                TextInput::make('harga')
                    ->label('Harga beli (opsional)')
                    ->numeric()
                    ->prefix('Rp'),
            ]);
    }
}