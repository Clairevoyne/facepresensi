<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Mengisi data awal: 1 prodi, 1 kelas, dan akun uji untuk tiap peran.
 * Jalankan SEKALI: php spark db:seed AkunUjiSeeder
 * Untuk mengulang, import ulang schema.sql (menghapus semua data).
 */
class AkunUjiSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;

        $db->table('prodi')->insert(['nama' => 'D3 Teknik Komputer']);
        $prodiId = $db->insertID();

        $db->table('kelas')->insert([
            'prodi_id' => $prodiId,
            'nama'     => 'TK-3A',
            'angkatan' => 2024,
        ]);
        $kelasId = $db->insertID();

        $buatUser = function (string $username, string $password, string $role) use ($db): int {
            $db->table('users')->insert([
                'username' => $username,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => $role,
                'aktif'    => 1,
            ]);
            return (int) $db->insertID();
        };

        // Admin akademik
        $buatUser('admin', 'admin123', 'admin');

        // Dosen
        $uDosen = $buatUser('dosen1', 'dosen123', 'dosen');
        $db->table('dosen')->insert([
            'user_id'  => $uDosen,
            'nidn'     => '0011223301',
            'nama'     => 'Dosen Satu',
            'prodi_id' => $prodiId,
        ]);

        // Kaprodi (memakai tabel dosen juga)
        $uKaprodi = $buatUser('kaprodi1', 'kaprodi123', 'kaprodi');
        $db->table('dosen')->insert([
            'user_id'  => $uKaprodi,
            'nidn'     => '0011223302',
            'nama'     => 'Kaprodi Satu',
            'prodi_id' => $prodiId,
        ]);

        // Mahasiswa
        $uMhs = $buatUser('2024001', 'mhs123', 'mahasiswa');
        $db->table('mahasiswa')->insert([
            'user_id'  => $uMhs,
            'nim'      => '2024001',
            'nama'     => 'Mahasiswa Satu',
            'kelas_id' => $kelasId,
        ]);
    }
}
