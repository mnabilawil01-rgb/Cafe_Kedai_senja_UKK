<?php

namespace App\Filament\Resources\Pesanans;

use App\Filament\Resources\Pesanans\Pages\CreatePesanan;
use App\Filament\Resources\Pesanans\Pages\ListPesanans;
use App\Filament\Resources\Pesanans\Pages\ViewPesanan;
use App\Models\Menu;
use App\Models\Pesanan;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PesananResource extends Resource
{
    protected static ?string $model = Pesanan::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    // Pesanan hanya untuk kasir. Manajer tidak membuat pesanan.
    public static function canViewAny(): bool
    {
        return auth()->user()?->role === 'kasir';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->role === 'kasir';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Repeater::make('items')
                ->label('Item pesanan')
                ->addActionLabel('+ Tambah Menu Baru')
                ->schema([
                    Select::make('menu_id')
                        ->label('Menu')
                        ->options(fn () => Menu::all()->filter(fn ($menu) => $menu->statusStok() == 'Tersedia')->pluck('nama_menu', 'id'))
                        ->required(),
                    TextInput::make('jumlah')->numeric()->minValue(1)->default(1)->required(),
                ])
                ->columns(2)
                ->minItems(1)
                ->columnSpanFull(),
            Select::make('no_meja')->label('Nomor meja')->options(array_combine(range(1, 10), range(1, 10)))->required(),
            Select::make('metode_pembayaran')->label('Metode bayar')->options(['Tunai' => 'Tunai', 'QRIS' => 'QRIS'])->required(),
        ]);
    }

    // Struk
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('id')->label('No. pesanan'),
            TextEntry::make('tanggal')->dateTime('d M Y H:i'),
            TextEntry::make('no_meja')->label('Meja'),
            TextEntry::make('metode_pembayaran')->label('Metode bayar'),
            TextEntry::make('status'),
            RepeatableEntry::make('detail')
                ->label('Rincian pesanan')
                ->schema([
                    TextEntry::make('menu.nama_menu')->label('Menu'),
                    TextEntry::make('jumlah'),
                    TextEntry::make('harga_satuan')->money('IDR', locale: 'id'),
                    TextEntry::make('subtotal')->money('IDR', locale: 'id'),
                ])
                ->columns(4)
                ->columnSpanFull(),
            TextEntry::make('subtotal')->money('IDR', locale: 'id'),
            TextEntry::make('biaya_layanan')->label('Service charge (5%)')->money('IDR', locale: 'id'),
            TextEntry::make('pajak')->label('Pajak (10%)')->money('IDR', locale: 'id'),
            TextEntry::make('total')->label('TOTAL')->money('IDR', locale: 'id'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('No.'),
                TextColumn::make('tanggal')->dateTime('d M Y H:i'),
                TextColumn::make('no_meja')->label('Meja'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Baru' => 'warning',
                        'Diproses' => 'info',
                        'Selesai' => 'success',
                        default => 'danger',
                    }),
                TextColumn::make('total')->money('IDR', locale: 'id'),
            ])
            ->defaultSort('id', 'desc')
            ->poll('5s')
            ->recordActions([
                ViewAction::make()->label('Struk'),

                Action::make('proses')
                    ->visible(fn ($record) => $record->status == 'Baru')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->proses()),

                Action::make('selesai')
                    ->visible(fn ($record) => $record->status == 'Diproses')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->selesai()),

                Action::make('batal')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn ($record) => $record->status == 'Baru')
                    ->requiresConfirmation()
                    ->action(fn ($record) => $record->batalkan()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPesanans::route('/'),
            'create' => CreatePesanan::route('/create'),
            'view' => ViewPesanan::route('/{record}'),
        ];
    }
}