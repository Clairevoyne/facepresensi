<?php

namespace App\Controllers;

use App\Libraries\MasterConfig;
use CodeIgniter\Exceptions\PageNotFoundException;

/** F02 - CRUD master data (admin) dan impor mahasiswa dari CSV. */
class Master extends BaseController
{
    private function cfg(string $e): array
    {
        $semua = MasterConfig::semua();
        if (! isset($semua[$e])) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $semua[$e];
    }

    public function index()
    {
        return view('master/beranda', ['semua' => MasterConfig::semua()]);
    }

    public function daftar(string $e)
    {
        $c    = $this->cfg($e);
        $rows = db_connect()->query($c['sql'])->getResultArray();
        return view('master/daftar', ['e' => $e, 'c' => $c, 'rows' => $rows]);
    }

    public function form(string $e, $id = null)
    {
        $c  = $this->cfg($e);
        $db = db_connect();

        $row = null;
        if ($id) {
            $row = $db->table($c['tabel'])->where('id', (int) $id)->get()->getRowArray();
            if (! $row) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $opsi = [];
        foreach ($c['fields'] as $f) {
            if ($f['t'] === 'select') {
                [$tabel, $v, $t] = $f['src'];
                $opsi[$f['n']] = $db->table($tabel)->select("$v AS v, $t AS t")->orderBy($t)->get()->getResultArray();
            }
        }

        return view('master/form', ['e' => $e, 'c' => $c, 'row' => $row, 'opsi' => $opsi]);
    }

    public function simpan(string $e)
    {
        $c  = $this->cfg($e);
        $db = db_connect();
        $id = (int) $this->request->getPost('id');

        $data  = [];
        $galat = [];
        foreach ($c['fields'] as $f) {
            $n = $f['n'];
            $v = trim((string) $this->request->getPost($n));

            if ($v === '') {
                if (! empty($f['opsional'])) {
                    $data[$n] = null;
                } else {
                    $galat[] = $f['l'] . ' wajib diisi.';
                }
                continue;
            }

            switch ($f['t']) {
                case 'number':
                    if (! ctype_digit($v) || (int) $v < ($f['min'] ?? 0) || (int) $v > ($f['mx'] ?? 1000000)) {
                        $galat[] = $f['l'] . ' tidak valid.';
                    } else {
                        $data[$n] = (int) $v;
                    }
                    break;
                case 'select':
                    if (! ctype_digit($v)) {
                        $galat[] = $f['l'] . ' tidak valid.';
                    } else {
                        $data[$n] = (int) $v;
                    }
                    break;
                case 'enum':
                    if (! in_array($v, $f['opsi'], true)) {
                        $galat[] = $f['l'] . ' tidak valid.';
                    } else {
                        $data[$n] = $v;
                    }
                    break;
                case 'time':
                    if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) {
                        $galat[] = $f['l'] . ' tidak valid.';
                    } else {
                        $data[$n] = $v . ':00';
                    }
                    break;
                default:
                    if (mb_strlen($v) > ($f['max'] ?? 100)) {
                        $galat[] = $f['l'] . ' terlalu panjang.';
                    } else {
                        $data[$n] = $v;
                    }
            }
        }

        if (isset($data['jam_mulai'], $data['jam_selesai']) && $data['jam_selesai'] <= $data['jam_mulai']) {
            $galat[] = 'Jam selesai harus setelah jam mulai.';
        }

        $ident = $c['user']['identitas'] ?? null;
        $pw    = (string) $this->request->getPost('password');
        if ($ident && $pw !== '' && strlen($pw) < 6) {
            $galat[] = 'Password minimal 6 karakter.';
        }

        if ($galat) {
            return redirect()->back()->withInput()->with('error', implode(' ', $galat));
        }

        $db->transBegin();
        try {
            if ($id) {
                $row = $db->table($c['tabel'])->where('id', $id)->get()->getRowArray();
                if (! $row) {
                    throw new \RuntimeException('Data tidak ditemukan.');
                }
                if ($ident) {
                    $u = ['username' => $data[$ident]];
                    if ($pw !== '') {
                        $u['password'] = password_hash($pw, PASSWORD_DEFAULT);
                    }
                    $db->table('users')->where('id', $row['user_id'])->update($u);
                }
                $db->table($c['tabel'])->where('id', $id)->update($data);
            } else {
                if ($ident) {
                    // Password awal = identitas (NIM/NIDN) jika tidak diisi
                    $db->table('users')->insert([
                        'username' => $data[$ident],
                        'password' => password_hash($pw !== '' ? $pw : $data[$ident], PASSWORD_DEFAULT),
                        'role'     => $c['user']['role'],
                        'aktif'    => 1,
                    ]);
                    $data['user_id'] = $db->insertID();
                }
                $db->table($c['tabel'])->insert($data);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('query gagal');
            }
            $db->transCommit();
        } catch (\Throwable $ex) {
            $db->transRollback();
            return redirect()->back()->withInput()
                ->with('error', 'Gagal menyimpan: data duplikat (kode/NIM/NIDN sudah dipakai) atau tidak valid.');
        }

        return redirect()->to('/master/' . $e)->with('ok', 'Data tersimpan.');
    }

