<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    // ── POST /api/attendance ──────────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'operator_id' => ['required', 'string', 'exists:pegawais,Id_Pegawai'],
            'jenis'       => ['required', 'in:MASUK,PULANG'],
            'timestamp'   => ['required', 'integer'],
            'latitude'    => ['required', 'numeric', 'between:-90,90'],
            'longitude'   => ['required', 'numeric', 'between:-180,180'],
            'shift'       => ['nullable', 'string', 'max:60'],
        ]);

        $waktu = \Carbon\Carbon::createFromTimestampMs($request->timestamp, 'Asia/Jakarta');
        $tipe  = strtolower($request->jenis); // MASUK → masuk

        $absensi = Absensi::create([
            'Id_Pegawai' => $request->operator_id,
            'tipe'       => $tipe,
            'waktu'      => $waktu,
            'foto_path'  => null,
            'latitude'   => $request->latitude,
            'longitude'  => $request->longitude,
            'keterangan' => $request->shift,
        ]);

        return response()->json([
            'success'       => true,
            'message'       => 'Absensi ' . $tipe . ' berhasil dicatat.',
            'attendance_id' => (string) $absensi->id,
        ], 201);
    }

    // ── GET /api/attendance?operator_id=... ───────────────────────────────
    public function index(Request $request): JsonResponse
    {
        $operatorId = $request->query('operator_id');

        $query = Absensi::orderByDesc('waktu');

        if ($operatorId) {
            $query->where('Id_Pegawai', $operatorId);
        }

        $data = $query->limit(50)->get()->map(fn ($a) => [
            'success'       => true,
            'message'       => ucfirst($a->tipe) . ' – ' . ($a->keterangan ?? ''),
            'attendance_id' => (string) $a->id,
        ]);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }
}
