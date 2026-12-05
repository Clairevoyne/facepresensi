<?php

namespace App\Libraries;

/** Validasi dan perhitungan jarak descriptor wajah (128 angka). */
class Descriptor
{
    public const PANJANG = 128;

    /** Mengembalikan array 128 float yang bersih, atau null kalau formatnya salah. */
    public static function bersihkan($d): ?array
    {
        if (! is_array($d) || count($d) !== self::PANJANG) {
            return null;
        }
        $out = [];
        foreach ($d as $n) {
            if (! (is_int($n) || is_float($n) || (is_string($n) && is_numeric($n)))) {
                return null;
            }
            $f = (float) $n;
            if (! is_finite($f) || abs($f) > 5) {
                return null;
            }
            $out[] = round($f, 6);
        }
        return $out;
    }

    /** Jarak Euclidean antara dua descriptor. */
    public static function jarak(array $a, array $b): float
    {
        $jumlah = 0.0;
        foreach ($a as $i => $nilai) {
            $selisih = $nilai - $b[$i];
            $jumlah += $selisih * $selisih;
        }
        return sqrt($jumlah);
    }
}
