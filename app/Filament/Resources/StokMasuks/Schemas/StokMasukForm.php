<?php

namespace App\Filament\Resources\StokMasuks\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class StokMasukForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('bahan_id')
                ->label('Bahan')
                ->relationship('bahan', 'nama_bahan')
                ->searchable()
                ->required(),

            TextInput::make('jumlah')
                ->label('Jumlah Masuk')
                ->numeric()
                ->required(),

            TextInput::make('keterangan')
                ->label('Keterangan')
                ->nullable(),
        ]);
    }
}