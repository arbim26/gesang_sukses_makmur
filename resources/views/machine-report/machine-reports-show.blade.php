@extends('layouts.app')
@section('title', 'Detail Laporan – ' . $machineReport->report_code)
@section('page-title', 'Detail Laporan Mesin')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            {{-- Back --}}
            <a href="{{ route('machine-reports.index') }}" class="btn btn-sm btn-outline-secondary mb-3">
                <i class="fas fa-arrow-left mr-1"></i> Kembali
            </a>

            <div class="card card-outline card-primary">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0">
                        <code>{{ $machineReport->report_code }}</code>
                    </h3>
                    @php
                        $colors = [
                            'Normal'  => ['#d1fae5','#065f46'],
                            'Rusak'   => ['#fee2e2','#991b1b'],
                            'Service' => ['#fef3c7','#92400e'],
                        ];
                        $c = $colors[$machineReport->machine_status] ?? ['#f3f4f6','#374151'];
                    @endphp
                    <span style="background:{{ $c[0] }}; color:{{ $c[1] }};
                                 padding:.3rem .75rem; border-radius:20px; font-size:.82rem; font-weight:500;">
                        {{ $machineReport->machine_status }}
                    </span>
                </div>

                <div class="card-body">
                    <div class="row">
                        {{-- Kolom kiri --}}
                        <div class="col-sm-6">
                            <table class="table table-sm table-borderless" style="font-size:.85rem;">
                                <tr>
                                    <th class="text-muted" width="40%">Operator</th>
                                    <td>
                                        {{ $machineReport->pegawai->Nama_Pegawai ?? '–' }}
                                        <small class="d-block text-muted">{{ $machineReport->id_pegawai }}</small>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Nama Mesin</th>
                                    <td>{{ $machineReport->machine_name }}</td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Shift</th>
                                    <td>
                                        <span class="badge badge-light border">{{ $machineReport->shift }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>

                        {{-- Kolom kanan --}}
                        <div class="col-sm-6">
                            <table class="table table-sm table-borderless" style="font-size:.85rem;">
                                <tr>
                                    <th class="text-muted" width="40%">Waktu Lapor</th>
                                    <td>
                                        {{ \Carbon\Carbon::parse($machineReport->reported_at)->format('d M Y, H:i') }}
                                        <small class="d-block text-muted">
                                            {{ \Carbon\Carbon::parse($machineReport->reported_at)->diffForHumans() }}
                                        </small>
                                    </td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Foto Terlampir</th>
                                    <td>
                                        @if($machineReport->photo_path)
                                            <a href="{{ asset('storage/' . $machineReport->photo_path) }}" target="_blank" class="text-success">
                                                <i class="fas fa-check-circle mr-1"></i>Lihat foto
                                            </a>
                                        @else
                                            <span class="text-muted">Tidak ada</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th class="text-muted">Dibuat</th>
                                    <td>{{ $machineReport->created_at->format('d M Y, H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    {{-- Catatan --}}
                    @if($machineReport->notes)
                    <hr>
                    <h6 class="text-muted mb-2"><i class="fas fa-sticky-note mr-1"></i>Catatan</h6>
                    <div class="p-3 rounded" style="background:#f8fafc; font-size:.88rem; white-space:pre-wrap;">{{ $machineReport->notes }}</div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
