<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menu';
    public $timestamps = false;

    protected $fillable = ['kode','nama_menu', 'kategori', 'harga', 'status_aktif'];

    protected function casts(): array
    {
        return [
            'harga' => 'float',
            'status_aktif' => 'boolean',
        ];
    }

    public function resep()
    {
        return $this->hasMany(Resep::class);
    }

    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class);
    }

    // Status menu: Tersedia / Habis / Nonaktif / Belum ada resep (dihitung dari stok saat ini)
    public function statusStok(): string
    {
        if (! $this->status_aktif) {
            return 'Nonaktif';
        }
        if ($this->resep->isEmpty()) {
            return 'Belum ada resep';
        }
        foreach ($this->resep as$r) {
            if (round($r->bahan->stok, 2) < round($r->jumlah_bahan, 2)) {
                return 'Habis';
            }
        }

        return 'Tersedia';
    }

    // --- DITAMBAHKAN: Hitung HPP menggunakan relasi resep() milikmu ---
    public function hpp(): float
    {
        $totalHpp = 0;

        foreach ($this->resep as$r) {
            if ($r->bahan) {$totalHpp += ($r->jumlah_bahan * $r->bahan->harga_per_satuan);
            }
        }

        return round($totalHpp, 2);
    }
}