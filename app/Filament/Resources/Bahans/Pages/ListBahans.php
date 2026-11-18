<?php

namespace App\Filament\Resources\Bahans\Pages;

use App\Filament\Resources\Bahans\BahanResource;
use App\Models\Bahan;
use App\Services\ImportDataAwal;
use Carbon\Carbon;
use Filament\Forms\Components\FileUpload;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Http;

class ListBahans extends ListRecords
{
    protected static string $resource = BahanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),

            Action::make('imporCsv')
    ->label('Impor CSV Bahan')
    ->visible(fn () => auth()->user()?->role === 'manajer')
    ->modalHeading('Impor CSV Bahan')
    ->modalSubmitActionLabel('Impor')
    ->schema([
        FileUpload::make('berkas')
            ->label('Drag & drop file bahan.csv, atau pilih file')
            ->required()
            ->disk('local')
            ->directory('impor')
            ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
    ])
    ->action(fn (array $data) => ImportDataAwal::jalankan('bahan', $data['berkas'])),

            Action::make('tarikSupplier')
                ->label('Update Harga API')
                ->color('info')
                ->action(fn () => $this->perbaruiHargaSupplier()),
        ];
    }

    // Alamat dan API key dari .env lewat config/services.php.
    // Field dari supplier: kode, nama, satuan_dasar, harga_per_satuan (harga sudah per satuan dasar: g/ml/pcs).
    private function perbaruiHargaSupplier(): void
    {
        try {
            $response = Http::withHeaders(['X-API-Key' => config('services.supplier.key')])
                ->timeout(5)
                ->get(config('services.supplier.url') . '/harga-bahan');
        } catch (\Throwable $e) {
            $this->gagal('Layanan supplier tidak dapat dihubungi');
            return;
        }

        if ($response->failed()) {
            $this->gagal(
                in_array($response->status(), [401, 403])
                    ? 'API key ditolak supplier'
                    : 'Supplier mengembalikan galat (' . $response->status() . ')'
            );
            return;
        }

        // Cocokkan nama tanpa membedakan huruf besar/kecil dan spasi
        $bahan = Bahan::all()->keyBy(fn ($b) => Bahan::kunci($b->nama_bahan));
        $diperbarui = 0;

        foreach ($response->json('data', []) as $item) {
            $b = $bahan[Bahan::kunci($item['nama'] ?? '')] ?? null;

            if ($b && is_numeric($item['harga_per_satuan'] ?? null)) {
                $b->update([
                    'harga_per_satuan' => $item['harga_per_satuan'],
                    'harga_diperbarui_pada' => now(),
                ]);
                $diperbarui++;
            }
        }

        // Tidak ada satu pun bahan yang cocok: jangan dianggap berhasil.
        // Tampilkan contoh isi respons supplier supaya nama field bisa dicocokkan.
        if ($diperbarui === 0) {
            $contoh = $response->json('data.0') ?? $response->json();

            Notification::make()
                ->title('Tidak ada harga yang diperbarui')
                ->body('Contoh isi respons supplier: ' . mb_substr(json_encode($contoh), 0, 300))
                ->warning()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title('Harga diperbarui dari supplier')
            ->body("{$diperbarui} bahan diperbarui.")
            ->success()
            ->send();
    }

    // Layanan gagal: harga lama tetap dipakai, tampilkan tanggal pembaruan terakhirnya
    private function gagal(string $judul): void
    {
        $terakhir = Bahan::max('harga_diperbarui_pada');

        Notification::make()
            ->title($judul)
            ->body('Harga tetap memakai harga terakhir (' . ($terakhir
                ? 'diperbarui ' . Carbon::parse($terakhir)->format('d M Y H:i')
                : 'belum pernah diperbarui') . ').')
            ->danger()
            ->send();
    }
}