<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Libraries\Liveness as LivenessLib;

/** GET /api/liveness/tantangan - keluarkan tantangan acak (kedip atau toleh) untuk presensi. */
class Liveness extends BaseController
{
    public static function wajib(): bool
    {
        return filter_var(env('presensi.liveness', true), FILTER_VALIDATE_BOOLEAN);
    }

    public function tantangan()
    {
        if (! self::wajib()) {
            return $this->response->setJSON(['ok' => true, 'wajib' => false]);
        }
        $t = LivenessLib::buat(session());
        return $this->response->setJSON(['ok' => true, 'wajib' => true, 'tipe' => $t['tipe'], 'teks' => $t['teks']]);
    }
}
