<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Pesanan extends Model
{
    protected $table = 'pesanan';
    public $timestamps = false;

    protected $fillable = [
        'kasir_id',
        'pelanggan_id',
        'kode_pesanan',
        'tanggal',
        'no_meja',
        'metode_pembayaran',
        'status',
        'subtotal',
        'biaya_layanan',
        'pajak',
        'total',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'datetime'];
    }

    // Auto-generate Kode Pesanan (Contoh: ABC-123)
    protected static function booted(): void
    {
        static::creating(function ($pesanan) {
            if (empty($pesanan->kode_pesanan)) {
                do {
                    $huruf = strtoupper(Str::random(3));
                    $angka = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
                    $kode = $huruf . '-' . $angka;
                } while (static::where('kode_pesanan', $kode)->exists());

                $pesanan->kode_pesanan = $kode;
            }
        });
    }

    // --- RELASI ---
    public function kasir(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelanggan_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id');
    }

    public function detailPesanans(): HasMany
    {
        return $this->detail();
    }

    // TRANSAKSI
    public static function buat(array $items, int $noMeja, string $metode, ?int $kasirId = null, ?int $pelangganId = null): self
    {
        if ($noMeja < 1 || $noMeja > 10) throw new Exception('Nomor meja harus 1 sampai 10.');
        if (!in_array($metode, ['Tunai', 'QRIS'])) throw new Exception('Metode bayar harus Tunai atau QRIS.');
        if (empty($items)) throw new Exception('Pesanan harus berisi minimal 1 item.');

        return DB::transaction(function () use ($items, $noMeja, $metode, $kasirId, $pelangganId) {
            if ($pelangganId && self::where('pelanggan_id', $pelangganId)->where('status', 'Baru')->exists()) {
                throw new Exception('Masih ada pesanan berstatus Baru.');
            }

            $subtotal = 0;
            $kebutuhan = [];
            $detail = [];

            foreach ($items as $item) {
                $menu = Menu::with('resep')->find($item['menu_id'] ?? 0);
                $jumlah = (int) ($item['jumlah'] ?? 0);

                if (!$menu || !$menu->status_aktif) throw new Exception('Menu tidak ditemukan atau nonaktif.');
                if ($menu->resep->isEmpty()) throw new Exception("Menu {$menu->nama_menu} belum punya resep.");
                if ($jumlah < 1) throw new Exception('Jumlah minimal 1.');

                foreach ($menu->resep as $resep) {
                    $kebutuhan[$resep->bahan_id] = ($kebutuhan[$resep->bahan_id] ?? 0) + ($resep->jumlah_bahan * $jumlah);
                }

                $itemSubtotal = $menu->harga * $jumlah;
                $subtotal += $itemSubtotal;
                $detail[] = [
                    'menu_id' => $menu->id,
                    'jumlah' => $jumlah,
                    'harga_satuan' => $menu->harga,
                    'subtotal' => $itemSubtotal,
                ];
            }

            // Cek ketersediaan stok bahan baku
            $kurang = [];
            foreach ($kebutuhan as $bahanId => $butuh) {
                $bahan = Bahan::find($bahanId);
                if (round($bahan->stok, 2) < round($butuh, 2)) {
                    $kurang[] = "{$bahan->nama_bahan} (butuh {$butuh} {$bahan->satuan}, ada {$bahan->stok})";
                }
            }
            if (!empty($kurang)) throw new Exception('Stok kurang: ' . implode(', ', $kurang));

            // Perhitungan Service (5%) & Pajak (10%)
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

            // Potong stok bahan baku
            foreach ($kebutuhan as $bahanId => $butuh) {
                Bahan::where('id', $bahanId)->decrement('stok', $butuh);
            }

            return $pesanan;
        });
    }

    public function majukanStatus(): void
    {
        $this->refresh();
        if ($this->status === 'Baru') {
            $this->update(['status' => 'Diproses']);
        } elseif ($this->status === 'Diproses') {
            $this->update(['status' => 'Selesai']);
        }
    }

    public function batalkan(): void
    {
        $this->refresh();
        if ($this->status !== 'Baru') return;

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