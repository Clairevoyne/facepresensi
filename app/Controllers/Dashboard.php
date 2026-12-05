<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index()
    {
        $user = session()->get('user');

        // Ambil nama tampilan sesuai peran
        $nama = $user['username'];
        $db   = db_connect();

        if ($user['role'] === 'mahasiswa') {
            $row = $db->table('mahasiswa')->where('user_id', $user['id'])->get()->getRowArray();
            $nama = $row['nama'] ?? $nama;
        } elseif (in_array($user['role'], ['dosen', 'kaprodi'], true)) {
            $row = $db->table('dosen')->where('user_id', $user['id'])->get()->getRowArray();
            $nama = $row['nama'] ?? $nama;
        } else {
            $nama = 'Admin Akademik';
        }

        return view('dashboard/index', ['user' => $user, 'nama' => $nama]);
    }
}
