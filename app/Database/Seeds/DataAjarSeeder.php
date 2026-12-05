<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Menambah 1 mata kuliah dan 1 jadwal (kelas TK-3A, dosen1) agar sesi presensi bisa dibuka.
 * Jalankan SEKALI setelah AkunUjiSeeder: php spark db:seed DataAjarSeeder
 */
class DataAjarSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;

        $kelas = $db->table('kelas')->where('nama', 'TK-3A')->get()->getRowArray();
        $dosen = $db->table('dosen')->where('nidn', '0011223301')->get()->getRowArray();
        if (! $kelas || ! $dosen) {
            echo "Jalankan AkunUjiSeeder dulu.\n";
            return;
        }

        $db->table('mata_kuliah')->insert(['kode' => 'TK301', 'nama' => 'Pemrograman Web', 'sks' => 3]);
        $mkId = $db->insertID();

        $db->table('jadwal')->insert([
            'mk_id'       => $mkId,
            'kelas_id'    => $kelas['id'],
            'dosen_id'    => $dosen['id'],
            'hari'        => 'Senin',
            'jam_mulai'   => '08:00:00',
            'jam_selesai' => '10:30:00',
            'ruang'       => 'Lab Komputer 1',
        ]);
    }
}
