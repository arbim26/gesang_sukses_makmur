@extends('layouts.app')

@section('title', 'Data Absensi')

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-semibold mb-0">Data Absensi</h4>
            <small class="text-muted">Riwayat check-in / check-out seluruh pegawai</small>
        </div>
        <a href="{{ route('absensi.rekap') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Rekap Bulanan
        </a>
    </div>

    {{-- Filter --}}
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-body">
            <form method="GET" action="{{ route('absensi.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-3">
                    <label class="form-label small fw-medium">Pegawai</label>
                    <select name="Id_Pegawai" class="form-select form-select-sm">
                        <option value="">— Semua Pegawai —</option>
                        @foreach($pegawais as $p)
                            <option value="{{ $p->Id_Pegawai }}"
                                {{ request('Id_Pegawai') == $p->Id_Pegawai ? 'selected' : '' }}>
                                {{ $p->Nama_Pegawai }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-2">
                    <label class="form-label small fw-medium">Tipe</label>
                    <select name="tipe" class="form-select form-select-sm">
                        <option value="">— Semua —</option>
                        <option value="masuk"  {{ request('tipe') === 'masuk'  ? 'selected' : '' }}>Masuk</option>
                        <option value="pulang" {{ request('tipe') === 'pulang' ? 'selected' : '' }}>Pulang</option>
                    </select>
                </div>
                <div class="col-sm-3">
                    <label class="form-label small fw-medium">Tanggal</label>
                    <input type="date" name="tanggal" class="form-control form-control-sm"
                           value="{{ request('tanggal') }}">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                    <a href="{{ route('absensi.index') }}" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
                </div>
            </form>
        </div>
    </div>

    {{-- Tabel --}}
    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Pegawai</th>
                            <th>Tipe</th>
                            <th>Waktu</th>
                            <th>Lokasi</th>
                            <th>Foto</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($absensis as $a)
                        <tr>
                            <td class="text-muted small">{{ $a->id }}</td>
                            <td>
                                <div class="fw-medium">{{ $a->pegawai?->Nama_Pegawai ?? '-' }}</div>
                                <small class="text-muted">{{ $a->Id_Pegawai }}</small>
                            </td>
                            <td>
                                @if($a->tipe === 'masuk')
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Masuk</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pulang</span>
                                @endif
                            </td>
                            <td>
                                <div>{{ $a->waktu?->format('d M Y') }}</div>
                                <small class="text-muted">{{ $a->waktu?->format('H:i:s') }}</small>
                            </td>
                            <td>
                                <small class="text-muted font-monospace">
                                    {{ number_format($a->latitude, 5) }},
                                    {{ number_format($a->longitude, 5) }}
                                </small>
                            </td>
                            <td>
                                @php
                                    $fotoList = [
                                        ['Lokasi', $a->foto_path],
                                        ['Wajah', $a->foto_wajah_path],
                                        ['Kerja', $a->foto_kerja_path],
                                    ];
                                    $adaFoto = collect($fotoList)->contains(fn ($foto) => $foto[1]);
                                @endphp
                                @if($adaFoto)
                                    <div class="d-flex gap-1">
                                        @foreach($fotoList as [$label, $path])
                                            @if($path)
                                                <button type="button" class="btn p-0 border-0 bg-transparent"
                                                        data-bs-toggle="modal" data-bs-target="#absensiFotoModal"
                                                        data-photo-url="{{ asset('storage/' . $path) }}"
                                                        data-photo-label="Foto {{ strtolower($label) }} absensi #{{ $a->id }}"
                                                        aria-label="Lihat foto {{ strtolower($label) }} absensi #{{ $a->id }}">
                                                    <img src="{{ asset('storage/' . $path) }}" alt="Foto {{ strtolower($label) }}"
                                                         title="{{ $label }}"
                                                         onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');"
                                                         style="width:40px;height:40px;object-fit:cover;border-radius:4px;">
                                                    <span class="badge bg-warning d-none">Gagal</span>
                                                </button>
                                            @endif
                                        @endforeach
                                    </div>
                                @else
                                    <span class="badge bg-secondary">Tidak ada foto</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a href="{{ route('absensi.show', $a->id) }}"
                                   class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-eye"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada data absensi.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($absensis->hasPages())
        <div class="card-footer bg-transparent d-flex justify-content-between align-items-center">
            <small class="text-muted">
                Menampilkan {{ $absensis->firstItem() }}–{{ $absensis->lastItem() }}
                dari {{ $absensis->total() }} data
            </small>
            {{ $absensis->links() }}
        </div>
        @endif
    </div>
</div>

<div class="modal fade" id="absensiFotoModal" tabindex="-1" aria-labelledby="absensiFotoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="absensiFotoModalLabel">Foto Absensi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img id="absensiFotoModalImage" src="" alt="Foto absensi" class="img-fluid" style="max-height:75vh;">
                <p id="absensiFotoModalFallback" class="text-muted d-none mb-0">Foto tidak dapat diakses.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const absensiFotoModal = document.getElementById('absensiFotoModal');
    const absensiFotoImage = document.getElementById('absensiFotoModalImage');
    const absensiFotoFallback = document.getElementById('absensiFotoModalFallback');
    const absensiFotoTitle = document.getElementById('absensiFotoModalLabel');

    absensiFotoModal.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        absensiFotoImage.src = trigger.dataset.photoUrl;
        absensiFotoImage.classList.remove('d-none');
        absensiFotoFallback.classList.add('d-none');
        absensiFotoTitle.textContent = trigger.dataset.photoLabel;
    });

    absensiFotoImage.addEventListener('error', () => {
        absensiFotoImage.classList.add('d-none');
        absensiFotoFallback.classList.remove('d-none');
    });

    absensiFotoModal.addEventListener('hidden.bs.modal', () => absensiFotoImage.removeAttribute('src'));
</script>
@endpush
