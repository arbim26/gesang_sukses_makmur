@extends('layouts.app')

@section('title', 'Detail Absensi #' . $absensi->id)

@section('content')
<div class="container-fluid py-4" style="max-width:720px;">

    <div class="d-flex align-items-center gap-2 mb-4">
        <a href="{{ route('absensi.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h4 class="fw-semibold mb-0">Detail Absensi</h4>
            <small class="text-muted">ID #{{ $absensi->id }}</small>
        </div>
    </div>

    <div class="row g-4">

        {{-- Foto --}}
        @php
            $fotoList = [
                ['Foto lokasi', $absensi->foto_path],
                ['Foto wajah', $absensi->foto_wajah_path],
                ['Foto kerja', $absensi->foto_kerja_path],
            ];
            $fotoTersedia = collect($fotoList)->filter(fn ($foto) => $foto[1])->isNotEmpty();
        @endphp
        @if($fotoTersedia)
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-semibold">Foto Absensi</div>
                <div class="card-body d-flex flex-wrap gap-3">
                    @foreach($fotoList as [$label, $path])
                        @if($path)
                            <button type="button" class="btn p-0 border-0 text-start"
                                    data-bs-toggle="modal" data-bs-target="#absensiFotoModal"
                                    data-photo-url="{{ asset('storage/' . $path) }}"
                                    data-photo-label="{{ $label }}">
                                <img src="{{ asset('storage/' . $path) }}" alt="{{ $label }}"
                                      class="d-block mb-1"
                                      onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');"
                                      style="width:160px;height:120px;object-fit:cover;border-radius:4px;">
                                  <span class="badge bg-warning d-none">Foto gagal dimuat</span>
                                <small class="text-muted">{{ $label }}</small>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        @else
        <div class="col-12"><span class="badge bg-secondary">Tidak ada foto</span></div>
        @endif

        {{-- Informasi --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-semibold">Informasi Absensi</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-sm-4 text-muted">Pegawai</dt>
                        <dd class="col-sm-8">
                            {{ $absensi->pegawai?->Nama_Pegawai ?? '-' }}
                            <span class="text-muted">({{ $absensi->Id_Pegawai }})</span>
                        </dd>

                        <dt class="col-sm-4 text-muted">Jabatan</dt>
                        <dd class="col-sm-8">{{ $absensi->pegawai?->Jabatan ?? '-' }}</dd>

                        <dt class="col-sm-4 text-muted">Tipe</dt>
                        <dd class="col-sm-8">
                            @if($absensi->tipe === 'masuk')
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Masuk</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Pulang</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted">Waktu</dt>
                        <dd class="col-sm-8">{{ $absensi->waktu?->format('d M Y, H:i:s') }}</dd>

                        <dt class="col-sm-4 text-muted">Latitude</dt>
                        <dd class="col-sm-8 font-monospace">{{ $absensi->latitude }}</dd>

                        <dt class="col-sm-4 text-muted">Longitude</dt>
                        <dd class="col-sm-8 font-monospace">{{ $absensi->longitude }}</dd>

                        <dt class="col-sm-4 text-muted">Keterangan</dt>
                        <dd class="col-sm-8">{{ $absensi->keterangan ?? '—' }}</dd>

                        <dt class="col-sm-4 text-muted">Dicatat pada</dt>
                        <dd class="col-sm-8">{{ $absensi->created_at?->format('d M Y, H:i:s') }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Peta mini --}}
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-semibold">Lokasi</div>
                <div class="card-body p-0" style="height:260px;">
                    <iframe
                        width="100%" height="260"
                        frameborder="0" style="border:0;"
                        referrerpolicy="no-referrer-when-downgrade"
                        src="https://maps.google.com/maps?q={{ $absensi->latitude }},{{ $absensi->longitude }}&z=16&output=embed"
                        allowfullscreen>
                    </iframe>
                </div>
                <div class="card-footer bg-transparent small text-muted">
                    <a href="https://maps.google.com/?q={{ $absensi->latitude }},{{ $absensi->longitude }}"
                       target="_blank" class="text-decoration-none">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Buka di Google Maps
                    </a>
                </div>
            </div>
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
</script>
@endpush
