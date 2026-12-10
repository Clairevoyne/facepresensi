<?php

namespace App\Controllers;

use App\Libraries\SesiService;

/**
 * F08 - Rekap kehadiran per pertemuan dan per mata kuliah, persentase tiap mahasiswa.
 * Persentase = (Hadir + Terlambat) / jumlah sesi yang sudah DITUTUP.
 * Izin dan Sakit tidak dihitung hadir.
 */
class Rekap extends BaseController
{
    private const HURUF = ['Hadir' => 'H', 'Terlambat' => 'T', 'Izin' => 'I', 'Sakit' => 'S', 'Alpa' => 'A'];

    private function dosen(): ?array
    {
        $u = session()->get('user');
        return db_connect()->table('dosen')->where('user_id', $u['id'])->get()->getRowArray();
    }

    /** Jadwal yang boleh dilihat peran ini: admin semua, kaprodi satu prodi, dosen miliknya. */
    private function jadwalBoleh(int $id): ?array
    {
        $u = session()->get('user');
        $j = db_connect()->query(
            "SELECT j.*, mk.nama AS mk, k.nama AS kelas, k.prodi_id, d.nama AS dosen
             FROM jadwal j
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             JOIN kelas k ON k.id = j.kelas_id
             JOIN dosen d ON d.id = j.dosen_id
             WHERE j.id = ?",
            [$id]
        )->getRowArray();
        if (! $j) {
            return null;
        }
        if ($u['role'] === 'admin') {
            return $j;
        }
        $dosen = $this->dosen();
        if ($u['role'] === 'dosen' && $dosen && (int) $dosen['id'] === (int) $j['dosen_id']) {
            return $j;
        }
        if ($u['role'] === 'kaprodi' && $dosen && (int) $dosen['prodi_id'] === (int) $j['prodi_id']) {
            return $j;
        }
        return null;
    }

    public function index()
    {
        $u     = session()->get('user');
        $dosen = $this->dosen();
        $sql   = "SELECT j.id, j.hari, j.jam_mulai, j.jam_selesai, mk.nama AS mk, k.nama AS kelas, d.nama AS dosen,
                         (SELECT COUNT(*) FROM sesi_presensi s WHERE s.jadwal_id = j.id) AS sesi
                  FROM jadwal j
                  JOIN mata_kuliah mk ON mk.id = j.mk_id
                  JOIN kelas k ON k.id = j.kelas_id
                  JOIN dosen d ON d.id = j.dosen_id";
        $bind = [];
        if ($u['role'] === 'dosen') {
            $sql .= ' WHERE j.dosen_id = ?';
            $bind[] = $dosen['id'];
        } elseif ($u['role'] === 'kaprodi') {
            $sql .= ' WHERE k.prodi_id = ?';
            $bind[] = $dosen['prodi_id'];
        }
        $rows = db_connect()->query($sql . ' ORDER BY k.nama, mk.nama', $bind)->getResultArray();

        return view('rekap/index', ['rows' => $rows]);
    }

