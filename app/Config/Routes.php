<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =========================================================================
// Halaman Publik & Pemeliharaan
// =========================================================================
$routes->get('/', 'Home::index');
$routes->get('pemeliharaan', 'AuthController::pemeliharaan');
$routes->get('verifikasi-surat/(:segment)', 'Admin\SuratController::verifikasiPublik/$1');

// Layanan Informasi Publik (Cek Identitas, Cek Bansos & Cek Keaslian Surat)
$routes->match(['get', 'post'], 'cek-penduduk', 'LayananPublikController::cekIdentitas');
$routes->match(['get', 'post'], 'cek-identitas', 'LayananPublikController::cekIdentitas');
$routes->match(['get', 'post'], 'cek-bansos', 'LayananPublikController::cekBansos');
$routes->match(['get', 'post'], 'verifikasi-surat', 'LayananPublikController::verifikasiSurat');
$routes->get('verifikasi-surat/(:any)', 'LayananPublikController::verifikasiSurat/$1');
$routes->get('cek-surat/(:any)', 'LayananPublikController::verifikasiSurat/$1');
$routes->get('berita', 'Publik\BeritaController::index');
$routes->get('berita/(:segment)', 'Publik\BeritaController::detail/$1');
// Rute Halaman Publik Tambahan
$routes->get('lembaga', 'PortalPublikController::lembaga');
$routes->get('apbg', 'PortalPublikController::apbg');
$routes->get('agenda', 'PortalPublikController::agenda');
$routes->get('galeri', 'PortalPublikController::galeri');
$routes->get('layanan-surat', 'PortalPublikController::layananSurat');
$routes->get('kontak', 'PortalPublikController::kontak');
// =========================================================================
// Autentikasi Portal Warga & Administrasi Gampong
// =========================================================================
$routes->get('login', 'AuthController::loginWarga');
$routes->post('login', 'AuthController::prosesLoginWarga');
$routes->post('logout', 'AuthController::logoutWarga');

$routes->get('admin/login', 'AuthController::loginAdmin');
$routes->post('admin/login', 'AuthController::prosesLoginAdmin');
$routes->post('admin/logout', 'AuthController::logoutAdmin');

