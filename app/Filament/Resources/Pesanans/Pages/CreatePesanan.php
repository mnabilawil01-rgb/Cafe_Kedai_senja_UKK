<?php

namespace App\Filament\Resources\Pesanans\Pages;

use App\Filament\Resources\Pesanans\PesananResource;
use App\Models\Pesanan;
use Exception;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreatePesanan extends CreateRecord
{
    protected static string $resource = PesananResource::class;

    // Hilangkan tombol "Create & create another"
    public function canCreateAnother(): bool
    {
        return false;
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return Pesanan::buat(
                $data['items'],
                $data['no_meja'],
                $data['metode_pembayaran'],
                auth()->id(),   // kasir = akun yang sedang login
            );
        } catch (Exception $e) {
            Notification::make()
                ->title('Pesanan ditolak')
                ->body($e->getMessage())
                ->danger()
                ->send();

            $this->halt();
        }
    }
}