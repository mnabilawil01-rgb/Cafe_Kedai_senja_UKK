<?php

namespace App\Filament\Resources\StokMasuks;

use App\Filament\Resources\StokMasuks\Pages;
use App\Filament\Resources\StokMasuks\Schemas\StokMasukForm;
use App\Models\StokMasuk;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StokMasukResource extends Resource
{
    protected static ?string $model = StokMasuk::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-down-tray';

    // Stok masuk hanya manajer
    public static function canViewAny(): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public static function form(Schema $schema): Schema
    {
        return StokMasukForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('bahan'))
            ->columns([
                TextColumn::make('bahan.nama_bahan')->searchable(),
                TextColumn::make('jumlah'),
                TextColumn::make('created_at')->dateTime('d M Y H:i'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStokMasuks::route('/'),
            'create' => Pages\CreateStokMasuk::route('/create'),
            'edit' => Pages\EditStokMasuk::route('/{record}/edit'),
        ];
    }
}