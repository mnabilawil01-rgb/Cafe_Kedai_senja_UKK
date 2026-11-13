<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMasuk extends Model
{
    protected $table = 'stok_masuk';
    public $timestamps = false;

    protected $fillable = ['user_id', 'bahan_id', 'tanggal', 'jumlah', 'harga'];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function bahan()
    {
        return $this->belongsTo(Bahan::class);
    }
}