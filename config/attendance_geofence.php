<?php

return [
    'latitude' => (float) env('ATTENDANCE_GEOFENCE_LATITUDE', -6.2530858),
    'longitude' => (float) env('ATTENDANCE_GEOFENCE_LONGITUDE', 107.0609992),
    'radius_meters' => (float) env('ATTENDANCE_GEOFENCE_RADIUS_METERS', 500),
];
