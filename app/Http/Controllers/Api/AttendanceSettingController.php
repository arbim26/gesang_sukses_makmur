<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AttendanceSettingController extends Controller
{
    /**
     * GET /api/attendance-settings
     *
     * office_lat/office_lng bernilai null jika belum dikonfigurasi,
     * dan allowed_radius_meters 0 berarti geofence tidak aktif.
     */
    public function show(): JsonResponse
    {
        $lat = config('app.attendance_latitude');
        $lng = config('app.attendance_longitude');

        return response()->json([
            'office_lat'            => is_numeric($lat) ? (float) $lat : null,
            'office_lng'            => is_numeric($lng) ? (float) $lng : null,
            'allowed_radius_meters' => (int) config('app.attendance_radius_meters', 0),
            'clock_in_start'        => config('app.attendance_clock_in_start'),
            'clock_in_end'          => config('app.attendance_clock_in_end'),
            'clock_out_start'       => config('app.attendance_clock_out_start'),
            'clock_out_end'         => config('app.attendance_clock_out_end'),
        ], options: JSON_PRESERVE_ZERO_FRACTION);
    }
}
