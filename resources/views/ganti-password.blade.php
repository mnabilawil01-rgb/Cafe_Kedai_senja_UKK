<x-filament-panels::page>
    <style>
        .form-password { max-width: 420px; display: flex; flex-direction: column; gap: 14px; }
        .form-password input { width: 100%; border: 1px solid #aaa; border-radius: 6px; padding: 6px 10px; background: transparent; }
        .pesan-error { color: red; font-size: 14px; }
    </style>

    <x-filament::section heading="Ganti Password">
        <form wire:submit="simpan" class="form-password">
            <div>
                <label>Password lama</label>
                <input type="password" wire:model="passwordLama">
                @error('passwordLama') <div class="pesan-error">{{ $message }}</div> @enderror
            </div>

            <div>
                <label>Password baru (minimal 8 karakter)</label>
                <input type="password" wire:model="passwordBaru">
                @error('passwordBaru') <div class="pesan-error">{{ $message }}</div> @enderror
            </div>

            <div>
                <label>Ulangi password baru</label>
                <input type="password" wire:model="passwordKonfirmasi">
            </div>

            <div>
                <x-filament::button type="submit">Simpan</x-filament::button>
            </div>
        </form>
    </x-filament::section>
</x-filament-panels::page>