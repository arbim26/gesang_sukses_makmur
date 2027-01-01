<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ReadOnlyDireksi
{
    public function handle(Request $request, Closure $next)
    {
        $pegawai = auth('pegawai')->user();

        if (! $pegawai || $pegawai->Jabatan !== 'Direksi') {
            return $next($request);
        }

        $blockedGet = $request->isMethod('GET') && (
            str_ends_with($request->path(), '/create')
            || str_contains($request->path(), '/edit')
        );

        if ($blockedGet) {
            return redirect()->back()->with('error', 'Direksi memiliki akses lihat saja dan tidak dapat membuka form perubahan data.');
        }

        if (in_array(strtoupper($request->getMethod()), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Direksi memiliki akses lihat saja dan tidak dapat mengubah data.',
                ], 403);
            }

            return redirect()->back()->with('error', 'Direksi memiliki akses lihat saja dan tidak dapat mengubah data.');
        }

        return $next($request);
    }
}
