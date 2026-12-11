<?php

namespace App\Controllers;

/**
 * Halaman bantu uji akurasi pengenalan wajah (bahan laporan).
 * Hanya aktif bila di .env:  presensi.uji_akurasi = true
 */
class UjiAkurasi extends BaseController
{
    public static function aktif(): bool
    {
        return filter_var(env('presensi.uji_akurasi', false), FILTER_VALIDATE_BOOLEAN);
    }

    public function index()
    {
        if (! self::aktif()) {
            return service('response')->setStatusCode(404)->setBody(
                '<p style="font-family:sans-serif;padding:2rem">Halaman uji akurasi nonaktif. '
                . 'Tambahkan <code>presensi.uji_akurasi = true</code> di file .env, lalu mulai ulang server.</p>'
            );
        }

        $u   = session()->get('user');
        $db  = db_connect();
        $mhs = $db->table('mahasiswa')->where('user_id', $u['id'])->get()->getRowArray();
        $rec = $mhs ? $db->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mhs['id'])->where('status', 'disetujui')->get()->getRowArray() : null;

        return view('uji/akurasi', ['mhs' => $mhs, 'punyaWajah' => (bool) $rec]);
    }
}
