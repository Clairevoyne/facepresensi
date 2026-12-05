<?php

namespace App\Controllers;

/** F03 - Admin menyetujui atau menolak pendaftaran wajah mahasiswa. */
class AdminWajah extends BaseController
{
    public function index()
    {
        $rows = db_connect()->table('wajah_mahasiswa w')
            ->select('w.id, w.status, w.consent_at, w.tgl_daftar, m.nim, m.nama, k.nama AS kelas')
            ->join('mahasiswa m', 'm.id = w.mahasiswa_id')
            ->join('kelas k', 'k.id = m.kelas_id')
            ->orderBy("FIELD(w.status,'menunggu','ditolak','disetujui')", '', false)
            ->orderBy('w.id', 'DESC')
            ->get()->getResultArray();

        return view('admin/wajah', ['rows' => $rows]);
    }

    public function proses(int $id, string $aksi)
    {
        $status = $aksi === 'setujui' ? 'disetujui' : 'ditolak';
        db_connect()->table('wajah_mahasiswa')->where('id', $id)->update(['status' => $status]);

        return redirect()->to('/admin/wajah')->with('ok', 'Status diubah menjadi ' . $status . '.');
    }
}
