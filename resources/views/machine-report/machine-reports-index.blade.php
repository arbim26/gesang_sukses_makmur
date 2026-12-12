@extends('layouts.app')
@section('title', 'Laporan Mesin')
@section('page-title', 'Laporan Mesin')

@push('styles')
<style>
    .badge-status {
        font-size: 0.75rem;
        padding: 0.3rem 0.65rem;
        border-radius: 20px;
        font-weight: 500;
    }
    .table-small td, .table-small th {
        font-size: 0.82rem;
        padding: 0.6rem 0.75rem;
        vertical-align: middle;
    }
    .filter-bar {
        gap: 0.5rem;
        flex-wrap: wrap;
    }
</style>
@endpush

@section('content')
<div class="container-fluid">

    {{-- Header & Filter --}}
    <form method="GET" action="{{ route('machine-reports.index') }}" id="filterForm">
        <div class="card mb-3">
            <div class="card-body p-3">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label text-muted" style="font-size:.7rem;text-transform:uppercase;letter-spacing:.8px;">
                            Cari Mesin / Operator / Kode
                        </label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text" style="background:var(--bg-card);border-color:var(--border);">
                                <i class="bi bi-search" style="font-size:.75rem;color:var(--text-muted);"></i>
                            </span>
                            <input type="text" name="search" class="form-control form-control-sm"
                                   placeholder="Nama mesin, operator, atau kode laporan…"
                                   value="{{ request('search') }}"
                                   style="border-color:var(--border);">
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-muted" style="font-size:.7rem;text-transform:uppercase;letter-spacing:.8px;">
                            Status Mesin
                        </label>
                        <select name="status" class="form-select form-select-sm" style="border-color:var(--border);">
                            <option value="">Semua Status</option>
                            @foreach($statuses as $s)
                                <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label text-muted" style="font-size:.7rem;text-transform:uppercase;letter-spacing:.8px;">
                            Shift
                        </label>
                        <select name="shift" class="form-select form-select-sm" style="border-color:var(--border);">
                            <option value="">Semua Shift</option>
                            @foreach($shifts as $sh)
                                <option value="{{ $sh }}" @selected(request('shift') === $sh)>{{ $sh }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-sm btn-accent w-100" title="Terapkan Filter">
                            <i class="bi bi-funnel-fill"></i>
                        </button>
                        <a href="{{ route('machine-reports.index') }}" class="btn btn-sm w-100"
                           style="border:1px solid var(--border);color:var(--text-muted);" title="Reset Filter">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    </div>
                </div>

                @php
                    $labelMap = [
                        'search' => 'Cari',
                        'status' => 'Status',
                        'shift'  => 'Shift',
                    ];
                    $activeFilters = array_filter(array_intersect_key(request()->all(), $labelMap));
                @endphp
                @if(count($activeFilters))
                <div class="mt-2 d-flex flex-wrap gap-1 align-items-center">
                    <span style="font-size:.7rem;color:var(--text-muted);">Filter aktif:</span>
                    @foreach($activeFilters as $key => $val)
                    <span class="badge-pill d-flex align-items-center gap-1"
                          style="background:var(--accent-light,#eff6ff);color:var(--accent);font-size:.7rem;padding:.25rem .5rem;border-radius:999px;">
                        {{ $labelMap[$key] }}: {{ $val }}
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
    <div class="card card-outline card-primary">
        <div class="card-body p-0">
            <table class="table table-hover table-small mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Kode Laporan</th>
                        <th>Operator</th>
                        <th>Mesin</th>
                        <th>Shift</th>
                        <th>Status Mesin</th>
                        <th>Waktu Lapor</th>
                        <th>Foto</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $r)
                    <tr>
                        <td class="text-muted">{{ $reports->firstItem() + $loop->index }}</td>
                        <td><code>{{ $r->report_code }}</code></td>
                        <td>
                            {{ $r->pegawai->Nama_Pegawai ?? $r->id_pegawai }}
                            <small class="d-block text-muted">{{ $r->id_pegawai }}</small>
                        </td>
                        <td>{{ $r->machine_name }}</td>
                        <td>
                            <span class="badge bg-secondary">{{ $r->shift }}</span>
                        </td>
                        <td>
                            @php
                                $colors = [
                                    'Normal'  => ['#d1fae5','#065f46'],
                                    'Rusak'   => ['#fee2e2','#991b1b'],
                                    'Service' => ['#fef3c7','#92400e'],
                                ];
                                $c = $colors[$r->machine_status] ?? ['#f3f4f6','#374151'];
                            @endphp
                            <span class="badge-status"
                                  style="background:{{ $c[0] }}; color:{{ $c[1] }};">
                                {{ $r->machine_status }}
                            </span>
                        </td>
                        <td>
                            {{ \Carbon\Carbon::parse($r->reported_at)->format('d M Y') }}
                            <small class="d-block text-muted">
                                {{ \Carbon\Carbon::parse($r->reported_at)->format('H:i') }}
                            </small>
                        </td>
                        <td class="text-center">
                        @if($r->photo_path)
                            <button type="button" class="btn p-0 border-0 bg-transparent"
                                    data-bs-toggle="modal" data-bs-target="#machinePhotoModal"
                                    data-photo-url="{{ '/storage/' . ltrim($r->photo_path, '/') }}"
                                    data-report-code="{{ $r->report_code }}"
                                    aria-label="Perbesar foto laporan {{ $r->report_code }}">
                                <img src="{{ '/storage/' . ltrim($r->photo_path, '/') }}"
                                     alt="Foto mesin {{ $r->machine_name }}"
                                     onload="this.classList.remove('d-none'); this.nextElementSibling.classList.add('d-none');"
                                     onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');"
                                     style="width:48px;height:48px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;">
                                <span class="badge bg-secondary d-none">Foto gagal dimuat</span>
                            </button>
                        @else
                            <span class="badge bg-secondary">Tidak ada foto</span>
                        @endif
                    </td>
                        <td>
                            <a href="{{ route('machine-reports.show', $r) }}"
                               class="btn btn-sm btn-outline-primary py-0 px-2">
                                Detail
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            Belum ada laporan masuk.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-center gap-2"
             style="font-size:.8rem;color:var(--text-muted);">
            <span>
                Menampilkan {{ $reports->firstItem() ?? 0 }} - {{ $reports->lastItem() ?? 0 }}
                dari total {{ $reports->total() }} laporan
            </span>
            @if($reports->hasPages())
                {{ $reports->onEachSide(1)->links('pagination::bootstrap-5') }}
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

