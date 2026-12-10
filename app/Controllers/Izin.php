<?php

namespace App\Controllers;

use App\Libraries\PresensiService;
use App\Libraries\SesiService;

/** F07 - Pengajuan izin/sakit oleh mahasiswa (bukti PDF/JPG maks 2 MB) dan persetujuan dosen. */
class Izin extends BaseController
{
    private const MAKS_BYTE = 2097152; // 2 MB
    private const TIPE      = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg'];

    private function mahasiswa(): ?array
    {
        $u = session()->get('user');
        return db_connect()->table('mahasiswa')->where('user_id', $u['id'])->get()->getRowArray();
    }

    private function dosen(): ?array
    {
        $u = session()->get('user');
        return db_connect()->table('dosen')->where('user_id', $u['id'])->get()->getRowArray();
    }

    /** Sesi yang masih boleh diajukan izinnya oleh mahasiswa ini. */
    private function sesiBisaDiajukan(array $mhs, ?int $hanyaSesi = null): array
    {
        $sql = "SELECT s.id, s.pertemuan_ke, s.dibuka, mk.nama AS mk
                FROM sesi_presensi s
                JOIN jadwal j ON j.id = s.jadwal_id
                JOIN mata_kuliah mk ON mk.id = j.mk_id
                LEFT JOIN presensi p ON p.sesi_id = s.id AND p.mahasiswa_id = ?
                WHERE j.kelas_id = ? AND s.dibuka >= ?
                  AND (p.id IS NULL OR p.status = 'Alpa')
                  AND NOT EXISTS (SELECT 1 FROM pengajuan_izin z
                                  WHERE z.sesi_id = s.id AND z.mahasiswa_id = ? AND z.status = 'menunggu')";
        $bind = [$mhs['id'], $mhs['kelas_id'], date('Y-m-d H:i:s', strtotime('-30 days')), $mhs['id']];
        if ($hanyaSesi) {
            $sql  .= ' AND s.id = ?';
            $bind[] = $hanyaSesi;
        }
        return db_connect()->query($sql . ' ORDER BY s.id DESC', $bind)->getResultArray();
    }

    // ---------- Mahasiswa ----------

    public function saya()
    {
        $mhs = $this->mahasiswa();
        $db  = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $riwayat = $db->query(
            "SELECT z.id, z.jenis, z.status, z.created_at, s.pertemuan_ke, mk.nama AS mk
             FROM pengajuan_izin z
             JOIN sesi_presensi s ON s.id = z.sesi_id
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             WHERE z.mahasiswa_id = ? ORDER BY z.id DESC",
            [$mhs['id']]
        )->getResultArray();

        return view('izin/saya', ['sesi' => $this->sesiBisaDiajukan($mhs), 'riwayat' => $riwayat]);
    }

