<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AbsensiController extends Controller
{
    // ── GET /api/absensi ─────────────────────────────────────────────────

    /**
     * Riwayat absensi milik pegawai yang sedang login.
     * Query params: ?tipe=masuk|pulang  &per_page=15
     */
    public function index(Request $request): JsonResponse
    {
        $pegawai = auth('api')->user();

        $query = Absensi::where('Id_Pegawai', $pegawai->Id_Pegawai)
            ->orderByDesc('waktu');

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->tipe);
        }

        $perPage = (int) $request->input('per_page', 15);
        $data    = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data'   => $data->through(fn ($a) => $this->formatAbsensi($a)),
        ]);
    }

    // ── GET /api/absensi/{id} ─────────────────────────────────────────────

    public function show(int $id): JsonResponse
    {
        $pegawai = auth('api')->user();

        $absensi = Absensi::where('id', $id)
            ->where('Id_Pegawai', $pegawai->Id_Pegawai)
            ->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data'   => $this->formatAbsensi($absensi),
        ]);
    }

    // ── POST /api/absensi ─────────────────────────────────────────────────

    /**
     * Check-in (masuk) atau check-out (pulang).
     * Form-data fields: tipe, latitude, longitude, keterangan?, foto? (file)
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'tipe'       => ['required', 'in:masuk,pulang'],
            'latitude'   => ['required', 'numeric', 'between:-90,90'],
            'longitude'  => ['required', 'numeric', 'between:-180,180'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'foto'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $pegawai  = auth('api')->user();
        $fotoPath = null;

        // Upload foto jika ada
        if ($request->hasFile('foto')) {
            $fotoPath = $request->file('foto')->store(
                'absensi',          // sub-folder
                'public'            // disk → storage/app/public/absensi
            );
        }

        $absensi = Absensi::create([
            'Id_Pegawai' => $pegawai->Id_Pegawai,
            'tipe'       => $request->tipe,
            'waktu'      => now(),
            'foto_path'  => $fotoPath,
            'latitude'   => $request->latitude,
            'longitude'  => $request->longitude,
            'keterangan' => $request->keterangan,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Absensi ' . $request->tipe . ' berhasil dicatat.',
            'data'    => $this->formatAbsensi($absensi),
        ], 201);
    }

    // ── Helper ────────────────────────────────────────────────────────────

    private function formatAbsensi(Absensi $a): array
    {
        return [
            'id'          => $a->id,
            'Id_Pegawai'  => $a->Id_Pegawai,
            'tipe'        => $a->tipe,
            'waktu'       => $a->waktu?->toIso8601String(),
            'foto_url'    => $a->foto_path ? asset('storage/' . $a->foto_path) : null,
            'latitude'    => (float) $a->latitude,
            'longitude'   => (float) $a->longitude,
            'keterangan'  => $a->keterangan,
            'created_at'  => $a->created_at?->toIso8601String(),
        ];
    }

    public function store(Request $request)
    {
    $request->validate([
        'tipe'  => 'required|in:masuk,pulang',
        'waktu' => 'nullable|date',
        // tambahkan field lain sesuai tabel absensi
    ]);

    $pegawai = auth()->user(); // dari JWT middleware

    $absensi = Absensi::create([
        'Id_Pegawai' => $pegawai->Id_Pegawai,
        'tipe'       => $request->tipe,
        'waktu'      => $request->waktu ?? now(),
        // field lain...
    ]);

    return response()->json([
        'message' => 'Absensi berhasil dicatat',
        'data'    => $absensi,
    ], 201);
}
}
