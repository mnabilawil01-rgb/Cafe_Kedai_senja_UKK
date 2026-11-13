<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $table = 'menu';
    public $timestamps = false;

    protected $fillable = ['nama_menu', 'kategori', 'harga', 'status_aktif'];

    protected function casts(): array
    {
        return ['status_aktif' => 'boolean'];
    }

    public function resep()
    {
        return $this->hasMany(Resep::class);
    }

    public function detailPesanan()
    {
        return $this->hasMany(DetailPesanan::class);
    }

    public function hitungHpp(): float
    {
        return (float) $this->resep->sum(function ($r) {
            return ($r->jumlah_bahan ?? 0) * ($r->bahan?->harga_per_satuan ?? 0);
        });
    }

    public function hitungMargin(): float
    {
        return (float) ($this->harga - $this->hitungHpp());
    }
}