<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class GantiPassword extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?string $title = 'Ganti Password';

    protected static ?int $navigationSort = 99;

    protected string $view = 'ganti-password';

    public string $passwordLama = '';
    public string $passwordBaru = '';
    public string $passwordKonfirmasi = '';

    // Kasir dan Manajer boleh mengganti password sendiri
    public static function canAccess(): bool
    {
        return in_array(auth()->user()?->role, ['manajer', 'kasir']);
    }

    public function simpan(): void
    {
        $this->validate([
            'passwordLama' => 'required',
            'passwordBaru' => 'required|min:8|same:passwordKonfirmasi|different:passwordLama',
        ], [
            'passwordLama.required' => 'Password lama wajib diisi.',
            'passwordBaru.required' => 'Password baru wajib diisi.',
            'passwordBaru.min' => 'Password baru minimal 8 karakter.',
            'passwordBaru.same' => 'Konfirmasi password tidak sama.',
            'passwordBaru.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $user = Auth::user();

        if (! Hash::check($this->passwordLama, $user->password)) {
            $this->addError('passwordLama', 'Password lama salah.');
            return;
        }

        $user->update(['password' => $this->passwordBaru]);   // di-hash otomatis oleh model

        // Supaya sesi yang sedang dipakai tidak ikut keluar setelah password berubah
        session()->put('password_hash_web', $user->password);

        $this->reset(['passwordLama', 'passwordBaru', 'passwordKonfirmasi']);

        Notification::make()->title('Password berhasil diganti')->success()->send();
    }
}