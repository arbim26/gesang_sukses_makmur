@extends('layouts.app')

@section('title', 'Rekap Absensi')

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-semibold mb-0">Rekap Absensi Bulanan</h4>
            <small class="text-muted">Jumlah check-in & check-out per pegawai role Staf</small>
        </div>
        <a href="{{ route('absensi.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>

    {{-- Filter bulan --}}
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-body">
            <form method="GET" action="{{ route('absensi.rekap') }}" class="row g-2 align-items-end">
                <div class="col-sm-3">
                    <label class="form-label small fw-medium">Bulan</label>
                    <input type="month" name="bulan" class="form-control form-control-sm"
                           value="{{ $bulan }}">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-search me-1"></i>Tampilkan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Judul periode --}}
    @php
        [$tahun, $bln] = explode('-', $bulan);
        $namaBulan = \Carbon\Carbon::createFromDate($tahun, $bln, 1)->translatedFormat('F Y');
    @endphp
    <div class="mb-3">
        <span class="badge bg-primary fs-6 fw-normal">
            <i class="bi bi-calendar3 me-1"></i>{{ $namaBulan }}
        </span>
    </div>

    {{-- Tabel Rekap --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID Pegawai</th>
                            <th>Nama</th>
                            <th>Jabatan</th>
                            <th class="text-center">
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Masuk</span>
                            </th>
                            <th class="text-center">
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pulang</span>
                            </th>
                            <th class="text-center">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rekap as $p)
                        <tr>
                            <td class="font-monospace small">{{ $p->Id_Pegawai }}</td>
                            <td class="fw-medium">{{ $p->Nama_Pegawai }}</td>
                            <td><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">{{ $p->Jabatan }}</span></td>
                            <td class="text-center fw-semibold text-success">{{ $p->total_masuk }}</td>
                            <td class="text-center fw-semibold text-warning">{{ $p->total_pulang }}</td>
                            <td class="text-center fw-semibold">{{ $p->total_masuk + $p->total_pulang }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Tidak ada data absensi untuk periode ini.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                    @if($rekap->isNotEmpty())
                    <tfoot class="table-light fw-semibold">
                        <tr>
                            <td colspan="3">Total</td>
                            <td class="text-center text-success">{{ $rekap->sum('total_masuk') }}</td>
                            <td class="text-center text-warning">{{ $rekap->sum('total_pulang') }}</td>
                            <td class="text-center">{{ $rekap->sum(fn($p) => $p->total_masuk + $p->total_pulang) }}</td>
                        </tr>
                    </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>

</div>
@endsection