    public function ajukan()
    {
        $mhs    = $this->mahasiswa();
        $sesiId = (int) $this->request->getPost('sesi_id');
        $jenis  = (string) $this->request->getPost('jenis');
        $balik  = redirect()->to('/izin/saya');

        if (! in_array($jenis, ['Izin', 'Sakit'], true)) {
            return $balik->with('error', 'Jenis pengajuan tidak valid.');
        }
        if (! $this->sesiBisaDiajukan($mhs, $sesiId)) {
            return $balik->with('error', 'Sesi tidak bisa diajukan (sudah hadir, sudah diajukan, atau terlalu lama).');
        }

        $berkas = $this->request->getFile('bukti');
        if (! $berkas || ! $berkas->isValid() || $berkas->getSize() > self::MAKS_BYTE) {
            return $balik->with('error', 'Unggah bukti PDF atau JPG, maksimal 2 MB.');
        }
        $ext = self::TIPE[$berkas->getMimeType()] ?? null;   // dicek dari isi file, bukan nama
        if (! $ext) {
            return $balik->with('error', 'Bukti harus berformat PDF atau JPG.');
        }

        $dir = WRITEPATH . 'uploads/izin';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nama = bin2hex(random_bytes(16)) . '.' . $ext;
        $berkas->move($dir, $nama);

        db_connect()->table('pengajuan_izin')->insert([
            'mahasiswa_id' => $mhs['id'],
            'sesi_id'      => $sesiId,
            'jenis'        => $jenis,
            'bukti_file'   => $nama,
            'status'       => 'menunggu',
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        return $balik->with('ok', 'Pengajuan terkirim. Menunggu persetujuan dosen.');
    }

    // ---------- Dosen ----------

    public function kelola()
    {
        $dosen = $this->dosen();
        $rows  = db_connect()->query(
            "SELECT z.id, z.jenis, z.status, z.created_at, m.nim, m.nama, s.pertemuan_ke, mk.nama AS mk
             FROM pengajuan_izin z
             JOIN mahasiswa m ON m.id = z.mahasiswa_id
             JOIN sesi_presensi s ON s.id = z.sesi_id
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             WHERE j.dosen_id = ?
             ORDER BY FIELD(z.status,'menunggu','disetujui','ditolak'), z.id DESC",
            [$dosen['id']]
        )->getResultArray();

        return view('izin/kelola', ['rows' => $rows]);
    }

    public function proses(int $id, string $aksi)
    {
        $db    = db_connect();
        $dosen = $this->dosen();
        $user  = session()->get('user');

        $z = $db->query(
            "SELECT z.*, j.dosen_id FROM pengajuan_izin z
             JOIN sesi_presensi s ON s.id = z.sesi_id
             JOIN jadwal j ON j.id = s.jadwal_id
             WHERE z.id = ?",
            [$id]
        )->getRowArray();

        if (! $z || (int) $z['dosen_id'] !== (int) $dosen['id'] || $z['status'] !== 'menunggu') {
            return redirect()->to('/izin')->with('error', 'Pengajuan tidak ditemukan atau sudah diproses.');
        }

        if ($aksi === 'setujui') {
            PresensiService::setStatus($db, (int) $z['sesi_id'], (int) $z['mahasiswa_id'], $z['jenis'],
                'Pengajuan ' . strtolower($z['jenis']) . ' disetujui dosen', (int) $user['id']);
            $db->table('pengajuan_izin')->where('id', $id)->update(['status' => 'disetujui']);
            return redirect()->to('/izin')->with('ok', 'Pengajuan disetujui, status presensi menjadi ' . $z['jenis'] . '.');
        }

        $db->table('pengajuan_izin')->where('id', $id)->update(['status' => 'ditolak']);
        return redirect()->to('/izin')->with('ok', 'Pengajuan ditolak.');
    }

    // ---------- Bukti (hanya pemilik, dosen pengampu, admin) ----------

    public function bukti(int $id)
    {
        $db   = db_connect();
        $user = session()->get('user');

        $z = $db->query(
            "SELECT z.bukti_file, z.mahasiswa_id, j.dosen_id FROM pengajuan_izin z
             JOIN sesi_presensi s ON s.id = z.sesi_id
             JOIN jadwal j ON j.id = s.jadwal_id WHERE z.id = ?",
            [$id]
        )->getRowArray();

        $boleh = false;
        if ($z) {
            if ($user['role'] === 'admin') {
                $boleh = true;
            } elseif ($user['role'] === 'mahasiswa') {
                $mhs   = $this->mahasiswa();
                $boleh = $mhs && (int) $mhs['id'] === (int) $z['mahasiswa_id'];
            } elseif ($user['role'] === 'dosen') {
                $dosen = $this->dosen();
                $boleh = $dosen && (int) $dosen['id'] === (int) $z['dosen_id'];
            }
        }

        $path = $z ? WRITEPATH . 'uploads/izin/' . basename($z['bukti_file']) : '';
        if (! $boleh || ! is_file($path)) {
            return service('response')->setStatusCode(404)->setBody('Berkas tidak ditemukan.');
        }

        $tipe = str_ends_with($path, '.pdf') ? 'application/pdf' : 'image/jpeg';
        return $this->response
            ->setHeader('Content-Type', $tipe)
            ->setHeader('Content-Disposition', 'inline; filename="bukti.' . ($tipe === 'application/pdf' ? 'pdf' : 'jpg') . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody(file_get_contents($path));
    }
}
