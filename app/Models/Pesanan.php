<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    public function hitungTotal(): void
    {
        $subtotal = (float) $this->detail()->sum('subtotal');
        $biayaLayanan = $subtotal * 0.05;
        $pajak = ($subtotal + $biayaLayanan) * 0.10;
        $total = $subtotal + $biayaLayanan + $pajak;

        $this->update([
            'subtotal' => $subtotal,
            'biaya_layanan' => $biayaLayanan,
            'pajak' => $pajak,
            'total' => $total,
        ]);
    }

    public function kembalikanStok(): void
    {
        foreach ($this->detail as $item) {
            if ($item->menu) {
                foreach ($item->menu->resep as $r) {
                    if ($r->bahan) {
                        $r->bahan->increment('stok', $r->jumlah_bahan * $item->jumlah);
                    }
                }
            }
        }
    }
}