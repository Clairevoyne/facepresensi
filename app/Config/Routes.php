<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', static fn () => redirect()->to('/login'));

// F01 - autentikasi
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->post('logout', 'Auth::logout');
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);

// Halaman uji coba kamera (sementara)
$routes->get('uji-wajah', 'UjiWajah::index', ['filter' => 'auth']);

// F02 - master data (admin)
$routes->group('master', ['filter' => 'auth:admin'], static function ($routes) {
    $routes->get('/', 'Master::index');
    $routes->get('mahasiswa/impor', 'Master::imporForm');
    $routes->post('mahasiswa/impor', 'Master::impor');
    $routes->get('mahasiswa/contoh', 'Master::contoh');
    $routes->get('(:segment)', 'Master::daftar/$1');
    $routes->get('(:segment)/baru', 'Master::form/$1');
    $routes->get('(:segment)/(:num)/ubah', 'Master::form/$1/$2');
    $routes->post('(:segment)/simpan', 'Master::simpan/$1');
    $routes->post('(:segment)/(:num)/hapus', 'Master::hapus/$1/$2');
});

// F03 - pendaftaran wajah
$routes->get('wajah/daftar', 'Wajah::daftar', ['filter' => 'auth:mahasiswa']);
$routes->post('wajah/hapus', 'Wajah::hapus', ['filter' => 'auth:mahasiswa']);
$routes->get('admin/wajah', 'AdminWajah::index', ['filter' => 'auth:admin']);
$routes->post('admin/wajah/(:num)/(setujui|tolak)', 'AdminWajah::proses/$1/$2', ['filter' => 'auth:admin']);

// F04 - sesi presensi (dosen)
$routes->get('sesi', 'Sesi::index', ['filter' => 'auth:dosen']);
$routes->post('sesi/buka', 'Sesi::buka', ['filter' => 'auth:dosen']);
$routes->get('sesi/(:num)', 'Sesi::layar/$1', ['filter' => 'auth:dosen']);
$routes->post('sesi/(:num)/tutup', 'Sesi::tutup/$1', ['filter' => 'auth:dosen']);
$routes->post('sesi/(:num)/koreksi', 'Sesi::koreksi/$1', ['filter' => 'auth:dosen']);   // F06

// F07 - izin / sakit
$routes->get('izin/saya', 'Izin::saya', ['filter' => 'auth:mahasiswa']);
$routes->post('izin/ajukan', 'Izin::ajukan', ['filter' => 'auth:mahasiswa']);
$routes->get('izin', 'Izin::kelola', ['filter' => 'auth:dosen']);
$routes->post('izin/(:num)/(setujui|tolak)', 'Izin::proses/$1/$2', ['filter' => 'auth:dosen']);
$routes->get('izin/bukti/(:num)', 'Izin::bukti/$1', ['filter' => 'auth:admin,dosen,mahasiswa']);

// F08/F11 - rekap kehadiran dan ekspor
$routes->get('rekap', 'Rekap::index', ['filter' => 'auth:admin,dosen,kaprodi']);
$routes->get('rekap/(:num)', 'Rekap::detail/$1', ['filter' => 'auth:admin,dosen,kaprodi']);
$routes->get('rekap/(:num)/csv', 'Rekap::csv/$1', ['filter' => 'auth:admin,dosen,kaprodi']);
$routes->get('riwayat', 'Rekap::riwayat', ['filter' => 'auth:mahasiswa']);

// F11 - laporan dan ekspor Excel/PDF
$routes->get('laporan', 'Laporan::index', ['filter' => 'auth:admin,dosen,kaprodi']);
$routes->get('laporan/excel', 'Laporan::excel', ['filter' => 'auth:admin,dosen,kaprodi']);
$routes->get('laporan/pdf', 'Laporan::pdf', ['filter' => 'auth:admin,dosen,kaprodi']);

// Uji akurasi wajah (untuk laporan; aktif hanya bila presensi.uji_akurasi = true di .env)
$routes->get('uji-akurasi', 'UjiAkurasi::index', ['filter' => 'auth:mahasiswa']);

// F05 - halaman presensi (mahasiswa)
$routes->get('presensi', 'Presensi::index', ['filter' => 'auth:mahasiswa']);

// REST API
$routes->group('api', ['namespace' => 'App\Controllers\Api'], static function ($routes) {
    $routes->post('wajah/daftar', 'Wajah::daftar', ['filter' => 'auth:mahasiswa']);
    $routes->get('sesi/aktif', 'Sesi::aktif', ['filter' => 'auth:mahasiswa']);
    $routes->get('sesi/(:num)/kode', 'Sesi::kode/$1', ['filter' => 'auth:dosen']);
    $routes->get('sesi/(:num)/rekap', 'Sesi::rekap/$1', ['filter' => 'auth:dosen']);
    $routes->post('presensi', 'Presensi::kirim', ['filter' => 'auth:mahasiswa']);
    $routes->post('uji/bandingkan', 'Uji::bandingkan', ['filter' => 'auth:mahasiswa']);
    $routes->get('liveness/tantangan', 'Liveness::tantangan', ['filter' => 'auth:mahasiswa']);   // P1
    $routes->get('presensi/konfig', 'Konfig::presensi', ['filter' => 'auth:mahasiswa']);          // P1/P2
});
