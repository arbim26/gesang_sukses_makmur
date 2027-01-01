<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absensi;
use App\Models\MachineReport;
use App\Services\AttendanceGuard;
use App\Services\FcmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ClockController extends Controller
{
    private const IMAGE_RULE = 'required|image|mimes:jpg,jpeg,png,webp|max:5120';

    private const LOCATION_RULES = [
        'latitude'  => 'required|numeric|between:-90,90',
        'longitude' => 'required|numeric|between:-180,180',
        'is_mock'   => 'required|in:0,1,true,false',
    ];

    public function __construct(private AttendanceGuard $guard) {}

    /** POST /api/clock-in */
    public function clockIn(Request $request): JsonResponse
    {
        $pegawai = auth('api')->user();
        if (! $pegawai || $pegawai->Jabatan !== 'Staf') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Absensi hanya tersedia untuk role Staf.',
            ], 403);
        }

        $data = $request->validate(self::LOCATION_RULES + [
            'selfie_photo' => self::IMAGE_RULE,
            'shift'        => 'nullable|string|max:30',
        ]);

        $distance = $this->guard->check(
            $request->boolean('is_mock'), (float) $data['latitude'], (float) $data['longitude'], 'in', auth('api')->user()
        );

        $now = now('Asia/Jakarta');
        $selfie = $this->storePhoto($request, 'selfie_photo');

        try {
            $absensi = Absensi::create([
                'Id_Pegawai'      => auth('api')->user()->Id_Pegawai,
                'tipe'            => 'masuk',
                'shift'           => auth('api')->user()->shift?->nama ?? $data['shift'] ?? null,
                'waktu'           => $now,
                'foto_wajah_path' => $selfie,
                'latitude'        => $data['latitude'],
                'longitude'       => $data['longitude'],
            ]);
        } catch (Throwable $e) {
            Storage::disk('public')->delete($selfie);
            throw $e;
        }

        return response()->json([
            'success'          => true,
            'status'           => 'success',
            'message'          => 'Absen masuk berhasil dicatat.',
            'attendance_id'    => (string) $absensi->id,
            'server_timestamp' => $now->toIso8601String(),
            'distance_meters'  => $distance,
            'selfie_photo_url' => asset('storage/'.$selfie),
        ], 201);
    }

    /** POST /api/clock-out : absen pulang + laporan mesin */
    public function clockOut(Request $request, FcmService $fcm): JsonResponse
    {
        $pegawai = auth('api')->user();
        if (! $pegawai || $pegawai->Jabatan !== 'Staf') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Absensi hanya tersedia untuk role Staf.',
            ], 403);
        }

        $data = $request->validate(self::LOCATION_RULES + [
            'selfie_photo'   => self::IMAGE_RULE,
            'machine_photo'  => self::IMAGE_RULE,
            'machine_note'   => 'required|string|max:1000',
            'machine_name'   => 'nullable|string|max:100',
            'machine_status' => 'nullable|string|max:50',
            'shift'          => 'nullable|string|max:30',
        ]);

        $distance = $this->guard->check(
            $request->boolean('is_mock'), (float) $data['latitude'], (float) $data['longitude'], 'out', auth('api')->user()
        );

        $pegawai = auth('api')->user();
        $now = now('Asia/Jakarta');

        $shift = $pegawai->shift?->nama ?? $data['shift'] ?? Absensi::where('Id_Pegawai', $pegawai->Id_Pegawai)
            ->where('tipe', 'masuk')
            ->whereDate('waktu', $now->toDateString())
            ->latest('waktu')
            ->value('shift');

        $paths = [];

        try {
            $paths[] = $selfie = $this->storePhoto($request, 'selfie_photo');
            $paths[] = $machine = $this->storePhoto($request, 'machine_photo');

            [$absensi, $report] = DB::transaction(function () use ($data, $pegawai, $now, $shift, $selfie, $machine) {
                $absensi = Absensi::create([
                    'Id_Pegawai'      => $pegawai->Id_Pegawai,
                    'tipe'            => 'pulang',
                    'shift'           => $shift,
                    'waktu'           => $now,
                    'foto_wajah_path' => $selfie,
                    'foto_kerja_path' => $machine,
                    'latitude'        => $data['latitude'],
                    'longitude'       => $data['longitude'],
                    'keterangan'      => Str::limit($data['machine_note'], 497),
                ]);

                $report = MachineReport::create([
                    'report_code'    => 'RPT-'.$now->format('Ymd').'-'.strtoupper(Str::random(5)),
                    'id_pegawai'     => $pegawai->Id_Pegawai,
                    'machine_name'   => $data['machine_name'] ?? 'Tidak disebutkan',
                    'shift'          => $shift ?? '-',
                    'machine_status' => $data['machine_status'] ?? 'Tidak disebutkan',
                    'notes'          => $data['machine_note'],
                    'has_photo'      => true,
                    'photo_path'     => $machine,
                    'reported_at'    => $now,
                ]);

                return [$absensi, $report];
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($paths);
            throw $e;
        }

        defer(fn () => $fcm->send(
            $pegawai,
            'Absen pulang berhasil',
            "Laporan mesin {$report->report_code} sudah diterima.",
            ['attendance_id' => $absensi->id, 'report_id' => $report->report_code],
        ));

        return response()->json([
            'success'           => true,
            'status'            => 'success',
            'message'           => 'Absen pulang dan laporan mesin berhasil disimpan.',
            'attendance_id'     => (string) $absensi->id,
            'report_id'         => $report->report_code,
            'server_timestamp'  => $now->toIso8601String(),
            'distance_meters'   => $distance,
            'selfie_photo_url'  => asset('storage/'.$selfie),
            'machine_photo_url' => asset('storage/'.$machine),
        ], 201);
    }

    /** Satu-satunya jalur simpan foto, agar selfie dan foto mesin identik. */
    private function storePhoto(Request $request, string $field): string
    {
        $path = $request->file($field)->store('absensi', 'public');

        if ($path === false) {
            throw new RuntimeException("Gagal menyimpan {$field}.");
        }

        return $path;
    }
}
