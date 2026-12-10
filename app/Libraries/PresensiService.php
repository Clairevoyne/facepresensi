<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/** Perubahan status presensi secara manual (koreksi dosen atau izin disetujui), dengan log. */
class PresensiService
{
    public const STATUS = ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa'];

    /**
     * Mengubah (atau membuat) status presensi seorang mahasiswa di satu sesi,
     * lalu mencatat perubahan ke log_koreksi.
     */
    public static function setStatus(BaseConnection $db, int $sesiId, int $mhsId, string $status, string $alasan, int $userId): void
    {
        $sekarang = date('Y-m-d H:i:s');

        $db->transStart();

        $ada = $db->table('presensi')
            ->where('sesi_id', $sesiId)->where('mahasiswa_id', $mhsId)->get()->getRowArray();

        if ($ada) {
            $lama = $ada['status'];
            $db->table('presensi')->where('id', $ada['id'])->update([
                'status'         => $status,
                'waktu'          => $sekarang,
                'metode'         => 'manual',
                'alasan_koreksi' => $alasan,
                'dikoreksi_oleh' => $userId,
            ]);
            $presensiId = (int) $ada['id'];
        } else {
            $lama = null;
            $db->table('presensi')->insert([
                'sesi_id'        => $sesiId,
                'mahasiswa_id'   => $mhsId,
                'status'         => $status,
                'waktu'          => $sekarang,
                'metode'         => 'manual',
                'alasan_koreksi' => $alasan,
                'dikoreksi_oleh' => $userId,
            ]);
            $presensiId = (int) $db->insertID();
        }

        $db->table('log_koreksi')->insert([
            'presensi_id' => $presensiId,
            'status_lama' => $lama,
            'status_baru' => $status,
            'alasan'      => $alasan,
            'oleh'        => $userId,
            'waktu'       => $sekarang,
        ]);

        $db->transComplete();
    }
}
