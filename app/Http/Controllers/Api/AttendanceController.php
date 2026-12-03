<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'tipe'        => 'required|in:masuk,pulang',
            'latitude'    => 'required|numeric|between:-90,90',
            'longitude'   => 'required|numeric|between:-180,180',
            'shift'       => 'nullable|string',
            'keterangan'  => 'nullable|string|max:500',
        ]);

        $pegawai = auth('api')->user();

        $officeLatitude = config('app.attendance_latitude');
        $officeLongitude = config('app.attendance_longitude');
        $allowedRadius = (float) config('app.attendance_radius_meters', 0);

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
                    'message' => 'Lokasi absensi berada di luar area yang diizinkan.',
                ], 422);
            }
        }

        $absensi = Absensi::create([
            'Id_Pegawai' => $pegawai->Id_Pegawai,
            'tipe'       => $request->tipe,
            'waktu'      => now(),
            'latitude'   => $request->latitude,
            'longitude'  => $request->longitude,
            'keterangan' => $request->keterangan,
        ]);

        return response()->json([
            'success'       => true,
            'message'       => 'Absensi berhasil dicatat',
            'attendance_id' => (string) $absensi->id,
            'data'          => $absensi,
        ], 201);
    }

    public function index(Request $request)
    {
        $pegawai = auth('api')->user();

        $absensis = Absensi::where('Id_Pegawai', $pegawai->Id_Pegawai)
            ->orderByDesc('waktu')
            ->get();

        return response()->json(['data' => $absensis]);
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
