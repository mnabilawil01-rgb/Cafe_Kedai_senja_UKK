<?php

namespace App\Filament\Resources\Menus;

use App\Filament\Resources\Menus\Pages;
use App\Filament\Resources\Menus\Schemas\MenuForm;
use App\Models\Menu;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

   
    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['manajer', 'kasir']);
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

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public static function form(Schema $schema): Schema
    {
        return MenuForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_menu')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('kategori')->badge(),
                Tables\Columns\TextColumn::make('harga')->money('IDR')->sortable(),

                Tables\Columns\TextColumn::make('status_stok')
                    ->label('Status Stok')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Tersedia' => 'success',
                        'Habis' => 'danger',
                        'Nonaktif' => 'gray',
                        'Belum ada resep' => 'warning',
                        default => 'gray',
                    })
                    ->getStateUsing(fn (Menu $record) => $record->statusStok()),

                // HPP dan margin: hanya manajer (kasir tidak boleh melihat)
                Tables\Columns\TextColumn::make('hpp_nilai')
                    ->label('HPP')
                    ->money('IDR')
                    ->getStateUsing(fn (Menu $record) => $record->hpp())
                    ->visible(fn () => auth()->user()?->role === 'manajer'),

                Tables\Columns\TextColumn::make('margin_nilai')
                    ->label('Margin')
                    ->money('IDR')
                    ->getStateUsing(fn (Menu $record) => $record->harga - $record->hpp())
                    ->color(fn ($state) => $state >= 0 ? 'success' : 'danger')
                    ->visible(fn () => auth()->user()?->role === 'manajer'),
            ])
            ->recordActions([
                // Tombol Edit hanya tampil untuk manajer
                EditAction::make()
                    ->visible(fn (Menu $record) => MenuResource::canEdit($record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMenus::route('/'),
            'create' => Pages\CreateMenu::route('/create'),
            'edit' => Pages\EditMenu::route('/{record}/edit'),
        ];
    }
}