<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Controllers\UjiAkurasi;
use App\Libraries\Descriptor;

/**
 * POST /api/uji/bandingkan - mengembalikan jarak wajah terhadap data terdaftar milik akun yang login.
 * Hanya untuk pengujian (presensi.uji_akurasi = true); tidak mencatat presensi apa pun.
 */
class Uji extends BaseController
{
    public function bandingkan()
    {
        if (! UjiAkurasi::aktif()) {
            return $this->json(['ok' => false, 'msg' => 'Fitur uji akurasi nonaktif.'], 404);
        }

        $u   = session()->get('user');
        $db  = db_connect();
        $mhs = $db->table('mahasiswa')->where('user_id', $u['id'])->get()->getRowArray();
        if (! $mhs) {
            return $this->json(['ok' => false, 'msg' => 'Data mahasiswa tidak ditemukan.'], 404);
        }

        $in   = $this->request->getJSON(true);
        $desc = Descriptor::bersihkan($in['descriptor'] ?? null);
        if ($desc === null) {
            return $this->json(['ok' => false, 'msg' => 'Data wajah tidak valid.'], 422);
        }

        $rec = $db->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mhs['id'])->where('status', 'disetujui')
            ->orderBy('id', 'DESC')->get()->getRowArray();
        if (! $rec) {
            return $this->json(['ok' => false, 'msg' => 'Wajah belum terdaftar dan disetujui.'], 403);
        }

        $jarak = 99.0;
        foreach (json_decode($rec['descriptor'], true) as $s) {
            $jarak = min($jarak, Descriptor::jarak($desc, $s));
        }

        return $this->json(['ok' => true, 'jarak' => round($jarak, 4)]);
    }

    private function json(array $data, int $kode = 200)
    {
        $data['csrf'] = csrf_hash();
        return $this->response->setStatusCode($kode)->setJSON($data);
    }
}
