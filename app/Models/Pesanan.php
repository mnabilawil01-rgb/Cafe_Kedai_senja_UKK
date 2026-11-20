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

    // Membuat pesanan.
    public static function buat(array $items, int $noMeja, string $metode, ?int $kasirId = null, ?int $pelangganId = null): self
    {
        if ($noMeja < 1 || $noMeja > 10) {
            throw new Exception('Nomor meja harus 1 sampai 10.');
        }
        if ($metode != 'Tunai' && $metode != 'QRIS') {
            throw new Exception('Metode bayar harus Tunai atau QRIS.');
        }
        if (count($items) == 0) {
            throw new Exception('Pesanan harus berisi minimal 1 item.');
        }

        // Semua proses di transaksi
        return DB::transaction(function () use ($items, $noMeja, $metode, $kasirId, $pelangganId) {

            // Pelanggan hanya boleh punya satu pesanan berstatus Baru
            if ($pelangganId && self::where('pelanggan_id', $pelangganId)->where('status', 'Baru')->exists()) {
                throw new Exception('Masih ada pesanan berstatus Baru.');
            }

            $subtotal = 0;
            $kebutuhan = [];   // bahan_id => total bahan yang dibutuhkan (semua item digabung)
            $detail = [];

            foreach ($items as $item) {
                $menu = Menu::with('resep')->find($item['menu_id'] ?? 0);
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

                foreach ($menu->resep as $resep) {
                    $kebutuhan[$resep->bahan_id] = ($kebutuhan[$resep->bahan_id] ?? 0) + $resep->jumlah_bahan * $jumlah;
                }

                $subtotal += $menu->harga * $jumlah;
                $detail[] = [
                    'menu_id' => $menu->id,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $menu->harga,   // harga saat ini, supaya struk lama tidak berubah
                    'subtotal' => $menu->harga * $jumlah,
                ];
            }

            // Cek stok bahan
            $kurang = [];
            foreach ($kebutuhan as $bahanId => $butuh) {
                $bahan = Bahan::find($bahanId);
                if (round($bahan->stok, 2) < round($butuh, 2)) {
                    $kurang[] = $bahan->nama_bahan . ' (butuh ' . (float) $butuh . ' ' . $bahan->satuan . ', ada ' . (float) $bahan->stok . ')';
                }
            }
            if (count($kurang) > 0) {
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

            $pesanan->detail()->createMany($detail);

            // Potong stok
            foreach ($kebutuhan as $bahanId => $butuh) {
                Bahan::where('id', $bahanId)->decrement('stok', $butuh);
            }

            return $pesanan;
        });
    }

    // Baru -> Diproses -> Selesai. Hanya maju satu langkah.
    public function majukanStatus(): void
    {
        $this->refresh();   // baca status terbaru dari database (tampilan bisa sudah usang)

        if ($this->status == 'Baru') {
            $this->update(['status' => 'Diproses']);
        } elseif ($this->status == 'Diproses') {
            $this->update(['status' => 'Selesai']);
        }
    }

    // Hanya saat status Baru. Bahan dikembalikan ke stok sesuai resep x jumlah.
    public function batalkan(): void
    {
        $this->refresh();

        if ($this->status != 'Baru') {
            return;
        }

        DB::transaction(function () {
            foreach ($this->detail as $baris) {
                foreach ($baris->menu->resep as $resep) {
                    $resep->bahan->increment('stok', $resep->jumlah_bahan * $baris->jumlah);
                }
            }

            $this->update(['status' => 'Dibatalkan']);
        });
    }
}