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

    // Spasi di awal/akhir dibuang setiap kali nama disimpan (form, impor, apa pun).
    protected function namaBahan(): Attribute
    {
        return Attribute::set(fn (string $nilai) => Bahan::rapikanNama($nilai));
    }

    /** Spasi di awal/akhir dibuang, spasi ganda di tengah dijadikan satu. */
    public static function rapikanNama(?string $nama): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $nama));
    }

    /** Kunci pembanding nama: huruf kecil, tanda baca dibuang. "Susu  UHT " dan "susu uht" sama. */
    public static function kunci(?string $nama): string
    {
        $nama = mb_strtolower(self::rapikanNama($nama));

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $nama));
    }
        // Membaca file CSV yang baru diunggah (tombol Impor CSV) menjadi daftar baris:
    // [ ['nama_bahan' => 'Gula', 'satuan' => 'kg', ...], ... ]. Berkas sementara dihapus sesudah dibaca.
    public static function bacaCsv(string $berkas): array
    {
        $handle = fopen(Storage::disk('local')->path($berkas), 'r');

        $header = fgetcsv($handle, 0, ',', '"', '');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);   // buang tanda BOM di awal file
        $header = array_map(fn ($h) => strtolower(trim($h)), $header);

        $hasil = [];
        while (($baris = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            if (count($baris) == count($header)) {   // lewati baris kosong atau rusak
                $hasil[] = array_combine($header, array_map('trim', $baris));
            }
        }

        fclose($handle);
        Storage::disk('local')->delete($berkas);

        return $hasil;
    }

    // Bahan menipis: stok sama dengan atau kurang dari batas minimum.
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
