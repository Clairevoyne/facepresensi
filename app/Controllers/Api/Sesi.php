<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\SesiService;

/**
 * GET /api/sesi/aktif        - sesi terbuka untuk mahasiswa yang login
 * GET /api/sesi/{id}/kode    - kode sesi terkini (hanya dosen pengampu)
 * GET /api/sesi/{id}/rekap   - daftar hadir real-time (hanya dosen pengampu)
 */
class Sesi extends BaseController
{
    public function aktif()
    {
        $user = session()->get('user');
        $db   = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $rows = $db->query(
            "SELECT s.id, s.pertemuan_ke, s.ditutup, mk.nama AS mata_kuliah, p.status AS status_presensi
             FROM sesi_presensi s
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             JOIN mahasiswa m ON m.kelas_id = j.kelas_id
             LEFT JOIN presensi p ON p.sesi_id = s.id AND p.mahasiswa_id = m.id
             WHERE m.user_id = ? AND s.status = 'terbuka'",
            [$user['id']]
        )->getResultArray();

        return $this->response->setJSON(['ok' => true, 'sesi' => $rows]);
    }

    public function kode(int $id)
    {
        $db = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $sesi = $this->sesiMilikDosen($id);
        if (! $sesi) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'msg' => 'Sesi tidak ditemukan.']);
        }
        if ($sesi['status'] !== 'terbuka') {
            return $this->response->setJSON(['ok' => false, 'msg' => 'Sesi sudah ditutup.']);
        }

        return $this->response->setJSON([
            'ok'   => true,
            'kode' => SesiService::kodeSekarang($sesi['kode_rahasia']),
            'sisa' => SesiService::sisaDetik(),
        ]);
    }

    public function rekap(int $id)
    {
        $db = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $sesi = $this->sesiMilikDosen($id);
        if (! $sesi) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'msg' => 'Sesi tidak ditemukan.']);
        }

        $rows = $db->query(
            "SELECT m.id AS mid, m.nim, m.nama, p.status, p.waktu, p.metode, p.alasan_koreksi
             FROM mahasiswa m
             LEFT JOIN presensi p ON p.mahasiswa_id = m.id AND p.sesi_id = ?
             WHERE m.kelas_id = ?
             ORDER BY m.nim",
            [$sesi['id'], $sesi['kelas_id']]
        )->getResultArray();

        $hitung = ['Hadir' => 0, 'Terlambat' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0, 'Belum' => 0];
        foreach ($rows as $r) {
            $hitung[$r['status'] ?? 'Belum']++;
        }

        return $this->response->setJSON([
            'ok' => true, 'status_sesi' => $sesi['status'], 'hitung' => $hitung, 'daftar' => $rows,
        ]);
    }

    private function sesiMilikDosen(int $id): ?array
    {
        $user  = session()->get('user');
        $db    = db_connect();
        $dosen = $db->table('dosen')->where('user_id', $user['id'])->get()->getRowArray();
        if (! $dosen || $user['role'] !== 'dosen') {
            return null;
        }

        return $db->table('sesi_presensi s')
            ->select('s.*, j.kelas_id')
            ->join('jadwal j', 'j.id = s.jadwal_id')
            ->where('s.id', $id)->where('j.dosen_id', $dosen['id'])
            ->get()->getRowArray();
    }
}
