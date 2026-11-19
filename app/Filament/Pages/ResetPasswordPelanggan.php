<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ResetPasswordPelanggan extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-lock-open';

    protected static ?string $title = 'Reset Password Pelanggan';

    protected string $view = 'reset-password-pelanggan';

    public string $cari = '';
    public string $passwordSementara = '';

    // Hanya kasir
    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'kasir';
    }

    protected function getViewData(): array
    {
        return [
            'daftarPelanggan' => User::where('role', 'pelanggan')
                ->where('no_hp', 'like', '%' . $this->cari . '%')
                ->orderBy('no_hp')
                ->limit(20)
                ->get(),
        ];
    }

    public function resetPassword(int $id): void
    {
        abort_unless(auth()->user()?->role === 'kasir', 403);

        $this->validate([
            'passwordSementara' => 'required|min:8',
        ], [
            'passwordSementara.required' => 'Isi password sementara dulu.',
            'passwordSementara.min' => 'Password sementara minimal 8 karakter.',
        ]);

        $pelanggan = User::where('role', 'pelanggan')->findOrFail($id);

        // wajib ganti password saat login berikutnya
        $pelanggan->update([
            'password' => $this->passwordSementara,
            'must_change_password' => true,
        ]);

        $this->reset('passwordSementara');

        Notification::make()
            ->title('Password ' . $pelanggan->no_hp . ' berhasil direset')
            ->success()
            ->send();
    }
}