<?php

namespace App\Libraries;

/**
 * P1 - Liveness detection (anti foto/layar).
 *
 * Alur: server mengeluarkan tantangan acak (kedip atau toleh) dan menyimpannya di session
 * (sekali pakai, kedaluwarsa 90 detik). Browser mengirim deret ukuran wajah selama tantangan
 * [[rasio_mata, rasio_hidung], ...]; SERVER memeriksa apakah polanya sesuai tantangan.
 *
 * rasio_mata   = EAR (eye aspect ratio) rata-rata kedua mata; kecil saat mata menutup.
 * rasio_hidung = posisi hidung di antara tepi rahang kiri-kanan; 0,5 = menghadap depan.
 */
class Liveness
{
    public const TTL = 90;

    public static function buat($session): array
    {
        $tipe = random_int(0, 1) === 0 ? 'kedip' : 'toleh';
        $session->set('liveness', ['t' => $tipe, 'exp' => time() + self::TTL]);

        return [
            'tipe' => $tipe,
            'teks' => $tipe === 'kedip'
                ? 'Berkedip sekali atau dua kali sekarang.'
                : 'Toleh kepala ke kiri atau kanan, lalu kembali menghadap depan.',
        ];
    }

    /** Mengembalikan true bila lolos, atau string pesan kesalahan. Tantangan sekali pakai. */
    public static function periksa($session, $seri)
    {
        $c = $session->get('liveness');
        $session->remove('liveness');

        if (! is_array($c) || $c['exp'] < time()) {
            return 'Tantangan kedaluwarsa. Ulangi presensi.';
        }
        if (! is_array($seri) || count($seri) < 8 || count($seri) > 300) {
            return 'Data gerakan wajah tidak valid.';
        }

        $ear = [];
        $pos = [];
        foreach ($seri as $f) {
            if (! is_array($f) || count($f) !== 2 || ! is_numeric($f[0]) || ! is_numeric($f[1])) {
                return 'Data gerakan wajah tidak valid.';
            }
            $e = (float) $f[0];
            $r = (float) $f[1];
            if ($e < 0 || $e > 1 || $r < -1 || $r > 2) {
                return 'Data gerakan wajah tidak valid.';
            }
            $ear[] = $e;
            $pos[] = $r;
        }

        if ($c['t'] === 'kedip') {
            return self::adaKedip($ear) ? true : 'Kedipan tidak terdeteksi. Coba lagi dengan wajah jelas di kamera.';
        }
        return self::adaToleh($pos) ? true : 'Gerakan menoleh tidak terdeteksi. Coba lagi.';
    }

    /** Pola: mata terbuka -> menutup -> terbuka lagi (relatif terhadap rata-rata mata terbuka orang itu). */
    public static function adaKedip(array $ear): bool
    {
        $urut = $ear;
        sort($urut);
        $median = $urut[intdiv(count($urut), 2)];
        if ($median < 0.15) {            // mata hampir selalu tertutup / data tidak masuk akal
            return false;
        }

        $buka  = $median * 0.90;
        $tutup = $median * 0.75;
        $fase  = 0;                      // 0 cari buka, 1 cari tutup, 2 cari buka lagi
        foreach ($ear as $e) {
            if ($fase === 0 && $e >= $buka) {
                $fase = 1;
            } elseif ($fase === 1 && $e <= $tutup) {
                $fase = 2;
            } elseif ($fase === 2 && $e >= $buka) {
                return true;
            }
        }
        return false;
    }

    /** Pola: menghadap depan -> hidung bergeser jauh ke satu sisi. */
    public static function adaToleh(array $pos): bool
    {
        $depan = false;
        foreach ($pos as $r) {
            if (abs($r - 0.5) <= 0.10) {
                $depan = true;
            } elseif ($depan && abs($r - 0.5) >= 0.17) {
                return true;
            }
        }
        return false;
    }
}
