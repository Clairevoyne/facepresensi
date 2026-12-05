<?php

namespace App\Controllers;

/**
 * Halaman uji coba face-api.js (sementara, untuk memastikan kamera dan model jalan).
 * Nanti logikanya dipindah ke halaman pendaftaran wajah dan presensi.
 */
class UjiWajah extends BaseController
{
    public function index()
    {
        return view('uji_wajah');
    }
}
