<x-filament-panels::page>
    <style>
        .tabel { width: 100%; border-collapse: collapse; }
        .tabel th, .tabel td { padding: 6px 10px; border-bottom: 1px solid #ccc; text-align: left; }
        .isian { border: 1px solid #aaa; border-radius: 6px; padding: 4px 8px; background: transparent; }
        .galat { color: red; font-size: 14px; }
    </style>

    <x-filament::section heading="Reset Password Pelanggan">
        <p>Isi password sementara (minimal 8 karakter), lalu klik Reset pada pelanggan yang lupa password.
           Pelanggan wajib menggantinya saat login berikutnya.</p>

        <p>
            Cari no HP <input type="text" class="isian" wire:model.live="cari">
            Password sementara <input type="text" class="isian" wire:model="passwordSementara">
        </p>
        @error('passwordSementara') <div class="galat">{{ $message }}</div> @enderror

        <table class="tabel">
            <tr>
                <th>No HP</th>
                <th></th>
            </tr>
            @forelse ($daftarPelanggan as $pelanggan)
                <tr>
                    <td>{{ $pelanggan->no_hp }}</td>
                    <td>
                        <x-filament::button size="sm" wire:click="resetPassword({{ $pelanggan->id }})"
                            wire:confirm="Reset password pelanggan ini?">Reset</x-filament::button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="2">Belum ada pelanggan.</td></tr>
            @endforelse
        </table>
    </x-filament::section>
</x-filament-panels::page>