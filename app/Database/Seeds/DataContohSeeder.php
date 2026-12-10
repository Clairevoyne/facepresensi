<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Data contoh untuk demo dan laporan: 2 prodi, 4 kelas, 40 mahasiswa, 8 pertemuan terekam per jadwal.
 * Aman dijalankan setelah AkunUjiSeeder dan DataAjarSeeder. Memakai data yang sudah ada bila ada
 * (tidak menimpa) dan hasilnya selalu sama (acak dengan seed tetap).
 *
 *   php spark db:seed DataContohSeeder
 *
 * Semua akun dummy: username = NIM / username dosen, password = NIM (mahasiswa) atau dosen123 (dosen).
 */
class DataContohSeeder extends Seeder
{
    private const TARGET_MAHASISWA = 40;
    private const JUMLAH_PERTEMUAN = 8;

    private const NAMA_DEPAN = [
        'Andi', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fajar', 'Gita', 'Hendra', 'Indah', 'Joko',
        'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Qori', 'Rizky', 'Sari', 'Tono',
        'Umar', 'Vina', 'Wahyu', 'Yuni', 'Zaki', 'Alya', 'Bagas', 'Dian', 'Erika', 'Farhan',
    ];
    private const NAMA_BELAKANG = [
        'Saputra', 'Wijaya', 'Lestari', 'Pratama', 'Hidayat', 'Nugroho', 'Rahmawati', 'Setiawan',
        'Kusuma', 'Ramadhan', 'Permata', 'Santoso', 'Utami', 'Firmansyah', 'Anggraini', 'Susanto',
    ];

