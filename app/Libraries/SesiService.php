<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Logika sesi presensi:
 *  - kode 6 digit yang berganti tiap 60 detik (HMAC dari rahasia sesi + nomor menit)
 *  - menutup sesi dan mencatat "Alpa" untuk yang belum presensi
 */
class SesiService
{
    public const LANGKAH = 60; // detik

    public static function slot(?int $waktu = null): int
    {
        return intdiv($waktu ?? time(), self::LANGKAH);
    }

    public static function sisaDetik(): int
    {
        return self::LANGKAH - (time() % self::LANGKAH);
    }

    public static function kode(string $rahasia, int $slot): string
    {
        $hash   = hash_hmac('sha256', (string) $slot, $rahasia, true);
        $offset = ord($hash[31]) & 0x0F;
        $angka  = unpack('N', substr($hash, $offset, 4))[1] & 0x7FFFFFFF;
        return str_pad((string) ($angka % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function kodeSekarang(string $rahasia): string
    {
        return self::kode($rahasia, self::slot());
    }

    /** Kode dianggap sah jika cocok dengan menit ini atau menit sebelumnya (toleransi mengetik). */
    public static function kodeValid(string $rahasia, string $input): bool
    {
        $slot = self::slot();
        foreach ([$slot, $slot - 1] as $s) {
            if (hash_equals(self::kode($rahasia, $s), $input)) {
                return true;
            }
        }
        return false;
    }

    /** Menutup semua sesi yang batas waktunya sudah lewat. */
    public static function tutupKedaluwarsa(BaseConnection $db): void
    {
        $sekarang = date('Y-m-d H:i:s');
        $rows = $db->table('sesi_presensi')
            ->where('status', 'terbuka')
            ->where('ditutup <=', $sekarang)
            ->get()->getResultArray();

        foreach ($rows as $s) {
            self::tutup($db, $s, $s['ditutup']);
        }
    }

    /** Menutup satu sesi, lalu mencatat Alpa untuk mahasiswa kelas itu yang belum presensi. */
    public static function tutup(BaseConnection $db, array $sesi, string $waktuTutup): void
    {
        $db->transStart();

        $db->table('sesi_presensi')
            ->where('id', $sesi['id'])->where('status', 'terbuka')
            ->update(['status' => 'ditutup', 'ditutup' => $waktuTutup]);

        if ($db->affectedRows() > 0) {
            $db->query(
                "INSERT INTO presensi (sesi_id, mahasiswa_id, status, waktu, metode, alasan_koreksi)
                 SELECT ?, m.id, 'Alpa', ?, 'manual', 'Otomatis: belum presensi saat sesi ditutup'
                 FROM mahasiswa m
                 JOIN jadwal j ON j.kelas_id = m.kelas_id
                 WHERE j.id = ?
                   AND NOT EXISTS (SELECT 1 FROM presensi p WHERE p.sesi_id = ? AND p.mahasiswa_id = m.id)",
                [$sesi['id'], $waktuTutup, $sesi['jadwal_id'], $sesi['id']]
            );
        }

        $db->transComplete();
    }
}
