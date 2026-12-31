<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceLocation extends Model
{
    protected $fillable = ['latitude', 'longitude', 'radius_meters'];

    public static function current(): array
    {
        $row = static::query()->first();
        $lat = $row?->latitude ?? config('app.attendance_latitude');
        $lng = $row?->longitude ?? config('app.attendance_longitude');

        return [
            'lat' => is_numeric($lat) ? (float) $lat : null,
            'lng' => is_numeric($lng) ? (float) $lng : null,
            'radius' => (int) ($row?->radius_meters ?? config('app.attendance_radius_meters', 0)),
        ];
    }
}
