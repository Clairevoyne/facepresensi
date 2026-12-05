<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', static fn () => redirect()->to('/login'));

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->post('logout', 'Auth::logout');

$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('uji-wajah', 'UjiWajah::index', ['filter' => 'auth']);
$routes->get('wajah/daftar', 'Wajah::daftar', ['filter' => 'auth:mahasiswa']);
$routes->post('wajah/daftar', 'Wajah::simpan', ['filter' => 'auth:mahasiswa']);
$routes->get('admin/wajah', 'AdminWajah::index', ['filter' => 'auth:admin']);
$routes->post('admin/wajah/(:num)/(setujui|tolak)', 'AdminWajah::proses/$1/$2', ['filter' => 'auth:admin']);