// =========================================================================
// Area Terlindungi Administrasi Gampong (/admin)
// =========================================================================
$routes->group('admin', ['filter' => 'adminAuth'], static function ($routes) {
    $routes->get('dashboard', 'Admin\DashboardController::index');

    // Modul Kependudukan (Penduduk, KK, dan Mutasi)
    $routes->group('kependudukan', static function ($routes) {
        // Data Penduduk
        $routes->get('penduduk', 'Admin\KependudukanController::index');
        $routes->get('penduduk/tambah', 'Admin\KependudukanController::tambah');
        $routes->post('penduduk/simpan', 'Admin\KependudukanController::simpan');
        $routes->get('penduduk/ubah/(:num)', 'Admin\KependudukanController::ubah/$1');
        $routes->post('penduduk/perbarui/(:num)', 'Admin\KependudukanController::perbarui/$1');
        $routes->get('penduduk/ekspor-excel', 'Admin\KependudukanController::eksporExcel');
        $routes->get('penduduk/cetak', 'Admin\KependudukanController::cetakLaporan');
        $routes->get('penduduk/import', 'Admin\KependudukanController::importForm');
        $routes->get('penduduk/import/template', 'Admin\KependudukanController::unduhTemplateImport');
        $routes->post('penduduk/import/pratinjau', 'Admin\KependudukanController::pratinjauImport');
        $routes->post('penduduk/import/simpan', 'Admin\KependudukanController::simpanImport');
        $routes->get('cek-nik', 'Admin\KependudukanController::cekNik');
        $routes->get('cek-kk', 'Admin\KependudukanController::cekKk');

        // Data Kartu Keluarga (KK)
        $routes->get('kk', 'Admin\KependudukanController::daftarKk');
        $routes->get('kk/ekspor-excel', 'Admin\KependudukanController::eksporExcelKk');
        $routes->get('kk/cetak', 'Admin\KependudukanController::cetakKk');
        $routes->get('kk/import', 'Admin\KependudukanController::importKkForm');
        $routes->get('kk/import/template', 'Admin\KependudukanController::unduhTemplateImportKk');
        $routes->post('kk/import/pratinjau', 'Admin\KependudukanController::pratinjauImportKk');
        $routes->post('kk/import/simpan', 'Admin\KependudukanController::simpanImportKk');
        $routes->get('kk/(:segment)/cetak', 'Admin\KependudukanController::cetakDetailKk/$1');
        $routes->get('kk/(:segment)', 'Admin\KependudukanController::detailKk/$1');

        // Mutasi Penduduk
        $routes->get('mutasi', 'Admin\KependudukanController::mutasi');
        $routes->get('mutasi/tambah', 'Admin\KependudukanController::tambahMutasi');
        $routes->post('mutasi/simpan', 'Admin\KependudukanController::simpanMutasi');
        $routes->post('mutasi/pulihkan/(:num)', 'Admin\KependudukanController::pulihkanMutasi/$1');
        $routes->get('mutasi/ekspor-excel', 'Admin\KependudukanController::eksporExcelMutasi');
        $routes->get('mutasi/cetak', 'Admin\KependudukanController::cetakMutasi');
        $routes->get('mutasi/cari-warga', 'Admin\KependudukanController::cariWargaMutasi');
    });

    // Modul Wilayah & Kepala Wilayah (Kepala Dusun / Ulee Jurong / Kepala Lingkungan)
    $routes->get('wilayah', 'Admin\WilayahController::index');
    $routes->get('wilayah/cari-warga', 'Admin\WilayahController::cariWarga');
    $routes->get('wilayah/tambah', 'Admin\WilayahController::tambah');
    $routes->post('wilayah/simpan', 'Admin\WilayahController::simpan');
    $routes->get('wilayah/ubah/(:num)', 'Admin\WilayahController::ubah/$1');
    $routes->post('wilayah/perbarui/(:num)', 'Admin\WilayahController::perbarui/$1');
    $routes->post('wilayah/hapus/(:num)', 'Admin\WilayahController::hapus/$1');

    // Sub-modul Penetapan & SK Kepala Wilayah
    $routes->get('wilayah/kepala-wilayah', 'Admin\WilayahController::kepalaWilayah');
    $routes->post('wilayah/kepala-wilayah/simpan', 'Admin\WilayahController::simpanKepalaWilayah');
    $routes->post('wilayah/kepala-wilayah/hapus/(:num)', 'Admin\WilayahController::hapusKepalaWilayah/$1');

    // Pengaturan Desa / Gampong
    $routes->get('pengaturan-desa', 'Admin\PengaturanDesaController::index');
    $routes->post('pengaturan-desa/simpan', 'Admin\PengaturanDesaController::simpan');
    $routes->post('pengaturan-desa/hapus-logo/(:segment)', 'Admin\PengaturanDesaController::hapusLogo/$1');

    // Pelayanan Surat & Arsip Surat Keluar
    $routes->get('surat', 'Admin\SuratController::index');
    $routes->get('surat/buat', 'Admin\SuratController::buat');
    $routes->post('surat/simpan', 'Admin\SuratController::simpan');
    $routes->get('surat/ubah/(:num)', 'Admin\SuratController::ubah/$1');
    $routes->post('surat/perbarui/(:num)', 'Admin\SuratController::perbarui/$1');
    $routes->get('surat/cetak/(:num)', 'Admin\SuratController::cetak/$1');
    $routes->post('surat/batalkan/(:num)', 'Admin\SuratController::batalkan/$1');
    $routes->post('surat/hapus/(:num)', 'Admin\SuratController::hapus/$1');
    $routes->get('surat/cari-warga', 'Admin\SuratController::cariWarga');
    $routes->get('surat/jenis', 'Admin\SuratController::jenisSurat');
    $routes->post('surat/jenis/simpan', 'Admin\SuratController::simpanJenisSurat');
    $routes->post('surat/jenis/toggle/(:num)', 'Admin\SuratController::toggleJenisSurat/$1');
    $routes->get('surat/pengaturan', 'Admin\SuratController::pengaturanSurat');
    $routes->post('surat/pengaturan/simpan', 'Admin\SuratController::simpanPengaturanSurat');

    // Modul Buku Administrasi Desa / Gampong (Permendagri No. 47 Tahun 2016)
    $routes->get('buku-administrasi', 'Admin\BukuAdministrasiController::index');
    $routes->get('buku-administrasi/buku/(:segment)', 'Admin\BukuAdministrasiController::buku/$1');
    $routes->post('buku-administrasi/simpan/(:segment)', 'Admin\BukuAdministrasiController::simpan/$1');
    $routes->post('buku-administrasi/hapus/(:segment)/(:num)', 'Admin\BukuAdministrasiController::hapus/$1/$2');
    $routes->post('buku-administrasi/sinkron', 'Admin\BukuAdministrasiController::sinkronManual');
    $routes->get('buku-administrasi/cetak/(:segment)', 'Admin\BukuAdministrasiController::cetak/$1');
    $routes->get('buku-administrasi/ekspor-excel/(:segment)', 'Admin\BukuAdministrasiController::eksporExcel/$1');

    // Modul Bansos
    $routes->group('bansos', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
        $routes->get('/', 'BansosController::index');

        // Program Bansos
        $routes->get('program', 'BansosController::program');
        $routes->get('program/tambah', 'BansosController::tambahProgram');
        $routes->post('program/simpan', 'BansosController::simpanProgram');
        $routes->get('program/ubah/(:num)', 'BansosController::ubahProgram/$1');
        $routes->post('program/perbarui/(:num)', 'BansosController::perbaruiProgram/$1');
        $routes->post('program/hapus/(:num)', 'BansosController::hapusProgram/$1');

        // Bansos Warga
        $routes->get('warga', 'BansosController::warga');
        $routes->get('warga/tambah', 'BansosController::tambahWarga');
        $routes->get('warga/cek-duplikat', 'BansosController::cekDuplikatWarga');
        $routes->post('warga/simpan', 'BansosController::simpanWarga');
        $routes->get('warga/ubah/(:num)', 'BansosController::ubahWarga/$1');
        $routes->post('warga/perbarui/(:num)', 'BansosController::perbaruiWarga/$1');
        $routes->post('warga/hapus/(:num)', 'BansosController::hapusWarga/$1');
        $routes->get('warga/cari-penduduk', 'BansosController::cariPenduduk');
        $routes->get('warga/ekspor-excel', 'BansosController::eksporExcelWarga');
        $routes->get('warga/cetak', 'BansosController::cetakWarga');
        $routes->post('warga/salurkan', 'BansosController::simpanPenyaluran');
        $routes->post('warga/hapus-salur/(:num)', 'BansosController::hapusPenyaluran/$1');
    });

    // Modul UMKM Gampong
    $routes->group('umkm', static function ($routes) {
        $routes->get('/', 'Admin\UmkmController::index');
        $routes->get('tambah', 'Admin\UmkmController::tambah');
        $routes->post('simpan', 'Admin\UmkmController::simpan');
        $routes->get('ubah/(:num)', 'Admin\UmkmController::ubah/$1');
        $routes->post('perbarui/(:num)', 'Admin\UmkmController::perbarui/$1');
        $routes->post('hapus/(:num)', 'Admin\UmkmController::hapus/$1');
        $routes->post('toggle-status/(:num)', 'Admin\UmkmController::toggleStatus/$1');
        $routes->post('toggle-publik/(:num)', 'Admin\UmkmController::togglePublik/$1');
        $routes->get('cari-penduduk', 'Admin\UmkmController::cariPenduduk');
        $routes->get('cetak', 'Admin\UmkmController::cetak');
        $routes->get('ekspor-excel', 'Admin\UmkmController::eksporExcel');
    });

    // Modul Berita & Informasi Publik
    $routes->group('berita', static function ($routes) {
        $routes->get('/', 'Admin\BeritaController::index');
        $routes->get('tambah', 'Admin\BeritaController::tambah');
        $routes->post('simpan', 'Admin\BeritaController::simpan');
        $routes->get('ubah/(:num)', 'Admin\BeritaController::ubah/$1');
        $routes->post('perbarui/(:num)', 'Admin\BeritaController::perbarui/$1');
        $routes->post('hapus/(:num)', 'Admin\BeritaController::hapus/$1');
        $routes->post('toggle-status/(:num)', 'Admin\BeritaController::toggleStatus/$1');
        $routes->post('toggle-unggulan/(:num)', 'Admin\BeritaController::toggleUnggulan/$1');
        $routes->post('upload-media', 'Admin\BeritaController::uploadMedia');
    });

    // Modul PPID & Daftar Informasi Publik
    $routes->group('ppid', static function ($routes) {
        $routes->get('/', 'Admin\PpidController::index');
        $routes->get('tambah', 'Admin\PpidController::tambah');
        $routes->post('simpan', 'Admin\PpidController::simpan');
        $routes->get('ubah/(:num)', 'Admin\PpidController::ubah/$1');
        $routes->post('perbarui/(:num)', 'Admin\PpidController::perbarui/$1');
        $routes->get('unduh/(:num)', 'Admin\PpidController::unduh/$1');
        $routes->post('toggle-publik/(:num)', 'Admin\PpidController::togglePublik/$1');
        $routes->post('hapus/(:num)', 'Admin\PpidController::hapus/$1');
    });

    // Di dalam grup admin: $routes->group('admin', ['filter' => 'adminAuth'], static function ($routes) { ... });
    $routes->group('pengaduan', static function ($routes) {
        $routes->get('/', 'Admin\PengaduanController::index');
        $routes->get('detail/(:num)', 'Admin\PengaduanController::detail/$1');
        $routes->post('tanggapi/(:num)', 'Admin\PengaduanController::tanggapi/$1');
        $routes->get('unduh-bukti/(:num)', 'Admin\PengaduanController::unduhBukti/$1');
        $routes->get('unduh-lampiran-riwayat/(:num)', 'Admin\PengaduanController::unduhLampiranRiwayat/$1');
        $routes->post('hapus/(:num)', 'Admin\PengaduanController::hapus/$1');
    });

    // Modul Event & Banner Publik
    $routes->get('event', 'Admin\EventController::index');
    $routes->get('event/tambah', 'Admin\EventController::tambah');
    $routes->post('event/simpan', 'Admin\EventController::simpan');
    $routes->get('event/ubah/(:num)', 'Admin\EventController::ubah/$1');
    $routes->post('event/perbarui/(:num)', 'Admin\EventController::perbarui/$1');
    $routes->post('event/status/(:num)', 'Admin\EventController::ubahStatus/$1');
    $routes->post('event/hapus/(:num)', 'Admin\EventController::hapus/$1');

    // Di dalam grup warga: $routes->group('warga', ['filter' => 'wargaAuth'], static function ($routes) { ... });
    $routes->group('pengaduan', static function ($routes) {
        $routes->get('/', 'Warga\PengaduanController::index');
        $routes->post('simpan', 'Warga\PengaduanController::simpan');
        $routes->get('detail/(:num)', 'Warga\PengaduanController::detail/$1');
        $routes->post('balas/(:num)', 'Warga\PengaduanController::balas/$1');
    });

    // Manajemen Perangkat Gampong & Struktur Organisasi
    $routes->get('perangkat', 'Admin\PerangkatController::index');
    $routes->post('perangkat/simpan', 'Admin\PerangkatController::simpan');
    $routes->post('perangkat/toggle-ttd/(:num)', 'Admin\PerangkatController::toggleTtd/$1');
    $routes->post('perangkat/hapus/(:num)', 'Admin\PerangkatController::hapus/$1');
    $routes->get('perangkat/cari-penduduk', 'Admin\PerangkatController::cariPenduduk');

    // Manajemen Akun Perangkat & Hak Akses
    $routes->get('akun-perangkat', 'Admin\AkunPerangkatController::index');
    $routes->post('akun-perangkat/simpan', 'Admin\AkunPerangkatController::simpan');
    $routes->post('akun-perangkat/toggle-status/(:num)', 'Admin\AkunPerangkatController::toggleStatus/$1');
    $routes->post('akun-perangkat/hapus/(:num)', 'Admin\AkunPerangkatController::hapus/$1');
    $routes->get('akun-perangkat/cari-sumber', 'Admin\AkunPerangkatController::cariSumber');

    // Manajemen Akun Portal Warga (/warga)
    $routes->get('akun-warga', 'Admin\AkunWargaController::index');
    $routes->post('akun-warga/simpan', 'Admin\AkunWargaController::simpan');
    $routes->post('akun-warga/toggle-status/(:num)', 'Admin\AkunWargaController::toggleStatus/$1');
    $routes->post('akun-warga/hapus/(:num)', 'Admin\AkunWargaController::hapus/$1');
    $routes->get('akun-warga/cari-warga', 'Admin\AkunWargaController::cariWarga');

    // Pengaturan Akun Mandiri (Profil, Foto Profil, & Ubah Sandi Perangkat Login)
    $routes->get('profil-akun', 'Admin\ProfilAkunController::index');
    $routes->get('profil-akun/foto/(:segment)', 'Admin\ProfilAkunController::foto/$1');
    $routes->post('profil-akun/simpan-profil', 'Admin\ProfilAkunController::simpanProfil');
    $routes->post('profil-akun/simpan-foto', 'Admin\ProfilAkunController::simpanFoto');
    $routes->post('profil-akun/hapus-foto', 'Admin\ProfilAkunController::hapusFoto');
    $routes->post('profil-akun/simpan-sandi', 'Admin\ProfilAkunController::simpanSandi');

    // Manajemen Akun Super Admin
    $routes->get('super-admin', 'Admin\SuperAdminController::index');
    $routes->post('super-admin/simpan', 'Admin\SuperAdminController::simpan');
    $routes->post('super-admin/toggle-status/(:num)', 'Admin\SuperAdminController::toggleStatus/$1');
    $routes->post('super-admin/hapus/(:num)', 'Admin\SuperAdminController::hapus/$1');

    // Di dalam grup admin: $routes->group('admin', ['filter' => 'adminAuth'], static function ($routes) { ... });
    $routes->group('pengaturan-publik', static function ($routes) {
        $routes->get('/', 'Admin\PengaturanPublikController::index');
        $routes->post('simpan-umum', 'Admin\PengaturanPublikController::simpanUmum');
        $routes->post('simpan-sambutan', 'Admin\PengaturanPublikController::simpanSambutan');
        $routes->post('simpan-menu', 'Admin\PengaturanPublikController::simpanMenu');
        $routes->post('tambah-menu-kustom', 'Admin\PengaturanPublikController::tambahMenuKustom');
        $routes->post('hapus-menu/(:num)', 'Admin\PengaturanPublikController::hapusMenu/$1');
        $routes->post('reset-menu', 'Admin\PengaturanPublikController::resetMenu');
        $routes->post('simpan-statistik', 'Admin\PengaturanPublikController::simpanStatistik');
        $routes->post('simpan-kontak', 'Admin\PengaturanPublikController::simpanKontak');
        $routes->post('hapus-media/(:segment)', 'Admin\PengaturanPublikController::hapusMedia/$1');
        $routes->match(['get', 'post'], 'pengaturan-publik/resolve-maps', 'Admin\PengaturanPublikController::resolveMaps');
    });
});

// =========================================================================
// Area Terlindungi Portal Warga (/warga)
// =========================================================================
$routes->group('warga', ['filter' => 'wargaAuth'], static function ($routes) {
    $routes->get('beranda', 'Warga\BerandaController::index');
});
