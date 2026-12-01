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
});

// Area Terlindungi Warga
$routes->group('warga', ['filter' => 'wargaAuth'], static function ($routes) {
    $routes->get('beranda', 'Warga\BerandaController::index');
});
