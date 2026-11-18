<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    public $timestamps = false;

    protected $fillable = [
        'kasir_id', 'pelanggan_id', 'tanggal', 'no_meja', 'metode_pembayaran',
        'status', 'subtotal', 'biaya_layanan', 'pajak', 'total',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function pelanggan()
    {
        return $this->belongsTo(User::class, 'pelanggan_id');
    }

    public function detail()
    {
        return $this->hasMany(DetailPesanan::class);
    }

    // Membuat pesanan. Kalau ditolak, melempar Exception berisi alasannya.
    public static function buat(array $items, int $noMeja, string $metode, ?int $kasirId = null, ?int $pelangganId = null): self
    {
        if ($noMeja < 1 || $noMeja > 10) {
            throw new Exception('Nomor meja harus 1 sampai 10.');
        }
        if (! in_array($metode, ['Tunai', 'QRIS'], true)) {
            throw new Exception('Metode bayar harus Tunai atau QRIS.');
        }
        if (empty($items)) {
            throw new Exception('Pesanan harus berisi minimal 1 item.');
        }

        return DB::transaction(function () use ($items, $noMeja, $metode, $kasirId, $pelangganId) {

            // Pelanggan hanya boleh punya satu pesanan berstatus Baru
            if ($pelangganId && self::where('pelanggan_id', $pelangganId)->where('status', 'Baru')->exists()) {
                throw new Exception('Masih ada pesanan berstatus Baru.');
            }

            $subtotal = 0;
            $kebutuhan = [];   // bahan_id => total takaran yang dibutuhkan (semua item digabung)
            $baris = [];       // isi detail pesanan

            foreach ($items as $item) {
                $menu = Menu::with('resep')->find($item['menu_id'] ?? null);
                $jumlah = (int) ($item['jumlah'] ?? 0);

                if (! $menu || ! $menu->status_aktif) {
                    throw new Exception('Menu tidak ditemukan atau nonaktif.');
                }
                if ($menu->resep->isEmpty()) {
                    throw new Exception("Menu {$menu->nama_menu} belum punya resep.");
                }
                if ($jumlah < 1) {
                    throw new Exception('Jumlah minimal 1.');
                }

                foreach ($menu->resep as $r) {
                    $kebutuhan[$r->bahan_id] = ($kebutuhan[$r->bahan_id] ?? 0) + $r->jumlah_bahan * $jumlah;
                }

                $subtotal += $menu->harga * $jumlah;
                $baris[] = [
                    'menu_id' => $menu->id,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $menu->harga,   // harga saat ini, supaya struk lama tidak berubah
                    'subtotal' => $menu->harga * $jumlah,
                ];
            }

            // Cek stok. Baris bahan dikunci supaya dua pesanan bersamaan tidak sama-sama lolos.
            $bahanAda = Bahan::whereIn('id', array_keys($kebutuhan))->lockForUpdate()->get()->keyBy('id');
            $kurang = [];
            foreach ($kebutuhan as $bahanId => $butuh) {
                $bahan = $bahanAda[$bahanId];
                if (round($bahan->stok, 2) < round($butuh, 2)) {
                    $kurang[] = "{$bahan->nama_bahan} (butuh " . self::angka($butuh) . " {$bahan->satuan}, ada " . self::angka($bahan->stok) . ')';
                }
            }
            if ($kurang) {
                throw new Exception('Stok kurang: ' . implode(', ', $kurang));
            }

            // Service 5% dari subtotal, pajak 10% dari (subtotal + service)
            $service = round($subtotal * 0.05, 2);
            $pajak = round(($subtotal + $service) * 0.10, 2);

            $pesanan = self::create([
                'kasir_id' => $kasirId,
                'pelanggan_id' => $pelangganId,
                'tanggal' => now(),
                'no_meja' => $noMeja,
                'metode_pembayaran' => $metode,
                'status' => 'Baru',
                'subtotal' => $subtotal,
                'biaya_layanan' => $service,
                'pajak' => $pajak,
                'total' => $subtotal + $service + $pajak,
            ]);

            $pesanan->detail()->createMany($baris);

            // Potong stok
            foreach ($kebutuhan as $bahanId => $butuh) {
                Bahan::whereKey($bahanId)->decrement('stok', $butuh);
            }

            return $pesanan;
        });
    }

    // Baru -> Diproses
    public function proses(): void
    {
        $this->ubahStatus('Baru', 'Diproses');
    }

    // Diproses -> Selesai
    public function selesai(): void
    {
        $this->ubahStatus('Diproses', 'Selesai');
    }

    // Hanya saat Baru. Bahan dikembalikan ke stok sesuai resep x jumlah porsi.
    public function batalkan(): void
    {
        DB::transaction(function () {
            $pesanan = self::lockForUpdate()->findOrFail($this->id);

            if ($pesanan->status !== 'Baru') {
                throw new Exception("Pesanan hanya bisa dibatalkan saat berstatus Baru (sekarang: {$pesanan->status}).");
            }

            foreach ($pesanan->detail()->with('menu.resep')->get() as $item) {
                foreach ($item->menu->resep as $r) {
                    Bahan::whereKey($r->bahan_id)->increment('stok', $r->jumlah_bahan * $item->jumlah);
                }
            }

            $pesanan->update(['status' => 'Dibatalkan']);
            $this->status = 'Dibatalkan';
        });
    }

    // Status hanya boleh maju satu langkah, dan dicek ulang di database (bukan dari tampilan yang mungkin sudah usang).
    private function ubahStatus(string $dari, string $ke): void
    {
        DB::transaction(function () use ($dari, $ke) {
            $pesanan = self::lockForUpdate()->findOrFail($this->id);

            if ($pesanan->status !== $dari) {
                throw new Exception("Status pesanan harus {$dari} (sekarang: {$pesanan->status}).");
            }

            $pesanan->update(['status' => $ke]);
            $this->status = $ke;
        });
    }

    private static function angka(float $nilai): string
    {
        return rtrim(rtrim(number_format($nilai, 2, '.', ''), '0'), '.');
    }
}
