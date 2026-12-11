<?php

namespace App\Libraries;

/**
 * P2 - Geofencing: presensi ditolak bila lokasi GPS lebih dari radius (default 100 m) dari kampus.
 * Jarak dihitung di SERVER dengan rumus Haversine. Pengaturan lewat file .env:
 *
 *   presensi.geofence  = true
 *   presensi.kampus_lat = -6.200000
 *   presensi.kampus_lng = 106.816666
 *   presensi.radius_m   = 100
 */
class Geofence
{
    private const R_BUMI_METER = 6371000.0;
    private const AKURASI_MAKS = 150.0;   // GPS yang lebih kasar dari ini ditolak

    public static function aktif(): bool
    {
        $nyala = filter_var(env('presensi.geofence', false), FILTER_VALIDATE_BOOLEAN);
        return $nyala && is_numeric(env('presensi.kampus_lat')) && is_numeric(env('presensi.kampus_lng'));
    }

    public static function radius(): float
    {
        $r = (float) env('presensi.radius_m', 100);
        return $r > 0 ? $r : 100.0;
    }

    /** Jarak dua titik koordinat dalam meter (Haversine). */
    public static function jarakMeter(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dp = deg2rad($lat2 - $lat1);
        $dl = deg2rad($lng2 - $lng1);

        $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
        return 2 * self::R_BUMI_METER * asin(min(1.0, sqrt($a)));
    }

    /** Mengembalikan true bila lokasi sah dan dalam radius, atau string pesan kesalahan. */
    public static function periksa($lokasi, ?float $kampusLat = null, ?float $kampusLng = null, ?float $radius = null)
    {
        if (! is_array($lokasi) || ! isset($lokasi['lat'], $lokasi['lng'])
            || ! is_numeric($lokasi['lat']) || ! is_numeric($lokasi['lng'])) {
            return 'Lokasi GPS tidak terbaca. Aktifkan lokasi dan izinkan akses di browser.';
        }

        $lat = (float) $lokasi['lat'];
        $lng = (float) $lokasi['lng'];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return 'Data lokasi tidak valid.';
        }

        $akurasi = isset($lokasi['akurasi']) && is_numeric($lokasi['akurasi']) ? (float) $lokasi['akurasi'] : 0.0;
        if ($akurasi > self::AKURASI_MAKS) {
            return 'Akurasi GPS terlalu rendah (' . round($akurasi) . ' m). Aktifkan lokasi presisi/GPS lalu coba lagi.';
        }

        $kampusLat ??= (float) env('presensi.kampus_lat');
        $kampusLng ??= (float) env('presensi.kampus_lng');
        $radius    ??= self::radius();

        $jarak = self::jarakMeter($lat, $lng, $kampusLat, $kampusLng);
        if ($jarak > $radius) {
            return 'Anda berada ' . round($jarak) . ' m dari kampus (maksimal ' . round($radius) . ' m).';
        }
        return true;
    }
}
