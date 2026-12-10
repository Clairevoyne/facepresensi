<?php

namespace App\Controllers;

use App\Libraries\SesiService;

/** F09 peringatan < 75% (mahasiswa) dan F10 dashboard (sesi berlangsung, hadir hari ini, grafik mingguan). */
class Dashboard extends BaseController
{
    public const BATAS_PERSEN = 75;

    public function index()
    {
        $user = session()->get('user');
        $db   = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $data = ['user' => $user, 'nama' => $user['username']];

        if ($user['role'] === 'mahasiswa') {
            $mhs = $db->table('mahasiswa')->where('user_id', $user['id'])->get()->getRowArray();
            $data['nama'] = $mhs['nama'] ?? $user['username'];

            $rows = $db->query(
                "SELECT mk.nama AS mk,
                        COUNT(s.id) AS total,
                        SUM(p.status IN ('Hadir','Terlambat')) AS hadir,
                        SUM(p.status IN ('Izin','Sakit')) AS izin,
                        SUM(p.id IS NULL OR p.status = 'Alpa') AS alpa
                 FROM jadwal j
                 JOIN mata_kuliah mk ON mk.id = j.mk_id
                 JOIN sesi_presensi s ON s.jadwal_id = j.id AND s.status = 'ditutup'
                 LEFT JOIN presensi p ON p.sesi_id = s.id AND p.mahasiswa_id = ?
                 WHERE j.kelas_id = ?
                 GROUP BY j.id, mk.nama
                 ORDER BY mk.nama",
                [$mhs['id'], $mhs['kelas_id']]
            )->getResultArray();

            foreach ($rows as &$r) {
                $r['total']  = (int) $r['total'];
                $r['hadir']  = (int) $r['hadir'];
                $r['persen'] = $r['total'] ? round($r['hadir'] / $r['total'] * 100, 1) : null;
                $r['rendah'] = $r['persen'] !== null && $r['persen'] < self::BATAS_PERSEN;
            }
            unset($r);

            $data['kehadiran'] = $rows;
            $data['batas']     = self::BATAS_PERSEN;
            return view('dashboard/index', $data);
        }

        if ($user['role'] === 'admin') {
            $data['nama'] = 'Admin Akademik';
        } else {
            $dosen = $db->table('dosen')->where('user_id', $user['id'])->get()->getRowArray();
            $data['nama'] = $dosen['nama'] ?? $user['username'];
        }

        // Cakupan data: dosen = jadwalnya, kaprodi = prodinya, admin = semua
        $where = '';
        $bind  = [];
        if ($user['role'] === 'dosen') {
            $where = ' AND j.dosen_id = ?';
            $bind  = [$dosen['id']];
        } elseif ($user['role'] === 'kaprodi') {
            $where = ' AND k.prodi_id = ?';
            $bind  = [$dosen['prodi_id']];
        }

        $data['berlangsung'] = $db->query(
            "SELECT s.id, s.pertemuan_ke, s.ditutup, mk.nama AS mk, k.nama AS kelas
             FROM sesi_presensi s
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             JOIN kelas k ON k.id = j.kelas_id
             WHERE s.status = 'terbuka'" . $where . ' ORDER BY s.id DESC',
            $bind
        )->getResultArray();

        $hari = $db->query(
            "SELECT COUNT(*) AS n FROM presensi p
             JOIN sesi_presensi s ON s.id = p.sesi_id
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN kelas k ON k.id = j.kelas_id
             WHERE p.status IN ('Hadir','Terlambat') AND DATE(p.waktu) = ?" . $where,
            array_merge([date('Y-m-d')], $bind)
        )->getRowArray();
        $data['hadirHariIni'] = (int) $hari['n'];

        $mingguan = $db->query(
            "SELECT YEARWEEK(s.dibuka, 1) AS mg, MIN(DATE(s.dibuka)) AS mulai,
                    SUM(p.status IN ('Hadir','Terlambat')) AS hadir,
                    SUM(p.status IN ('Izin','Sakit')) AS izin,
                    SUM(p.status = 'Alpa') AS alpa
             FROM sesi_presensi s
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN kelas k ON k.id = j.kelas_id
             JOIN presensi p ON p.sesi_id = s.id
             WHERE s.dibuka >= ?" . $where . '
             GROUP BY mg ORDER BY mg',
            array_merge([date('Y-m-d', strtotime('-8 weeks'))], $bind)
        )->getResultArray();

        $data['grafik'] = [
            'label' => array_map(fn ($r) => 'Mgg ' . date('d/m', strtotime($r['mulai'])), $mingguan),
            'hadir' => array_map(fn ($r) => (int) $r['hadir'], $mingguan),
            'izin'  => array_map(fn ($r) => (int) $r['izin'], $mingguan),
            'alpa'  => array_map(fn ($r) => (int) $r['alpa'], $mingguan),
        ];

        return view('dashboard/index', $data);
    }
}
