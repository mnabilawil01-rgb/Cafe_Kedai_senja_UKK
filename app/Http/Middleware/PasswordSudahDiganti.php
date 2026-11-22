<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Selama masih memakai password sementara dari kasir, pelanggan hanya boleh mengganti password
class PasswordSudahDiganti
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->must_change_password) {
            return response()->json([
                'message' => 'Anda harus mengganti password sementara dulu.',
                'must_change_password' => true,
            ], 403);
        }

        return $next($request);
    }
}