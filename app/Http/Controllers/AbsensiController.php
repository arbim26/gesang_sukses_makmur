<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    // ── GET /absensi ──────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $query = Absensi::with('pegawai')
            ->whereHas('pegawai', fn ($q) => $q->where('Jabatan', 'Staf'))
            ->orderByDesc('waktu');

        // Admin/pengelola dapat memfilter absensi karyawan dengan role Staf.
        if ($request->filled('Id_Pegawai')) {
            $query->where('Id_Pegawai', $request->Id_Pegawai);
        }

        // Filter opsional
        if ($request->filled('tipe')) {
            $query->where('tipe', $request->tipe);
        }
        if ($request->filled('tanggal')) {
            $query->whereDate('waktu', $request->tanggal);
        }

        $absensis = $query->paginate(20)->withQueryString();
        $pegawais = Pegawai::where('Jabatan', 'Staf')
            ->orderBy('Nama_Pegawai')
            ->get(['Id_Pegawai', 'Nama_Pegawai']);

        return view('absensi.index', compact('absensis', 'pegawais'));
    }

    // ── GET /absensi/{id} ─────────────────────────────────────────────────

    public function show(int $id): View
    {
        $absensi = Absensi::with('pegawai')->findOrFail($id);

        if ($absensi->pegawai?->Jabatan !== 'Staf') {
            abort(404, 'Data absensi tidak ditemukan untuk role Staf.');
        }

        return view('absensi.show', compact('absensi'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'Id_Pegawai' => 'required|exists:pegawais,Id_Pegawai',
            'tipe' => 'required|in:masuk,pulang',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'keterangan' => 'nullable|string|max:500',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'foto_wajah' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'foto_kerja' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $pegawai = Pegawai::find($validated['Id_Pegawai']);

        if (! $pegawai || $pegawai->Jabatan !== 'Staf') {
            abort(403, 'Absensi hanya tersedia untuk role Staf.');
        }

        $absensi = Absensi::create([
            'Id_Pegawai' => $validated['Id_Pegawai'],
            'tipe' => $validated['tipe'],
            'shift' => $pegawai?->shift?->nama,
            'waktu' => now(),
            'foto_path' => $request->file('foto')?->store('absensi', 'public'),
            'foto_wajah_path' => $request->file('foto_wajah')?->store('absensi', 'public'),
            'foto_kerja_path' => $request->file('foto_kerja')?->store('absensi', 'public'),
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        return redirect()
            ->route('absensi.show', $absensi)
            ->with('success', 'Data absensi berhasil disimpan.');
    }

    // ── GET /absensi/rekap ────────────────────────────────────────────────

    public function rekap(Request $request): View
    {
        $bulan = $request->input('bulan', now()->format('Y-m'));   // e.g. "2026-07"

        [$tahun, $bln] = explode('-', $bulan);

        // Rekap per pegawai: jumlah masuk & pulang di bulan tsb.
        $rekap = Pegawai::select('Id_Pegawai', 'Nama_Pegawai', 'Jabatan')
            ->where('Jabatan', 'Staf')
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
