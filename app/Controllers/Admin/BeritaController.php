<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class BeritaController extends BaseController
{
    /**
     * Daftar kategori standar berita pemerintahan gampong/desa.
     */
    private function daftarKategoriStandar(): array
    {
        return [
            'Berita Gampong',
            'Pengumuman Resmi',
            'Pembangunan & Infrastruktur',
            'Kegiatan Masyarakat',
            'Pelayanan Publik',
            'Kesehatan & Posyandu',
            'Ekonomi & UMKM',
            'Pendidikan & Pemuda',
            'Keagamaan & Adat',
        ];
    }

    /**
     * Memeriksa hak akses pengguna terhadap modul berita.
     */
    private function bolehAkses(string $aksi = 'lihat'): bool
    {
        $admin = perangkat_login() ?? [];
        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }
        if (punya_akses('berita', $aksi) || punya_akses('berita', 'kelola')) {
            return true;
        }
        if ($aksi === 'lihat' && punya_akses_modul('berita')) {
            return true;
        }
        return false;
    }

    /**
     * Memastikan tabel berita tersedia beserta seluruh kolom pendukungnya.
     */
    private function pastikanTabelBerita($db): void
    {
        if (! $db->tableExists('berita')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `berita` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `judul` VARCHAR(255) NOT NULL,
                    `slug` VARCHAR(270) NOT NULL,
                    `kategori` VARCHAR(100) NOT NULL DEFAULT 'Berita Gampong',
                    `ringkasan` TEXT NULL,
                    `konten_html` LONGTEXT NOT NULL,
                    `gambar_utama` VARCHAR(255) NULL,
                    `keterangan_gambar` VARCHAR(255) NULL,
                    `banner_atas` VARCHAR(255) NULL,
                    `link_banner_atas` VARCHAR(500) NULL,
                    `banner_bawah` VARCHAR(255) NULL,
                    `link_banner_bawah` VARCHAR(500) NULL,
                    `penulis` VARCHAR(120) NOT NULL,
                    `id_penulis` INT UNSIGNED NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'terbit',
                    `unggulan` TINYINT(1) NOT NULL DEFAULT 0,
                    `izinkan_komentar` TINYINT(1) NOT NULL DEFAULT 1,
                    `tag` VARCHAR(255) NULL,
                    `dibaca` INT UNSIGNED NOT NULL DEFAULT 0,
                    `tanggal_terbit` DATETIME NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_berita_slug` (`slug`),
                    KEY `idx_berita_status` (`status`),
                    KEY `idx_berita_kategori` (`kategori`),
                    KEY `idx_berita_unggulan` (`unggulan`),
                    KEY `idx_berita_tanggal` (`tanggal_terbit`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $kolomAda = $db->getFieldNames('berita');
        $kolomWajib = [
            'kategori'          => "VARCHAR(100) NOT NULL DEFAULT 'Berita Gampong' AFTER `slug`",
            'ringkasan'         => 'TEXT NULL AFTER `kategori`',
            'konten_html'       => 'LONGTEXT NOT NULL AFTER `ringkasan`',
            'gambar_utama'      => 'VARCHAR(255) NULL AFTER `konten_html`',
            'keterangan_gambar' => 'VARCHAR(255) NULL AFTER `gambar_utama`',
            'banner_atas'       => 'VARCHAR(255) NULL AFTER `keterangan_gambar`',
            'link_banner_atas'  => 'VARCHAR(500) NULL AFTER `banner_atas`',
            'banner_bawah'      => 'VARCHAR(255) NULL AFTER `link_banner_atas`',
            'link_banner_bawah' => 'VARCHAR(500) NULL AFTER `banner_bawah`',
            'penulis'           => 'VARCHAR(120) NOT NULL AFTER `link_banner_bawah`',
            'id_penulis'        => 'INT UNSIGNED NULL AFTER `penulis`',
            'status'            => "VARCHAR(20) NOT NULL DEFAULT 'terbit' AFTER `id_penulis`",
            'unggulan'          => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`',
            'izinkan_komentar'  => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER `unggulan`',
            'tag'               => 'VARCHAR(255) NULL AFTER `izinkan_komentar`',
            'dibaca'            => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER `tag`',
            'tanggal_terbit'    => 'DATETIME NULL AFTER `dibaca`',
            'created_at'        => 'DATETIME NULL',
            'updated_at'        => 'DATETIME NULL',
        ];

        foreach ($kolomWajib as $kol => $definisi) {
            if (! in_array($kol, $kolomAda, true)) {
                $db->query("ALTER TABLE `berita` ADD COLUMN `{$kol}` {$definisi}");
            }
        }
    }

    /**
     * Membuat slug URL yang bersih dan unik.
     */
    private function buatSlugUnik($db, string $teks, int $idKecuali = 0): string
    {
        $dasar = strtolower(trim($teks));
        $dasar = (string) preg_replace('/[^a-z0-9\s-]/', '', $dasar);
        $dasar = (string) preg_replace('/[\s-]+/', '-', $dasar);
        $dasar = trim($dasar, '-');

        if ($dasar === '') {
            $dasar = 'berita-' . date('YmdHis');
        }

        $dasar = substr($dasar, 0, 230);
        $slug  = $dasar;
        $urut  = 2;

        while (true) {
            $builder = $db->table('berita')->where('slug', $slug);
            if ($idKecuali > 0) {
                $builder->where('id !=', $idKecuali);
            }
            if ($builder->countAllResults() === 0) {
                break;
            }
            $slug = $dasar . '-' . $urut;
            $urut++;
        }

        return $slug;
    }

    /**
     * Memastikan direktori unggahan berita tersedia.
     */
    private function pastikanFolderUpload(string $subFolder = ''): string
    {
        $path = rtrim(FCPATH . 'uploads/berita/' . trim($subFolder, '/'), '/') . '/';
        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }
        return $path;
    }

    /**
     * Menyimpan file gambar dari input multipart atau hasil crop base64.
     */
    private function simpanGambarUpload(string $namaFieldFile, string $namaFieldCropped, string $awalanNama): ?string
    {
        $folderTujuan = $this->pastikanFolderUpload();
        $dataCropped  = trim((string) ($this->request->getPost($namaFieldCropped) ?? ''));

        // 1. Prioritaskan data base64 hasil crop jika tersedia
        if ($dataCropped !== '' && preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,(.+)$/i', $dataCropped, $cocok)) {
            $ekstensi = strtolower($cocok[1]) === 'jpeg' ? 'jpg' : strtolower($cocok[1]);
            $biner    = base64_decode($cocok[2], true);

            if ($biner !== false && strlen($biner) > 100) {
                $namaFile = $awalanNama . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ekstensi;
                if (file_put_contents($folderTujuan . $namaFile, $biner) !== false) {
                    return $namaFile;
                }
            }
        }

        // 2. Cadangan: file upload standar
        $file = $this->request->getFile($namaFieldFile);
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $mimeDiizinkan = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $mimeAktual    = (string) $file->getMimeType();
            if (! in_array($mimeAktual, $mimeDiizinkan, true)) {
                return null;
            }

            $eks      = strtolower((string) $file->getExtension()) ?: 'jpg';
            $namaFile = $awalanNama . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $eks;
            $file->move($folderTujuan, $namaFile);
            return $namaFile;
        }

        return null;
    }

    /**
     * Menghapus file lama secara aman.
     */
    private function hapusFileLama(?string $namaFile): void
    {
        $bersih = basename(trim((string) $namaFile));
        if ($bersih === '') {
            return;
        }
        $lokasi = FCPATH . 'uploads/berita/' . $bersih;
        if (is_file($lokasi)) {
            @unlink($lokasi);
        }
    }

    /**
     * Halaman daftar seluruh berita & informasi.
     */
    public function index()
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Berita.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $sebutanDesa    = pengaturan_desa('sebutan_desa', 'Gampong');
        $filterStatus   = trim((string) ($this->request->getGet('status') ?? 'semua'));
        $filterKategori = trim((string) ($this->request->getGet('kategori') ?? 'semua'));
        $kataKunci      = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('berita');

        if (in_array($filterStatus, ['terbit', 'draft', 'arsip'], true)) {
            $builder->where('status', $filterStatus);
        }

        if ($filterKategori !== '' && $filterKategori !== 'semua') {
            $builder->where('kategori', $filterKategori);
        }

        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('judul', $kataKunci)
                ->orLike('ringkasan', $kataKunci)
                ->orLike('penulis', $kataKunci)
                ->orLike('tag', $kataKunci)
                ->groupEnd();
        }

        $daftarBerita = $builder
            ->orderBy('unggulan', 'DESC')
            ->orderBy('tanggal_terbit', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $semuaBerita   = $db->table('berita')->select('status, unggulan, dibaca')->get()->getResultArray();
        $totalBerita   = count($semuaBerita);
        $jumlahTerbit  = 0;
        $jumlahDraft   = 0;
        $jumlahHeadline = 0;
        $totalDibaca   = 0;

        foreach ($semuaBerita as $row) {
            if (($row['status'] ?? '') === 'terbit') {
                $jumlahTerbit++;
            } elseif (($row['status'] ?? '') === 'draft') {
                $jumlahDraft++;
            }
            if ((int) ($row['unggulan'] ?? 0) === 1) {
                $jumlahHeadline++;
            }
            $totalDibaca += (int) ($row['dibaca'] ?? 0);
        }

        return view('admin/berita/index', [
            'judul_halaman'  => 'Manajemen Berita ' . $sebutanDesa,
            'sebutanDesa'    => $sebutanDesa,
            'daftarBerita'   => $daftarBerita,
            'daftarKategori' => $this->daftarKategoriStandar(),
            'filterStatus'   => $filterStatus,
            'filterKategori' => $filterKategori,
            'kataKunci'      => $kataKunci,
            'ringkasan'      => [
                'total'        => $totalBerita,
                'terbit'       => $jumlahTerbit,
                'draft'        => $jumlahDraft,
                'headline'     => $jumlahHeadline,
                'total_dibaca' => $totalDibaca,
            ],
            'bolehTambah'    => $this->bolehAkses('tambah'),
            'bolehUbah'      => $this->bolehAkses('ubah'),
            'bolehHapus'     => $this->bolehAkses('hapus'),
        ]);
    }

    /**
     * Halaman form tulis berita baru.
     */
    public function tambah()
    {
        if (! $this->bolehAkses('tambah')) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Anda tidak memiliki hak akses menambah berita.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');

        return view('admin/berita/form', [
            'judul_halaman'  => 'Tulis Berita Baru',
            'sebutanDesa'    => $sebutanDesa,
            'berita'         => null,
            'daftarKategori' => $this->daftarKategoriStandar(),
            'adminLogin'     => perangkat_login() ?? [],
        ]);
    }

    /**
     * Halaman form ubah berita.
     */
    public function ubah(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Anda tidak memiliki hak akses mengubah berita.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $berita = $db->table('berita')->where('id', $id)->get()->getRowArray();
        if (! $berita) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Data berita tidak ditemukan.');
        }

        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');

        return view('admin/berita/form', [
            'judul_halaman'  => 'Ubah Berita',
            'sebutanDesa'    => $sebutanDesa,
            'berita'         => $berita,
            'daftarKategori' => $this->daftarKategoriStandar(),
            'adminLogin'     => perangkat_login() ?? [],
        ]);
    }

    /**
     * Menyimpan berita baru ke database.
     */
    public function simpan()
    {
        if (! $this->bolehAkses('tambah')) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Anda tidak memiliki hak akses menambah berita.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $adminLogin = perangkat_login() ?? [];
        $judul      = trim((string) ($this->request->getPost('judul') ?? ''));
        $slugInput  = trim((string) ($this->request->getPost('slug') ?? ''));
        $kategori   = trim((string) ($this->request->getPost('kategori') ?? 'Berita Gampong'));
        $ringkasan  = trim((string) ($this->request->getPost('ringkasan') ?? ''));
        $kontenHtml = (string) ($this->request->getPost('konten_html') ?? '');
        $ketGambar  = trim((string) ($this->request->getPost('keterangan_gambar') ?? ''));
        $linkAtas   = trim((string) ($this->request->getPost('link_banner_atas') ?? ''));
        $linkBawah  = trim((string) ($this->request->getPost('link_banner_bawah') ?? ''));
        $penulis    = trim((string) ($this->request->getPost('penulis') ?? ($adminLogin['nama_lengkap'] ?? 'Admin')));
        $status     = trim((string) ($this->request->getPost('status') ?? 'terbit'));
        $unggulan   = (int) ($this->request->getPost('unggulan') ?? 0) === 1 ? 1 : 0;
        $komentar   = (int) ($this->request->getPost('izinkan_komentar') ?? 0) === 1 ? 1 : 0;
        $tag        = trim((string) ($this->request->getPost('tag') ?? ''));
        $tglTerbit  = trim((string) ($this->request->getPost('tanggal_terbit') ?? ''));

        if ($judul === '') {
            return redirect()->back()->withInput()->with('error', 'Judul berita wajib diisi.');
        }

        if (trim(strip_tags($kontenHtml, '<img><iframe><video><audio><hr><table>')) === '') {
            return redirect()->back()->withInput()->with('error', 'Isi konten berita tidak boleh kosong.');
        }

        if (! in_array($status, ['terbit', 'draft', 'arsip'], true)) {
            $status = 'terbit';
        }

        if ($ringkasan === '') {
            $teksPolos = trim((string) preg_replace('/\s+/', ' ', strip_tags($kontenHtml)));
            $ringkasan = mb_substr($teksPolos, 0, 220, 'UTF-8') . (mb_strlen($teksPolos, 'UTF-8') > 220 ? '...' : '');
        }

        $slug        = $this->buatSlugUnik($db, $slugInput !== '' ? $slugInput : $judul);
        $gambarUtama = $this->simpanGambarUpload('gambar_utama', 'gambar_utama_cropped', 'cover');
        $bannerAtas  = $this->simpanGambarUpload('banner_atas', 'banner_atas_cropped', 'banner_atas');
        $bannerBawah = $this->simpanGambarUpload('banner_bawah', 'banner_bawah_cropped', 'banner_bawah');

        $waktuTerbit = $tglTerbit !== ''
            ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $tglTerbit)))
            : date('Y-m-d H:i:s');

        $sekarang = date('Y-m-d H:i:s');

        $db->table('berita')->insert([
            'judul'             => $judul,
            'slug'              => $slug,
            'kategori'          => $kategori !== '' ? $kategori : 'Berita Gampong',
            'ringkasan'         => $ringkasan,
            'konten_html'       => $kontenHtml,
            'gambar_utama'      => $gambarUtama,
            'keterangan_gambar' => $ketGambar !== '' ? $ketGambar : null,
            'banner_atas'       => $bannerAtas,
            'link_banner_atas'  => $linkAtas !== '' ? $linkAtas : null,
            'banner_bawah'      => $bannerBawah,
            'link_banner_bawah' => $linkBawah !== '' ? $linkBawah : null,
            'penulis'           => $penulis !== '' ? $penulis : 'Admin',
            'id_penulis'        => ! empty($adminLogin['id']) ? (int) $adminLogin['id'] : null,
            'status'            => $status,
            'unggulan'          => $unggulan,
            'izinkan_komentar'  => $komentar,
            'tag'               => $tag !== '' ? $tag : null,
            'dibaca'            => 0,
            'tanggal_terbit'    => $waktuTerbit,
            'created_at'        => $sekarang,
            'updated_at'        => $sekarang,
        ]);

        return redirect()->to(site_url('admin/berita'))
            ->with('sukses', 'Berita "' . $judul . '" berhasil disimpan.');
    }

    /**
     * Memperbarui berita yang sudah ada.
     */
    public function perbarui(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Anda tidak memiliki hak akses mengubah berita.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $beritaLama = $db->table('berita')->where('id', $id)->get()->getRowArray();
        if (! $beritaLama) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Data berita tidak ditemukan.');
        }

        $judul      = trim((string) ($this->request->getPost('judul') ?? ''));
        $slugInput  = trim((string) ($this->request->getPost('slug') ?? ''));
        $kategori   = trim((string) ($this->request->getPost('kategori') ?? 'Berita Gampong'));
        $ringkasan  = trim((string) ($this->request->getPost('ringkasan') ?? ''));
        $kontenHtml = (string) ($this->request->getPost('konten_html') ?? '');
        $ketGambar  = trim((string) ($this->request->getPost('keterangan_gambar') ?? ''));
        $linkAtas   = trim((string) ($this->request->getPost('link_banner_atas') ?? ''));
        $linkBawah  = trim((string) ($this->request->getPost('link_banner_bawah') ?? ''));
        $penulis    = trim((string) ($this->request->getPost('penulis') ?? ($beritaLama['penulis'] ?? 'Admin')));
        $status     = trim((string) ($this->request->getPost('status') ?? 'terbit'));
        $unggulan   = (int) ($this->request->getPost('unggulan') ?? 0) === 1 ? 1 : 0;
        $komentar   = (int) ($this->request->getPost('izinkan_komentar') ?? 0) === 1 ? 1 : 0;
        $tag        = trim((string) ($this->request->getPost('tag') ?? ''));
        $tglTerbit  = trim((string) ($this->request->getPost('tanggal_terbit') ?? ''));

        if ($judul === '') {
            return redirect()->back()->withInput()->with('error', 'Judul berita wajib diisi.');
        }

        if (trim(strip_tags($kontenHtml, '<img><iframe><video><audio><hr><table>')) === '') {
            return redirect()->back()->withInput()->with('error', 'Isi konten berita tidak boleh kosong.');
        }

        if (! in_array($status, ['terbit', 'draft', 'arsip'], true)) {
            $status = 'terbit';
        }

        if ($ringkasan === '') {
            $teksPolos = trim((string) preg_replace('/\s+/', ' ', strip_tags($kontenHtml)));
            $ringkasan = mb_substr($teksPolos, 0, 220, 'UTF-8') . (mb_strlen($teksPolos, 'UTF-8') > 220 ? '...' : '');
        }

        $slug = $this->buatSlugUnik($db, $slugInput !== '' ? $slugInput : $judul, $id);

        // Kelola gambar utama
        $gambarUtama = $beritaLama['gambar_utama'] ?? null;
        if ((int) ($this->request->getPost('hapus_gambar_utama') ?? 0) === 1) {
            $this->hapusFileLama($gambarUtama);
            $gambarUtama = null;
        }
        $gambarUtamaBaru = $this->simpanGambarUpload('gambar_utama', 'gambar_utama_cropped', 'cover');
        if ($gambarUtamaBaru !== null) {
            $this->hapusFileLama($gambarUtama);
            $gambarUtama = $gambarUtamaBaru;
        }

        // Kelola banner atas
        $bannerAtas = $beritaLama['banner_atas'] ?? null;
        if ((int) ($this->request->getPost('hapus_banner_atas') ?? 0) === 1) {
            $this->hapusFileLama($bannerAtas);
            $bannerAtas = null;
        }
        $bannerAtasBaru = $this->simpanGambarUpload('banner_atas', 'banner_atas_cropped', 'banner_atas');
        if ($bannerAtasBaru !== null) {
            $this->hapusFileLama($bannerAtas);
            $bannerAtas = $bannerAtasBaru;
        }

        // Kelola banner bawah / iklan
        $bannerBawah = $beritaLama['banner_bawah'] ?? null;
        if ((int) ($this->request->getPost('hapus_banner_bawah') ?? 0) === 1) {
            $this->hapusFileLama($bannerBawah);
            $bannerBawah = null;
        }
        $bannerBawahBaru = $this->simpanGambarUpload('banner_bawah', 'banner_bawah_cropped', 'banner_bawah');
        if ($bannerBawahBaru !== null) {
            $this->hapusFileLama($bannerBawah);
            $bannerBawah = $bannerBawahBaru;
        }

        $waktuTerbit = $tglTerbit !== ''
            ? date('Y-m-d H:i:s', strtotime(str_replace('T', ' ', $tglTerbit)))
            : ($beritaLama['tanggal_terbit'] ?? date('Y-m-d H:i:s'));

        $db->table('berita')->where('id', $id)->update([
            'judul'             => $judul,
            'slug'              => $slug,
            'kategori'          => $kategori !== '' ? $kategori : 'Berita Gampong',
            'ringkasan'         => $ringkasan,
            'konten_html'       => $kontenHtml,
            'gambar_utama'      => $gambarUtama,
            'keterangan_gambar' => $ketGambar !== '' ? $ketGambar : null,
            'banner_atas'       => $bannerAtas,
            'link_banner_atas'  => $linkAtas !== '' ? $linkAtas : null,
            'banner_bawah'      => $bannerBawah,
            'link_banner_bawah' => $linkBawah !== '' ? $linkBawah : null,
            'penulis'           => $penulis !== '' ? $penulis : 'Admin',
            'status'            => $status,
            'unggulan'          => $unggulan,
            'izinkan_komentar'  => $komentar,
            'tag'               => $tag !== '' ? $tag : null,
            'tanggal_terbit'    => $waktuTerbit,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/berita'))
            ->with('sukses', 'Berita "' . $judul . '" berhasil diperbarui.');
    }

    /**
     * Endpoint AJAX untuk mengunggah gambar, banner, atau materi iklan hasil crop ke dalam editor HTML.
     */
    public function uploadMedia()
    {
        if (! $this->bolehAkses('tambah') && ! $this->bolehAkses('ubah')) {
            return $this->response->setStatusCode(403)->setJSON([
                'sukses'     => false,
                'pesan'      => 'Anda tidak memiliki izin mengunggah media berita.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        $jenis = preg_replace('/[^a-z0-9_-]/i', '', (string) ($this->request->getPost('jenis_media') ?? 'media')) ?: 'media';
        $folderKonten = $this->pastikanFolderUpload('konten');
        $namaFileSimpan = null;

        $dataCropped = trim((string) ($this->request->getPost('image_base64') ?? ''));
        if ($dataCropped !== '' && preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,(.+)$/i', $dataCropped, $cocok)) {
            $eks   = strtolower($cocok[1]) === 'jpeg' ? 'jpg' : strtolower($cocok[1]);
            $biner = base64_decode($cocok[2], true);

            if ($biner !== false && strlen($biner) > 100) {
                $namaFile = $jenis . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $eks;
                if (file_put_contents($folderKonten . $namaFile, $biner) !== false) {
                    $namaFileSimpan = $namaFile;
                }
            }
        }

        if ($namaFileSimpan === null) {
            $file = $this->request->getFile('file_media');
            if ($file && $file->isValid() && ! $file->hasMoved()) {
                $mimeDiizinkan = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                if (in_array((string) $file->getMimeType(), $mimeDiizinkan, true)) {
                    $eks      = strtolower((string) $file->getExtension()) ?: 'jpg';
                    $namaFile = $jenis . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $eks;
                    $file->move($folderKonten, $namaFile);
                    $namaFileSimpan = $namaFile;
                }
            }
        }

        if ($namaFileSimpan === null) {
            return $this->response->setStatusCode(422)->setJSON([
                'sukses'     => false,
                'pesan'      => 'Gagal memproses gambar. Pastikan format file adalah JPG, PNG, WEBP, atau GIF.',
                'csrf_token' => csrf_token(),
                'csrf_hash'  => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'sukses'     => true,
            'url'        => base_url('uploads/berita/konten/' . $namaFileSimpan),
            'nama_file'  => $namaFileSimpan,
            'csrf_token' => csrf_token(),
            'csrf_hash'  => csrf_hash(),
        ]);
    }

    /**
     * Mengubah status publikasi berita secara cepat (Terbit / Draft).
     */
    public function toggleStatus(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Anda tidak memiliki hak akses mengubah status berita.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $berita = $db->table('berita')->where('id', $id)->get()->getRowArray();
        if (! $berita) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Data berita tidak ditemukan.');
        }

        $statusBaru = ($berita['status'] ?? 'draft') === 'terbit' ? 'draft' : 'terbit';
        $db->table('berita')->where('id', $id)->update([
            'status'     => $statusBaru,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/berita'))
            ->with('sukses', 'Status berita "' . $berita['judul'] . '" diubah menjadi ' . ($statusBaru === 'terbit' ? 'Terbit' : 'Draft') . '.');
    }

    /**
     * Menandai atau melepas berita sebagai Headline / Unggulan.
     */
    public function toggleUnggulan(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Anda tidak memiliki hak akses mengubah status unggulan.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $berita = $db->table('berita')->where('id', $id)->get()->getRowArray();
        if (! $berita) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Data berita tidak ditemukan.');
        }

        $nilaiBaru = (int) ($berita['unggulan'] ?? 0) === 1 ? 0 : 1;
        $db->table('berita')->where('id', $id)->update([
            'unggulan'   => $nilaiBaru,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/berita'))
            ->with('sukses', $nilaiBaru === 1 ? 'Berita ditandai sebagai Headline Unggulan.' : 'Berita dilepas dari Headline Unggulan.');
    }

    /**
     * Menghapus berita beserta berkas gambar terkait.
     */
    public function hapus(int $id)
    {
        if (! $this->bolehAkses('hapus')) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Anda tidak memiliki hak akses menghapus berita.');
        }

        $db = Database::connect();
        $this->pastikanTabelBerita($db);

        $berita = $db->table('berita')->where('id', $id)->get()->getRowArray();
        if (! $berita) {
            return redirect()->to(site_url('admin/berita'))->with('error', 'Data berita tidak ditemukan.');
        }

        $this->hapusFileLama($berita['gambar_utama'] ?? null);
        $this->hapusFileLama($berita['banner_atas'] ?? null);
        $this->hapusFileLama($berita['banner_bawah'] ?? null);

        $db->table('berita')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/berita'))
            ->with('sukses', 'Berita "' . $berita['judul'] . '" berhasil dihapus.');
    }
}