    public function run()
    {
        mt_srand(2026);
        $db = $this->db;

        // ---------- Prodi dan kelas ----------
        $tk = $this->cari('prodi', ['nama' => 'D3 Teknik Komputer'], []);
        $ti = $this->cari('prodi', ['nama' => 'D3 Teknik Informatika'], []);

        $kelas = [
            'TK-3A' => $this->cari('kelas', ['nama' => 'TK-3A'], ['prodi_id' => $tk, 'angkatan' => 2024]),
            'TK-3B' => $this->cari('kelas', ['nama' => 'TK-3B'], ['prodi_id' => $tk, 'angkatan' => 2024]),
            'TI-3A' => $this->cari('kelas', ['nama' => 'TI-3A'], ['prodi_id' => $ti, 'angkatan' => 2024]),
            'TI-3B' => $this->cari('kelas', ['nama' => 'TI-3B'], ['prodi_id' => $ti, 'angkatan' => 2024]),
        ];

        // ---------- Dosen ----------
        $dosen1 = $db->table('dosen')->where('nidn', '0011223301')->get()->getRowArray();
        $dosen1Id = $dosen1 ? (int) $dosen1['id'] : $this->buatDosen('dosen1', '0011223301', 'Dosen Satu', $tk);
        $dosen2Id = $this->cariDosen('0011223303') ?? $this->buatDosen('dosen2', '0011223303', 'Dosen Dua', $ti);

        // ---------- Mata kuliah dan jadwal ----------
        $pweb = $this->cari('mata_kuliah', ['kode' => 'TK301'], ['nama' => 'Pemrograman Web', 'sks' => 3]);
        $basdat = $this->cari('mata_kuliah', ['kode' => 'TI201'], ['nama' => 'Basis Data', 'sks' => 3]);

        $jadwal = [
            $this->jadwal($pweb, $kelas['TK-3A'], $dosen1Id, 'Senin', '08:00:00', '10:30:00', 'Lab Komputer 1'),
            $this->jadwal($pweb, $kelas['TK-3B'], $dosen1Id, 'Selasa', '08:00:00', '10:30:00', 'Lab Komputer 1'),
            $this->jadwal($basdat, $kelas['TI-3A'], $dosen2Id, 'Rabu', '13:00:00', '15:30:00', 'Lab Komputer 2'),
            $this->jadwal($basdat, $kelas['TI-3B'], $dosen2Id, 'Kamis', '13:00:00', '15:30:00', 'Lab Komputer 2'),
        ];

        // ---------- Mahasiswa sampai total 40 ----------
        $ada      = $db->table('mahasiswa')->countAllResults();
        $kurang   = max(0, self::TARGET_MAHASISWA - $ada);
        $namaKelas = array_keys($kelas);
        $nimBerikut = 200;

        for ($i = 0; $i < $kurang; $i++) {
            do {
                $nim = '2024' . str_pad((string) $nimBerikut++, 3, '0', STR_PAD_LEFT);
            } while ($db->table('users')->where('username', $nim)->countAllResults() > 0);

            $nama = self::NAMA_DEPAN[$i % count(self::NAMA_DEPAN)] . ' '
                  . self::NAMA_BELAKANG[intdiv($i, 2) % count(self::NAMA_BELAKANG)];

            $db->table('users')->insert([
                'username' => $nim,
                'password' => password_hash($nim, PASSWORD_DEFAULT),
                'role'     => 'mahasiswa',
                'aktif'    => 1,
            ]);
            $uid = (int) $db->insertID();
            $db->table('mahasiswa')->insert([
                'user_id'  => $uid,
                'nim'      => $nim,
                'nama'     => $nama,
                'kelas_id' => $kelas[$namaKelas[$i % 4]],
            ]);
        }

        // ---------- Pertemuan terekam + presensi ----------
        $totalSesi = 0;
        $totalPresensi = 0;
        foreach ($jadwal as $jid) {
            $j = $db->table('jadwal')->where('id', $jid)->get()->getRowArray();
            $mhs = $db->table('mahasiswa')->where('kelas_id', $j['kelas_id'])->orderBy('nim')->get()->getResultArray();

            // Kecenderungan hadir tiap mahasiswa (beberapa sengaja rendah agar peringatan 75% terlihat)
            $peluang = [];
            foreach ($mhs as $idx => $m) {
                $peluang[$m['id']] = ($idx % 10 === 0) ? 0.55 : (($idx % 10 <= 2) ? 0.98 : 0.88);
            }

            $barisMaks = $db->table('sesi_presensi')->selectMax('pertemuan_ke', 'm')->where('jadwal_id', $jid)->get()->getRowArray();
            $maks = (int) ($barisMaks['m'] ?? 0);
            $dasar = strtotime(date('Y-m-d') . ' ' . $j['jam_mulai']);

            for ($ke = $maks + 1; $ke <= self::JUMLAH_PERTEMUAN; $ke++) {
                $buka = $dasar - (self::JUMLAH_PERTEMUAN + 1 - $ke) * 7 * 86400;
                $db->table('sesi_presensi')->insert([
                    'jadwal_id'    => $jid,
                    'pertemuan_ke' => $ke,
                    'dibuka'       => date('Y-m-d H:i:s', $buka),
                    'ditutup'      => date('Y-m-d H:i:s', $buka + 90 * 60),
                    'kode_rahasia' => bin2hex(random_bytes(16)),
                    'status'       => 'ditutup',
                ]);
                $sid = (int) $db->insertID();
                $totalSesi++;

                $presensi = [];
                $log      = [];
                foreach ($mhs as $m) {
                    $r = mt_rand() / mt_getrandmax();
                    if ($r < $peluang[$m['id']]) {
                        $terlambat = (mt_rand(1, 100) <= 12);
                        $menit     = $terlambat ? mt_rand(16, 40) : mt_rand(0, 12);
                        $waktu     = date('Y-m-d H:i:s', $buka + $menit * 60 + mt_rand(0, 59));
                        $jarak     = round(0.20 + mt_rand(0, 2500) / 10000, 4);
                        $presensi[] = [
                            'sesi_id' => $sid, 'mahasiswa_id' => $m['id'],
                            'status' => $terlambat ? 'Terlambat' : 'Hadir', 'waktu' => $waktu,
                            'jarak_wajah' => $jarak, 'metode' => 'wajah', 'alasan_koreksi' => null,
                        ];
                        $log[] = [
                            'mahasiswa_id' => $m['id'], 'sesi_id' => $sid, 'hasil' => 'cocok',
                            'jarak_wajah' => $jarak, 'ip' => '192.168.1.' . mt_rand(10, 99), 'waktu' => $waktu,
                        ];
                        // Sesekali ada percobaan gagal sebelum berhasil
                        if (mt_rand(1, 100) <= 8) {
                            $log[] = [
                                'mahasiswa_id' => $m['id'], 'sesi_id' => $sid, 'hasil' => 'tidak_cocok',
                                'jarak_wajah' => round(0.52 + mt_rand(0, 1500) / 10000, 4),
                                'ip' => '192.168.1.' . mt_rand(10, 99),
                                'waktu' => date('Y-m-d H:i:s', $buka + max(0, $menit * 60 - 20)),
                            ];
                        }
                    } else {
                        $u = mt_rand(1, 100);
                        $status = $u <= 35 ? 'Izin' : ($u <= 60 ? 'Sakit' : 'Alpa');
                        $presensi[] = [
                            'sesi_id' => $sid, 'mahasiswa_id' => $m['id'], 'status' => $status,
                            'waktu' => date('Y-m-d H:i:s', $buka + 90 * 60), 'jarak_wajah' => null, 'metode' => 'manual',
                            'alasan_koreksi' => $status === 'Alpa' ? 'Otomatis: belum presensi saat sesi ditutup' : 'Data contoh: ' . strtolower($status) . ' disetujui dosen',
                        ];
                    }
                }

                foreach (array_chunk($presensi, 100) as $paket) {
                    $db->table('presensi')->ignore(true)->insertBatch($paket);
                }
                foreach (array_chunk($log, 100) as $paket) {
                    $db->table('log_percobaan')->insertBatch($paket);
                }
                $totalPresensi += count($presensi);
            }
        }

        echo "Selesai. Mahasiswa: " . $db->table('mahasiswa')->countAllResults()
           . ", sesi baru: $totalSesi, baris presensi baru: $totalPresensi\n";
    }

