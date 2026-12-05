<?php

namespace App\Controllers;

/** Halaman presensi mahasiswa (pengiriman lewat POST /api/presensi). */
class Presensi extends BaseController
{
    public function index()
    {
        return view('presensi/index');
    }
}
