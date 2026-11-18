<?php

namespace App\Filament\Resources\Bahans;

use App\Filament\Resources\Bahans\Pages;
use App\Filament\Resources\Bahans\Schemas\BahanForm;
use App\Models\Bahan;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class BahanResource extends Resource
{
    protected static ?string $model = Bahan::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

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
        return BahanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_bahan')->searchable()->sortable(),
                TextColumn::make('stok')->sortable(),
                TextColumn::make('satuan'),
                TextColumn::make('harga_per_satuan')->money('IDR'),
                TextColumn::make('harga_diperbarui_pada')
                    ->label('Harga diperbarui')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum pernah'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBahans::route('/'),
            'create' => Pages\CreateBahan::route('/create'),
            'edit' => Pages\EditBahan::route('/{record}/edit'),
        ];
    }
}