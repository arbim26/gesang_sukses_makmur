<?php

namespace App\Support;

use App\Models\Pegawai;

final class AttendanceHours
{
    public static function for(?Pegawai $pegawai): array
    {
        $shift = $pegawai?->shift;
        $hours = ['shift' => $shift?->nama];

        foreach (['in' => 'masuk', 'out' => 'pulang'] as $dir => $label) {
            $hours["clock_{$dir}_start"] = $shift?->getAttribute("{$label}_mulai") ?? config("app.attendance_clock_{$dir}_start");
            $hours["clock_{$dir}_end"] = $shift?->getAttribute("{$label}_selesai") ?? config("app.attendance_clock_{$dir}_end");
        }

        return $hours;
    }

    public static function contains(string $start, string $end, string $time): bool
    {
        return $start <= $end
            ? $time >= $start && $time <= $end
            : $time >= $start || $time <= $end;
    }
}
