<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLocation;
use App\Models\Pegawai;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PengaturanAbsensiController extends Controller
{
    public function index(Request $request)
    {
        $pegawaiQuery = Pegawai::where('Jabatan', 'Staf')
            ->orderBy('Nama_Pegawai');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $pegawaiQuery->where(function ($query) use ($search) {
                $query->where('Nama_Pegawai', 'like', '%' . $search . '%')
                    ->orWhere('Id_Pegawai', 'like', '%' . $search . '%');
            });
        }

        return view('absensi.pengaturan', [
            'lokasi' => AttendanceLocation::current(),
            'shifts' => Shift::orderBy('masuk_mulai')->get(),
            'pegawais' => $pegawaiQuery->get(),
        ]);
    }

    public function lokasi(Request $request)
    {
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius_meters' => 'required|integer|between:10,5000',
        ]);

        $row = AttendanceLocation::query()->first() ?? new AttendanceLocation;
        $row->fill($data)->save();

        return back()->with('success', 'Lokasi pabrik disimpan.');
    }

    public function simpanShift(Request $request, ?Shift $shift = null)
    {
        $jam = 'required|date_format:H:i';

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:30', Rule::unique('shifts')->ignore($shift)],
            'masuk_mulai' => $jam,
            'masuk_selesai' => $jam,
            'pulang_mulai' => $jam,
            'pulang_selesai' => $jam,
        ]);

        $shift ? $shift->update($data) : Shift::create($data);

        return back()->with('success', 'Shift disimpan.');
    }

    public function hapusShift(Shift $shift)
    {
        Pegawai::where('shift_id', $shift->id)->update(['shift_id' => null]);
        $shift->delete();

        return back()->with('success', 'Shift dihapus.');
    }

    public function penempatan(Request $request)
    {
        $data = $request->validate([
            'shift' => 'required|array',
            'shift.*' => 'nullable|exists:shifts,id',
        ]);

        Pegawai::where('Jabatan', '!=', 'Staf')
            ->whereNotNull('shift_id')
            ->update(['shift_id' => null]);

        foreach ($data['shift'] as $idPegawai => $shiftId) {
            Pegawai::where('Id_Pegawai', $idPegawai)
                ->where('Jabatan', 'Staf')
                ->update(['shift_id' => $shiftId]);
        }

        return back()->with('success', 'Shift pegawai disimpan.');
    }
}
