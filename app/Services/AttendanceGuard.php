<?php

namespace App\Services;

use App\Models\AttendanceLocation;
use App\Models\Pegawai;
use App\Support\AttendanceHours;
use App\Support\Haversine;
use Illuminate\Http\Exceptions\HttpResponseException;

class AttendanceGuard
{
    /**
     * Cek fake GPS, radius, lalu jam kerja.
     * Mengembalikan jarak (meter), atau null jika koordinat kantor belum diatur.
     *
     * @param  'in'|'out'  $direction
     */
    public function check(bool $isMock, float $lat, float $lng, string $direction, ?Pegawai $pegawai = null): ?float
    {
        if ($isMock) {
            $this->reject('Terdeteksi lokasi palsu (Fake GPS).');
        }

        ['lat' => $officeLat, 'lng' => $officeLng, 'radius' => $radius] = AttendanceLocation::current();
        $distance = null;

        if (is_numeric($officeLat) && is_numeric($officeLng)) {
            $distance = round(Haversine::meters((float) $officeLat, (float) $officeLng, $lat, $lng), 2);

            if ($radius > 0 && $distance > $radius) {
                $this->reject(
                    sprintf('Anda di luar area kantor. Jarak saat ini %.0f m, batas maksimal %d m.', ceil($distance), $radius),
                    ['distance_meters' => $distance, 'allowed_radius_meters' => $radius],
                );
            }
        }

        $hours = AttendanceHours::for($pegawai);
        $start = $hours["clock_{$direction}_start"];
        $end = $hours["clock_{$direction}_end"];
        $time = now('Asia/Jakarta')->format('H:i');

        if (! AttendanceHours::contains($start, $end, $time)) {
            $label = $direction === 'in' ? 'masuk' : 'pulang';
            $this->reject("Absen {$label} hanya dapat dilakukan pukul {$start}-{$end} WIB. Sekarang {$time} WIB.");
        }

        return $distance;
    }

    private function reject(string $message, array $extra = []): never
    {
        throw new HttpResponseException(response()->json(
            ['success' => false, 'status' => 'error', 'message' => $message] + $extra,
            422,
        ));
    }
}
