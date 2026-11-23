<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Bahan extends Model
{
    protected $table = 'bahan';

    protected $fillable = [
        'nama_bahan', 'stok', 'stok_minimum', 'satuan',
        'harga_per_satuan', 'harga_diperbarui_pada',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'float',
            'stok_minimum' => 'float',
            'harga_per_satuan' => 'float',
            'harga_diperbarui_pada' => 'datetime',
        ];
    }

    protected function namaBahan(): Attribute
    {
        return Attribute::set(fn (string $nilai) => Bahan::rapikanNama($nilai));
    }

    public static function rapikanNama(?string $nama): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $nama));
    }

    public static function kunci(?string $nama): string
    {
        $nama = mb_strtolower(self::rapikanNama($nama));

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $nama));
    }

    public static function bacaCsv(string $berkas): array
    {
        $handle = fopen(Storage::disk('local')->path($berkas), 'r');

        $header = fgetcsv($handle, 0, ',', '"', '');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);  
        $header = array_map(fn ($h) => strtolower(trim($h)), $header);

        $hasil = [];
        while (($baris = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (count($baris) == count($header)) {   
                $hasil[] = array_combine($header, array_map('trim', $baris));
            }
        }

        fclose($handle);
        Storage::disk('local')->delete($berkas);

        return $hasil;
    }

    public function scopeMenipis($query)
    {
        return $query->whereColumn('stok', '<=', 'stok_minimum');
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
