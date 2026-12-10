<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Perhitungan rekap kehadiran untuk laporan (F11), dengan filter periode tanggal.
 * Persentase = (Hadir + Terlambat) / jumlah sesi DITUTUP dalam periode.
 */
class RekapService
{
    public const HURUF = ['Hadir' => 'H', 'Terlambat' => 'T', 'Izin' => 'I', 'Sakit' => 'S', 'Alpa' => 'A'];

    private const SQL_JADWAL = "SELECT j.*, mk.nama AS mk, k.nama AS kelas, k.prodi_id, p.nama AS prodi, d.nama AS dosen
        FROM jadwal j
        JOIN mata_kuliah mk ON mk.id = j.mk_id
        JOIN kelas k ON k.id = j.kelas_id
        JOIN prodi p ON p.id = k.prodi_id
        JOIN dosen d ON d.id = j.dosen_id";

    /** Daftar jadwal yang boleh dilihat: admin semua, kaprodi satu prodi, dosen miliknya. */
    public static function daftarJadwal(BaseConnection $db, array $user, ?array $dosen): array
    {
        $sql  = self::SQL_JADWAL;
        $bind = [];
        if ($user['role'] === 'dosen') {
            $sql .= ' WHERE j.dosen_id = ?';
            $bind[] = $dosen['id'] ?? 0;
        } elseif ($user['role'] === 'kaprodi') {
            $sql .= ' WHERE k.prodi_id = ?';
            $bind[] = $dosen['prodi_id'] ?? 0;
        }
        return $db->query($sql . ' ORDER BY k.nama, mk.nama', $bind)->getResultArray();
    }

    public static function jadwalBoleh(BaseConnection $db, array $user, ?array $dosen, int $id): ?array
    {
        foreach (self::daftarJadwal($db, $user, $dosen) as $j) {
            if ((int) $j['id'] === $id) {
                return $j;
            }
        }
        return null;
    }

    public static function bangun(BaseConnection $db, array $j, ?string $dari, ?string $sampai): array
    {
        SesiService::tutupKedaluwarsa($db);

        $sql  = 'SELECT id, pertemuan_ke, status, dibuka FROM sesi_presensi WHERE jadwal_id = ?';
        $bind = [$j['id']];
        if ($dari) {
            $sql .= ' AND DATE(dibuka) >= ?';
            $bind[] = $dari;
        }
        if ($sampai) {
            $sql .= ' AND DATE(dibuka) <= ?';
            $bind[] = $sampai;
        }
        $sesi = $db->query($sql . ' ORDER BY pertemuan_ke', $bind)->getResultArray();
        $mhs  = $db->query('SELECT id, nim, nama FROM mahasiswa WHERE kelas_id = ? ORDER BY nim', [$j['kelas_id']])->getResultArray();

        $peta = [];
        $ids  = array_column($sesi, 'id');
        if ($ids) {
            $pres = $db->table('presensi')->select('sesi_id, mahasiswa_id, status')->whereIn('sesi_id', $ids)->get()->getResultArray();
            foreach ($pres as $p) {
                $peta[$p['mahasiswa_id']][$p['sesi_id']] = $p['status'];
            }
        }

        $total = count(array_filter($sesi, fn ($s) => $s['status'] === 'ditutup'));

        $baris = [];
        foreach ($mhs as $m) {
            $sel = [];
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
                'nim' => $m['nim'], 'nama' => $m['nama'], 'sel' => $sel, 'hadir' => $hadir,
                'persen' => $total ? round($hadir / $total * 100, 1) : null,
            ];
        }

        $persen = array_filter(array_column($baris, 'persen'), fn ($v) => $v !== null);

        return [
            'j' => $j, 'sesi' => $sesi, 'baris' => $baris, 'total' => $total,
            'rata'   => $persen ? round(array_sum($persen) / count($persen), 1) : null,
            'rendah' => count(array_filter($persen, fn ($v) => $v < 75)),
        ];
    }
}
