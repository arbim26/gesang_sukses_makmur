<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLocation;
use App\Support\AttendanceHours;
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
        $lokasi = AttendanceLocation::current();

        return response()->json([
            'office_lat'            => $lokasi['lat'],
            'office_lng'            => $lokasi['lng'],
            'allowed_radius_meters' => $lokasi['radius'],
        ] + AttendanceHours::for(auth('api')->user()), options: JSON_PRESERVE_ZERO_FRACTION);
    }
}
