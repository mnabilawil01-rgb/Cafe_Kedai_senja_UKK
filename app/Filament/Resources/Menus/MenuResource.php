<?php

namespace App\Filament\Resources\Menus;

use App\Filament\Resources\Menus\Pages\CreateMenu;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\Pages\ListMenus;
use App\Filament\Resources\Menus\Schemas\MenuForm;
use App\Filament\Resources\Menus\Tables\MenusTable;
use App\Models\Menu;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class MenuResource extends Resource
{
    protected static ?string $model = Menu::class;

    protected static ?string $recordTitleAttribute = 'nama_menu';

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['manajer', 'kasir']);
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->role === 'manajer';
    }

    public static function canDelete($record): bool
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
        return MenusTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMenus::route('/'),
            'create' => CreateMenu::route('/create'),
            'edit' => EditMenu::route('/{record}/edit'),
        ];
    }
}