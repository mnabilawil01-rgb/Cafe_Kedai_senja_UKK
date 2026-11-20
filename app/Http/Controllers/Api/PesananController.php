<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Exception;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    // Buat pesanan. Aturan stok, satu pesanan Baru, dan hitungan struk ada di Pesanan::buat().
    public function store(Request $request)
    {
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.menu_id' => 'required|integer',
            'items.*.jumlah' => 'required|integer|min:1',
            'no_meja' => 'required|integer|between:1,10',
            'metode_pembayaran' => 'required|in:Tunai,QRIS',
        ], [
            'no_meja.between' => 'Nomor meja harus 1 sampai 10.',
        ]);

        try {
            $pesanan = Pesanan::buat(
                $data['items'],
                $data['no_meja'],
                $data['metode_pembayaran'],
                null,                    // tidak ada kasir, pesanan dari pelanggan
                $request->user()->id
            );
        } catch (Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);   // mis. "Stok kurang: Susu UHT ..."
        }

        return response()->json($this->struk($pesanan), 201);
    }

    // Hanya pesanan milik pelanggan yang login
    public function index(Request $request)
    {
        $daftar = Pesanan::with('detail.menu')
            ->where('pelanggan_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return $daftar->map(fn ($pesanan) => $this->struk($pesanan));
    }

    // Pesanan orang lain tidak ditemukan (404)
    public function show(Request $request, int $id)
    {
        $pesanan = Pesanan::with('detail.menu')
            ->where('pelanggan_id', $request->user()->id)
            ->find($id);

        if (! $pesanan) {
            return response()->json(['message' => 'Pesanan tidak ditemukan.'], 404);
        }

        return $this->struk($pesanan);
    }

    private function struk(Pesanan $pesanan): array
    {
        return [
            'id' => $pesanan->id,
            'tanggal' => $pesanan->tanggal->format('Y-m-d H:i:s'),
            'no_meja' => $pesanan->no_meja,
            'metode_pembayaran' => $pesanan->metode_pembayaran,
            'status' => $pesanan->status,
            'items' => $pesanan->detail->map(fn ($d) => [
                'menu' => $d->menu->nama_menu,
                'jumlah' => $d->jumlah,
                'harga_satuan' => (float) $d->harga_satuan,
                'subtotal' => (float) $d->subtotal,
            ]),
            'subtotal' => (float) $pesanan->subtotal,
            'service_charge' => (float) $pesanan->biaya_layanan,
            'pajak' => (float) $pesanan->pajak,
            'total' => (float) $pesanan->total,
        ];
    }
}