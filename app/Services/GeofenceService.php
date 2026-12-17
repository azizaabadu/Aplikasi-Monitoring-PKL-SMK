<?php

namespace App\Services;

class GeofenceService
{
    /**
     * Hitung jarak (dalam meter) antara koordinat siswa dan titik kantor DUDI menggunakan rumus Haversine.
     */
    public static function calculateDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; // meter

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2)
           + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
           * sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadius * $c;
    }

    /**
     * Cek apakah posisi siswa berada dalam radius yang diizinkan (default 5 meter).
     */
    public static function isWithinRadius(float $studentLat, float $studentLng, float $officeLat, float $officeLng, float $maxMeters = 5.0): bool
    {
        return self::calculateDistanceMeters($studentLat, $studentLng, $officeLat, $officeLng) <= $maxMeters;
    }
}
