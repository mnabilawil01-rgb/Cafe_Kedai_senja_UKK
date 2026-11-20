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

    // Pesanan hanya untuk kasir. Manajer tidak membuat pesanan.
    public static function canViewAny(): bool
    {
        return auth()->user()?->role === 'kasir';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->role === 'kasir';
    }

    // Form: kasir hanya memilih menu, jumlah, meja, dan metode bayar.
    // Kasir, tanggal, status, subtotal, service, pajak, dan total diisi sistem.
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Repeater::make('items')
                ->label('Item pesanan')
                ->schema([
                    Select::make('menu_id')
                        ->label('Menu')
                        // hanya menu yang bisa dipesan (aktif, punya resep, bahan cukup)
                        ->options(fn () => Menu::with('resep.bahan')->get()
                            ->filter(fn ($menu) => $menu->statusStok() == 'Tersedia')
                            ->pluck('nama_menu', 'id'))
                        ->required(),
                    TextInput::make('jumlah')->numeric()->integer()->minValue(1)->default(1)->required(),
                ])
                ->columns(2)
                ->defaultItems(1)
                ->minItems(1)
                ->columnSpanFull(),
            Select::make('no_meja')
                ->label('Nomor meja')
                ->options(array_combine(range(1, 10), range(1, 10)))
                ->required(),
            Select::make('metode_pembayaran')
                ->label('Metode bayar')
                ->options(['Tunai' => 'Tunai', 'QRIS' => 'QRIS'])
                ->required(),
        ]);
    }

    // Struk (angka diambil dari yang tersimpan saat pesanan dibuat)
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

    // Daftar pesanan. Status diubah lewat tombol (satu langkah), bukan dipilih bebas.
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('No.')->sortable(),
                TextColumn::make('tanggal')->dateTime('d M Y H:i')->sortable(),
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
            ->recordActions([
                ViewAction::make()->label('Struk'),

                // Baru -> Diproses -> Selesai (labelnya berubah sesuai status)
                Action::make('lanjut')
                    ->label(fn (Pesanan $record) => $record->status == 'Baru' ? 'Proses' : 'Selesai')
                    ->visible(fn (Pesanan $record) => in_array($record->status, ['Baru', 'Diproses']))
                    ->requiresConfirmation()
                    ->action(fn (Pesanan $record) => $record->majukanStatus()),

                // Hanya saat Baru
                Action::make('batal')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (Pesanan $record) => $record->status == 'Baru')
                    ->requiresConfirmation()
                    ->action(fn (Pesanan $record) => $record->batalkan()),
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