    public function hapus(string $e, $id)
    {
        $c  = $this->cfg($e);
        $db = db_connect();
        $id = (int) $id;

        $db->transBegin();
        try {
            $row = $db->table($c['tabel'])->where('id', $id)->get()->getRowArray();
            if ($row) {
                if (isset($c['user'])) {
                    // Hapus akun login; baris mahasiswa/dosen ikut terhapus (ON DELETE CASCADE)
                    $db->table('users')->where('id', $row['user_id'])->delete();
                } else {
                    $db->table($c['tabel'])->where('id', $id)->delete();
                }
            }
            if ($db->transStatus() === false) {
                throw new \RuntimeException('query gagal');
            }
            $db->transCommit();
        } catch (\Throwable $ex) {
            $db->transRollback();
            return redirect()->to('/master/' . $e)
                ->with('error', 'Data tidak bisa dihapus karena masih dipakai data lain (jadwal, kelas, dan sebagainya).');
        }

        return redirect()->to('/master/' . $e)->with('ok', 'Data dihapus.');
    }

    // ---------- Impor mahasiswa dari CSV ----------

    public function imporForm()
    {
        return view('master/impor', ['hasil' => null]);
    }

    public function contoh()
    {
        $isi = "nim,nama,kelas,password\r\n2024101,Budi Santoso,TK-3A,\r\n2024102,Siti Aminah,TK-3A,rahasia123\r\n";
        return $this->response->download('contoh_mahasiswa.csv', $isi);
    }

    public function impor()
    {
        $berkas = $this->request->getFile('berkas');
        if (! $berkas || ! $berkas->isValid()
            || strtolower($berkas->getClientExtension()) !== 'csv'
            || $berkas->getSize() > 1048576) {
            return view('master/impor', ['hasil' => ['fatal' => 'Pilih file .csv (maksimal 1 MB).']]);
        }

        $fh = fopen($berkas->getTempName(), 'r');
        $baris1 = (string) fgets($fh);
        $baris1 = preg_replace('/^\xEF\xBB\xBF/', '', $baris1);       // buang BOM
        $delim  = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
        $header = array_map(fn ($h) => strtolower(trim($h)), str_getcsv(trim($baris1), $delim));

        foreach (['nim', 'nama', 'kelas'] as $wajib) {
            if (! in_array($wajib, $header, true)) {
                fclose($fh);
                return view('master/impor', ['hasil' => ['fatal' => 'Kolom wajib: nim, nama, kelas (baris pertama harus header).']]);
            }
        }

        $db = db_connect();
        $kelasMap = [];
        foreach ($db->table('kelas')->get()->getResultArray() as $k) {
            $kelasMap[strtolower($k['nama'])] = (int) $k['id'];
        }

        $sukses = 0;
        $gagal  = [];
        $no     = 1;

        while (($kol = fgetcsv($fh, 0, $delim)) !== false && $no < 2001) {
            $no++;
            if (count($kol) === 1 && trim((string) $kol[0]) === '') {
                continue;
            }
            $r    = [];
            foreach ($header as $i => $h) {
                $r[$h] = trim((string) ($kol[$i] ?? ''));
            }

            $nim = $r['nim'];
            if (! preg_match('/^[A-Za-z0-9]{3,20}$/', $nim)) {
                $gagal[] = "Baris $no: NIM tidak valid.";
                continue;
            }
            if ($r['nama'] === '' || mb_strlen($r['nama']) > 100) {
                $gagal[] = "Baris $no: nama kosong atau terlalu panjang.";
                continue;
            }
            $kelasId = $kelasMap[strtolower($r['kelas'])] ?? null;
            if (! $kelasId) {
                $gagal[] = "Baris $no: kelas '{$r['kelas']}' tidak ada. Buat dulu di master Kelas.";
                continue;
            }
            $pw = $r['password'] ?? '';
            if ($pw !== '' && strlen($pw) < 6) {
                $gagal[] = "Baris $no: password minimal 6 karakter.";
                continue;
            }
            if ($db->table('users')->where('username', $nim)->countAllResults() > 0) {
                $gagal[] = "Baris $no: NIM $nim sudah terdaftar.";
                continue;
            }

            $db->transBegin();
            try {
                $db->table('users')->insert([
                    'username' => $nim,
                    'password' => password_hash($pw !== '' ? $pw : $nim, PASSWORD_DEFAULT),
                    'role'     => 'mahasiswa',
                    'aktif'    => 1,
                ]);
                $uid = $db->insertID();
                $db->table('mahasiswa')->insert([
                    'user_id' => $uid, 'nim' => $nim, 'nama' => $r['nama'], 'kelas_id' => $kelasId,
                ]);
                if ($db->transStatus() === false) {
                    throw new \RuntimeException('query gagal');
                }
                $db->transCommit();
                $sukses++;
            } catch (\Throwable $ex) {
                $db->transRollback();
                $gagal[] = "Baris $no: gagal disimpan.";
            }
        }
        fclose($fh);

        return view('master/impor', ['hasil' => ['sukses' => $sukses, 'gagal' => $gagal]]);
    }
}
