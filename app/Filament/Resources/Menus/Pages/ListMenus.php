<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Resources\Menus\MenuResource;
use App\Models\Bahan;
use App\Models\Menu;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Log;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->visible(fn () => MenuResource::canCreate()),

            Action::make('imporCsv')
                ->label('Impor CSV Menu')
                ->visible(fn () => auth()->user()?->role === 'manajer')
                ->modalHeading('Impor CSV Menu')
                ->modalSubmitActionLabel('Impor')
                ->schema([
                    FileUpload::make('berkas')
                        ->label('Drag & drop file menu.csv, atau pilih file')
                        ->required()
                        ->disk('local')
                        ->directory('impor')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel']),
                ])
                ->action(fn (array $data) => $this->imporMenu($data['berkas'])),
        ];
    }

    // Impor menu.csv. Kode menu (MNU-001) disimpan supaya resep.csv bisa menemukan menunya.
    private function imporMenu(string $berkas): void
    {
        $baris = Bahan::bacaCsv($berkas);

        if (! isset($baris[0]['kode'], $baris[0]['nama_menu'], $baris[0]['kategori'], $baris[0]['harga_jual'])) {
            Notification::make()->title('Impor gagal: kolom CSV tidak sesuai')->danger()->send();
            return;
        }

        $sudah = Menu::pluck('nama_menu')->map(fn ($n) => Bahan::kunci($n))->all();
        $masuk = 0;
        $dilewati = 0;

        foreach ($baris as $no => $d) {
            $nama = Bahan::rapikanNama($d['nama_menu']);

            if ($nama == '' || $d['kategori'] == '' || ! is_numeric($d['harga_jual'])) {
                Log::warning('menu.csv baris ' . ($no + 2) . ': data tidak valid');
                $dilewati++;
                continue;
            }

            if (in_array(Bahan::kunci($nama), $sudah)) {
                Log::warning('menu.csv baris ' . ($no + 2) . ": nama ganda ($nama)");
                $dilewati++;
                continue;
            }

            Menu::create([
                'kode' => $d['kode'] ?: null,
                'nama_menu' => $nama,
                'kategori' => $d['kategori'],
                'harga' => $d['harga_jual'],
                'status_aktif' => true,
            ]);

            $sudah[] = Bahan::kunci($nama);
            $masuk++;
        }

        Notification::make()->title("Impor selesai: $masuk menu masuk, $dilewati dilewati")->success()->send();
    }
}