<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Psr\Log\LoggerInterface;

class PengaturanPublikController extends BaseController
{
    private static bool $tabelSudahDipastikan = false;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        if (is_file(APPPATH . 'Helpers/portal_publik_helper.php')) {
            helper('portal_publik');
        }
    }

    private function bolehAkses(string $aksi = 'lihat'): bool
    {
        $admin = perangkat_login() ?? [];
        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }
        if (punya_akses('pengaturan_publik', $aksi) || punya_akses('pengaturan_publik', 'kelola')) {
            return true;
        }
        if ($aksi === 'lihat' && punya_akses_modul('pengaturan_publik')) {
            return true;
        }

        return false;
    }

    public static function daftarPengaturanBawaan(): array
    {
        $sebutanDesa = function_exists('pengaturan_desa') ? pengaturan_desa('sebutan_desa', 'Gampong') : 'Gampong';
        $namaDesa    = function_exists('pengaturan_desa') ? pengaturan_desa('nama_desa', '') : '';
        $namaLengkap = trim($sebutanDesa . ' ' . $namaDesa);

        return [
            ['kunci' => 'portal_aktif', 'nilai' => '1', 'kelompok' => 'umum'],
            ['kunci' => 'pesan_pemeliharaan_publik', 'nilai' => 'Portal informasi publik sedang dalam pemeliharaan berkala. Silakan kunjungi kembali beberapa saat lagi.', 'kelompok' => 'umum'],
            ['kunci' => 'warna_utama_publik', 'nilai' => '#0f766e', 'kelompok' => 'umum'],
            ['kunci' => 'warna_aksen_publik', 'nilai' => '#d97706', 'kelompok' => 'umum'],
            ['kunci' => 'hero_badge', 'nilai' => 'Portal Resmi Pemerintah ' . $namaLengkap, 'kelompok' => 'umum'],
            ['kunci' => 'hero_judul', 'nilai' => 'Transparansi, Pelayanan Cepat & Informasi Terpadu ' . $namaLengkap, 'kelompok' => 'umum'],
            ['kunci' => 'hero_subjudul', 'nilai' => 'Akses layanan administrasi warga, cek bansos, cek identitas penduduk, verifikasi QR surat, keterbukaan informasi publik, dan potensi UMKM secara daring.', 'kelompok' => 'umum'],
            ['kunci' => 'hero_tombol_utama_teks', 'nilai' => 'Layanan Mandiri Warga', 'kelompok' => 'umum'],
            ['kunci' => 'hero_tombol_utama_url', 'nilai' => 'warga/login', 'kelompok' => 'umum'],
            ['kunci' => 'hero_tombol_kedua_teks', 'nilai' => 'Verifikasi QR Surat', 'kelompok' => 'umum'],
            ['kunci' => 'hero_tombol_kedua_url', 'nilai' => 'verifikasi-surat', 'kelompok' => 'umum'],
            ['kunci' => 'hero_gambar', 'nilai' => '', 'kelompok' => 'umum'],
            ['kunci' => 'running_text_aktif', 'nilai' => '1', 'kelompok' => 'umum'],
            ['kunci' => 'running_text_isi', 'nilai' => 'Selamat datang di Portal Resmi ' . $namaLengkap . '. Gunakan fitur Cek Bansos, Cek Identitas Penduduk, dan Verifikasi QR Surat secara mandiri dan gratis.', 'kelompok' => 'umum'],
            ['kunci' => 'event_banner_aktif', 'nilai' => '1', 'kelompok' => 'umum'],

            ['kunci' => 'sambutan_aktif', 'nilai' => '1', 'kelompok' => 'sambutan'],
            ['kunci' => 'sambutan_judul', 'nilai' => 'Sambutan Pimpinan ' . $namaLengkap, 'kelompok' => 'sambutan'],
            ['kunci' => 'sambutan_nama_pimpinan', 'nilai' => '', 'kelompok' => 'sambutan'],
            ['kunci' => 'sambutan_jabatan_pimpinan', 'nilai' => $sebutanDesa === 'Gampong' ? 'Keuchik ' . $namaLengkap : 'Kepala ' . $namaLengkap, 'kelompok' => 'sambutan'],
            ['kunci' => 'sambutan_foto', 'nilai' => '', 'kelompok' => 'sambutan'],
            ['kunci' => 'sambutan_isi', 'nilai' => "Assalamu'alaikum Warahmatullahi Wabarakatuh.\n\nPuji syukur ke hadirat Allah SWT atas terwujudnya portal digital pelayanan dan informasi publik bagi seluruh masyarakat. Kehadiran portal ini merupakan wujud komitmen kami dalam menghadirkan tata kelola pemerintahan yang transparan, akuntabel, dan mudah diakses oleh seluruh warga.", 'kelompok' => 'sambutan'],
            ['kunci' => 'profil_ringkas_publik', 'nilai' => '', 'kelompok' => 'sambutan'],
            ['kunci' => 'visi_publik', 'nilai' => 'Mewujudkan tata kelola pemerintahan yang bersih, transparan, partisipatif, dan berorientasi pada kesejahteraan masyarakat.', 'kelompok' => 'sambutan'],
            ['kunci' => 'misi_publik', 'nilai' => "1. Meningkatkan kualitas pelayanan administrasi kependudukan yang cepat dan tepat.\n2. Mendorong keterbukaan informasi publik dan transparansi pengelolaan anggaran.\n3. Mengembangkan potensi ekonomi lokal serta pemberdayaan masyarakat berkelanjutan.", 'kelompok' => 'sambutan'],
            ['kunci' => 'jam_pelayanan_publik', 'nilai' => 'Senin – Kamis: 08.00 – 16.00 WIB | Jumat: 08.00 – 11.30 WIB', 'kelompok' => 'sambutan'],

            ['kunci' => 'stat_tampil_penduduk', 'nilai' => '1', 'kelompok' => 'statistik'],
            ['kunci' => 'stat_tampil_kk', 'nilai' => '1', 'kelompok' => 'statistik'],
            ['kunci' => 'stat_tampil_gender', 'nilai' => '1', 'kelompok' => 'statistik'],
            ['kunci' => 'stat_tampil_dusun', 'nilai' => '1', 'kelompok' => 'statistik'],
            ['kunci' => 'stat_tampil_pendidikan', 'nilai' => '1', 'kelompok' => 'statistik'],
            ['kunci' => 'stat_tampil_pekerjaan', 'nilai' => '1', 'kelompok' => 'statistik'],
            ['kunci' => 'jumlah_berita_beranda', 'nilai' => '6', 'kelompok' => 'statistik'],
            ['kunci' => 'jumlah_umkm_beranda', 'nilai' => '4', 'kelompok' => 'statistik'],
            ['kunci' => 'jumlah_ppid_beranda', 'nilai' => '5', 'kelompok' => 'statistik'],
            ['kunci' => 'jumlah_event_beranda', 'nilai' => '6', 'kelompok' => 'statistik'],

            ['kunci' => 'kontak_alamat_publik', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'kontak_telepon_publik', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'kontak_whatsapp_publik', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'kontak_email_publik', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'peta_embed_url', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'peta_share_url', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'peta_koordinat', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'sosmed_facebook', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'sosmed_instagram', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'sosmed_youtube', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'sosmed_tiktok', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'seo_meta_deskripsi', 'nilai' => 'Website dan Portal Informasi Publik Resmi ' . $namaLengkap . '. Cek Bansos, Cek Identitas Penduduk, Verifikasi QR Surat, PPID, Berita, dan Layanan Warga.', 'kelompok' => 'kontak'],
            ['kunci' => 'seo_kata_kunci', 'nilai' => $namaLengkap . ', Cek Bansos, Cek NIK, Verifikasi QR Surat, PPID, Berita ' . $sebutanDesa, 'kelompok' => 'kontak'],
            ['kunci' => 'og_image', 'nilai' => '', 'kelompok' => 'kontak'],
            ['kunci' => 'footer_deskripsi', 'nilai' => 'Portal resmi keterbukaan informasi publik dan layanan digital terpadu Pemerintah ' . $namaLengkap . '.', 'kelompok' => 'kontak'],
        ];
    }

    public static function ambilSemuaPengaturan($db = null): array
    {
        $db = $db ?? Database::connect();
        self::pastikanTabelPortalPublik($db);

        // Mulai dengan nilai default lengkap agar tidak pernah ada Undefined array key
        $hasil = [];
        foreach (self::daftarPengaturanBawaan() as $item) {
            $hasil[$item['kunci']] = (string) $item['nilai'];
        }

        $baris = $db->table('pengaturan_portal_publik')->get()->getResultArray();
        foreach ($baris as $row) {
            $kunci = (string) ($row['kunci'] ?? '');
            if ($kunci !== '' && $row['nilai'] !== null) {
                $hasil[$kunci] = (string) $row['nilai'];
            }
        }

        // Sinkronkan identitas logo desa & favicon secara otomatis jika helper tersedia
        if (function_exists('ambil_identitas_pengaturan_desa')) {
            $identitas = ambil_identitas_pengaturan_desa($db);
            $hasil['logo_desa_url']    = (string) ($identitas['resolved_logo_url'] ?? '');
            $hasil['favicon_desa_url'] = (string) ($identitas['resolved_favicon_url'] ?? $hasil['logo_desa_url']);
        }

        return $hasil;
    }

    public static function ambilNilaiPengaturan(string $kunci, $default = '', $db = null)
    {
        $db = $db ?? Database::connect();
        self::pastikanTabelPortalPublik($db);

        $row = $db->table('pengaturan_portal_publik')->where('kunci', $kunci)->get()->getRowArray();
        if (! $row || $row['nilai'] === null || $row['nilai'] === '') {
            return $default;
        }

        return $row['nilai'];
    }

    public static function ambilSemuaMenu($db = null): array
    {
        $db = $db ?? Database::connect();
        self::pastikanTabelPortalPublik($db);

        return $db->table('menu_portal_publik')
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public static function pastikanTabelPortalPublik($db, bool $paksaCek = false): void
    {
        if (self::$tabelSudahDipastikan && ! $paksaCek) {
            return;
        }

        if (! $db->tableExists('pengaturan_portal_publik')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `pengaturan_portal_publik` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kunci` VARCHAR(100) NOT NULL,
                    `nilai` LONGTEXT NULL,
                    `kelompok` VARCHAR(50) NOT NULL DEFAULT 'umum',
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pengaturan_publik_kunci` (`kunci`),
                    KEY `idx_pengaturan_publik_kelompok` (`kelompok`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (! $db->tableExists('menu_portal_publik')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `menu_portal_publik` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kode_modul` VARCHAR(60) NOT NULL,
                    `induk_kode` VARCHAR(60) NULL,
                    `label_menu` VARCHAR(100) NOT NULL,
                    `url_tujuan` VARCHAR(255) NOT NULL,
                    `ikon` VARCHAR(50) NULL,
                    `urutan` INT NOT NULL DEFAULT 1,
                    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `tampil_beranda` TINYINT(1) NOT NULL DEFAULT 1,
                    `buka_tab_baru` TINYINT(1) NOT NULL DEFAULT 0,
                    `is_kustom` TINYINT(1) NOT NULL DEFAULT 0,
                    `keterangan` VARCHAR(255) NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_menu_publik_kode` (`kode_modul`),
                    KEY `idx_menu_publik_urutan` (`urutan`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        self::isiPengaturanBawaan($db);
        self::sinkronkanMenuDefault($db);

        self::$tabelSudahDipastikan = true;
    }

    private static function isiPengaturanBawaan($db): void
    {
        $bawaan       = self::daftarPengaturanBawaan();
        $existingRows = $db->table('pengaturan_portal_publik')->select('kunci')->get()->getResultArray();
        $kunciAda     = array_flip(array_column($existingRows, 'kunci'));

        $sekarang  = date('Y-m-d H:i:s');
        $batchData = [];
        foreach ($bawaan as $item) {
            if (! isset($kunciAda[$item['kunci']])) {
                $batchData[] = [
                    'kunci'      => $item['kunci'],
                    'nilai'      => $item['nilai'],
                    'kelompok'   => $item['kelompok'],
                    'updated_at' => $sekarang,
                ];
            }
        }

        if ($batchData !== []) {
            $db->table('pengaturan_portal_publik')->insertBatch($batchData);
        }
    }

    public static function sinkronkanMenuDefault($db, bool $paksaReset = false): void
    {
        if ($paksaReset) {
            $db->table('menu_portal_publik')->where('is_kustom', 0)->delete();
        }

        $menuStandar = [
            // 1. Beranda
            [
                'kode_modul'     => 'beranda',
                'induk_kode'     => null,
                'label_menu'     => 'Beranda',
                'url_tujuan'     => '/',
                'ikon'           => 'beranda',
                'urutan'         => 1,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Halaman utama portal publik',
            ],

            // 2. Profil Pemerintahan
            [
                'kode_modul'     => 'profil',
                'induk_kode'     => null,
                'label_menu'     => 'Profil {sebutan_desa}',
                'url_tujuan'     => '#',
                'ikon'           => 'profil',
                'urutan'         => 2,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Menu induk profil wilayah, sejarah, visi misi, lembaga, dan struktur perangkat',
            ],
            [
                'kode_modul'     => 'profil_tentang',
                'induk_kode'     => 'profil',
                'label_menu'     => 'Tentang & Sejarah',
                'url_tujuan'     => 'profil',
                'ikon'           => 'profil',
                'urutan'         => 3,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Gambaran umum, sejarah, dan kondisi geografis',
            ],
            [
                'kode_modul'     => 'profil_visi_misi',
                'induk_kode'     => 'profil',
                'label_menu'     => 'Visi & Misi',
                'url_tujuan'     => 'profil/visi-misi',
                'ikon'           => 'profil',
                'urutan'         => 4,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Arah kebijakan dan sasaran pembangunan',
            ],
            [
                'kode_modul'     => 'pemerintahan',
                'induk_kode'     => 'profil',
                'label_menu'     => 'Perangkat {sebutan_desa}',
                'url_tujuan'     => 'pemerintahan',
                'ikon'           => 'perangkat',
                'urutan'         => 5,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Struktur organisasi dan profil perangkat aktif',
            ],
            [
                'kode_modul'     => 'lembaga',
                'induk_kode'     => 'profil',
                'label_menu'     => 'Lembaga Kemasyarakatan',
                'url_tujuan'     => 'lembaga',
                'ikon'           => 'lembaga',
                'urutan'         => 6,
                'aktif'          => 1,
                'tampil_beranda' => 0,
                'keterangan'     => 'Tuha Peut / BPD, PKK, Posyandu, Karang Taruna, dan lembaga mitra',
            ],
            [
                'kode_modul'     => 'wilayah_publik',
                'induk_kode'     => 'profil',
                'label_menu'     => 'Wilayah & Dusun',
                'url_tujuan'     => 'profil/wilayah',
                'ikon'           => 'wilayah',
                'urutan'         => 7,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Pembagian dusun, batas wilayah, dan kepala kewilayahan',
            ],

            // 3. Data & Transparansi
            [
                'kode_modul'     => 'data_transparansi',
                'induk_kode'     => null,
                'label_menu'     => 'Data & Transparansi',
                'url_tujuan'     => '#',
                'ikon'           => 'statistik',
                'urutan'         => 8,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Menu induk statistik kependudukan, APBG, dan transparansi bansos',
            ],
            [
                'kode_modul'     => 'statistik',
                'induk_kode'     => 'data_transparansi',
                'label_menu'     => 'Statistik Kependudukan',
                'url_tujuan'     => 'statistik',
                'ikon'           => 'statistik',
                'urutan'         => 9,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Infografis agregat penduduk, pendidikan, pekerjaan, dan dusun',
            ],
            [
                'kode_modul'     => 'apbg',
                'induk_kode'     => 'data_transparansi',
                'label_menu'     => 'Transparansi APBG / Anggaran',
                'url_tujuan'     => 'apbg',
                'ikon'           => 'anggaran',
                'urutan'         => 10,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Ringkasan pendapatan, belanja, dan realisasi anggaran publik',
            ],
            [
                'kode_modul'     => 'bansos',
                'induk_kode'     => 'data_transparansi',
                'label_menu'     => 'Program & Kuota Bansos',
                'url_tujuan'     => 'bansos',
                'ikon'           => 'bansos',
                'urutan'         => 11,
                'aktif'          => 1,
                'tampil_beranda' => 0,
                'keterangan'     => 'Rekapitulasi program bantuan sosial yang berjalan',
            ],

            // 4. Informasi Publik
            [
                'kode_modul'     => 'informasi_publik',
                'induk_kode'     => null,
                'label_menu'     => 'Informasi Publik',
                'url_tujuan'     => '#',
                'ikon'           => 'berita',
                'urutan'         => 12,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Menu induk berita, event, dokumen PPID, agenda, galeri, dan katalog UMKM',
            ],
            [
                'kode_modul'     => 'berita',
                'induk_kode'     => 'informasi_publik',
                'label_menu'     => 'Berita & Pengumuman',
                'url_tujuan'     => 'berita',
                'ikon'           => 'berita',
                'urutan'         => 13,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Kabar kegiatan dan pengumuman resmi terbaru',
            ],
            [
                'kode_modul'     => 'event',
                'induk_kode'     => 'informasi_publik',
                'label_menu'     => 'Event & Banner Publik',
                'url_tujuan'     => 'event',
                'ikon'           => 'agenda',
                'urutan'         => 14,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Banner hari peringatan, berita duka warga, dan agenda kegiatan publik',
            ],
            [
                'kode_modul'     => 'ppid',
                'induk_kode'     => 'informasi_publik',
                'label_menu'     => 'PPID & Produk Hukum',
                'url_tujuan'     => 'ppid',
                'ikon'           => 'ppid',
                'urutan'         => 15,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Dokumen informasi publik, Qanun/Perdes, dan SK resmi',
            ],
            [
                'kode_modul'     => 'agenda',
                'induk_kode'     => 'informasi_publik',
                'label_menu'     => 'Agenda Kegiatan',
                'url_tujuan'     => 'agenda',
                'ikon'           => 'agenda',
                'urutan'         => 16,
                'aktif'          => 1,
                'tampil_beranda' => 0,
                'keterangan'     => 'Jadwal musyawarah, posyandu, dan kegiatan kemasyarakatan',
            ],
            [
                'kode_modul'     => 'galeri',
                'induk_kode'     => 'informasi_publik',
                'label_menu'     => 'Galeri Dokumentasi',
                'url_tujuan'     => 'galeri',
                'ikon'           => 'galeri',
                'urutan'         => 17,
                'aktif'          => 1,
                'tampil_beranda' => 0,
                'keterangan'     => 'Dokumentasi foto pembangunan dan kegiatan warga',
            ],
            [
                'kode_modul'     => 'umkm',
                'induk_kode'     => 'informasi_publik',
                'label_menu'     => 'Katalog UMKM & Potensi',
                'url_tujuan'     => 'umkm',
                'ikon'           => 'umkm',
                'urutan'         => 18,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Direktori usaha mikro dan produk unggulan masyarakat',
            ],

            // 5. Cek Mandiri & Verifikasi Publik
            [
                'kode_modul'     => 'cek_verifikasi',
                'induk_kode'     => null,
                'label_menu'     => 'Cek & Verifikasi',
                'url_tujuan'     => '#',
                'ikon'           => 'verifikasi',
                'urutan'         => 19,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Menu induk pengecekan bansos, identitas penduduk, dan verifikasi QR surat',
            ],
            [
                'kode_modul'     => 'cek_bansos',
                'induk_kode'     => 'cek_verifikasi',
                'label_menu'     => 'Cek Penerima Bansos',
                'url_tujuan'     => 'cek-bansos',
                'ikon'           => 'bansos',
                'urutan'         => 20,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Cek status kepesertaan bantuan sosial menggunakan NIK & Nomor KK',
            ],
            [
                'kode_modul'     => 'cek_penduduk',
                'induk_kode'     => 'cek_verifikasi',
                'label_menu'     => 'Cek Identitas Penduduk',
                'url_tujuan'     => 'cek-penduduk',
                'ikon'           => 'identitas',
                'urutan'         => 21,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Verifikasi status data kependudukan aktif menggunakan NIK & Nomor KK',
            ],
            [
                'kode_modul'     => 'verifikasi_surat',
                'induk_kode'     => 'cek_verifikasi',
                'label_menu'     => 'Verifikasi QR & Kode Surat',
                'url_tujuan'     => 'verifikasi-surat',
                'ikon'           => 'qr',
                'urutan'         => 22,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Scanner kamera QR code & pengecekan keaslian surat resmi secara publik',
            ],

            // 6. Layanan Warga & Kontak
            [
                'kode_modul'     => 'layanan_warga',
                'induk_kode'     => null,
                'label_menu'     => 'Layanan Warga',
                'url_tujuan'     => '#',
                'ikon'           => 'surat',
                'urutan'         => 23,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Menu induk portal mandiri warga, panduan surat, pengaduan, dan kontak',
            ],
            [
                'kode_modul'     => 'layanan_mandiri',
                'induk_kode'     => 'layanan_warga',
                'label_menu'     => 'Portal Mandiri Warga',
                'url_tujuan'     => 'warga/login',
                'ikon'           => 'akun-warga',
                'urutan'         => 24,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Login warga untuk pengajuan surat dan pembaruan data keluarga',
            ],
            [
                'kode_modul'     => 'layanan_surat',
                'induk_kode'     => 'layanan_warga',
                'label_menu'     => 'Panduan & Syarat Surat',
                'url_tujuan'     => 'layanan-surat',
                'ikon'           => 'surat',
                'urutan'         => 25,
                'aktif'          => 1,
                'tampil_beranda' => 0,
                'keterangan'     => 'Daftar jenis surat administrasi dan persyaratan pengurusan',
            ],
            [
                'kode_modul'     => 'pengaduan',
                'induk_kode'     => 'layanan_warga',
                'label_menu'     => 'Pengaduan & Aspirasi',
                'url_tujuan'     => 'pengaduan',
                'ikon'           => 'pengaduan',
                'urutan'         => 26,
                'aktif'          => 1,
                'tampil_beranda' => 1,
                'keterangan'     => 'Kirim laporan, saran, atau aspirasi langsung ke pemerintah',
            ],
            [
                'kode_modul'     => 'kontak',
                'induk_kode'     => 'layanan_warga',
                'label_menu'     => 'Kontak & Lokasi Kantor',
                'url_tujuan'     => 'kontak',
                'ikon'           => 'kontak',
                'urutan'         => 27,
                'aktif'          => 1,
                'tampil_beranda' => 0,
                'keterangan'     => 'Alamat kantor, peta Google Maps, nomor WhatsApp, dan jam pelayanan',
            ],
        ];

        $existingRows = $db->table('menu_portal_publik')->select('kode_modul')->get()->getResultArray();
        $kodeAda      = array_flip(array_column($existingRows, 'kode_modul'));

        $sekarang  = date('Y-m-d H:i:s');
        $batchData = [];
        foreach ($menuStandar as $m) {
            if (! isset($kodeAda[$m['kode_modul']])) {
                $batchData[] = [
                    'kode_modul'     => $m['kode_modul'],
                    'induk_kode'     => $m['induk_kode'],
                    'label_menu'     => $m['label_menu'],
                    'url_tujuan'     => $m['url_tujuan'],
                    'ikon'           => $m['ikon'],
                    'urutan'         => $m['urutan'],
                    'aktif'          => $m['aktif'],
                    'tampil_beranda' => $m['tampil_beranda'],
                    'buka_tab_baru'  => 0,
                    'is_kustom'      => 0,
                    'keterangan'     => $m['keterangan'],
                    'updated_at'     => $sekarang,
                ];
            }
        }

        if ($batchData !== []) {
            $db->table('menu_portal_publik')->insertBatch($batchData);
        }
    }

    private function simpanPasanganKunci($db, array $data, string $kelompok): void
    {
        $sekarang = date('Y-m-d H:i:s');
        foreach ($data as $kunci => $nilai) {
            $ada = $db->table('pengaturan_portal_publik')->where('kunci', $kunci)->countAllResults();
            if ($ada > 0) {
                $db->table('pengaturan_portal_publik')->where('kunci', $kunci)->update([
                    'nilai'      => $nilai,
                    'kelompok'   => $kelompok,
                    'updated_at' => $sekarang,
                ]);
            } else {
                $db->table('pengaturan_portal_publik')->insert([
                    'kunci'      => $kunci,
                    'nilai'      => $nilai,
                    'kelompok'   => $kelompok,
                    'updated_at' => $sekarang,
                ]);
            }
        }
    }

    private function hapusBerkasMedia(?string $namaFile): void
    {
        $bersih = basename(trim((string) $namaFile));
        if ($bersih === '') {
            return;
        }
        $lokasi = FCPATH . 'uploads/portal_publik/' . $bersih;
        if (is_file($lokasi)) {
            @unlink($lokasi);
        }
    }

    private function optimalkanGambarDisk(string $pathPenuh, string $eks, int $maxLebar): void
    {
        if (! function_exists('imagecreatefromstring') || ! is_file($pathPenuh)) {
            return;
        }

        if ($eks === 'webp' && ! function_exists('imagewebp')) {
            return;
        }

        $biner = @file_get_contents($pathPenuh);
        $img   = $biner !== false ? @imagecreatefromstring($biner) : false;
        if ($img === false) {
            return;
        }

        $lebarAsli   = imagesx($img);
        $tinggiAsli  = imagesy($img);
        $sudahResize = false;

        if ($lebarAsli > $maxLebar && $maxLebar > 0) {
            $tinggiBaru = (int) round(($tinggiAsli / $lebarAsli) * $maxLebar);
            $kanvas     = imagecreatetruecolor($maxLebar, $tinggiBaru);

            if (in_array($eks, ['png', 'webp'], true)) {
                imagealphablending($kanvas, false);
                imagesavealpha($kanvas, true);
            }

            imagecopyresampled($kanvas, $img, 0, 0, 0, 0, $maxLebar, $tinggiBaru, $lebarAsli, $tinggiAsli);
            imagedestroy($img);
            $img         = $kanvas;
            $sudahResize = true;
        }

        $pathTemp  = $pathPenuh . '.tmp';
        $okKompres = false;

        if ($eks === 'png') {
            imagesavealpha($img, true);
            $okKompres = imagepng($img, $pathTemp, 8);
        } elseif ($eks === 'webp') {
            $okKompres = imagewebp($img, $pathTemp, 84);
        } else {
            $okKompres = imagejpeg($img, $pathTemp, 84);
        }
        imagedestroy($img);

        if ($okKompres && is_file($pathTemp)) {
            $ukuranBaru = (int) filesize($pathTemp);
            $ukuranLama = (int) filesize($pathPenuh);
            if ($ukuranBaru > 0 && ($sudahResize || $ukuranBaru < $ukuranLama)) {
                @rename($pathTemp, $pathPenuh);
            } else {
                @unlink($pathTemp);
            }
        }
    }

    private function prosesUnggahMediaPublik(string $fieldName, string $awalan, int $maxLebar = 1920): array
    {
        $folder = rtrim(FCPATH . 'uploads/portal_publik', '/') . '/';
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $croppedData = trim((string) ($this->request->getPost($fieldName . '_cropped_data') ?? ''));
        if ($croppedData !== '') {
            if (! preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/is', $croppedData, $cocok)) {
                return ['ada' => true, 'sukses' => false, 'pesan' => 'Format gambar hasil crop harus JPG, PNG, atau WEBP.'];
            }

            $eksRaw = strtolower($cocok[1]);
            $eks    = $eksRaw === 'jpeg' ? 'jpg' : $eksRaw;
            $biner  = base64_decode($cocok[2], true);

            if ($biner === false || strlen($biner) === 0) {
                return ['ada' => true, 'sukses' => false, 'pesan' => 'Data gambar hasil crop rusak atau kosong.'];
            }

            if (strlen($biner) > 12 * 1024 * 1024) {
                return ['ada' => true, 'sukses' => false, 'pesan' => 'Ukuran hasil crop melebihi batas maksimal 12 MB.'];
            }

            if (@getimagesizefromstring($biner) === false) {
                return ['ada' => true, 'sukses' => false, 'pesan' => 'Berkas hasil crop bukan gambar yang valid.'];
            }

            $namaSimpan = $awalan . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $eks;
            $pathPenuh  = $folder . $namaSimpan;

            if (@file_put_contents($pathPenuh, $biner) === false) {
                return ['ada' => true, 'sukses' => false, 'pesan' => 'Gagal menyimpan gambar hasil crop ke server.'];
            }

            $this->optimalkanGambarDisk($pathPenuh, $eks, $maxLebar);

            return [
                'ada'       => true,
                'sukses'    => true,
                'nama_file' => $namaSimpan,
            ];
        }

        $file = $this->request->getFile($fieldName);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ada' => false, 'sukses' => true];
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return ['ada' => true, 'sukses' => false, 'pesan' => 'Berkas gagal diunggah: ' . $file->getErrorString()];
        }

        $eks = strtolower((string) $file->getExtension());
        if ($eks === 'jpeg') {
            $eks = 'jpg';
        }
        if (! in_array($eks, ['jpg', 'png', 'webp'], true)) {
            return ['ada' => true, 'sukses' => false, 'pesan' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.'];
        }

        if ((int) $file->getSize() > 12 * 1024 * 1024) {
            return ['ada' => true, 'sukses' => false, 'pesan' => 'Ukuran file gambar maksimal 12 MB.'];
        }

        $namaSimpan = $awalan . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $eks;
        $pathPenuh  = $folder . $namaSimpan;
        $file->move($folder, $namaSimpan);

        $this->optimalkanGambarDisk($pathPenuh, $eks, $maxLebar);

        return [
            'ada'       => true,
            'sukses'    => true,
            'nama_file' => $namaSimpan,
        ];
    }

    private function ekstrakUrlPeta(string $input): string
    {
        $bersih = trim($input);
        if ($bersih === '') {
            return '';
        }

        if (stripos($bersih, '<iframe') !== false && preg_match('/\bsrc\s*=\s*["\']([^"\']+)["\']/i', $bersih, $cocok)) {
            $bersih = trim($cocok[1]);
        }

        if ($bersih !== '' && ! preg_match('#^https?://#i', $bersih)) {
            if (preg_match('#^(?:www\.)?(?:google\.[a-z.]+|maps\.google\.[a-z.]+|maps\.app\.goo\.gl|goo\.gl/maps|g\.co/kgs|share\.google)\b#i', $bersih)) {
                $bersih = 'https://' . ltrim($bersih, '/');
            }
        }

        return $bersih;
    }

    private function konversiDmsKeDesimal(string $deg, string $min, string $sec, string $dir): string
    {
        $val = (float) $deg + ((float) $min / 60.0) + ((float) $sec / 3600.0);
        if (strtoupper($dir) === 'S' || strtoupper($dir) === 'W') {
            $val = -abs($val);
        }

        return number_format($val, 6, '.', '');
    }

    private function formatKoordinatValid(string $latStr, string $lngStr): string
    {
        $lat = (float) $latStr;
        $lng = (float) $lngStr;
        if ($lat >= -90.0 && $lat <= 90.0 && $lng >= -180.0 && $lng <= 180.0) {
            return trim($latStr) . ', ' . trim($lngStr);
        }

        return '';
    }

    private function parseKoordinatTeks(string $teks): string
    {
        $str = rawurldecode(trim($teks));
        if ($str === '') {
            return '';
        }

        // 1. Format pb embed Google Maps (!3d<lat>...!4d<lng> atau !2d<lng>...!3d<lat>)
        if (preg_match('/!3d(-?\d{1,2}(?:\.\d+)?)/', $str, $mLat)) {
            if (preg_match('/!4d(-?\d{1,3}(?:\.\d+)?)/', $str, $mLng4)) {
                $koor = $this->formatKoordinatValid($mLat[1], $mLng4[1]);
                if ($koor !== '') {
                    return $koor;
                }
            }
            if (preg_match('/!2d(-?\d{1,3}(?:\.\d+)?)/', $str, $mLng2)) {
                $koor = $this->formatKoordinatValid($mLat[1], $mLng2[1]);
                if ($koor !== '') {
                    return $koor;
                }
            }
        }

        // 2. Pola URL & parameter koordinat
        $pola = [
            '/@(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/',
            '/(?:[?&](?:q|query|ll|center|sll|daddr|saddr|destination|origin|viewpoint)=(?:loc:)?)\s*(-?\d{1,2}(?:\.\d+)?)\s*[,+\s]+\s*(-?\d{1,3}(?:\.\d+)?)/i',
            '/\bgeo:\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)/i',
        ];

        foreach ($pola as $regex) {
            if (preg_match($regex, $str, $m)) {
                $koor = $this->formatKoordinatValid($m[1], $m[2]);
                if ($koor !== '') {
                    return $koor;
                }
            }
        }

        // 3. Format DMS (contoh: 4°57'24.4"N 97°45'55.5"E)
        if (preg_match('/(\d{1,2})°\s*(\d{1,2})[\'′]\s*(\d{1,2}(?:\.\d+)?)["″]?\s*([NS])\s*[,;\s]+\s*(\d{1,3})°\s*(\d{1,2})[\'′]\s*(\d{1,2}(?:\.\d+)?)["″]?\s*([EW])/i', $str, $mDms)) {
            $latDms = $this->konversiDmsKeDesimal($mDms[1], $mDms[2], $mDms[3], $mDms[4]);
            $lngDms = $this->konversiDmsKeDesimal($mDms[5], $mDms[6], $mDms[7], $mDms[8]);
            $koor   = $this->formatKoordinatValid($latDms, $lngDms);
            if ($koor !== '') {
                return $koor;
            }
        }

        // 4. Koordinat desimal murni (dengan atau tanpa kurung / label lat-lng)
        $bersihKoor = preg_replace('/[()]/', '', $str) ?? $str;
        $bersihKoor = preg_replace('/^(?:lat|latitude)\s*[:=]\s*/i', '', $bersihKoor) ?? $bersihKoor;
        $bersihKoor = preg_replace('/[,;\s]+(?:lng|lon|longitude)\s*[:=]\s*/i', ', ', $bersihKoor) ?? $bersihKoor;

        if (preg_match('/^\s*(-?\d{1,2}\.\d+)\s*[,;\s]+\s*(-?\d{1,3}\.\d+)\s*$/', $bersihKoor, $mDes)) {
            $koor = $this->formatKoordinatValid($mDes[1], $mDes[2]);
            if ($koor !== '') {
                return $koor;
            }
        }

        return '';
    }

    private function ekstrakQueryTempatDariUrl(string $urlStr): ?array
    {
        $str = trim($urlStr);
        if ($str === '') {
            return null;
        }

        if (preg_match('/[?&]cid=(\d+)/i', $str, $mCid)) {
            return ['tipe' => 'cid', 'nilai' => $mCid[1]];
        }

        if (preg_match('#/maps/(?:place|search)/([^/?\#]+)#i', $str, $mPath)
            || preg_match('#/maps/dir/[^/]*/([^/?\#]+)#i', $str, $mPath)
        ) {
            $nama = trim(urldecode(str_replace('+', ' ', $mPath[1])));
            if ($nama !== '' && ! str_starts_with($nama, '@') && ! str_starts_with($nama, 'data=')) {
                return ['tipe' => 'q', 'nilai' => $nama];
            }
        }

        if (preg_match('/[?&](?:q|query)=([^&\#]+)/i', $str, $mQuery)) {
            $qVal = trim(urldecode(str_replace('+', ' ', $mQuery[1])));
            if ($qVal !== '') {
                return ['tipe' => 'q', 'nilai' => $qVal];
            }
        }

        return null;
    }

    private function apakahShortlinkMaps(string $url): bool
    {
        return (bool) preg_match('#^https?://(?:www\.)?(?:maps\.app\.goo\.gl|goo\.gl/maps|g\.co/kgs|share\.google)/#i', trim($url));
    }

    private function apakahUrlGoogleMaps(string $url): bool
    {
        return (bool) preg_match('#^https?://(?:www\.)?(?:google\.[a-z.]+/maps|maps\.google\.[a-z.]+|maps\.app\.goo\.gl|goo\.gl/maps|g\.co/kgs|share\.google)#i', trim($url));
    }

    private function ekstrakTargetDariConsentGoogle(string $url): string
    {
        if (stripos($url, 'consent.google.') !== false && preg_match('/[?&]continue=([^&\#]+)/i', $url, $mCont)) {
            return rawurldecode($mCont[1]);
        }

        return $url;
    }

    private function ikutiRedirectUrlMaps(string $url): string
    {
        $tujuan = trim($url);
        if ($tujuan === '' || ! preg_match('#^https?://#i', $tujuan)) {
            return $tujuan;
        }

        $body     = '';
        $finalUrl = '';

        if (function_exists('curl_init')) {
            $ch = curl_init($tujuan);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 10,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                CURLOPT_HTTPHEADER     => ['Accept-Language: id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7'],
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            $resBody  = @curl_exec($ch);
            $finalUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            curl_close($ch);

            if (is_string($resBody)) {
                $body = $resBody;
            }
        }

        if ($finalUrl === '' || $finalUrl === $tujuan) {
            $ctx = stream_context_create([
                'http' => [
                    'method'          => 'GET',
                    'follow_location' => 1,
                    'max_redirects'   => 10,
                    'timeout'         => 8,
                    'header'          => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\nAccept-Language: id-ID,id;q=0.9,en;q=0.8\r\n",
                ],
                'ssl' => [
                    'verify_peer'      => false,
                    'verify_peer_name' => false,
                ],
            ]);
            $streamBody = @file_get_contents($tujuan, false, $ctx);
            if (is_string($streamBody) && $streamBody !== '') {
                $body = $streamBody;
            }
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $hdr) {
                    if (stripos($hdr, 'Location:') === 0) {
                        $loc = trim(substr($hdr, 9));
                        if (preg_match('#^https?://#i', $loc)) {
                            $finalUrl = $loc;
                        }
                    }
                }
            }
        }

        $finalUrl = $this->ekstrakTargetDariConsentGoogle($finalUrl);
        if ($finalUrl !== '' && $finalUrl !== $tujuan && $this->parseKoordinatTeks($finalUrl) !== '') {
            return $finalUrl;
        }

        if ($body !== '') {
            // Cek meta og:url atau link canonical di HTML respon Google
            if (preg_match('/<meta[^>]+property=["\']og:url["\'][^>]+content=["\']([^"\']+)["\']/i', $body, $mOg)
                || preg_match('/<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)["\']/i', $body, $mOg)
            ) {
                $ogUrl = $this->ekstrakTargetDariConsentGoogle(html_entity_decode($mOg[1], ENT_QUOTES, 'UTF-8'));
                if ($ogUrl !== '' && $ogUrl !== $tujuan) {
                    return $ogUrl;
                }
            }

            // Cek URL Google Maps eksplisit di dalam skrip halaman
            if (preg_match('#https://(?:www\.)?google\.[a-z.]+/maps/[^\s"\'<>\\\]+#i', $body, $mBody)) {
                $kandidat = str_replace(['\u003d', '\u0026', '\/'], ['=', '&', '/'], $mBody[0]);
                $kandidat = html_entity_decode($kandidat, ENT_QUOTES, 'UTF-8');
                if ($kandidat !== '' && $kandidat !== $tujuan) {
                    return $kandidat;
                }
            }

            // Cek jika body HTML memuat koordinat langsung (!3d!4d atau @lat,lng)
            $koorBody = $this->parseKoordinatTeks($body);
            if ($koorBody !== '') {
                return 'https://www.google.com/maps?q=' . rawurlencode($koorBody);
            }
        }

        return $finalUrl !== '' ? $finalUrl : $tujuan;
    }

    private function konversiPetaOtomatis(string $rawUrl, string $rawKoordinat = ''): array
    {
        $urlInput  = $this->ekstrakUrlPeta($rawUrl);
        $koorInput = $this->parseKoordinatTeks($rawKoordinat);

        // 1. Jika input bukan URL http/https
        if ($urlInput !== '' && ! preg_match('#^https?://#i', $urlInput)) {
            $koorDariUrl = $this->parseKoordinatTeks($urlInput);
            if ($koorDariUrl !== '') {
                return [
                    'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($koorDariUrl) . '&hl=id&z=16&output=embed',
                    'share_url' => 'https://www.google.com/maps?q=' . rawurlencode($koorDariUrl),
                    'koordinat' => $koorDariUrl,
                    'status'    => 'ok',
                    'pesan'     => 'Koordinat lokasi terbaca: ' . $koorDariUrl,
                ];
            }

            // Jika berupa teks alamat atau nama lokasi
            return [
                'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($urlInput) . '&hl=id&z=16&output=embed',
                'share_url' => 'https://www.google.com/maps?q=' . rawurlencode($urlInput),
                'koordinat' => $koorInput,
                'status'    => 'ok',
                'pesan'     => 'Lokasi peta terbaca berdasarkan alamat/nama tempat.',
            ];
        }

        // 2. Jika sudah berupa URL embed Google Maps
        if ($urlInput !== '' && (stripos($urlInput, '/maps/embed') !== false || preg_match('/[?&]output=embed\b/i', $urlInput))) {
            $koorEmbed = $this->parseKoordinatTeks($urlInput);
            return [
                'embed_url' => $urlInput,
                'share_url' => $urlInput,
                'koordinat' => $koorEmbed !== '' ? $koorEmbed : $koorInput,
                'status'    => 'ok',
                'pesan'     => 'Pratinjau embed Google Maps aktif.',
            ];
        }

        // 3. Jika link bagikan singkat (maps.app.goo.gl / goo.gl/maps / g.co/kgs / share.google)
        $urlDiproses = $urlInput;
        $shareAsli   = $urlInput;
        if ($urlInput !== '' && $this->apakahShortlinkMaps($urlInput)) {
            $urlDiproses = $this->ikutiRedirectUrlMaps($urlInput);
        }

        // 4. Uraikan URL Google Maps lengkap (hasil redirect maupun URL langsung)
        if ($urlDiproses !== '') {
            $koorTerbaca = $this->parseKoordinatTeks($urlDiproses);
            if ($koorTerbaca !== '') {
                return [
                    'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($koorTerbaca) . '&hl=id&z=16&output=embed',
                    'share_url' => $shareAsli,
                    'koordinat' => $koorTerbaca,
                    'status'    => 'ok',
                    'pesan'     => 'Lokasi Google Maps berhasil dimuat (' . $koorTerbaca . ').',
                ];
            }

            $qTempat = $this->ekstrakQueryTempatDariUrl($urlDiproses);
            if ($qTempat !== null) {
                $embedQuery = $qTempat['tipe'] === 'cid'
                    ? 'https://www.google.com/maps?cid=' . rawurlencode($qTempat['nilai']) . '&hl=id&z=16&output=embed'
                    : 'https://www.google.com/maps?q=' . rawurlencode($qTempat['nilai']) . '&hl=id&z=16&output=embed';

                return [
                    'embed_url' => $embedQuery,
                    'share_url' => $shareAsli,
                    'koordinat' => $koorInput,
                    'status'    => 'ok',
                    'pesan'     => 'Lokasi tempat terbaca: ' . $qTempat['nilai'],
                ];
            }
        }

        // 5. Fallback ke kolom koordinat jika diisi
        if ($koorInput !== '') {
            return [
                'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($koorInput) . '&hl=id&z=16&output=embed',
                'share_url' => $shareAsli !== '' ? $shareAsli : ('https://www.google.com/maps?q=' . rawurlencode($koorInput)),
                'koordinat' => $koorInput,
                'status'    => 'ok',
                'pesan'     => 'Koordinat lokasi terbaca: ' . $koorInput,
            ];
        }

        // 6. Fallback ke helper eksternal bila tersedia
        if ($urlInput !== '' && function_exists('konversi_url_google_maps')) {
            $hasilHelper = konversi_url_google_maps($urlInput, $rawKoordinat);
            if (! empty($hasilHelper['embed_url'])) {
                return $hasilHelper;
            }
        }

        if ($urlInput === '') {
            return [
                'embed_url' => '',
                'share_url' => '',
                'koordinat' => '',
                'status'    => 'empty',
                'pesan'     => '',
            ];
        }

        return [
            'embed_url' => '',
            'share_url' => $shareAsli,
            'koordinat' => '',
            'status'    => 'warning',
            'pesan'     => 'Tautan tidak dapat diurai otomatis. Silakan tempel URL lengkap dari browser atau isi kolom koordinat (contoh: 4.956789, 97.765432).',
        ];
    }

    public function resolveMaps()
    {
        if (! $this->bolehAkses('lihat')) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'csrf_hash' => csrf_hash(),
                'data'      => ['status' => 'error', 'pesan' => 'Akses ditolak.'],
            ]);
        }

        $url       = trim((string) ($this->request->getPost('url') ?? $this->request->getGet('url') ?? ''));
        $koordinat = trim((string) ($this->request->getPost('koordinat') ?? $this->request->getGet('koordinat') ?? ''));

        $hasil = $this->konversiPetaOtomatis($url, $koordinat);

        return $this->response->setJSON([
            'status'    => $hasil['status'] ?? 'ok',
            'csrf_hash' => csrf_hash(),
            'data'      => $hasil,
        ]);
    }

    public function index()
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke Pengaturan Portal Publik.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db);

        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');
        $namaDesa    = pengaturan_desa('nama_desa', '');
        $pengaturan  = self::ambilSemuaPengaturan($db);
        $daftarMenu  = self::ambilSemuaMenu($db);

        $menuIndukList = [];
        $submenuMap    = [];
        foreach ($daftarMenu as $item) {
            $induk = trim((string) ($item['induk_kode'] ?? ''));
            if ($induk === '') {
                $menuIndukList[] = $item;
            } else {
                $submenuMap[$induk][] = $item;
            }
        }

        $namaPimpinanAktif = '';
        try {
            if ($db->tableExists('perangkat_desa')) {
                $kolomPerangkat = $db->getFieldNames('perangkat_desa');
                $kolomJabatan   = in_array('jabatan', $kolomPerangkat, true)
                    ? 'jabatan'
                    : (in_array('nama_jabatan', $kolomPerangkat, true) ? 'nama_jabatan' : '');
                $kolomNama      = in_array('nama_lengkap', $kolomPerangkat, true)
                    ? 'nama_lengkap'
                    : (in_array('nama', $kolomPerangkat, true) ? 'nama' : '');

                if ($kolomJabatan !== '' && $kolomNama !== '') {
                    $builderPimpinan = $db->table('perangkat_desa');

                    if (in_array('status_aktif', $kolomPerangkat, true)) {
                        $builderPimpinan->where('status_aktif', 1);
                    } elseif (in_array('aktif', $kolomPerangkat, true)) {
                        $builderPimpinan->where('aktif', 1);
                    } elseif (in_array('status', $kolomPerangkat, true)) {
                        $builderPimpinan->groupStart()
                            ->where('status', 'aktif')
                            ->orWhere('status', 'Aktif')
                            ->orWhere('status', 1)
                        ->groupEnd();
                    }

                    $pimpinan = $builderPimpinan
                        ->groupStart()
                            ->like($kolomJabatan, 'Keuchik')
                            ->orLike($kolomJabatan, 'Kepala Desa')
                            ->orLike($kolomJabatan, 'Kepala ' . $sebutanDesa)
                        ->groupEnd()
                        ->get()
                        ->getRowArray();

                    if ($pimpinan) {
                        $namaPimpinanAktif = (string) ($pimpinan[$kolomNama] ?? '');
                    }
                }
            }
        } catch (\Throwable $e) {
            $namaPimpinanAktif = '';
        }

        return view('admin/pengaturan_publik/index', [
            'judul_halaman'     => 'Pengaturan Portal Publik ' . $sebutanDesa,
            'sebutanDesa'       => $sebutanDesa,
            'namaDesa'          => $namaDesa,
            'pengaturan'        => $pengaturan,
            'menuIndukList'     => $menuIndukList,
            'submenuMap'        => $submenuMap,
            'namaPimpinanAktif' => $namaPimpinanAktif,
            'bolehUbah'         => $this->bolehAkses('ubah'),
        ]);
    }

    public function simpanUmum()
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik'))->with('error', 'Anda tidak memiliki hak akses mengubah pengaturan.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db);

        $warnaUtama = trim((string) ($this->request->getPost('warna_utama_publik') ?? '#0f766e'));
        $warnaAksen = trim((string) ($this->request->getPost('warna_aksen_publik') ?? '#d97706'));
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $warnaUtama)) {
            $warnaUtama = '#0f766e';
        }
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $warnaAksen)) {
            $warnaAksen = '#d97706';
        }

        $dataSimpan = [
            'warna_utama_publik'     => $warnaUtama,
            'warna_aksen_publik'     => $warnaAksen,
            'hero_badge'             => trim((string) ($this->request->getPost('hero_badge') ?? '')),
            'hero_judul'             => trim((string) ($this->request->getPost('hero_judul') ?? '')),
            'hero_subjudul'          => trim((string) ($this->request->getPost('hero_subjudul') ?? '')),
            'hero_tombol_utama_teks' => trim((string) ($this->request->getPost('hero_tombol_utama_teks') ?? '')),
            'hero_tombol_utama_url'  => trim((string) ($this->request->getPost('hero_tombol_utama_url') ?? '')),
            'hero_tombol_kedua_teks' => trim((string) ($this->request->getPost('hero_tombol_kedua_teks') ?? '')),
            'hero_tombol_kedua_url'  => trim((string) ($this->request->getPost('hero_tombol_kedua_url') ?? '')),
            'running_text_aktif'     => (int) ($this->request->getPost('running_text_aktif') ?? 0) === 1 ? '1' : '0',
            'running_text_isi'       => trim((string) ($this->request->getPost('running_text_isi') ?? '')),
        ];

        if ($this->request->getPost('event_banner_aktif') !== null) {
            $dataSimpan['event_banner_aktif'] = (int) $this->request->getPost('event_banner_aktif') === 1 ? '1' : '0';
        }

        $uploadHero = $this->prosesUnggahMediaPublik('hero_gambar', 'hero', 1920);
        if (! $uploadHero['sukses']) {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-tampilan'))
                ->with('error', $uploadHero['pesan'] ?? 'Gagal mengunggah gambar hero.');
        }
        if (! empty($uploadHero['ada']) && ! empty($uploadHero['nama_file'])) {
            $this->hapusBerkasMedia((string) self::ambilNilaiPengaturan('hero_gambar', '', $db));
            $dataSimpan['hero_gambar'] = $uploadHero['nama_file'];
        }

        $this->simpanPasanganKunci($db, $dataSimpan, 'umum');

        return redirect()->to(site_url('admin/pengaturan-publik#tab-tampilan'))
            ->with('sukses', 'Pengaturan tampilan beranda dan hero banner berhasil diperbarui.');
    }

    public function simpanSambutan()
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik'))->with('error', 'Anda tidak memiliki hak akses mengubah pengaturan.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db);

        $dataSimpan = [
            'sambutan_aktif'            => (int) ($this->request->getPost('sambutan_aktif') ?? 0) === 1 ? '1' : '0',
            'sambutan_judul'            => trim((string) ($this->request->getPost('sambutan_judul') ?? '')),
            'sambutan_nama_pimpinan'    => trim((string) ($this->request->getPost('sambutan_nama_pimpinan') ?? '')),
            'sambutan_jabatan_pimpinan' => trim((string) ($this->request->getPost('sambutan_jabatan_pimpinan') ?? '')),
            'sambutan_isi'              => trim((string) ($this->request->getPost('sambutan_isi') ?? '')),
            'profil_ringkas_publik'     => trim((string) ($this->request->getPost('profil_ringkas_publik') ?? '')),
            'visi_publik'               => trim((string) ($this->request->getPost('visi_publik') ?? '')),
            'misi_publik'               => trim((string) ($this->request->getPost('misi_publik') ?? '')),
            'jam_pelayanan_publik'      => trim((string) ($this->request->getPost('jam_pelayanan_publik') ?? '')),
        ];

        $uploadFoto = $this->prosesUnggahMediaPublik('sambutan_foto', 'pimpinan', 800);
        if (! $uploadFoto['sukses']) {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-sambutan'))
                ->with('error', $uploadFoto['pesan'] ?? 'Gagal mengunggah foto pimpinan.');
        }
        if (! empty($uploadFoto['ada']) && ! empty($uploadFoto['nama_file'])) {
            $this->hapusBerkasMedia((string) self::ambilNilaiPengaturan('sambutan_foto', '', $db));
            $dataSimpan['sambutan_foto'] = $uploadFoto['nama_file'];
        }

        $this->simpanPasanganKunci($db, $dataSimpan, 'sambutan');

        return redirect()->to(site_url('admin/pengaturan-publik#tab-sambutan'))
            ->with('sukses', 'Kata sambutan pimpinan dan profil publik berhasil disimpan.');
    }

    public function simpanMenu()
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik'))->with('error', 'Anda tidak memiliki hak akses mengubah pengaturan.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db);

        $postMenu        = (array) ($this->request->getPost('menu') ?? []);
        $sekarang        = date('Y-m-d H:i:s');
        $indukPerluAktif = [];

        foreach ($postMenu as $idMenu => $baris) {
            $idInt = (int) $idMenu;
            if ($idInt <= 0) {
                continue;
            }

            $dataLama = $db->table('menu_portal_publik')->where('id', $idInt)->get()->getRowArray();
            if (! $dataLama) {
                continue;
            }

            $labelBaru = trim((string) ($baris['label_menu'] ?? $dataLama['label_menu']));
            if ($labelBaru === '') {
                $labelBaru = (string) $dataLama['label_menu'];
            }

            $urutanBaru  = max(1, (int) ($baris['urutan'] ?? $dataLama['urutan']));
            $aktifBaru   = (int) ($baris['aktif'] ?? 0) === 1 ? 1 : 0;
            $berandaBaru = (int) ($baris['tampil_beranda'] ?? 0) === 1 ? 1 : 0;
            $tabBaru     = (int) ($baris['buka_tab_baru'] ?? 0) === 1 ? 1 : 0;
            $urlBaru     = (int) ($dataLama['is_kustom'] ?? 0) === 1
                ? trim((string) ($baris['url_tujuan'] ?? $dataLama['url_tujuan']))
                : (string) $dataLama['url_tujuan'];

            $db->table('menu_portal_publik')->where('id', $idInt)->update([
                'label_menu'     => $labelBaru,
                'url_tujuan'     => $urlBaru !== '' ? $urlBaru : '#',
                'urutan'         => $urutanBaru,
                'aktif'          => $aktifBaru,
                'tampil_beranda' => $berandaBaru,
                'buka_tab_baru'  => $tabBaru,
                'updated_at'     => $sekarang,
            ]);

            $indukKode = trim((string) ($dataLama['induk_kode'] ?? ''));
            if ($aktifBaru === 1 && $indukKode !== '') {
                $indukPerluAktif[$indukKode] = true;
            }
        }

        foreach (array_keys($indukPerluAktif) as $kodeInduk) {
            $db->table('menu_portal_publik')
                ->where('kode_modul', $kodeInduk)
                ->update(['aktif' => 1, 'updated_at' => $sekarang]);
        }

        return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))
            ->with('sukses', 'Aktivasi menu, submenu otomatis, dan urutan tampilan portal publik berhasil disinkronkan.');
    }

    public function tambahMenuKustom()
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))->with('error', 'Anda tidak memiliki hak akses.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db);

        $labelMenu     = trim((string) ($this->request->getPost('label_menu') ?? ''));
        $urlTujuan     = trim((string) ($this->request->getPost('url_tujuan') ?? ''));
        $indukKode     = trim((string) ($this->request->getPost('induk_kode') ?? ''));
        $tampilBeranda = (int) ($this->request->getPost('tampil_beranda') ?? 0) === 1 ? 1 : 0;
        $tabBaru       = (int) ($this->request->getPost('buka_tab_baru') ?? 0) === 1 ? 1 : 0;

        if ($labelMenu === '' || $urlTujuan === '') {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))
                ->with('error', 'Label menu dan alamat URL tujuan wajib diisi.');
        }

        $maxUrutan = (int) ($db->table('menu_portal_publik')->selectMax('urutan')->get()->getRowArray()['urutan'] ?? 27);
        $kodeUnik  = 'kustom_' . date('His') . '_' . bin2hex(random_bytes(2));

        $db->table('menu_portal_publik')->insert([
            'kode_modul'     => $kodeUnik,
            'induk_kode'     => $indukKode !== '' ? $indukKode : null,
            'label_menu'     => $labelMenu,
            'url_tujuan'     => $urlTujuan,
            'ikon'           => 'globe',
            'urutan'         => $maxUrutan + 1,
            'aktif'          => 1,
            'tampil_beranda' => $tampilBeranda,
            'buka_tab_baru'  => $tabBaru,
            'is_kustom'      => 1,
            'keterangan'     => 'Tautan menu kustom tambahan',
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        if ($indukKode !== '') {
            $db->table('menu_portal_publik')->where('kode_modul', $indukKode)->update(['aktif' => 1]);
        }

        return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))
            ->with('sukses', 'Tautan menu tambahan berhasil ditambahkan ke navigasi portal publik.');
    }

    public function hapusMenu(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))->with('error', 'Anda tidak memiliki hak akses.');
        }

        $db   = Database::connect();
        $menu = $db->table('menu_portal_publik')->where('id', $id)->get()->getRowArray();
        if (! $menu || (int) ($menu['is_kustom'] ?? 0) !== 1) {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))
                ->with('error', 'Menu bawaan sistem tidak dapat dihapus, cukup nonaktifkan sakelarnya.');
        }

        $db->table('menu_portal_publik')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))
            ->with('sukses', 'Tautan menu kustom berhasil dihapus.');
    }

    public function resetMenu()
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))->with('error', 'Anda tidak memiliki hak akses.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db, true);
        self::sinkronkanMenuDefault($db, true);

        return redirect()->to(site_url('admin/pengaturan-publik#tab-menu'))
            ->with('sukses', 'Susunan menu dan submenu standar berhasil dikembalikan ke pengaturan awal.');
    }

    public function simpanStatistik()
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik'))->with('error', 'Anda tidak memiliki hak akses mengubah pengaturan.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db);

        $dataSimpan = [
            'stat_tampil_penduduk'   => (int) ($this->request->getPost('stat_tampil_penduduk') ?? 0) === 1 ? '1' : '0',
            'stat_tampil_kk'         => (int) ($this->request->getPost('stat_tampil_kk') ?? 0) === 1 ? '1' : '0',
            'stat_tampil_gender'     => (int) ($this->request->getPost('stat_tampil_gender') ?? 0) === 1 ? '1' : '0',
            'stat_tampil_dusun'      => (int) ($this->request->getPost('stat_tampil_dusun') ?? 0) === 1 ? '1' : '0',
            'stat_tampil_pendidikan' => (int) ($this->request->getPost('stat_tampil_pendidikan') ?? 0) === 1 ? '1' : '0',
            'stat_tampil_pekerjaan'  => (int) ($this->request->getPost('stat_tampil_pekerjaan') ?? 0) === 1 ? '1' : '0',
            'jumlah_berita_beranda'  => (string) max(2, min(12, (int) ($this->request->getPost('jumlah_berita_beranda') ?? 6))),
            'jumlah_umkm_beranda'    => (string) max(2, min(12, (int) ($this->request->getPost('jumlah_umkm_beranda') ?? 4))),
            'jumlah_ppid_beranda'    => (string) max(3, min(15, (int) ($this->request->getPost('jumlah_ppid_beranda') ?? 5))),
        ];

        if ($this->request->getPost('jumlah_event_beranda') !== null) {
            $dataSimpan['jumlah_event_beranda'] = (string) max(1, min(12, (int) $this->request->getPost('jumlah_event_beranda')));
        }

        $this->simpanPasanganKunci($db, $dataSimpan, 'statistik');

        return redirect()->to(site_url('admin/pengaturan-publik#tab-statistik'))
            ->with('sukses', 'Konfigurasi indikator statistik publik dan widget beranda berhasil disimpan.');
    }

    public function simpanKontak()
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik'))->with('error', 'Anda tidak memiliki hak akses mengubah pengaturan.');
        }

        $db = Database::connect();
        self::pastikanTabelPortalPublik($db);

        $rawMapsUrl   = trim((string) ($this->request->getPost('peta_embed_url') ?? ''));
        $rawMapsShare = trim((string) ($this->request->getPost('peta_share_url') ?? ''));
        $rawKoordinat = trim((string) ($this->request->getPost('peta_koordinat') ?? ''));

        if ($rawMapsUrl === '' && $rawKoordinat === '') {
            $petaEmbedSimpan = '';
            $petaShareSimpan = '';
            $petaKoorSimpan  = '';
        } else {
            $konversiPeta    = $this->konversiPetaOtomatis($rawMapsUrl, $rawKoordinat);
            $urlBersih       = $this->ekstrakUrlPeta($rawMapsUrl);
            $petaEmbedSimpan = $konversiPeta['embed_url'] !== '' ? $konversiPeta['embed_url'] : $urlBersih;

            if ($konversiPeta['share_url'] !== '') {
                $petaShareSimpan = $konversiPeta['share_url'];
            } elseif ($urlBersih !== '' && stripos($urlBersih, '/maps/embed') === false && stripos($urlBersih, 'output=embed') === false) {
                $petaShareSimpan = $urlBersih;
            } else {
                $petaShareSimpan = $rawMapsShare;
            }

            $petaKoorSimpan = $konversiPeta['koordinat'] !== '' ? $konversiPeta['koordinat'] : $this->parseKoordinatTeks($rawKoordinat);
            if ($petaKoorSimpan === '' && $rawKoordinat !== '') {
                $petaKoorSimpan = $rawKoordinat;
            }
        }

        $dataSimpan = [
            'portal_aktif'              => (int) ($this->request->getPost('portal_aktif') ?? 0) === 1 ? '1' : '0',
            'pesan_pemeliharaan_publik' => trim((string) ($this->request->getPost('pesan_pemeliharaan_publik') ?? '')),
            'kontak_alamat_publik'      => trim((string) ($this->request->getPost('kontak_alamat_publik') ?? '')),
            'kontak_telepon_publik'     => trim((string) ($this->request->getPost('kontak_telepon_publik') ?? '')),
            'kontak_whatsapp_publik'    => trim((string) ($this->request->getPost('kontak_whatsapp_publik') ?? '')),
            'kontak_email_publik'       => trim((string) ($this->request->getPost('kontak_email_publik') ?? '')),
            'peta_embed_url'            => $petaEmbedSimpan,
            'peta_share_url'            => $petaShareSimpan,
            'peta_koordinat'            => $petaKoorSimpan,
            'sosmed_facebook'           => trim((string) ($this->request->getPost('sosmed_facebook') ?? '')),
            'sosmed_instagram'          => trim((string) ($this->request->getPost('sosmed_instagram') ?? '')),
            'sosmed_youtube'            => trim((string) ($this->request->getPost('sosmed_youtube') ?? '')),
            'sosmed_tiktok'             => trim((string) ($this->request->getPost('sosmed_tiktok') ?? '')),
            'seo_meta_deskripsi'        => trim((string) ($this->request->getPost('seo_meta_deskripsi') ?? '')),
            'seo_kata_kunci'            => trim((string) ($this->request->getPost('seo_kata_kunci') ?? '')),
            'footer_deskripsi'          => trim((string) ($this->request->getPost('footer_deskripsi') ?? '')),
        ];

        $uploadOg = $this->prosesUnggahMediaPublik('og_image', 'og', 1200);
        if (! $uploadOg['sukses']) {
            return redirect()->to(site_url('admin/pengaturan-publik#tab-kontak'))
                ->with('error', $uploadOg['pesan'] ?? 'Gagal mengunggah gambar pratinjau SEO.');
        }
        if (! empty($uploadOg['ada']) && ! empty($uploadOg['nama_file'])) {
            $this->hapusBerkasMedia((string) self::ambilNilaiPengaturan('og_image', '', $db));
            $dataSimpan['og_image'] = $uploadOg['nama_file'];
        }

        $this->simpanPasanganKunci($db, $dataSimpan, 'kontak');

        return redirect()->to(site_url('admin/pengaturan-publik#tab-kontak'))
            ->with('sukses', 'Pengaturan kontak publik, peta lokasi, media sosial, SEO, dan status portal berhasil diperbarui.');
    }

    public function hapusMedia(string $kunci)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaturan-publik'))->with('error', 'Anda tidak memiliki hak akses.');
        }

        $izinkan = [
            'hero_gambar'   => '#tab-tampilan',
            'sambutan_foto' => '#tab-sambutan',
            'og_image'      => '#tab-kontak',
        ];

        if (! isset($izinkan[$kunci])) {
            return redirect()->to(site_url('admin/pengaturan-publik'))->with('error', 'Jenis media tidak valid.');
        }

        $db = Database::connect();
        $this->hapusBerkasMedia((string) self::ambilNilaiPengaturan($kunci, '', $db));
        $db->table('pengaturan_portal_publik')->where('kunci', $kunci)->update([
            'nilai'      => '',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/pengaturan-publik' . $izinkan[$kunci]))
            ->with('sukses', 'Berkas gambar berhasil dihapus.');
    }
}
