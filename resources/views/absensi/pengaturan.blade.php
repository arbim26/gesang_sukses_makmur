@extends('layouts.app')
@section('title', 'Pengaturan Absensi')
@section('page-title', 'Pengaturan Absensi')

@section('content')
@php
    $canManageAttendanceSettings = in_array(auth('pegawai')->user()->Jabatan, ['Manajer', 'Sekretaris', 'Staf IT'], true);
@endphp
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">

<div class="card mb-3">
    <div class="card-header">Lokasi pabrik</div>
    <div class="card-body">
        <p class="text-muted small">Ketuk peta atau geser pin untuk memindahkan titik pabrik.</p>
        <div id="peta" class="mb-3" style="height:320px;border-radius:8px;"></div>
        <form method="POST" action="{{ route('pengaturan-absensi.lokasi') }}" class="row g-2">
            @csrf @method('PUT')
            <div class="col-md-4"><label class="form-label">Latitude</label>
                <input id="lat" name="latitude" type="number" step="any" class="form-control" value="{{ $lokasi['lat'] }}" required></div>
            <div class="col-md-4"><label class="form-label">Longitude</label>
                <input id="lng" name="longitude" type="number" step="any" class="form-control" value="{{ $lokasi['lng'] }}" required></div>
            <div class="col-md-4"><label class="form-label">Radius (meter)</label>
                <input id="radius" name="radius_meters" type="number" min="10" max="5000" class="form-control" value="{{ $lokasi['radius'] ?: 100 }}" required></div>
            <div class="col-12 d-flex gap-2 flex-wrap">
                <button type="button" id="gps" class="btn btn-outline-secondary btn-sm">Pakai lokasi saya</button>
                @if($canManageAttendanceSettings)
                <button class="btn btn-accent">Simpan lokasi</button>
                @else
                <span class="text-muted small">Hanya dapat melihat lokasi.</span>
                @endif
            </div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header">Shift</div>
    <div class="card-body">
        <p class="text-muted small">Isi rentang waktu pegawai boleh absen masuk dan pulang (WIB).</p>
        @foreach($shifts->concat([null]) as $s)
            <form method="POST" action="{{ $s ? route('pengaturan-absensi.shift.update', $s) : route('pengaturan-absensi.shift.store') }}" class="row g-2 align-items-end mb-2">
                @csrf
                @if($s) @method('PUT') @endif
                <div class="col-12 col-md-2"><label class="form-label">{{ $s ? 'Nama' : 'Shift baru' }}</label>
                    <input name="nama" class="form-control" maxlength="30" value="{{ $s?->nama }}" required></div>
                @foreach(['masuk_mulai' => 'Masuk dari', 'masuk_selesai' => 'Masuk sampai', 'pulang_mulai' => 'Pulang dari', 'pulang_selesai' => 'Pulang sampai'] as $field => $label)
                    <div class="col-6 col-md-2"><label class="form-label">{{ $label }}</label>
                        <input name="{{ $field }}" type="time" class="form-control" value="{{ $s?->{$field} }}" required></div>
                @endforeach
                <div class="col-12 col-md-2 d-flex gap-1">
                    @if($canManageAttendanceSettings)
                    <button class="btn btn-accent">{{ $s ? 'Simpan' : 'Tambah' }}</button>
                    @if($s)
                        <button form="hapus-{{ $s->id }}" class="btn btn-sm btn-outline-danger">Hapus</button>
                    @endif
                    @else
                    <span class="text-muted small">Hanya dapat melihat shift.</span>
                    @endif
                </div>
            </form>
            @if($s)
                <form id="hapus-{{ $s->id }}" method="POST" action="{{ route('pengaturan-absensi.shift.destroy', $s) }}" onsubmit="return confirm('Hapus shift ini?')">
                    @csrf @method('DELETE')
                </form>
            @endif
        @endforeach
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Shift tiap pegawai Staf</span>
        <form method="GET" action="{{ route('pengaturan-absensi.index') }}" class="d-flex gap-2">
            <input type="search" name="search" value="{{ request('search') }}"
                   class="form-control form-control-sm" placeholder="Cari nama atau ID staf..."
                   aria-label="Cari pegawai Staf">
            <button type="submit" class="btn btn-sm btn-accent" title="Cari">
                <i class="bi bi-search"></i>
            </button>
            @if(request('search'))
                <a href="{{ route('pengaturan-absensi.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset pencarian">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </form>
    </div>
    <form method="POST" action="{{ route('pengaturan-absensi.penempatan') }}" class="card-body">
        @csrf @method('PUT')
        @forelse($pegawais as $p)
            <div class="row g-2 align-items-center mb-2">
                <div class="col-6">{{ $p->Nama_Pegawai }} <span class="text-muted small">{{ $p->Jabatan }}</span></div>
                <div class="col-6">
                    <select name="shift[{{ $p->Id_Pegawai }}]" class="form-select">
                        <option value="">Jam default</option>
                        @foreach($shifts as $s)
                            <option value="{{ $s->id }}" @selected($p->shift_id == $s->id)>{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-3">Tidak ada pegawai Staf yang ditemukan.</div>
        @endforelse
        @if($canManageAttendanceSettings)
        <button class="btn btn-accent mt-2">Simpan penempatan</button>
        @else
        <span class="text-muted small d-block mt-2">Hanya dapat melihat penempatan shift.</span>
        @endif
    </form>
</div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
<script>
    const lat = document.getElementById('lat'), lng = document.getElementById('lng'), radius = document.getElementById('radius');
    const awal = [parseFloat(lat.value) || -6.2, parseFloat(lng.value) || 106.816666];
    const peta = L.map('peta').setView(awal, lat.value ? 17 : 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '© OpenStreetMap'}).addTo(peta);
    const pin = L.marker(awal, {draggable: true}).addTo(peta);
    const area = L.circle(awal, {radius: +radius.value}).addTo(peta);

    function pindah(titik, isi = true) {
        pin.setLatLng(titik); area.setLatLng(titik);
        if (isi) { lat.value = titik.lat.toFixed(7); lng.value = titik.lng.toFixed(7); }
    }

    peta.on('click', e => pindah(e.latlng));
    pin.on('dragend', () => pindah(pin.getLatLng()));
    radius.addEventListener('input', () => area.setRadius(+radius.value || 0));
    [lat, lng].forEach(el => el.addEventListener('change', () => {
        if (lat.value && lng.value) { const t = L.latLng(+lat.value, +lng.value); pindah(t, false); peta.panTo(t); }
    }));
    document.getElementById('gps').addEventListener('click', () => {
        navigator.geolocation.getCurrentPosition(
            p => { const t = L.latLng(p.coords.latitude, p.coords.longitude); pindah(t); peta.setView(t, 18); },
            () => alert('Lokasi tidak bisa dibaca. Izinkan akses lokasi dan buka lewat HTTPS.'),
            {enableHighAccuracy: true, timeout: 15000});
    });
</script>
@endpush
