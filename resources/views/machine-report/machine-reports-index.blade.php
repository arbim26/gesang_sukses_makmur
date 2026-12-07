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
    <div class="card card-outline card-primary mb-4">
        <div class="card-header d-flex align-items-center justify-content-between">
            <h3 class="card-title mb-0">
                <i class="fas fa-clipboard-list mr-1"></i> Daftar Laporan Mesin
            </h3>
            <span class="badge badge-secondary">{{ $reports->total() }} laporan</span>
        </div>
        <div class="card-body pb-2">
            <form method="GET" action="{{ route('machine-reports.index') }}" class="d-flex filter-bar">
                <input type="text" name="search" class="form-control form-control-sm"
                       style="max-width:220px;" placeholder="Cari mesin / operator / kode…"
                       value="{{ request('search') }}">

                <select name="status" class="form-control form-control-sm" style="max-width:160px;">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                    @endforeach
                </select>

                <select name="shift" class="form-control form-control-sm" style="max-width:160px;">
                    <option value="">Semua Shift</option>
                    @foreach($shifts as $sh)
                        <option value="{{ $sh }}" @selected(request('shift') === $sh)>{{ $sh }}</option>
                    @endforeach
                </select>

                <button class="btn btn-primary btn-sm px-3">
                    <i class="fas fa-search"></i> Filter
                </button>
                @if(request()->hasAny(['search','status','shift']))
                    <a href="{{ route('machine-reports.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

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
                            <span class="badge badge-secondary">{{ $r->shift }}</span>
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
                        @if($r->photo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($r->photo_path))
                            <button type="button" class="btn p-0 border-0 bg-transparent"
                                    data-bs-toggle="modal" data-bs-target="#machinePhotoModal"
                                    data-photo-url="{{ asset('storage/' . $r->photo_path) }}"
                                    data-report-code="{{ $r->report_code }}"
                                    aria-label="Perbesar foto laporan {{ $r->report_code }}">
                                <img src="{{ asset('storage/' . $r->photo_path) }}"
                                     alt="Foto mesin {{ $r->machine_name }}"
                                     style="width:48px;height:48px;object-fit:cover;border-radius:4px;border:1px solid #dee2e6;">
                            </button>
                        @elseif($r->photo_path)
                            <span class="badge badge-warning" style="font-size:0.7rem;">Foto tidak ditemukan</span>
                        @else
                            <span class="badge badge-secondary" style="font-size:0.7rem;">Tidak ada foto</span>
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
        @if($reports->hasPages())
        <div class="card-footer">
            {{ $reports->links() }}
        </div>
        @endif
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

    machinePhotoModal.addEventListener('hidden.bs.modal', () => {
        machinePhotoImage.removeAttribute('src');
    });
</script>
@endpush