<div class="modal fade" id="machinePhotoModal" tabindex="-1" aria-labelledby="machinePhotoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="machinePhotoModalLabel">Foto Laporan Mesin</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img id="machinePhotoModalImage" src="" alt="Foto laporan mesin"
                     class="img-fluid" style="max-height:75vh;">
                <p id="machinePhotoModalFallback" class="text-muted d-none mb-0">Foto tidak dapat diakses.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const machinePhotoModal = document.getElementById('machinePhotoModal');
    const machinePhotoImage = document.getElementById('machinePhotoModalImage');
    const machinePhotoFallback = document.getElementById('machinePhotoModalFallback');
    const machinePhotoTitle = document.getElementById('machinePhotoModalLabel');

    machinePhotoModal.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        machinePhotoImage.src = trigger.dataset.photoUrl;
        machinePhotoImage.classList.remove('d-none');
        machinePhotoFallback.classList.add('d-none');
        machinePhotoTitle.textContent = `Foto Laporan ${trigger.dataset.reportCode}`;
    });

    machinePhotoImage.addEventListener('error', () => {
        machinePhotoImage.classList.add('d-none');
        machinePhotoFallback.classList.remove('d-none');
    });

    machinePhotoImage.addEventListener('load', () => {
        machinePhotoImage.classList.remove('d-none');
        machinePhotoFallback.classList.add('d-none');
    });

    machinePhotoModal.addEventListener('hidden.bs.modal', () => {
        machinePhotoImage.removeAttribute('src');
    });

    document.querySelectorAll('#filterForm select').forEach(el => {
        el.addEventListener('change', () => document.getElementById('filterForm').submit());
    });
</script>
@endpush
