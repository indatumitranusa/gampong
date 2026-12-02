<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');
$routes->get('pemeliharaan', 'AuthController::pemeliharaan');

// Pintu Masuk Warga
$routes->get('login', 'AuthController::loginWarga');
$routes->post('login', 'AuthController::prosesLoginWarga');
$routes->post('logout', 'AuthController::logoutWarga');

// Pintu Masuk Perangkat Desa
$routes->get('admin/login', 'AuthController::loginAdmin');
$routes->post('admin/login', 'AuthController::prosesLoginAdmin');
$routes->post('admin/logout', 'AuthController::logoutAdmin');

// Area Terlindungi Perangkat Desa
$routes->group('admin', ['filter' => 'adminAuth'], static function ($routes) {
    $routes->get('dashboard', 'Admin\DashboardController::index');

    $routes->group('kependudukan', static function ($routes) {
        $routes->get('penduduk', 'Admin\KependudukanController::index');
        $routes->get('penduduk/tambah', 'Admin\KependudukanController::tambah');
        $routes->post('penduduk/simpan', 'Admin\KependudukanController::simpan');
        $routes->get('penduduk/ubah/(:num)', 'Admin\KependudukanController::ubah/$1');
        $routes->post('penduduk/perbarui/(:num)', 'Admin\KependudukanController::perbarui/$1');
        $routes->get('penduduk/ekspor-excel', 'Admin\KependudukanController::eksporExcel');
        $routes->get('penduduk/cetak', 'Admin\KependudukanController::cetakLaporan');
        $routes->get('cek-nik', 'Admin\KependudukanController::cekNik');
        $routes->get('cek-kk', 'Admin\KependudukanController::cekKk');
        $routes->get('penduduk/ekspor-excel', 'Admin\KependudukanController::eksporExcel');
        $routes->get('penduduk/import', 'Admin\KependudukanController::importForm');
        $routes->get('penduduk/import/template', 'Admin\KependudukanController::unduhTemplateImport');
        $routes->post('penduduk/import/pratinjau', 'Admin\KependudukanController::pratinjauImport');
        $routes->post('penduduk/import/simpan', 'Admin\KependudukanController::simpanImport');
        $routes->get('kk', 'Admin\KependudukanController::daftarKk');
        $routes->get('kk/(:segment)', 'Admin\KependudukanController::detailKk/$1');
    });
});

// Area Terlindungi Warga
$routes->group('warga', ['filter' => 'wargaAuth'], static function ($routes) {
    $routes->get('beranda', 'Warga\BerandaController::index');
});
