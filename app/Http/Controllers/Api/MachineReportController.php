<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
            // Fix: gunakan nama multipart foto yang dikirim Android.
            'foto'           => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            // Fix: validasi seluruh indikator pemeriksaan mesin.
            'cek_pelumas'    => 'nullable|boolean',
            'cek_suhu'       => 'nullable|boolean',
            'cek_listrik'    => 'nullable|boolean',
            'cek_bersih'     => 'nullable|boolean',
            'reported_at'    => 'required|integer',
        ]);

        $pegawai = auth('api')->user();
        // Fix: guard jika token tidak valid atau expired.
        if (!$pegawai) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $reportCode = 'RPT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        // Fix: gunakan method Carbon yang kompatibel, dengan fallback epoch ms.
        try {
            $reportedAt = Carbon::createFromTimestampMsUTC($validated['reported_at'])
                ->setTimezone('Asia/Jakarta');
        } catch (\Throwable $e) {
            $reportedAt = Carbon::createFromTimestamp(
                (int) ($validated['reported_at'] / 1000),
                'Asia/Jakarta'
            );
        }

        // Fix: tangkap kegagalan storage dan lanjutkan tanpa foto.
        $photoPath = null;
        if ($request->hasFile('foto')) {
            try {
                $photoPath = $request->file('foto')
                    ->store('machine-reports', 'public');
            } catch (\Throwable $e) {
                Log::error('MachineReport foto upload error: ' . $e->getMessage());
                $photoPath = null;
            }
        }

        // Fix: tangkap kegagalan query agar respons tidak membocorkan detail internal.
        try {
            DB::table('machine_reports')->insert([
                'report_code'    => $reportCode,
                'id_pegawai'     => $pegawai->Id_Pegawai,
                'machine_name'   => $validated['machine_name'],
                'shift'          => $validated['shift'],
                'machine_status' => $validated['machine_status'],
                'notes'          => $validated['notes'] ?? '',
                'has_photo'      => $photoPath !== null,
                'photo_path'     => $photoPath,
                // Fix: simpan hasil pemeriksaan sebagai boolean.
                'cek_pelumas'    => filter_var($request->input('cek_pelumas'), FILTER_VALIDATE_BOOLEAN),
                'cek_suhu'       => filter_var($request->input('cek_suhu'), FILTER_VALIDATE_BOOLEAN),
                'cek_listrik'    => filter_var($request->input('cek_listrik'), FILTER_VALIDATE_BOOLEAN),
                'cek_bersih'     => filter_var($request->input('cek_bersih'), FILTER_VALIDATE_BOOLEAN),
                'reported_at'    => $reportedAt,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('MachineReport insert error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan laporan ke database.',
                'error'   => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }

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
        // Fix: guard jika token tidak valid atau expired.
        if (!$pegawai) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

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
            // Fix: kembalikan seluruh indikator pemeriksaan pada index.
            'cek_pelumas'      => (bool) $item->cek_pelumas,
            'cek_suhu'         => (bool) $item->cek_suhu,
            'cek_listrik'      => (bool) $item->cek_listrik,
            'cek_bersih'       => (bool) $item->cek_bersih,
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
        // Fix: guard jika token tidak valid atau expired.
        if (!$pegawai) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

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
            // Fix: kembalikan seluruh indikator pemeriksaan pada show.
            'cek_pelumas'      => (bool) $report->cek_pelumas,
            'cek_suhu'         => (bool) $report->cek_suhu,
            'cek_listrik'      => (bool) $report->cek_listrik,
            'cek_bersih'       => (bool) $report->cek_bersih,
            'has_photo'        => (bool) $report->has_photo,
            'reported_at'      => Carbon::parse($report->reported_at)->toIso8601String(),
            'foto_url'         => $report->photo_path ? asset('storage/' . $report->photo_path) : null,
            'server_timestamp' => Carbon::parse($report->created_at)->toIso8601String(),
        ]);
    }
}