<?php

namespace App\Filament\Resources\Bahans\Pages;

use App\Filament\Resources\Bahans\BahanResource;
use App\Models\Bahan;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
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
                ->action(fn (array $data) => $this->imporBahan($data['berkas'])),

            Action::make('tarikSupplier')
                ->label('Update Harga API')
                ->color('info')
                ->action(fn () => $this->perbaruiHarga()),
        ];
    }

    // Impor bahan.csv: kg jadi g dan liter jadi ml, baris tidak valid atau nama ganda dilewati
    private function imporBahan(string $berkas): void
    {
        $baris = Bahan::bacaCsv($berkas);

        if (! isset($baris[0]['nama_bahan'], $baris[0]['satuan'], $baris[0]['stok_awal'], $baris[0]['harga_per_satuan'])) {
            Notification::make()->title('Impor gagal: kolom CSV tidak sesuai')->danger()->send();
            return;
        }

        $sudah = Bahan::pluck('nama_bahan')->map(fn ($n) => Bahan::kunci($n))->all();
        $masuk = 0;
        $dilewati = 0;

        foreach ($baris as $d) {
            $nama = Bahan::rapikanNama($d['nama_bahan']);
            $satuan = strtolower($d['satuan']);

            $tidakValid = $nama == '' || ! in_array($satuan, ['kg', 'g', 'liter', 'ml', 'pcs'])
                || ! is_numeric($d['stok_awal']) || ! is_numeric($d['harga_per_satuan']);

            if ($tidakValid || in_array(Bahan::kunci($nama), $sudah)) {
                $dilewati++;
                continue;
            }

            // kg jadi g, liter jadi ml (stok dikali 1000, harga dibagi 1000)
            $pengali = 1;
            if ($satuan == 'kg' || $satuan == 'liter') {
                $pengali = 1000;
                $satuan = ($satuan == 'kg') ? 'g' : 'ml';
            }

            Bahan::create([
                'nama_bahan' => $nama,
                'satuan' => $satuan,
                'stok' => $d['stok_awal'] * $pengali,
                'stok_minimum' => 0,
                'harga_per_satuan' => $d['harga_per_satuan'] / $pengali,
            ]);

            $sudah[] = Bahan::kunci($nama);
            $masuk++;
        }

        Notification::make()->title("Impor selesai: $masuk bahan masuk, $dilewati dilewati")->success()->send();
    }

    // Ambil harga terbaru dari supplier. Kalau gagal, harga lama tetap dipakai.
    private function perbaruiHarga(): void
    {
        try {
            $response = Http::withHeaders(['X-API-Key' => config('services.supplier.key')])
                ->timeout(5)
                ->get(config('services.supplier.url') . '/harga-bahan');
        } catch (\Throwable $e) {
            $response = null;   // supplier mati / tidak ada koneksi
        }

        // Supplier mati, API key salah (401), atau galat lain: harga lama tetap dipakai
        if (! $response || $response->failed()) {
            $terakhir = Bahan::max('harga_diperbarui_pada');

            Notification::make()
                ->title('Supplier tidak dapat dihubungi atau API key ditolak')
                ->body('Harga tetap memakai harga terakhir ('
                    . ($terakhir ? 'diperbarui ' . Carbon::parse($terakhir)->format('d M Y H:i') : 'belum pernah diperbarui') . ').')
                ->danger()
                ->send();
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

        Notification::make()->title("Harga diperbarui dari supplier: $diperbarui bahan")->success()->send();
    }
}