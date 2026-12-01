<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // ── POST /api/reports ─────────────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'operator_id'    => ['required', 'string', 'exists:pegawais,Id_Pegawai'],
            'machine_name'   => ['required', 'string', 'max:100'],
            'shift'          => ['required', 'string', 'max:30'],
            'machine_status' => ['required', 'string', 'max:50'],
            'notes'          => ['nullable', 'string'],
            'has_photo'      => ['required', 'boolean'],
            'reported_at'    => ['required', 'integer'],
        ]);

        $reportCode = 'RPT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        $reportedAt = Carbon::createFromTimestampMs($validated['reported_at'], 'Asia/Jakarta');

        DB::transaction(function () use ($validated, $reportCode, $reportedAt) {
            // 1. Simpan detail laporan ShiftSnap
            DB::table('machine_reports')->insert([
                'report_code'    => $reportCode,
                'id_pegawai'     => $validated['operator_id'],
                'machine_name'   => $validated['machine_name'],
                'shift'          => $validated['shift'],
                'machine_status' => $validated['machine_status'],
                'notes'          => $validated['notes'] ?? '',
                'has_photo'      => $validated['has_photo'],
                'reported_at'    => $reportedAt,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            // 2. Catat juga ke tabel absensis agar tampil di Web AdminLTE
            Absensi::create([
                'Id_Pegawai' => $validated['operator_id'],
                'tipe'       => 'masuk',
                'waktu'      => $reportedAt,
                'foto_path'  => null,
                'latitude'   => 0.0000000,
                'longitude'  => 0.0000000,
                'keterangan' => "[ShiftSnap - {$reportCode}] {$validated['machine_name']} ({$validated['shift']}) - Status: {$validated['machine_status']}. " . ($validated['notes'] ?? ''),
            ]);
        });

        return response()->json([
            'success'          => true,
            'message'          => 'Laporan shift & absensi berhasil dicatat.',
            'report_id'        => $reportCode,
            'server_timestamp' => now()->toIso8601String(),
        ], 201);
    }

    // ── GET /api/reports?operator_id=...&page=1&limit=20 ──────────────────
    public function index(Request $request): JsonResponse
    {
        $operatorId = $request->query('operator_id');
        $limit      = (int) $request->query('limit', 20);

        $query = DB::table('machine_reports')->orderByDesc('reported_at');

        if ($operatorId) {
            $query->where('id_pegawai', $operatorId);
        }

        $reports = $query->paginate($limit);

        $data = collect($reports->items())->map(fn ($item) => [
            'success'          => true,
            'message'          => "{$item->machine_name} ({$item->shift}) - {$item->machine_status}",
            'report_id'        => $item->report_code,
            'server_timestamp' => Carbon::parse($item->created_at)->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    // ── GET /api/reports/{id} ─────────────────────────────────────────────
    public function show(string $id): JsonResponse
    {
        $report = DB::table('machine_reports')->where('report_code', $id)->first();

        if (! $report) {
            return response()->json([
                'success'          => false,
                'message'          => 'Laporan tidak ditemukan.',
                'report_id'        => $id,
                'server_timestamp' => now()->toIso8601String(),
            ], 404);
        }

        return response()->json([
            'success'          => true,
            'message'          => "{$report->machine_name} ({$report->shift}) - {$report->machine_status}",
            'report_id'        => $report->report_code,
            'server_timestamp' => Carbon::parse($report->created_at)->toIso8601String(),
        ]);
    }
}
