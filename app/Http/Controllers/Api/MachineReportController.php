<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MachineReportController extends Controller
{
    /**
     * POST /api/reports
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'machine_name'   => 'required|string|max:100',
            'shift'          => 'required|string|max:30',
            'machine_status' => 'required|string|max:50',
            'notes'          => 'nullable|string',
            'has_photo'      => 'required|in:0,1,true,false',
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'reported_at'    => 'required|integer',
        ]);

        $pegawai = auth('api')->user();
        $reportCode = 'RPT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        $reportedAt = Carbon::createFromTimestampMsUTC($validated['reported_at'])
            ->setTimezone('Asia/Jakarta');
        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('machine-reports', 'public')
            : null;

        DB::table('machine_reports')->insert([
            'report_code'    => $reportCode,
            'id_pegawai'     => $pegawai->Id_Pegawai,
            'machine_name'   => $validated['machine_name'],
            'shift'          => $validated['shift'],
            'machine_status' => $validated['machine_status'],
            'notes'          => $validated['notes'] ?? '',
            'has_photo'      => $photoPath !== null,
            'photo_path'     => $photoPath,
            'reported_at'    => $reportedAt,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        return response()->json([
            'success'          => true,
            'message'          => 'Laporan shift berhasil disimpan.',
            'report_id'        => $reportCode,
            'foto_url'         => $photoPath ? asset('storage/' . $photoPath) : null,
            'server_timestamp' => now()->toIso8601String(),
        ], 201);
    }

    /**
     * GET /api/reports?operator_id=...&page=1&limit=20
     */
    public function index(Request $request): JsonResponse
    {
        $pegawai = auth('api')->user();
        $limit = (int) $request->query('limit', 20);
        $limit = max(1, min($limit, 100));

        $reports = DB::table('machine_reports')
            ->where('id_pegawai', $pegawai->Id_Pegawai)
            ->orderByDesc('reported_at')
            ->paginate($limit);

        $data = collect($reports->items())->map(fn ($item) => [
            'success'          => true,
            'message'          => "{$item->machine_name} ({$item->shift}) - {$item->machine_status}",
            'report_id'        => $item->report_code,
            'machine_name'     => $item->machine_name,
            'shift'            => $item->shift,
            'machine_status'   => $item->machine_status,
            'notes'            => $item->notes,
            'has_photo'        => (bool) $item->has_photo,
            'reported_at'      => Carbon::parse($item->reported_at)->toIso8601String(),
            'foto_url'         => $item->photo_path ? asset('storage/' . $item->photo_path) : null,
            'server_timestamp' => Carbon::parse($item->created_at)->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/reports/{id}
     */
    public function show(string $id): JsonResponse
    {
        $pegawai = auth('api')->user();
        $report = DB::table('machine_reports')
            ->where('report_code', $id)
            ->where('id_pegawai', $pegawai->Id_Pegawai)
            ->first();

        if (!$report) {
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
            'machine_name'     => $report->machine_name,
            'shift'            => $report->shift,
            'machine_status'   => $report->machine_status,
            'notes'            => $report->notes,
            'has_photo'        => (bool) $report->has_photo,
            'reported_at'      => Carbon::parse($report->reported_at)->toIso8601String(),
            'foto_url'         => $report->photo_path ? asset('storage/' . $report->photo_path) : null,
            'server_timestamp' => Carbon::parse($report->created_at)->toIso8601String(),
        ]);
    }
}