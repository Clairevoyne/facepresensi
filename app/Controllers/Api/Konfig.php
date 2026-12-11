<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Geofence;

/** GET /api/presensi/konfig - fitur keamanan presensi yang sedang aktif (dibaca halaman presensi). */
class Konfig extends BaseController
{
    public function presensi()
    {
        return $this->response->setJSON([
            'ok'       => true,
            'liveness' => Liveness::wajib(),
            'geofence' => Geofence::aktif(),
            'radius_m' => Geofence::radius(),
        ]);
    }
}
