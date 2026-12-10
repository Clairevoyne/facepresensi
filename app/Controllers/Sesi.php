<?php

namespace App\Controllers;

use App\Libraries\PresensiService;
use App\Libraries\SesiService;

/** F04 - Dosen membuka/menutup sesi presensi dan menampilkan kode sesi. */
class Sesi extends BaseController
{
    private function dosen(): ?array
    {
        $user = session()->get('user');
        return db_connect()->table('dosen')->where('user_id', $user['id'])->get()->getRowArray();
    }

    public function index()
    {
        $db    = db_connect();
        $dosen = $this->dosen();
        SesiService::tutupKedaluwarsa($db);

        $jadwal = $db->query(
            "SELECT j.id, j.hari, j.jam_mulai, j.jam_selesai, j.ruang, mk.nama AS mk, k.nama AS kelas,
                    (SELECT COUNT(*) FROM sesi_presensi s WHERE s.jadwal_id = j.id) AS jumlah_sesi,
                    (SELECT s.id FROM sesi_presensi s WHERE s.jadwal_id = j.id AND s.status = 'terbuka' LIMIT 1) AS sesi_terbuka
             FROM jadwal j
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             JOIN kelas k ON k.id = j.kelas_id
             WHERE j.dosen_id = ?
             ORDER BY mk.nama",
            [$dosen['id']]
        )->getResultArray();

        $riwayat = $db->query(
            "SELECT s.id, s.pertemuan_ke, s.dibuka, s.ditutup, s.status, mk.nama AS mk, k.nama AS kelas
             FROM sesi_presensi s
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             JOIN kelas k ON k.id = j.kelas_id
             WHERE j.dosen_id = ?
             ORDER BY s.id DESC LIMIT 20",
            [$dosen['id']]
        )->getResultArray();

        return view('sesi/index', ['jadwal' => $jadwal, 'riwayat' => $riwayat]);
    }

    public function buka()
    {
        $db       = db_connect();
        $dosen    = $this->dosen();
        $jadwalId = (int) $this->request->getPost('jadwal_id');
        $durasi   = max(10, min(240, (int) ($this->request->getPost('durasi') ?: 90)));

        $jadwal = $db->table('jadwal')->where('id', $jadwalId)->where('dosen_id', $dosen['id'])->get()->getRowArray();
        if (! $jadwal) {
            return redirect()->to('/sesi')->with('error', 'Jadwal tidak ditemukan.');
        }

        SesiService::tutupKedaluwarsa($db);
        $terbuka = $db->table('sesi_presensi')->where('jadwal_id', $jadwalId)->where('status', 'terbuka')->get()->getRowArray();
        if ($terbuka) {
            return redirect()->to('/sesi/' . $terbuka['id']);
        }

        $maks = $db->table('sesi_presensi')->selectMax('pertemuan_ke', 'm')->where('jadwal_id', $jadwalId)->get()->getRowArray();
        $ke   = (int) ($maks['m'] ?? 0) + 1;
        if ($ke > 16) {
            return redirect()->to('/sesi')->with('error', 'Maksimal 16 pertemuan.');
        }

        $sekarang = time();
        $db->table('sesi_presensi')->insert([
            'jadwal_id'    => $jadwalId,
            'pertemuan_ke' => $ke,
            'dibuka'       => date('Y-m-d H:i:s', $sekarang),
            'ditutup'      => date('Y-m-d H:i:s', $sekarang + $durasi * 60), // batas waktu otomatis
            'kode_rahasia' => bin2hex(random_bytes(16)),
            'status'       => 'terbuka',
        ]);

        return redirect()->to('/sesi/' . $db->insertID());
    }

    public function layar(int $id)
    {
        $db = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $sesi = $this->milik($id);
        if (! $sesi) {
            return redirect()->to('/sesi')->with('error', 'Sesi tidak ditemukan.');
        }
        return view('sesi/layar', ['sesi' => $sesi]);
    }

    public function tutup(int $id)
    {
        $db   = db_connect();
        $sesi = $this->milik($id);
        if ($sesi && $sesi['status'] === 'terbuka') {
            SesiService::tutup($db, $sesi, date('Y-m-d H:i:s'));
        }
        return redirect()->to('/sesi/' . $id);
    }

    /** F06 - Koreksi status manual oleh dosen; wajib beralasan dan tercatat di log_koreksi. */
    public function koreksi(int $id)
    {
        $db   = db_connect();
        $sesi = $this->milik($id);
        if (! $sesi) {
            return redirect()->to('/sesi')->with('error', 'Sesi tidak ditemukan.');
        }

        $mid    = (int) $this->request->getPost('mahasiswa_id');
        $status = (string) $this->request->getPost('status');
        $alasan = trim((string) $this->request->getPost('alasan'));

        if (! in_array($status, PresensiService::STATUS, true)) {
            return redirect()->to('/sesi/' . $id)->with('error', 'Status tidak valid.');
        }
        if ($alasan === '' || mb_strlen($alasan) > 255) {
            return redirect()->to('/sesi/' . $id)->with('error', 'Alasan koreksi wajib diisi (maksimal 255 karakter).');
        }

        $mhs = $db->table('mahasiswa')->where('id', $mid)->where('kelas_id', $sesi['kelas_id'])->get()->getRowArray();
        if (! $mhs) {
            return redirect()->to('/sesi/' . $id)->with('error', 'Mahasiswa tidak ada di kelas ini.');
        }

        $user = session()->get('user');
        PresensiService::setStatus($db, $id, $mid, $status, $alasan, (int) $user['id']);

        return redirect()->to('/sesi/' . $id)->with('ok', 'Status ' . $mhs['nama'] . ' diubah menjadi ' . $status . '.');
    }

    private function milik(int $id): ?array
    {
        $dosen = $this->dosen();
        return db_connect()->table('sesi_presensi s')
            ->select('s.*, j.kelas_id, mk.nama AS mk, k.nama AS kelas')
            ->join('jadwal j', 'j.id = s.jadwal_id')
            ->join('mata_kuliah mk', 'mk.id = j.mk_id')
            ->join('kelas k', 'k.id = j.kelas_id')
            ->where('s.id', $id)->where('j.dosen_id', $dosen['id'])
            ->get()->getRowArray();
    }
}
