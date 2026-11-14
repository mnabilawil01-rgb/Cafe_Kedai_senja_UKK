<?php

namespace App\Filament\Resources\Reseps\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ResepsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('menu.nama_menu')
                    ->label('Menu')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('bahan.nama_bahan')
                    ->label('Bahan')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('jumlah_bahan')
                    ->label('Takaran')
                    ->numeric()
                    ->suffix(fn ($record) => ' ' . $record->bahan?->satuan)
                    ->sortable(),
            ])
            ->defaultSort('menu_id')
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}