<?php

namespace App\Filament\Resources\StokMasuks\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StokMasuksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('bahan.nama_bahan')
                    ->label('Bahan')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('jumlah')
                    ->numeric()
                    ->suffix(fn ($record) => ' ' . $record->bahan?->satuan)
                    ->sortable(),
                TextColumn::make('harga')
                    ->label('Harga beli')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('user.username')
                    ->label('Dicatat oleh'),
            ])
            ->defaultSort('tanggal', 'desc')
            ->filters([
                //
            ]);
        // Stok masuk adalah catatan: tidak ada tombol ubah/hapus,
        // supaya stok bahan tidak menjadi tidak sinkron.
    }
}