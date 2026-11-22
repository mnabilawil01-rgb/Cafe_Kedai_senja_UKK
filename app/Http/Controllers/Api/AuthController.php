<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Daftar sendiri. Aturan no HP: hanya angka, 10 sampai 15 digit, tidak boleh sama dengan akun lain.
    public function register(Request $request)
    {
        $request->validate([
            'no_hp' => ['required', 'regex:/^[0-9]{10,15}$/', 'unique:users,no_hp'],
            'password' => 'required|min:8',
        ], [
            'no_hp.regex' => 'No HP hanya boleh angka, 10 sampai 15 digit.',
            'no_hp.unique' => 'No HP sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        User::create([
            'no_hp' => $request->no_hp,
            'password' => $request->password,
            'role' => 'pelanggan',
        ]);

        return response()->json(['message' => 'Pendaftaran berhasil. Silakan login.'], 201);
    }

    public function login(Request $request)
    {
        $request->validate([
            'no_hp' => 'required',
            'password' => 'required',
        ]);

        $user = User::where('no_hp', $request->no_hp)->where('role', 'pelanggan')->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'No HP atau password salah.'], 401);
        }

        return response()->json([
            'token' => $user->createToken('apk')->plainTextToken,
            'must_change_password' => $user->must_change_password,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil logout.']);
    }

    public function gantiPassword(Request $request)
    {
        $request->validate([
            'password_lama' => 'required',
            'password_baru' => 'required|min:8|different:password_lama',
        ], [
            'password_baru.min' => 'Password baru minimal 8 karakter.',
            'password_baru.different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $user = $request->user();

        if (! Hash::check($request->password_lama, $user->password)) {
            return response()->json(['message' => 'Password lama salah.'], 422);
        }

        $user->update([
            'password' => $request->password_baru,
            'must_change_password' => false,
        ]);

        return response()->json(['message' => 'Password berhasil diganti.']);
    }
}