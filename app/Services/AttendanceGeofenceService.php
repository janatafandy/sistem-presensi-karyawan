<?php

namespace App\Services;

class AttendanceGeofenceService
{
    private const EARTH_RADIUS_METERS = 6371000;

    public function distanceFromOffice(float $latitude, float $longitude): float
    {
        $officeLatitude = deg2rad((float) config('attendance_geofence.latitude'));
        $officeLongitude = deg2rad((float) config('attendance_geofence.longitude'));
        $latitudeDelta = deg2rad($latitude) - $officeLatitude;
        $longitudeDelta = deg2rad($longitude) - $officeLongitude;

        $a = sin($latitudeDelta / 2) ** 2
            + cos($officeLatitude) * cos(deg2rad($latitude)) * sin($longitudeDelta / 2) ** 2;
        $a = min(1, max(0, $a));

        return 2 * self::EARTH_RADIUS_METERS * asin(sqrt($a));
    }

    public function isWithinOfficeRadius(float $latitude, float $longitude): bool
    {
        return $this->distanceFromOffice($latitude, $longitude)
            <= (float) config('attendance_geofence.radius_meters');
    }
}
