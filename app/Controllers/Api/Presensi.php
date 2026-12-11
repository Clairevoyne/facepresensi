<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Descriptor;
use App\Libraries\Geofence;
use App\Libraries\Liveness as LivenessLib;
use App\Libraries\SesiService;

/**
 * POST /api/presensi - terima id sesi, kode sesi, descriptor wajah, dan data liveness.
 * Pencocokan wajah dan pemeriksaan liveness DIHITUNG DI SERVER.
 */
class Presensi extends BaseController
{
    private const BATAS_JARAK     = 0.5;  // jarak Euclidean < 0,5 dianggap cocok
    private const BATAS_RATE      = 5;    // percobaan per menit per akun
    private const BATAS_GAGAL     = 3;    // gagal 3 kali -> arahkan ke dosen
    private const MENIT_TERLAMBAT = 15;

    public function kirim()
    {
        $user = session()->get('user');
        $db   = db_connect();
        SesiService::tutupKedaluwarsa($db);

        $mhs = $db->table('mahasiswa')->where('user_id', $user['id'])->get()->getRowArray();
        if (! $mhs) {
            return $this->json(['ok' => false, 'msg' => 'Data mahasiswa tidak ditemukan.'], 404);
        }

        $in     = $this->request->getJSON(true);
        $sesiId = (int) ($in['sesi_id'] ?? 0);
        $kode   = preg_replace('/\D/', '', (string) ($in['kode'] ?? ''));
        $desc   = Descriptor::bersihkan($in['descriptor'] ?? null);

        $sesi = $db->table('sesi_presensi s')
            ->select('s.*, j.kelas_id')
            ->join('jadwal j', 'j.id = s.jadwal_id')
            ->where('s.id', $sesiId)->get()->getRowArray();

        if (! $sesi || (int) $sesi['kelas_id'] !== (int) $mhs['kelas_id']) {
            return $this->json(['ok' => false, 'msg' => 'Sesi tidak ditemukan untuk kelas Anda.'], 404);
        }

        // Rate limit: maksimal 5 percobaan per menit per akun
        $hitungMenit = $db->table('log_percobaan')
            ->where('mahasiswa_id', $mhs['id'])
            ->where('waktu >=', date('Y-m-d H:i:s', time() - 60))
            ->where('hasil !=', 'rate_limit')
            ->countAllResults();
        if ($hitungMenit >= self::BATAS_RATE) {
            $this->catat($mhs['id'], $sesi['id'], 'rate_limit', null);
            return $this->json(['ok' => false, 'msg' => 'Terlalu banyak percobaan. Tunggu 1 menit.'], 429);
        }

        if ($sesi['status'] !== 'terbuka') {
            $this->catat($mhs['id'], $sesi['id'], 'sesi_tutup', null);
            return $this->json(['ok' => false, 'msg' => 'Sesi presensi sudah ditutup.'], 409);
        }

        $sudah = $db->table('presensi')
            ->where('sesi_id', $sesi['id'])->where('mahasiswa_id', $mhs['id'])->get()->getRowArray();
        if ($sudah) {
            return $this->json(['ok' => false, 'msg' => 'Anda sudah tercatat: ' . $sudah['status'] . '.'], 409);
        }

        if (! SesiService::kodeValid($sesi['kode_rahasia'], $kode)) {
            $this->catat($mhs['id'], $sesi['id'], 'kode_salah', null);
            return $this->json(['ok' => false, 'msg' => 'Kode sesi salah atau sudah berganti.'], 422);
        }

        // P2 - Geofencing: lokasi GPS harus dalam radius kampus (dihitung di server)
        if (Geofence::aktif()) {
            $cekLokasi = Geofence::periksa($in['lokasi'] ?? null);
            if ($cekLokasi !== true) {
                return $this->gagal($mhs['id'], $sesi['id'], null, $cekLokasi);
            }
        }

        // P1 - Liveness: tantangan acak (kedip/toleh), pola diperiksa di server
        if (\App\Controllers\Api\Liveness::wajib()) {
            $live = LivenessLib::periksa(session(), $in['liveness'] ?? null);
            if ($live !== true) {
                return $this->gagal($mhs['id'], $sesi['id'], null, $live);
            }
        }

        if ($desc === null) {
            return $this->json(['ok' => false, 'msg' => 'Data wajah tidak valid.'], 422);
        }

        $rec = $db->table('wajah_mahasiswa')
            ->where('mahasiswa_id', $mhs['id'])->where('status', 'disetujui')
            ->orderBy('id', 'DESC')->get()->getRowArray();
        if (! $rec) {
            return $this->json(['ok' => false, 'msg' => 'Wajah Anda belum terdaftar atau belum disetujui admin. Hubungi dosen untuk presensi manual.'], 403);
        }

        // Cocokkan dengan 5 sampel tersimpan, ambil jarak terkecil
        $tersimpan = json_decode($rec['descriptor'], true);
        $jarak     = 99.0;
        foreach ($tersimpan as $s) {
            $jarak = min($jarak, Descriptor::jarak($desc, $s));
        }
        $jarak = round($jarak, 4);

        if ($jarak >= self::BATAS_JARAK) {
            return $this->gagal($mhs['id'], $sesi['id'], $jarak, 'Wajah tidak cocok.');
        }

        $terlambat = (time() - strtotime($sesi['dibuka'])) > self::MENIT_TERLAMBAT * 60;
        $status    = $terlambat ? 'Terlambat' : 'Hadir';

        try {
            $db->table('presensi')->insert([
                'sesi_id'      => $sesi['id'],
                'mahasiswa_id' => $mhs['id'],
                'status'       => $status,
                'waktu'        => date('Y-m-d H:i:s'),
                'jarak_wajah'  => $jarak,
                'metode'       => 'wajah',
            ]);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'msg' => 'Presensi sudah tercatat.'], 409);
        }
        $this->catat($mhs['id'], $sesi['id'], 'cocok', $jarak);

        return $this->json(['ok' => true, 'status' => $status, 'jarak' => $jarak,
            'msg' => 'Presensi berhasil: ' . $status . '.']);
    }

    /** Catat percobaan gagal; setelah 3 kali gagal pada sesi ini arahkan mahasiswa ke dosen. */
    private function gagal(int $mhsId, int $sesiId, ?float $jarak, string $pesan)
    {
        $db = db_connect();
        $this->catat($mhsId, $sesiId, 'tidak_cocok', $jarak);
        $gagal = $db->table('log_percobaan')
            ->where('mahasiswa_id', $mhsId)->where('sesi_id', $sesiId)
            ->where('hasil', 'tidak_cocok')->countAllResults();

        if ($gagal >= self::BATAS_GAGAL) {
            return $this->json(['ok' => false, 'arahkan_dosen' => true,
                'msg' => 'Gagal ' . $gagal . ' kali. Silakan menemui dosen untuk presensi manual.'], 422);
        }
        return $this->json(['ok' => false,
            'msg' => $pesan . ' Sisa percobaan: ' . (self::BATAS_GAGAL - $gagal) . '.'], 422);
    }

    private function catat(int $mhsId, int $sesiId, string $hasil, ?float $jarak): void
    {
        db_connect()->table('log_percobaan')->insert([
            'mahasiswa_id' => $mhsId,
            'sesi_id'      => $sesiId,
            'hasil'        => $hasil,
            'jarak_wajah'  => $jarak,
            'ip'           => $this->request->getIPAddress(),
            'waktu'        => date('Y-m-d H:i:s'),
        ]);
    }

    private function json(array $data, int $kode = 200)
    {
        $data['csrf'] = csrf_hash();
        return $this->response->setStatusCode($kode)->setJSON($data);
    }
}
