<?php

namespace App\Libraries;

/**
 * Definisi tabel master untuk CRUD generik (F02).
 *  sql    : query tampilan daftar (harus mengembalikan kolom id + kolom di 'kolom')
 *  fields : isian form. t = text | number | select | enum | time
 *  user   : tabel ini punya akun login (users); 'identitas' = kolom yang dipakai sebagai username
 */
class MasterConfig
{
    public static function semua(): array
    {
        return [
            'prodi' => [
                'judul'  => 'Program Studi',
                'tabel'  => 'prodi',
                'sql'    => 'SELECT id, nama FROM prodi ORDER BY nama',
                'kolom'  => ['nama' => 'Nama'],
                'fields' => [
                    ['n' => 'nama', 'l' => 'Nama program studi', 't' => 'text', 'max' => 100],
                ],
            ],
            'kelas' => [
                'judul'  => 'Kelas',
                'tabel'  => 'kelas',
                'sql'    => 'SELECT k.id, k.nama, k.angkatan, p.nama AS prodi
                             FROM kelas k JOIN prodi p ON p.id = k.prodi_id ORDER BY k.nama',
                'kolom'  => ['nama' => 'Kelas', 'angkatan' => 'Angkatan', 'prodi' => 'Prodi'],
                'fields' => [
                    ['n' => 'prodi_id', 'l' => 'Program studi', 't' => 'select', 'src' => ['prodi', 'id', 'nama']],
                    ['n' => 'nama', 'l' => 'Nama kelas', 't' => 'text', 'max' => 50],
                    ['n' => 'angkatan', 'l' => 'Angkatan (tahun)', 't' => 'number', 'min' => 2000, 'mx' => 2100],
                ],
            ],
            'matkul' => [
                'judul'  => 'Mata Kuliah',
                'tabel'  => 'mata_kuliah',
                'sql'    => 'SELECT id, kode, nama, sks FROM mata_kuliah ORDER BY kode',
                'kolom'  => ['kode' => 'Kode', 'nama' => 'Nama', 'sks' => 'SKS'],
                'fields' => [
                    ['n' => 'kode', 'l' => 'Kode', 't' => 'text', 'max' => 20],
                    ['n' => 'nama', 'l' => 'Nama mata kuliah', 't' => 'text', 'max' => 100],
                    ['n' => 'sks', 'l' => 'SKS', 't' => 'number', 'min' => 1, 'mx' => 6],
                ],
            ],
            'dosen' => [
                'judul'  => 'Dosen',
                'tabel'  => 'dosen',
                'user'   => ['role' => 'dosen', 'identitas' => 'nidn'],
                'sql'    => 'SELECT d.id, d.nidn, d.nama, p.nama AS prodi
                             FROM dosen d LEFT JOIN prodi p ON p.id = d.prodi_id ORDER BY d.nama',
                'kolom'  => ['nidn' => 'NIDN', 'nama' => 'Nama', 'prodi' => 'Prodi'],
                'fields' => [
                    ['n' => 'nidn', 'l' => 'NIDN (juga username login)', 't' => 'text', 'max' => 20],
                    ['n' => 'nama', 'l' => 'Nama', 't' => 'text', 'max' => 100],
                    ['n' => 'prodi_id', 'l' => 'Program studi', 't' => 'select', 'src' => ['prodi', 'id', 'nama'], 'opsional' => true],
                ],
            ],
            'mahasiswa' => [
                'judul'  => 'Mahasiswa',
                'tabel'  => 'mahasiswa',
                'user'   => ['role' => 'mahasiswa', 'identitas' => 'nim'],
                'sql'    => 'SELECT m.id, m.nim, m.nama, k.nama AS kelas
                             FROM mahasiswa m JOIN kelas k ON k.id = m.kelas_id ORDER BY k.nama, m.nim',
                'kolom'  => ['nim' => 'NIM', 'nama' => 'Nama', 'kelas' => 'Kelas'],
                'impor'  => true,
                'fields' => [
                    ['n' => 'nim', 'l' => 'NIM (juga username login)', 't' => 'text', 'max' => 20],
                    ['n' => 'nama', 'l' => 'Nama', 't' => 'text', 'max' => 100],
                    ['n' => 'kelas_id', 'l' => 'Kelas', 't' => 'select', 'src' => ['kelas', 'id', 'nama']],
                ],
            ],
            'jadwal' => [
                'judul'  => 'Jadwal',
                'tabel'  => 'jadwal',
                'sql'    => "SELECT j.id, mk.nama AS mk, k.nama AS kelas, d.nama AS dosen, j.hari,
                                    CONCAT(LEFT(j.jam_mulai,5), '-', LEFT(j.jam_selesai,5)) AS jam, j.ruang
                             FROM jadwal j
                             JOIN mata_kuliah mk ON mk.id = j.mk_id
                             JOIN kelas k ON k.id = j.kelas_id
                             JOIN dosen d ON d.id = j.dosen_id
                             ORDER BY k.nama, FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai",
                'kolom'  => ['mk' => 'Mata kuliah', 'kelas' => 'Kelas', 'dosen' => 'Dosen', 'hari' => 'Hari', 'jam' => 'Jam', 'ruang' => 'Ruang'],
                'fields' => [
                    ['n' => 'mk_id', 'l' => 'Mata kuliah', 't' => 'select', 'src' => ['mata_kuliah', 'id', 'nama']],
                    ['n' => 'kelas_id', 'l' => 'Kelas', 't' => 'select', 'src' => ['kelas', 'id', 'nama']],
                    ['n' => 'dosen_id', 'l' => 'Dosen pengampu', 't' => 'select', 'src' => ['dosen', 'id', 'nama']],
                    ['n' => 'hari', 'l' => 'Hari', 't' => 'enum', 'opsi' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']],
                    ['n' => 'jam_mulai', 'l' => 'Jam mulai', 't' => 'time'],
                    ['n' => 'jam_selesai', 'l' => 'Jam selesai', 't' => 'time'],
                    ['n' => 'ruang', 'l' => 'Ruang', 't' => 'text', 'max' => 30],
                ],
            ],
        ];
    }
}