    private function bangun(int $jid): ?array
    {
        $j = $this->jadwalBoleh($jid);
        if (! $j) {
            return null;
        }
        $db = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $sesi = $db->query('SELECT id, pertemuan_ke, status FROM sesi_presensi WHERE jadwal_id = ? ORDER BY pertemuan_ke', [$jid])->getResultArray();
        $mhs  = $db->query('SELECT id, nim, nama FROM mahasiswa WHERE kelas_id = ? ORDER BY nim', [$j['kelas_id']])->getResultArray();
        $pres = $db->query(
            'SELECT p.sesi_id, p.mahasiswa_id, p.status FROM presensi p
             JOIN sesi_presensi s ON s.id = p.sesi_id WHERE s.jadwal_id = ?',
            [$jid]
        )->getResultArray();

        $peta = [];
        foreach ($pres as $p) {
            $peta[$p['mahasiswa_id']][$p['sesi_id']] = $p['status'];
        }

        $ditutup = array_values(array_filter($sesi, fn ($s) => $s['status'] === 'ditutup'));
        $total   = count($ditutup);

        $baris = [];
        foreach ($mhs as $m) {
            $sel   = [];
            $hadir = 0;
            foreach ($sesi as $s) {
                $st = $peta[$m['id']][$s['id']] ?? null;
                if ($s['status'] === 'ditutup' && $st === null) {
                    $st = 'Alpa';
                }
                $sel[$s['id']] = $st;
                if ($s['status'] === 'ditutup' && in_array($st, ['Hadir', 'Terlambat'], true)) {
                    $hadir++;
                }
            }
            $baris[] = [
                'nim' => $m['nim'], 'nama' => $m['nama'], 'sel' => $sel,
                'hadir' => $hadir, 'persen' => $total ? round($hadir / $total * 100, 1) : null,
            ];
        }

        // Ringkasan per pertemuan
        $ringkas = [];
        foreach ($sesi as $s) {
            $r = ['Hadir' => 0, 'Terlambat' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
            foreach ($baris as $b) {
                $st = $b['sel'][$s['id']];
                if ($st !== null) {
                    $r[$st]++;
                }
            }
            $ringkas[$s['id']] = $r;
        }

        return ['j' => $j, 'sesi' => $sesi, 'baris' => $baris, 'ringkas' => $ringkas, 'total' => $total, 'huruf' => self::HURUF];
    }

    public function detail(int $id)
    {
        $d = $this->bangun($id);
        if (! $d) {
            return redirect()->to('/rekap')->with('error', 'Jadwal tidak ditemukan.');
        }
        return view('rekap/detail', $d);
    }

    /** Ekspor CSV (bisa dibuka di Excel). */
    public function csv(int $id)
    {
        $d = $this->bangun($id);
        if (! $d) {
            return redirect()->to('/rekap');
        }

        $out = "\xEF\xBB\xBF";
        $kolom = ['NIM', 'Nama'];
        foreach ($d['sesi'] as $s) {
            $kolom[] = 'P' . $s['pertemuan_ke'];
        }
        $kolom = array_merge($kolom, ['Hadir', 'Total sesi', 'Persen']);
        $out .= implode(';', $kolom) . "\r\n";

        foreach ($d['baris'] as $b) {
            $r = [$b['nim'], '"' . str_replace('"', '""', $b['nama']) . '"'];
            foreach ($d['sesi'] as $s) {
                $st = $b['sel'][$s['id']];
                $r[] = $st ? self::HURUF[$st] : '-';
            }
            $r[] = $b['hadir'];
            $r[] = $d['total'];
            $r[] = $b['persen'] === null ? '-' : str_replace('.', ',', (string) $b['persen']);
            $out .= implode(';', $r) . "\r\n";
        }

        $nama = preg_replace('/[^A-Za-z0-9_-]+/', '_', $d['j']['mk'] . '_' . $d['j']['kelas']);
        return $this->response->download('rekap_' . $nama . '.csv', $out);
    }

    // ---------- Mahasiswa: riwayat per pertemuan ----------

    public function riwayat()
    {
        $u   = session()->get('user');
        $db  = db_connect();
        SesiService::tutupKedaluwarsa($db);
        $mhs = $db->table('mahasiswa')->where('user_id', $u['id'])->get()->getRowArray();

        $rows = $db->query(
            "SELECT mk.nama AS mk, s.pertemuan_ke, s.dibuka, s.status AS status_sesi, p.status, p.alasan_koreksi
             FROM sesi_presensi s
             JOIN jadwal j ON j.id = s.jadwal_id
             JOIN mata_kuliah mk ON mk.id = j.mk_id
             LEFT JOIN presensi p ON p.sesi_id = s.id AND p.mahasiswa_id = ?
             WHERE j.kelas_id = ?
             ORDER BY s.id DESC",
            [$mhs['id'], $mhs['kelas_id']]
        )->getResultArray();

        return view('rekap/riwayat', ['rows' => $rows]);
    }
}
