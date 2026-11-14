<?php

namespace App\Filament\Resources\Pesanans\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PesananForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('kasir_id')
                    ->numeric(),
                TextInput::make('pelanggan_id')
                    ->numeric(),
                DateTimePicker::make('tanggal')
                    ->required(),
                TextInput::make('no_meja')
                    ->required()
                    ->numeric(),
                Select::make('metode_pembayaran')
                    ->options(['Tunai' => 'Tunai', 'QRIS' => 'Q r i s'])
                    ->required(),
                Select::make('status')
                    ->options([
            'Baru' => 'Baru',
            'Diproses' => 'Diproses',
            'Selesai' => 'Selesai',
            'Dibatalkan' => 'Dibatalkan',
        ])
                    ->default('Baru')
                    ->required(),
                TextInput::make('subtotal')
                    ->required()
                    ->numeric(),
                TextInput::make('biaya_layanan')
                    ->required()
                    ->numeric(),
                TextInput::make('pajak')
                    ->required()
                    ->numeric(),
                TextInput::make('total')
                    ->required()
                    ->numeric(),
            ]);
    }
}
