<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\AttendanceLocation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $pegawai = auth('api')->user();
        if (! $pegawai || $pegawai->Jabatan !== 'Staf') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Absensi hanya tersedia untuk role Staf.',
            ], 403);
        }

        // Endpoint lama tidak memeriksa fake GPS & jam kerja.
        if (! config('app.attendance_legacy_enabled')) {
            return response()->json([
                'success' => false,
                'status'  => 'error',
                'message' => 'Perbarui aplikasi untuk melakukan absensi.',
            ], 410);
        }

        $validated = $request->validate([
            'tipe'        => 'required|in:masuk,pulang',
            'latitude'    => 'required|numeric|between:-90,90',
            'longitude'   => 'required|numeric|between:-180,180',
            'shift'       => 'nullable|string',
            'keterangan'  => 'nullable|string|max:500',
            'foto'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'foto_wajah'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'foto_kerja'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        ['lat' => $officeLatitude, 'lng' => $officeLongitude, 'radius' => $allowedRadius] = AttendanceLocation::current();

        if ($officeLatitude !== null && $officeLongitude !== null && $allowedRadius > 0) {
            $distance = $this->distanceMeters(
                (float) $officeLatitude,
                (float) $officeLongitude,
                (float) $request->latitude,
                (float) $request->longitude
            );

            if ($distance > $allowedRadius) {
                return response()->json([
                    'success' => false,
                    'status'  => 'error',
                    'message' => 'Lokasi absensi berada di luar area yang diizinkan.',
                ], 422);
            }
        }

        $fotoPath = $request->hasFile('foto')
            ? $request->file('foto')->store('absensi', 'public')
            : null;
        $fotoWajahPath = $request->hasFile('foto_wajah')
            ? $request->file('foto_wajah')->store('absensi', 'public')
            : null;
        $fotoKerjaPath = $request->hasFile('foto_kerja')
            ? $request->file('foto_kerja')->store('absensi', 'public')
            : null;

        $absensi = Absensi::create([
            'Id_Pegawai' => $pegawai->Id_Pegawai,
            'tipe'       => $validated['tipe'],
            // Fix: simpan shift yang sudah divalidasi agar tidak hilang.
            'shift'      => $pegawai->shift?->nama ?? $validated['shift'] ?? null,
            'waktu'      => now(),
            'foto_path'  => $fotoPath,
            'foto_wajah_path' => $fotoWajahPath,
            'foto_kerja_path' => $fotoKerjaPath,
            'latitude'   => $validated['latitude'],
            'longitude'  => $validated['longitude'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return response()->json([
            'success'       => true,
            'status'        => 'success',
            'message'       => 'Absensi ' . $validated['tipe'] . ' berhasil dicatat.',
            'attendance_id' => (string) $absensi->id,
            'foto_url'      => $fotoPath ? asset('storage/' . $fotoPath) : null,
            'data'          => $this->formatAbsensi($absensi),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'tipe' => 'nullable|in:masuk,pulang',
        ]);

        $pegawai = auth('api')->user();
        if (! $pegawai || $pegawai->Jabatan !== 'Staf') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Absensi hanya tersedia untuk role Staf.',
            ], 403);
        }

        $query = Absensi::where('Id_Pegawai', $pegawai->Id_Pegawai)
            ->orderByDesc('waktu');

        if ($request->filled('tipe')) {
            $query->where('tipe', $request->input('tipe'));
        }

        if ($request->has('per_page')) {
            $perPage = max(1, (int) $request->input('per_page'));
            $data = $query->paginate($perPage)->through(
                fn (Absensi $absensi) => $this->formatAbsensi($absensi)
            );
        } else {
            $data = $query->get()->map(
                fn (Absensi $absensi) => $this->formatAbsensi($absensi)
            );
        }

        return response()->json([
            'success' => true,
            'status'  => 'success',
            'data'    => $data,
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $pegawai = auth('api')->user();
        $absensi = Absensi::where('id', $id)
            ->where('Id_Pegawai', $pegawai->Id_Pegawai)
            ->firstOrFail();

        return response()->json([
            'success' => true,
            'status'  => 'success',
            'data'    => $this->formatAbsensi($absensi),
        ]);
    }

    private function formatAbsensi(Absensi $a): array
    {
        return [
            'id'            => $a->id,
            'attendance_id' => (string) $a->id,
            'Id_Pegawai'    => $a->Id_Pegawai,
            'tipe'          => $a->tipe,
            // Fix: sertakan shift pada response absensi.
            'shift'         => $a->shift,
            'waktu'         => $a->waktu?->toIso8601String(),
            'foto_url'      => ($p = $a->foto_path ?? $a->foto_wajah_path) ? asset('storage/' . $p) : null,
            'foto_lokasi_url' => $a->foto_path ? asset('storage/' . $a->foto_path) : null,
            'foto_wajah_url' => $a->foto_wajah_path ? asset('storage/' . $a->foto_wajah_path) : null,
            'foto_kerja_url' => $a->foto_kerja_path ? asset('storage/' . $a->foto_kerja_path) : null,
            'latitude'      => (float) $a->latitude,
            'longitude'     => (float) $a->longitude,
            'keterangan'    => $a->keterangan,
            'created_at'    => $a->created_at?->toIso8601String(),
        ];
    }

    private function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($lonDelta / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