    /** Ambil id baris yang cocok; kalau belum ada, buat dengan gabungan $cari + $tambah. */
    private function cari(string $tabel, array $cari, array $tambah): int
    {
        $row = $this->db->table($tabel)->where($cari)->get()->getRowArray();
        if ($row) {
            return (int) $row['id'];
        }
        $this->db->table($tabel)->insert($cari + $tambah);
        return (int) $this->db->insertID();
    }

    private function cariDosen(string $nidn): ?int
    {
        $row = $this->db->table('dosen')->where('nidn', $nidn)->get()->getRowArray();
        return $row ? (int) $row['id'] : null;
    }

    private function buatDosen(string $username, string $nidn, string $nama, int $prodiId): int
    {
        $db = $this->db;
        $user = $db->table('users')->where('username', $username)->get()->getRowArray();
        if ($user) {
            $uid = (int) $user['id'];
        } else {
            $db->table('users')->insert([
                'username' => $username, 'password' => password_hash('dosen123', PASSWORD_DEFAULT),
                'role' => 'dosen', 'aktif' => 1,
            ]);
            $uid = (int) $db->insertID();
        }
        $db->table('dosen')->insert(['user_id' => $uid, 'nidn' => $nidn, 'nama' => $nama, 'prodi_id' => $prodiId]);
        return (int) $db->insertID();
    }

    private function jadwal(int $mk, int $kelas, int $dosen, string $hari, string $mulai, string $selesai, string $ruang): int
    {
        return $this->cari('jadwal', ['mk_id' => $mk, 'kelas_id' => $kelas, 'dosen_id' => $dosen], [
            'hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'ruang' => $ruang,
        ]);
    }
}
