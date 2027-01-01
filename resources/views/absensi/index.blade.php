@extends('layouts.app')

@section('title', 'Data Absensi')

@section('content')
<div class="container-fluid py-4">

    {{-- Header --}}
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h4 class="fw-semibold mb-0">Data Absensi</h4>
            <small class="text-muted">Riwayat check-in / check-out pegawai role Staf</small>
        </div>
        <a href="{{ route('absensi.rekap') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-earmark-bar-graph me-1"></i> Rekap Bulanan
        </a>
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route('absensi.index') }}" id="filterForm">
        <div class="card mb-4">
            <div class="card-body p-3">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label text-muted"
                               style="font-size:.7rem;text-transform:uppercase;letter-spacing:.8px;">Pegawai
                        </label>
                        <select name="Id_Pegawai" class="form-select form-select-sm"
                                style="border-color:var(--border);">
                            <option value="">Semua Pegawai</option>
                            @foreach($pegawais as $p)
                                <option value="{{ $p->Id_Pegawai }}"
                                    {{ request('Id_Pegawai') == $p->Id_Pegawai ? 'selected' : '' }}>
                                    {{ $p->Nama_Pegawai }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-muted"
                               style="font-size:.7rem;text-transform:uppercase;letter-spacing:.8px;">Tipe
                        </label>
                        <select name="tipe" class="form-select form-select-sm"
                                style="border-color:var(--border);">
                            <option value="">Semua Tipe</option>
                            <option value="masuk" {{ request('tipe') === 'masuk' ? 'selected' : '' }}>Masuk
                            </option>
                            <option value="pulang" {{ request('tipe') === 'pulang' ? 'selected' : '' }}>Pulang
                            </option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label text-muted"
                               style="font-size:.7rem;text-transform:uppercase;letter-spacing:.8px;">Tanggal
                        </label>
                        <input type="date" name="tanggal" class="form-control form-control-sm"
                               value="{{ request('tanggal') }}" style="border-color:var(--border);">
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-accent w-100" title="Terapkan Filter">
                            <i class="bi bi-funnel-fill"></i>
                        </button>
                        <a href="{{ route('absensi.index') }}" class="btn btn-sm w-100"
                           style="border:1px solid var(--border);color:var(--text-muted);" title="Reset Filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </div>
                </div>

                @php
                    $activeFilters = array_filter([
                        'Pegawai' => request('Id_Pegawai'),
                        'Tipe' => request('tipe'),
                        'Tanggal' => request('tanggal'),
                    ]);
                @endphp
                @if(count($activeFilters))
                <div class="mt-2 d-flex flex-wrap gap-1 align-items-center">
                    <span style="font-size:.7rem;color:var(--text-muted);">Filter aktif:</span>
                    @foreach($activeFilters as $label => $val)
                    @php
                        $key = $label === 'Pegawai' ? 'Id_Pegawai' : strtolower($label);
                    @endphp
                    <span class="badge-pill d-flex align-items-center gap-1"
                          style="background:var(--accent-light,#eff6ff);color:var(--accent);font-size:.7rem;padding:.25rem .5rem;border-radius:999px;">
                        {{ $label }}: {{ $val }}
                        <a href="{{ request()->fullUrlWithQuery([$key => null]) }}"
                           style="color:var(--accent);text-decoration:none;line-height:1;">&times;</a>
                    </span>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </form>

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

        <div class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-2"
             style="font-size:.8rem;color:var(--text-muted);">
            <span>
                Menampilkan {{ $absensis->firstItem() ?? 0 }} - {{ $absensis->lastItem() ?? 0 }}
                dari total {{ $absensis->total() }} data absensi
            </span>
            @if($absensis->hasPages())
                {{ $absensis->onEachSide(1)->links('pagination::bootstrap-5') }}
            @else
                <nav aria-label="Page navigation">
                    <ul class="pagination mb-0">
                        <li class="page-item disabled"><span class="page-link">Previous</span></li>
                        <li class="page-item active"><span class="page-link">1</span></li>
                        <li class="page-item disabled"><span class="page-link">Next</span></li>
                    </ul>
                </nav>
            @endif
        </div>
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

    document.querySelectorAll('#filterForm select').forEach(el => {
        el.addEventListener('change', () => document.getElementById('filterForm').submit());
    });
</script>
@endpush
