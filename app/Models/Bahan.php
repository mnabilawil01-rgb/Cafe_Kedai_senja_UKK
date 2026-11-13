<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bahan extends Model
{
    protected $table = 'bahan';

    protected $fillable = [
        'nama_bahan', 'stok', 'stok_minimum', 'satuan',
        'harga_per_satuan', 'harga_diperbarui_pada',
    ];

    protected function casts(): array
    {
        return ['harga_diperbarui_pada' => 'datetime'];
    }

    public function resep()
    {
        return $this->hasMany(Resep::class);
    }

    public function stokMasuk()
    {
        return $this->hasMany(StokMasuk::class);
    }
}