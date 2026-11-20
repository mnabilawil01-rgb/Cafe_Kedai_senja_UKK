<?php

namespace App\Filament\Resources\Reseps\Pages;

use App\Filament\Resources\Reseps\ResepResource;
use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Log;

class ListReseps extends ListRecords
{
    protected static string $resource = ResepResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),

            Action::make('imporCsv')
                ->label('Impor CSV Resep')
                ->visible(fn () => auth()->user()?->role === 'manajer')
                ->modalHeading('Impor CSV Resep')
                ->modalSubmitActionLabel('Impor')
                ->schema([
                    FileUpload::make('berkas')
                        ->label('Drag & drop file resep.csv, atau pilih file')
                        ->required()
                        ->disk('local')
                        ->directory('impor')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
                ])
                ->action(fn (array $data) => $this->imporResep($data['berkas'])),
        ];
    }

    // Impor resep.csv. 
    private function imporResep(string $berkas): void
    {
        $baris = Bahan::bacaCsv($berkas);

        if (! isset($baris[0]['kode_menu'], $baris[0]['nama_bahan'], $baris[0]['takaran'], $baris[0]['satuan'])) {
            Notification::make()->title('Impor gagal: kolom CSV tidak sesuai')->danger()->send();
            return;
        }

        $semuaBahan = Bahan::all();
        $masuk = 0;
        $dilewati = 0;

        foreach ($baris as $no => $d) {
            $menu = Menu::where('kode', $d['kode_menu'])->first();
            $bahan = $this->cariBahan($d['nama_bahan'], $semuaBahan);

            if (! $menu || ! $bahan || ! is_numeric($d['takaran'])) {
                Log::warning('resep.csv baris ' . ($no + 2) . ': dilewati (menu/bahan tidak ditemukan atau takaran tidak valid)');
                $dilewati++;
                continue;
            }

            if (Resep::where('menu_id', $menu->id)->where('bahan_id', $bahan->id)->exists()) {
                Log::warning('resep.csv baris ' . ($no + 2) . ': bahan ganda dalam satu resep');
                $dilewati++;
                continue;
            }

            // takaran dalam kg/liter diubah ke g/ml
            $pengali = in_array(strtolower($d['satuan']), ['kg', 'liter']) ? 1000 : 1;

            Resep::create([
                'menu_id' => $menu->id,
                'bahan_id' => $bahan->id,
                'jumlah_bahan' => $d['takaran'] * $pengali,
            ]);
            $masuk++;
        }

        Notification::make()->title("Impor selesai: $masuk resep masuk, $dilewati dilewati")->success()->send();
    }

    // Mencari bahan yang namanya paling mirip
private function cariBahan(string $nama, $semuaBahan): ?Bahan
{
    $terbaik = null;
    $persenTertinggi = 0;

    foreach ($semuaBahan as $bahan) {
        similar_text(Bahan::kunci($nama), Bahan::kunci($bahan->nama_bahan), $persen);

        if ($persen > $persenTertinggi) {
            $persenTertinggi = $persen;
            $terbaik = $bahan;
        }
    }

    return $persenTertinggi >= 85 ? $terbaik : null;
}
}