<?php

namespace App\Controllers;

/** Halaman pendaftaran wajah mahasiswa (pengiriman data lewat API: Api\Wajah). */
class Wajah extends BaseController
{
    private function mahasiswa(): ?array
    {
        $user = session()->get('user');
        return db_connect()->table('mahasiswa')
            ->where('user_id', $user['id'])->get()->getRowArray();
    }

    public function daftar()
    {
        $mhs = $this->mahasiswa();
        if (! $mhs) {
            return redirect()->to('/dashboard');
        }

        $rec = db_connect()->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mhs['id'])
            ->orderBy('id', 'DESC')->get()->getRowArray();

        return view('wajah/daftar', ['mhs' => $mhs, 'rec' => $rec]);
    }

    /** Tombol "Hapus data wajah saya" (perlindungan data pribadi). */
    public function hapus()
    {
        $mhs = $this->mahasiswa();
        if ($mhs) {
            db_connect()->table('wajah_mahasiswa')->where('mahasiswa_id', $mhs['id'])->delete();
        }
        return redirect()->to('/wajah/daftar')->with('ok', 'Data wajah Anda sudah dihapus.');
    }
}
