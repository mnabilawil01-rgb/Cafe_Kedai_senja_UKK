<?php

namespace App\Filament\Resources\Reseps;

use App\Filament\Resources\Reseps\Pages;
use App\Filament\Resources\Reseps\Schemas\ResepForm;
use App\Models\Resep;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ResepResource extends Resource
{
    protected static ?string $model = Resep::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    // Resep hanya manajer (Kasir tidak boleh melihat resep)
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
        return ResepForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['menu', 'bahan']))
            ->columns([
                TextColumn::make('menu.nama_menu')->searchable(),
                TextColumn::make('bahan.nama_bahan')->searchable(),
                TextColumn::make('jumlah_bahan'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReseps::route('/'),
            'create' => Pages\CreateResep::route('/create'),
            'edit' => Pages\EditResep::route('/{record}/edit'),
        ];
    }
}