<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    // ── GET /absensi ──────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $query = Absensi::with('pegawai')->orderByDesc('waktu');

        // Filter opsional
        if ($request->filled('tipe')) {
            $query->where('tipe', $request->tipe);
        }
        if ($request->filled('tanggal')) {
            $query->whereDate('waktu', $request->tanggal);
        }
        if ($request->filled('Id_Pegawai')) {
            $query->where('Id_Pegawai', $request->Id_Pegawai);
        }

        $absensis = $query->paginate(20)->withQueryString();
        $pegawais = Pegawai::orderBy('Nama_Pegawai')->get(['Id_Pegawai', 'Nama_Pegawai']);

        return view('absensi.index', compact('absensis', 'pegawais'));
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

    // ── GET /absensi/{id} ─────────────────────────────────────────────────

    public function show(int $id): View
    {
        $absensi = Absensi::with('pegawai')->findOrFail($id);

        return view('absensi.show', compact('absensi'));
    }

    // ── GET /absensi/rekap ────────────────────────────────────────────────

    public function rekap(Request $request): View
    {
        $bulan = $request->input('bulan', now()->format('Y-m'));   // e.g. "2026-07"

        [$tahun, $bln] = explode('-', $bulan);

        // Rekap per pegawai: jumlah masuk & pulang di bulan tsb.
        $rekap = Pegawai::select('Id_Pegawai', 'Nama_Pegawai', 'Jabatan')
            ->withCount([
                'absensis as total_masuk' => fn ($q) =>
                    $q->where('tipe', 'masuk')
                      ->whereYear('waktu', $tahun)
                      ->whereMonth('waktu', $bln),

                'absensis as total_pulang' => fn ($q) =>
                    $q->where('tipe', 'pulang')
                      ->whereYear('waktu', $tahun)
                      ->whereMonth('waktu', $bln),
            ])
            ->orderBy('Nama_Pegawai')
            ->get();

        return view('absensi.rekap', compact('rekap', 'bulan'));
    }
}
