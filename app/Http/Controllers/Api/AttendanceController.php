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
        'operator_id' => 'required|exists:pegawais,Id_Pegawai',
        'tipe'        => 'required|in:masuk,pulang',   // ← jenis → tipe
        'latitude'    => 'required|numeric',
        'longitude'   => 'required|numeric',
        'shift'       => 'nullable|string',
        'keterangan'  => 'nullable|string',
    ]);

    $absensi = Absensi::create([
        'Id_Pegawai' => $request->operator_id,
        'tipe'       => $request->tipe,                // ← jenis → tipe
        'waktu'      => now(),
        'latitude'   => $request->latitude,
        'longitude'  => $request->longitude,
        'keterangan' => $request->keterangan,          // ← fix: shift → keterangan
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
        $request->validate([
            'operator_id' => 'required|exists:pegawais,Id_Pegawai',
        ]);

        $absensis = Absensi::where('Id_Pegawai', $request->operator_id)
            ->orderByDesc('waktu')
            ->get();

        return response()->json(['data' => $absensis]);
    }
}
