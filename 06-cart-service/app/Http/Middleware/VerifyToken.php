<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Facades\JWTAuth;

// CATATAN HARMONISASI:
// Modul asli P5 memverifikasi token dengan HTTP call ke Auth Service.
// Supaya konsisten dengan arsitektur shared-database (P4 revisi, dipakai P6-P10)
// dan supaya sistem tidak error saat Auth Service sedang tidak jalan,
// verifikasi token di sini dilakukan LOKAL memakai JWT_SECRET yang sama.
class VerifyToken
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();
        } catch (TokenExpiredException $e) {
            return response()->json(['error' => 'Token kadaluarsa'], 401);
        } catch (TokenInvalidException|JWTException $e) {
            return response()->json(['error' => 'Token tidak valid'], 401);
        }

        if (! $user) {
            return response()->json(['error' => 'Token tidak ditemukan'], 401);
        }

        if (! empty($roles) && ! in_array($user->role, $roles)) {
            return response()->json(['error' => 'Akses ditolak, role tidak sesuai'], 403);
        }

        $request->merge(['auth_user' => $user]);

        return $next($request);
    }
}
