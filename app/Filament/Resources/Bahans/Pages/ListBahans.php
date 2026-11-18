<?php

namespace App\Filament\Resources\Bahans\Pages;

use App\Filament\Resources\Bahans\BahanResource;
use App\Models\Bahan;
use Carbon\Carbon;
use Filament\Forms\Components\FileUpload;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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
                ->action(fn () => $this->perbaruiHargaSupplier()),
        ];
    }
        // Impor bahan.csv: satuan diseragamkan (kg jadi g, liter jadi ml), baris tidak valid atau nama ganda dilewati
    private function imporBahan(string $berkas): void
    {
        $baris = Bahan::bacaCsv($berkas);

        if (! isset($baris[0]['nama_bahan'], $baris[0]['satuan'], $baris[0]['stok_awal'], $baris[0]['harga_per_satuan'])) {
            Notification::make()->title('Impor gagal: kolom CSV tidak sesuai')->danger()->send();
            return;
        }

        // nama yang sudah ada (huruf besar/kecil dan spasi tidak berpengaruh)
        $sudah = Bahan::pluck('nama_bahan')->map(fn ($n) => Bahan::kunci($n))->all();
        $masuk = 0;
        $dilewati = 0;

        foreach ($baris as $no => $d) {
            $nama = Bahan::rapikanNama($d['nama_bahan']);
            $satuan = strtolower($d['satuan']);

            if ($nama == '' || ! in_array($satuan, ['kg', 'g', 'liter', 'ml', 'pcs'])
                || ! is_numeric($d['stok_awal']) || ! is_numeric($d['harga_per_satuan'])) {
                Log::warning('bahan.csv baris ' . ($no + 2) . ': data tidak valid');
                $dilewati++;
                continue;
            }

            if (in_array(Bahan::kunci($nama), $sudah)) {
                Log::warning('bahan.csv baris ' . ($no + 2) . ": nama ganda ($nama)");
                $dilewati++;
                continue;
            }

            // kg jadi g, liter jadi ml (stok dikali 1000, harga dibagi 1000)
            $pengali = 1;
            if ($satuan == 'kg') {
                $satuan = 'g';
                $pengali = 1000;
            }
            if ($satuan == 'liter') {
                $satuan = 'ml';
                $pengali = 1000;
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