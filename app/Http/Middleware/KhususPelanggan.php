<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Hanya akun berperan pelanggan yang boleh memakai API ini
class KhususPelanggan
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'pelanggan') {
            return response()->json(['message' => 'Hanya untuk pelanggan.'], 403);
        }

        return $next($request);
    }
}