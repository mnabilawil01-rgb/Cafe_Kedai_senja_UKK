<?php

namespace App\Filament\Resources\StokMasuks\Pages;

use App\Filament\Resources\StokMasuks\StokMasukResource;
use App\Models\Bahan;
use App\Models\StokMasuk;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CreateStokMasuk extends CreateRecord
{
    protected static string $resource = StokMasukResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // Pencatat = manajer yang sedang login (tidak diisi manual di form)
        $data['user_id'] = auth()->id();

        // Simpan catatan + tambah stok bahan dalam satu transaksi
        return DB::transaction(function () use ($data) {
            $stokMasuk = StokMasuk::create($data);

            Bahan::whereKey($data['bahan_id'])->increment('stok', $data['jumlah']);

            return $stokMasuk;
        });
    }
}