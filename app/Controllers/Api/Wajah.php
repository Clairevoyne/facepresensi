<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Descriptor;

/** POST /api/wajah/daftar - terima 5 descriptor hasil pendaftaran (F03). */
class Wajah extends BaseController
{
    private const JUMLAH_SAMPEL   = 5;
    private const BATAS_KONSISTEN = 0.6; // jarak antar sampel milik orang yang sama

    public function daftar()
    {
        $user = session()->get('user');
        $db   = db_connect();
        $mhs  = $db->table('mahasiswa')->where('user_id', $user['id'])->get()->getRowArray();
        if (! $mhs) {
            return $this->json(['ok' => false, 'msg' => 'Data mahasiswa tidak ditemukan.'], 404);
        }

        $data = $this->request->getJSON(true);
        if (! is_array($data) || empty($data['consent'])) {
            return $this->json(['ok' => false, 'msg' => 'Anda harus menyetujui pemrosesan data wajah.'], 422);
        }

        $sampel = $data['descriptors'] ?? null;
        if (! is_array($sampel) || count($sampel) !== self::JUMLAH_SAMPEL) {
            return $this->json(['ok' => false, 'msg' => 'Harus tepat ' . self::JUMLAH_SAMPEL . ' sampel wajah.'], 422);
        }

        $bersih = [];
        foreach ($sampel as $d) {
            $b = Descriptor::bersihkan($d);
            if ($b === null) {
                return $this->json(['ok' => false, 'msg' => 'Format descriptor tidak valid.'], 422);
            }
            $bersih[] = $b;
        }

        for ($i = 0; $i < self::JUMLAH_SAMPEL; $i++) {
            for ($j = $i + 1; $j < self::JUMLAH_SAMPEL; $j++) {
                if (Descriptor::jarak($bersih[$i], $bersih[$j]) > self::BATAS_KONSISTEN) {
                    return $this->json(['ok' => false, 'msg' => 'Sampel tidak konsisten. Ulangi dengan satu wajah, cahaya cukup.'], 422);
                }
            }
        }

        // Pendaftaran ulang: buang pengajuan lama yang belum disetujui.
        // Data yang sudah disetujui tetap dipakai sampai pengajuan baru disetujui admin.
        $db->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mhs['id'])->whereIn('status', ['menunggu', 'ditolak'])->delete();

        $db->table('wajah_mahasiswa')->insert([
            'mahasiswa_id' => $mhs['id'],
            'descriptor'   => json_encode($bersih),
            'status'       => 'menunggu',
            'consent_at'   => date('Y-m-d H:i:s'),
            'tgl_daftar'   => date('Y-m-d H:i:s'),
        ]);

        return $this->json(['ok' => true, 'msg' => 'Pendaftaran terkirim. Menunggu persetujuan admin.']);
    }

    private function json(array $data, int $kode = 200)
    {
        $data['csrf'] = csrf_hash();
        return $this->response->setStatusCode($kode)->setJSON($data);
    }
}
