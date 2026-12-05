<?php

namespace App\Controllers;

/**
 * F03 - Pendaftaran wajah oleh mahasiswa (5 sampel descriptor + consent).
 * Browser hanya mengirim angka descriptor; tidak ada foto yang disimpan.
 */
class Wajah extends BaseController
{
    private const JUMLAH_SAMPEL = 5;
    private const PANJANG       = 128;
    private const BATAS_KONSISTEN = 0.6; // jarak antar sampel milik orang yang sama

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
            return redirect()->to('/dashboard')->with('error', 'Data mahasiswa tidak ditemukan.');
        }

        $rec = db_connect()->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mhs['id'])
            ->orderBy('id', 'DESC')->get()->getRowArray();

        return view('wajah/daftar', ['mhs' => $mhs, 'rec' => $rec]);
    }

    public function simpan()
    {
        $mhs = $this->mahasiswa();
        if (! $mhs) {
            return $this->gagal('Data mahasiswa tidak ditemukan.', 404);
        }

        $db  = db_connect();
        $ada = $db->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mhs['id'])->orderBy('id', 'DESC')->get()->getRowArray();

        if ($ada && $ada['status'] === 'disetujui') {
            return $this->gagal('Wajah Anda sudah terdaftar dan disetujui.', 409);
        }

        $data = $this->request->getJSON(true);
        if (! is_array($data) || empty($data['consent'])) {
            return $this->gagal('Anda harus menyetujui pemrosesan data wajah.');
        }

        $sampel = $data['descriptors'] ?? null;
        if (! is_array($sampel) || count($sampel) !== self::JUMLAH_SAMPEL) {
            return $this->gagal('Harus tepat ' . self::JUMLAH_SAMPEL . ' sampel wajah.');
        }

        $bersih = [];
        foreach ($sampel as $d) {
            if (! is_array($d) || count($d) !== self::PANJANG) {
                return $this->gagal('Format descriptor tidak valid.');
            }
            $baris = [];
            foreach ($d as $angka) {
                if (! is_numeric($angka) || ! is_finite((float) $angka) || abs((float) $angka) > 5) {
                    return $this->gagal('Format descriptor tidak valid.');
                }
                $baris[] = round((float) $angka, 6);
            }
            $bersih[] = $baris;
        }

        // Semua sampel harus mirip satu sama lain (orang yang sama)
        for ($i = 0; $i < self::JUMLAH_SAMPEL; $i++) {
            for ($j = $i + 1; $j < self::JUMLAH_SAMPEL; $j++) {
                if (self::jarak($bersih[$i], $bersih[$j]) > self::BATAS_KONSISTEN) {
                    return $this->gagal('Sampel tidak konsisten. Ulangi dengan satu wajah, cahaya cukup.');
                }
            }
        }

        // Ganti pendaftaran lama yang belum disetujui
        $db->table('wajah_mahasiswa')->where('mahasiswa_id', $mhs['id'])->delete();
        $db->table('wajah_mahasiswa')->insert([
            'mahasiswa_id' => $mhs['id'],
            'descriptor'   => json_encode($bersih),
            'status'       => 'menunggu',
            'consent_at'   => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON([
            'ok'   => true,
            'msg'  => 'Pendaftaran terkirim. Menunggu persetujuan admin.',
            'csrf' => csrf_hash(),
        ]);
    }

    private function gagal(string $pesan, int $kode = 422)
    {
        return $this->response->setStatusCode($kode)
            ->setJSON(['ok' => false, 'msg' => $pesan, 'csrf' => csrf_hash()]);
    }

    private static function jarak(array $a, array $b): float
    {
        $jumlah = 0.0;
        foreach ($a as $i => $nilai) {
            $selisih = $nilai - $b[$i];
            $jumlah += $selisih * $selisih;
        }
        return sqrt($jumlah);
    }
}
