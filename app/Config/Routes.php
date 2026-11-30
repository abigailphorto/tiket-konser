<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ---------- Publik ----------
$routes->get('/', 'Events::index');
$routes->get('events/(:segment)', 'Events::show/$1');

// ---------- Klien EO (tautan baca-saja, tanpa login) ----------
$routes->get('klien/(:segment)', 'Klien::dashboard/$1');
$routes->get('klien/(:segment)/data', 'Klien::data/$1');

// ---------- Login pembeli (Google) ----------
$routes->get('masuk', 'BuyerAuth::loginPage');
$routes->post('masuk/google', 'BuyerAuth::google');
$routes->post('masuk/demo', 'BuyerAuth::demo');
$routes->post('keluar', 'BuyerAuth::logout');

// ---------- Pembeli (wajib login) ----------
$routes->get('events/(:segment)/beli/(:num)', 'Orders::create/$1/$2', ['filter' => 'buyerauth']);
$routes->post('orders', 'Orders::store', ['filter' => 'buyerauth']);
$routes->get('orders/(:segment)', 'Orders::show/$1', ['filter' => 'buyerauth']);
$routes->post('orders/(:segment)/bayar', 'Orders::pay/$1', ['filter' => 'buyerauth']);
$routes->get('tiket-saya', 'Tickets::index', ['filter' => 'buyerauth']);
$routes->get('tiket-saya/(:num)', 'Tickets::show/$1', ['filter' => 'buyerauth']);
$routes->post('tiket-saya/(:num)/unduh', 'Tickets::unduh/$1', ['filter' => 'buyerauth']);

// ---------- API mobile petugas ----------
$routes->get('api/ping', 'Api::ping');
$routes->post('api/login', 'Api::login');
$routes->post('api/logout', 'Api::logout');
$routes->get('api/events', 'Api::events');
$routes->post('api/scan', 'Api::scan');

// ---------- Admin ----------
$routes->get('admin/login', 'Auth::loginForm');
$routes->post('admin/login', 'Auth::login');
$routes->get('admin', 'Admin::index', ['filter' => 'adminauth']);

$routes->group('admin', ['filter' => 'adminauth'], static function ($routes) {
    $routes->post('logout', 'Auth::logout');

    // Event & kategori tiket
    $routes->get('events/baru', 'AdminEvents::create');
    $routes->post('events', 'AdminEvents::store');
    $routes->get('events/(:num)', 'Admin::event/$1');
    $routes->get('events/(:num)/edit', 'AdminEvents::edit/$1');
    $routes->post('events/(:num)', 'AdminEvents::update/$1');
    $routes->post('events/(:num)/terbit', 'AdminEvents::toggle/$1');

    // Dashboard live, laporan, ekspor, tautan klien
    $routes->get('events/(:num)/live', 'AdminReports::live/$1');
    $routes->get('events/(:num)/live/data', 'AdminReports::liveData/$1');
    $routes->get('events/(:num)/laporan', 'AdminReports::laporan/$1');
    $routes->get('events/(:num)/ekspor/(:segment)', 'AdminReports::ekspor/$1/$2');
    $routes->get('events/(:num)/tiket', 'AdminReports::tiket/$1');
    $routes->get('events/(:num)/tiket/(:num)', 'AdminReports::tiketDetail/$1/$2');
    $routes->get('events/(:num)/bagikan', 'AdminReports::share/$1');
    $routes->post('events/(:num)/bagikan', 'AdminReports::shareStore/$1');
    $routes->post('bagikan/(:num)/cabut', 'AdminReports::shareRevoke/$1');
    $routes->get('events/(:num)/kategori', 'AdminEvents::types/$1');
    $routes->post('events/(:num)/kategori', 'AdminEvents::addType/$1');
    $routes->post('kategori/(:num)', 'AdminEvents::updateType/$1');
    $routes->post('kategori/(:num)/hapus', 'AdminEvents::deleteType/$1');

    // Petugas gate
    $routes->get('aplikasi', 'AdminReports::aplikasi');

    $routes->get('petugas', 'AdminStaff::index');
    $routes->post('petugas', 'AdminStaff::store');
    $routes->get('petugas/(:num)', 'AdminStaff::show/$1');
    $routes->post('petugas/(:num)', 'AdminStaff::update/$1');
    $routes->post('petugas/(:num)/tugas', 'AdminStaff::assign/$1');
    $routes->post('petugas/(:num)/tugas/(:num)/hapus', 'AdminStaff::unassign/$1/$2');
});