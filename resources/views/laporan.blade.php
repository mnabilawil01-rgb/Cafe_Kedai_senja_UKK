<x-filament-panels::page>
    <style>
        .tabel { width: 100%; border-collapse: collapse; }
        .tabel th, .tabel td { padding: 6px 10px; border-bottom: 1px solid #ccc; text-align: left; }
        .kanan { text-align: right !important; }
        .merah { color: red; }
        .hijau { color: green; }
    </style>

    <x-filament::section heading="Penjualan per Menu">
        Dari <input type="date" wire:model.live="dari">
        Sampai <input type="date" wire:model.live="sampai">

        <table class="tabel">
            <tr>
                <th>Menu</th>
                <th class="kanan">Terjual</th>
                <th class="kanan">Pendapatan</th>
            </tr>
            @forelse ($penjualan as $baris)
                <tr>
                    <td>{{ $baris->nama_menu }}</td>
                    <td class="kanan">{{ $baris->terjual }}</td>
                    <td class="kanan">Rp {{ number_format($baris->pendapatan, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Belum ada penjualan pada periode ini.</td></tr>
            @endforelse
        </table>
    </x-filament::section>

    <x-filament::section heading="Bahan Menipis">
        <table class="tabel">
            <tr>
                <th>Bahan</th>
                <th class="kanan">Stok</th>
                <th class="kanan">Batas minimum</th>
            </tr>
            @forelse ($menipis as $bahan)
                <tr>
                    <td>{{ $bahan->nama_bahan }}</td>
                    <td class="kanan">{{ $bahan->stok + 0 }} {{ $bahan->satuan }}</td>
                    <td class="kanan">{{ $bahan->stok_minimum + 0 }} {{ $bahan->satuan }}</td>
                </tr>
            @empty
                <tr><td colspan="3">Tidak ada bahan yang menipis.</td></tr>
            @endforelse
        </table>
    </x-filament::section>

    <x-filament::section heading="Margin per Menu">
        <table class="tabel">
            <tr>
                <th>Menu</th>
                <th class="kanan">Harga jual</th>
                <th class="kanan">HPP</th>
                <th class="kanan">Margin</th>
            </tr>
            @foreach ($margin as $menu)
                <tr>
                    <td>{{ $menu->nama_menu }}</td>
                    <td class="kanan">Rp {{ number_format($menu->harga, 0, ',', '.') }}</td>
                    <td class="kanan">Rp {{ number_format($menu->hpp(), 0, ',', '.') }}</td>
                    <td class="kanan {{ $menu->harga >= $menu->hpp() ? 'hijau' : 'merah' }}">
                        Rp {{ number_format($menu->harga - $menu->hpp(), 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </table>
    </x-filament::section>
</x-filament-panels::page>