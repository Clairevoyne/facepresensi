<?php

namespace App\Controllers;

/** Admin menyetujui atau menolak pendaftaran wajah mahasiswa. */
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
        $db  = db_connect();
        $rec = $db->table('wajah_mahasiswa')->where('id', $id)->get()->getRowArray();
        if (! $rec) {
            return redirect()->to('/admin/wajah');
        }

        $status = $aksi === 'setujui' ? 'disetujui' : 'ditolak';
        $db->table('wajah_mahasiswa')->where('id', $id)->update(['status' => $status]);

        // Pendaftaran baru disetujui -> data wajah lama milik mahasiswa itu dihapus
        if ($status === 'disetujui') {
            $db->table('wajah_mahasiswa')
                ->where('mahasiswa_id', $rec['mahasiswa_id'])->where('id !=', $id)->delete();
        }

        return redirect()->to('/admin/wajah')->with('ok', 'Status diubah menjadi ' . $status . '.');
    }
}
