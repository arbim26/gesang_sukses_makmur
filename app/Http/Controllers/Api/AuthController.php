<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;

class AuthController extends Controller
{
    // ── POST /api/auth/login ──────────────────────────────────────────────
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'Id_Pegawai' => ['required', 'string'],
            'password'   => ['required', 'string'],
        ]);

        $pegawai = Pegawai::where('Id_Pegawai', $request->Id_Pegawai)->first();

        if (! $pegawai || ! Hash::check($request->password, $pegawai->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'ID Pegawai atau password salah.',
            ], 401);
        }

        if (! $pegawai->hasJabatan('Staf')) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Aplikasi mobile hanya dapat digunakan oleh staf.',
            ], 403);
        }

        try {
            $token = JWTAuth::fromUser($pegawai);
        } catch (JWTException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Gagal membuat token. Coba lagi.',
            ], 500);
        }

        return response()->json([
            'status'       => 'success',
            'message'      => 'Login berhasil.',
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => config('jwt.ttl', 60) * 60,
            'pegawai'      => [
                'Id_Pegawai'   => $pegawai->Id_Pegawai,
                'Nama_Pegawai' => $pegawai->Nama_Pegawai,
                'Jabatan'      => $pegawai->Jabatan,
            ],
        ]);
    }

    // ── POST /api/auth/logout ─────────────────────────────────────────────
    public function logout(): JsonResponse
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (JWTException) {
            // Token sudah tidak valid, lanjutkan saja
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Logout berhasil.',
        ]);
    }

    // ── POST /api/auth/refresh ────────────────────────────────────────────
    public function refresh(): JsonResponse
    {
        try {
            $newToken = JWTAuth::refresh(JWTAuth::getToken());
        } catch (JWTException $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Token tidak dapat diperbarui. Login ulang.',
            ], 401);
        }

        return response()->json([
            'status'       => 'success',
            'access_token' => $newToken,
            'token_type'   => 'bearer',
            'expires_in'   => config('jwt.ttl', 60) * 60,
        ]);
    }

    // ── GET /api/auth/me ──────────────────────────────────────────────────
    public function me(): JsonResponse
    {
        $pegawai = auth('api')->user();

        return response()->json([
            'status'  => 'success',
            'pegawai' => [
                'Id_Pegawai'   => $pegawai->Id_Pegawai,
                'Nama_Pegawai' => $pegawai->Nama_Pegawai,
                'Jabatan'      => $pegawai->Jabatan,
            ],
        ]);
    }
}
