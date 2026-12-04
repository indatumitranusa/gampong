<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\UmkmModel;
use CodeIgniter\Database\BaseConnection;

class UmkmController extends BaseController
{
    protected BaseConnection $db;
    protected UmkmModel $umkmModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->pastikanTabelUmkm();
        $this->umkmModel = new UmkmModel();
    }

    private function pastikanTabelUmkm(): void
    {
        if (! $this->db->tableExists('umkm')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `umkm` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_penduduk` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_dusun` INT(11) UNSIGNED NULL DEFAULT NULL,
                `nama_usaha` VARCHAR(150) NOT NULL,
                `kategori_usaha` VARCHAR(60) NOT NULL DEFAULT 'Kuliner & Makanan',
                `nama_pemilik` VARCHAR(120) NOT NULL,
                `nik_pemilik` VARCHAR(20) NULL DEFAULT NULL,
                `no_hp` VARCHAR(25) NULL DEFAULT NULL,
                `alamat_usaha` TEXT NULL DEFAULT NULL,
                `produk_utama` VARCHAR(255) NULL DEFAULT NULL,
                `kisaran_harga` VARCHAR(80) NULL DEFAULT NULL,
                `izin_usaha` VARCHAR(80) NULL DEFAULT NULL,
                `foto_usaha` VARCHAR(255) NULL DEFAULT NULL,
                `deskripsi` TEXT NULL DEFAULT NULL,
                `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
                `tampil_publik` TINYINT(1) NOT NULL DEFAULT 1,
                `dibuat_oleh` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `id_penduduk` (`id_penduduk`),
                KEY `id_dusun` (`id_dusun`),
                KEY `kategori_status` (`kategori_usaha`, `status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
    }

    private function cekIzin(string $aksi = 'lihat'): bool
    {
        if (! function_exists('punya_akses')) {
            return true;
        }

        if ($aksi === 'lihat') {
            return punya_akses('umkm', 'lihat')
                || punya_akses('umkm', 'kelola')
                || punya_akses('umkm', 'tambah')
                || punya_akses('umkm', 'ubah');
        }

        return punya_akses('umkm', 'kelola')
            || punya_akses('umkm', $aksi)
            || punya_akses('umkm', 'tambah')
            || punya_akses('umkm', 'ubah')
            || punya_akses('umkm', 'hapus');
    }

    public function index()
    {
        if (! $this->cekIzin('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ke modul UMKM ditolak.');
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        $perPage      = in_array((int) $this->request->getGet('per_page'), [10, 25, 50, 100], true)
            ? (int) $this->request->getGet('per_page')
            : 25;
        $halamanAktif = max(1, (int) ($this->request->getGet('page') ?? 1));

        $filter = [
            'q'        => trim((string) $this->request->getGet('q')),
            'kategori' => trim((string) $this->request->getGet('kategori')),
            'dusun'    => trim((string) $this->request->getGet('dusun')),
            'status'   => trim((string) $this->request->getGet('status')),
            'publik'   => trim((string) $this->request->getGet('publik')),
        ];

        $builder   = $this->umkmModel->buildQueryLengkap($filter, $terkunciDusun);
        $totalData = (int) $builder->countAllResults(false);
        $offset    = ($halamanAktif - 1) * $perPage;

        $daftarUmkm  = $builder->limit($perPage, $offset)->get()->getResultArray();
        $statistik   = $this->umkmModel->getStatistik($terkunciDusun);
        $daftarDusun = $this->ambilDaftarDusun();

        return view('admin/umkm/index', [
            'judul_halaman'  => 'Data UMKM Gampong',
            'daftarUmkm'     => $daftarUmkm,
            'daftarKategori' => UmkmModel::DAFTAR_KATEGORI,
            'daftarDusun'    => $daftarDusun,
            'statistik'      => $statistik,
            'filter'         => $filter,
            'perPage'        => $perPage,
            'halamanAktif'   => $halamanAktif,
            'totalData'      => $totalData,
            'totalHalaman'   => max(1, (int) ceil($totalData / $perPage)),
            'terkunciDusun'  => $terkunciDusun,
            'bisaKelola'     => $this->cekIzin('kelola'),
        ]);
    }

    public function tambah()
    {
        if (! $this->cekIzin('tambah')) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Akses tambah UMKM ditolak.');
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        return view('admin/umkm/form', [
            'judul_halaman'  => 'Tambah Data UMKM',
            'mode'           => 'tambah',
            'umkm'           => null,
            'daftarKategori' => UmkmModel::DAFTAR_KATEGORI,
            'daftarDusun'    => $this->ambilDaftarDusun(),
            'terkunciDusun'  => $terkunciDusun,
        ]);
    }

    public function simpan()
    {
        if (! $this->cekIzin('tambah')) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Akses simpan UMKM ditolak.');
        }

        $aturan = [
            'nama_usaha'     => 'required|min_length[2]|max_length[150]',
            'kategori_usaha' => 'required|max_length[60]',
            'nama_pemilik'   => 'required|min_length[2]|max_length[120]',
            'status'         => 'required|in_list[aktif,nonaktif]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        $idDusun    = $terkunciDusun ?: ((int) $this->request->getPost('id_dusun') ?: null);
        $idPenduduk = (int) $this->request->getPost('id_penduduk') ?: null;

        $namaFoto = $this->prosesUploadFoto(null);
        if ($namaFoto === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar harus JPG/PNG/WEBP dengan ukuran maksimal 10 MB.');
        }

        $this->umkmModel->insert([
            'id_penduduk'    => $idPenduduk,
            'id_dusun'       => $idDusun,
            'nama_usaha'     => trim((string) $this->request->getPost('nama_usaha')),
            'kategori_usaha' => trim((string) $this->request->getPost('kategori_usaha')),
            'nama_pemilik'   => trim((string) $this->request->getPost('nama_pemilik')),
            'nik_pemilik'    => preg_replace('/[^0-9]/', '', (string) $this->request->getPost('nik_pemilik')) ?: null,
            'no_hp'          => trim((string) $this->request->getPost('no_hp')) ?: null,
            'alamat_usaha'   => trim((string) $this->request->getPost('alamat_usaha')) ?: null,
            'produk_utama'   => trim((string) $this->request->getPost('produk_utama')) ?: null,
            'kisaran_harga'  => trim((string) $this->request->getPost('kisaran_harga')) ?: null,
            'izin_usaha'     => trim((string) $this->request->getPost('izin_usaha')) ?: null,
            'foto_usaha'     => $namaFoto,
            'deskripsi'      => trim((string) $this->request->getPost('deskripsi')) ?: null,
            'status'         => trim((string) $this->request->getPost('status')),
            'tampil_publik'  => $this->request->getPost('tampil_publik') ? 1 : 0,
            'dibuat_oleh'    => (int) ($admin['id'] ?? 0) ?: null,
        ]);

        return redirect()->to(site_url('admin/umkm'))->with('sukses', 'Data UMKM berhasil ditambahkan.');
    }

    public function ubah(int $id)
    {
        if (! $this->cekIzin('ubah')) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Akses ubah UMKM ditolak.');
        }

        $umkm = $this->umkmModel->find($id);
        if (! $umkm) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tidak ditemukan.');
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        if ($terkunciDusun && (int) ($umkm['id_dusun'] ?? 0) !== $terkunciDusun) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tersebut berada di luar wilayah dusun Anda.');
        }

        return view('admin/umkm/form', [
            'judul_halaman'  => 'Ubah Data UMKM',
            'mode'           => 'ubah',
            'umkm'           => $umkm,
            'daftarKategori' => UmkmModel::DAFTAR_KATEGORI,
            'daftarDusun'    => $this->ambilDaftarDusun(),
            'terkunciDusun'  => $terkunciDusun,
        ]);
    }

    public function perbarui(int $id)
    {
        if (! $this->cekIzin('ubah')) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Akses perbarui UMKM ditolak.');
        }

        $umkm = $this->umkmModel->find($id);
        if (! $umkm) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tidak ditemukan.');
        }

        $aturan = [
            'nama_usaha'     => 'required|min_length[2]|max_length[150]',
            'kategori_usaha' => 'required|max_length[60]',
            'nama_pemilik'   => 'required|min_length[2]|max_length[120]',
            'status'         => 'required|in_list[aktif,nonaktif]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        if ($terkunciDusun && (int) ($umkm['id_dusun'] ?? 0) !== $terkunciDusun) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tersebut berada di luar wilayah dusun Anda.');
        }

        $idDusun    = $terkunciDusun ?: ((int) $this->request->getPost('id_dusun') ?: null);
        $idPenduduk = (int) $this->request->getPost('id_penduduk') ?: null;

        $fotoLama     = $umkm['foto_usaha'] ?? null;
        $namaFotoBaru = $this->prosesUploadFoto($fotoLama);
        if ($namaFotoBaru === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar harus JPG/PNG/WEBP dengan ukuran maksimal 10 MB.');
        }

        $fotoFinal = $fotoLama;
        if ($namaFotoBaru !== null) {
            // Gambar baru terkompres sudah tersimpan & file lama otomatis dihapus di prosesUploadFoto()
            $fotoFinal = $namaFotoBaru;
        } elseif ($this->request->getPost('hapus_foto') === '1') {
            $this->hapusFileFoto($fotoLama);
            $fotoFinal = null;
        }

        $this->umkmModel->update($id, [
            'id_penduduk'    => $idPenduduk,
            'id_dusun'       => $idDusun,
            'nama_usaha'     => trim((string) $this->request->getPost('nama_usaha')),
            'kategori_usaha' => trim((string) $this->request->getPost('kategori_usaha')),
            'nama_pemilik'   => trim((string) $this->request->getPost('nama_pemilik')),
            'nik_pemilik'    => preg_replace('/[^0-9]/', '', (string) $this->request->getPost('nik_pemilik')) ?: null,
            'no_hp'          => trim((string) $this->request->getPost('no_hp')) ?: null,
            'alamat_usaha'   => trim((string) $this->request->getPost('alamat_usaha')) ?: null,
            'produk_utama'   => trim((string) $this->request->getPost('produk_utama')) ?: null,
            'kisaran_harga'  => trim((string) $this->request->getPost('kisaran_harga')) ?: null,
            'izin_usaha'     => trim((string) $this->request->getPost('izin_usaha')) ?: null,
            'foto_usaha'     => $fotoFinal,
            'deskripsi'      => trim((string) $this->request->getPost('deskripsi')) ?: null,
            'status'         => trim((string) $this->request->getPost('status')),
            'tampil_publik'  => $this->request->getPost('tampil_publik') ? 1 : 0,
        ]);

        return redirect()->to(site_url('admin/umkm'))->with('sukses', 'Perubahan data UMKM berhasil disimpan.');
    }

    public function toggleStatus(int $id)
    {
        if (! $this->cekIzin('ubah')) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Akses ubah status UMKM ditolak.');
        }

        $umkm = $this->umkmModel->find($id);
        if (! $umkm) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tidak ditemukan.');
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        if ($terkunciDusun && (int) ($umkm['id_dusun'] ?? 0) !== $terkunciDusun) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tersebut berada di luar wilayah dusun Anda.');
        }

        $statusBaru = ($umkm['status'] ?? 'aktif') === 'aktif' ? 'nonaktif' : 'aktif';
        $this->umkmModel->update($id, ['status' => $statusBaru]);

        $redirectQuery = ltrim(trim((string) $this->request->getPost('redirect_query')), '?');
        $urlKembali    = site_url('admin/umkm') . ($redirectQuery !== '' ? '?' . $redirectQuery : '');

        return redirect()->to($urlKembali)->with('sukses', 'Status usaha "' . $umkm['nama_usaha'] . '" diubah menjadi ' . strtoupper($statusBaru) . '.');
    }

    public function togglePublik(int $id)
    {
        if (! $this->cekIzin('ubah')) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Akses ubah publikasi UMKM ditolak.');
        }

        $umkm = $this->umkmModel->find($id);
        if (! $umkm) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tidak ditemukan.');
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        if ($terkunciDusun && (int) ($umkm['id_dusun'] ?? 0) !== $terkunciDusun) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tersebut berada di luar wilayah dusun Anda.');
        }

        $publikBaru = ! empty($umkm['tampil_publik']) ? 0 : 1;
        $this->umkmModel->update($id, ['tampil_publik' => $publikBaru]);

        $redirectQuery = ltrim(trim((string) $this->request->getPost('redirect_query')), '?');
        $urlKembali    = site_url('admin/umkm') . ($redirectQuery !== '' ? '?' . $redirectQuery : '');
        $ket           = $publikBaru === 1 ? 'ditampilkan di Portal Publik' : 'disembunyikan dari Portal Publik';

        return redirect()->to($urlKembali)->with('sukses', 'UMKM "' . $umkm['nama_usaha'] . '" ' . $ket . '.');
    }

    public function hapus(int $id)
    {
        if (! $this->cekIzin('hapus')) {
            return redirect()->to(site_url('admin/umkm'))->with('error', 'Akses hapus UMKM ditolak.');
        }

        $umkm = $this->umkmModel->find($id);
        if ($umkm) {
            $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
            $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
                ? (int) ($admin['id_dusun'] ?? 0)
                : null;

            if ($terkunciDusun && (int) ($umkm['id_dusun'] ?? 0) !== $terkunciDusun) {
                return redirect()->to(site_url('admin/umkm'))->with('error', 'Data UMKM tersebut berada di luar wilayah dusun Anda.');
            }

            $this->hapusFileFoto($umkm['foto_usaha'] ?? null);
            $this->umkmModel->delete($id);
        }

        return redirect()->to(site_url('admin/umkm'))->with('sukses', 'Data UMKM berhasil dihapus.');
    }

    public function cetak()
    {
        if (! $this->cekIzin('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses laporan UMKM ditolak.');
        }

        return $this->renderLaporan(false);
    }

    public function eksporExcel()
    {
        if (! $this->cekIzin('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ekspor UMKM ditolak.');
        }

        $namaFile = 'Laporan_Data_UMKM_' . date('Ymd_His') . '.xls';
        $this->response->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"');
        $this->response->setHeader('Pragma', 'no-cache');
        $this->response->setHeader('Expires', '0');

        return $this->renderLaporan(true);
    }

    private function renderLaporan(bool $modeExcel)
    {
        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $terkunciDusun = (function_exists('filter_dusun_aktif') && filter_dusun_aktif())
            ? (int) ($admin['id_dusun'] ?? 0)
            : null;

        $filter = [
            'q'        => trim((string) $this->request->getGet('q')),
            'kategori' => trim((string) $this->request->getGet('kategori')),
            'dusun'    => trim((string) $this->request->getGet('dusun')),
            'status'   => trim((string) $this->request->getGet('status')),
            'publik'   => trim((string) $this->request->getGet('publik')),
        ];

        $daftarUmkm  = $this->umkmModel->buildQueryLengkap($filter, $terkunciDusun)->get()->getResultArray();
        $sebutanDesa = function_exists('pengaturan_desa') ? pengaturan_desa('sebutan_desa', 'Gampong') : 'Gampong';

        $namaDusunFilter = '';
        $idDusunCek      = $terkunciDusun ?: (int) ($filter['dusun'] ?? 0);
        if ($idDusunCek > 0) {
            foreach ($this->ambilDaftarDusun() as $dsn) {
                if ((int) ($dsn['id'] ?? 0) === $idDusunCek) {
                    $namaDusunFilter = (string) ($dsn['nama_dusun'] ?? '');
                    break;
                }
            }
        }

        return view('admin/umkm/cetak', [
            'modeExcel'       => $modeExcel,
            'daftarUmkm'      => $daftarUmkm,
            'filter'          => $filter,
            'namaDusunFilter' => $namaDusunFilter,
            'sebutanDesa'     => $sebutanDesa,
            'namaDesa'        => function_exists('pengaturan_desa') ? pengaturan_desa('nama_desa', '') : '',
            'kecamatan'       => function_exists('pengaturan_desa') ? pengaturan_desa('kecamatan', '') : '',
            'kabupaten'       => function_exists('pengaturan_desa') ? pengaturan_desa('kabupaten', '') : '',
            'sebutanKades'    => function_exists('pengaturan_desa') ? pengaturan_desa('sebutan_kepala_desa', 'Keuchik') : 'Keuchik',
            'namaKades'       => function_exists('pengaturan_desa') ? pengaturan_desa('nama_kepala_desa', '.........................') : '.........................',
            'sebutanSekdes'   => function_exists('pengaturan_desa')
                ? pengaturan_desa('sebutan_sekretaris_desa', pengaturan_desa('sebutan_sekdes', 'Sekretaris ' . $sebutanDesa))
                : 'Sekretaris ' . $sebutanDesa,
            'namaSekdes'      => function_exists('pengaturan_desa') ? pengaturan_desa('nama_sekretaris_desa', '.........................') : '.........................',
        ]);
    }

    public function cariPenduduk()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2 || ! $this->db->tableExists('penduduk')) {
            return $this->response->setJSON([]);
        }

        $admin         = function_exists('perangkat_login') ? perangkat_login() : [];
        $kolomPenduduk = $this->db->getFieldNames('penduduk');
        $tabelDusun    = $this->db->tableExists('wilayah_dusun')
            ? 'wilayah_dusun'
            : ($this->db->tableExists('dusun') ? 'dusun' : null);

        $fkDusun = in_array('id_dusun', $kolomPenduduk, true) ? 'id_dusun' : 'dusun_id';

        $builder = $this->db->table('penduduk p')
            ->select("p.id, p.nik, p.nama_lengkap, p.{$fkDusun} AS id_dusun");

        if (in_array('alamat', $kolomPenduduk, true)) {
            $builder->select('p.alamat');
        } else {
            $builder->select('NULL AS alamat', false);
        }

        if (in_array('no_hp', $kolomPenduduk, true)) {
            $builder->select('p.no_hp');
        } elseif (in_array('telepon', $kolomPenduduk, true)) {
            $builder->select('p.telepon AS no_hp');
        } else {
            $builder->select('NULL AS no_hp', false);
        }

        if ($tabelDusun !== null) {
            $builder->select('d.nama_dusun')
                ->join($tabelDusun . ' d', "d.id = p.{$fkDusun}", 'left');
        }

        if (in_array('status_dasar', $kolomPenduduk, true)) {
            $builder->where('p.status_dasar', 'HIDUP');
        }

        if (function_exists('filter_dusun_aktif') && filter_dusun_aktif()) {
            $builder->where("p.{$fkDusun}", (int) ($admin['id_dusun'] ?? 0));
        }

        $builder->groupStart()
            ->like('p.nik', $q)
            ->orLike('p.nama_lengkap', $q)
            ->groupEnd();

        return $this->response->setJSON($builder->limit(15)->get()->getResultArray());
    }

    /**
     * Mengunggah, mengubah ukuran (maks 1200px), mengompres gambar agar ringan,
     * serta otomatis menghapus file gambar lama agar tidak memenuhi ruang penyimpanan.
     *
     * @return string|false|null
     */
    private function prosesUploadFoto(?string $fotoLama = null)
    {
        $file = $this->request->getFile('foto_usaha');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return false;
        }

        // Batas file mentah sebelum dikompres hingga 10 MB
        if ($file->getSizeByUnit('kb') > 10240) {
            return false;
        }

        $tempPath = $file->getTempName();
        $infoImg  = @getimagesize($tempPath);
        if ($infoImg === false) {
            return false;
        }

        $mimeValid = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $mime      = $infoImg['mime'] ?? $file->getMimeType();
        if (! in_array($mime, $mimeValid, true)) {
            return false;
        }

        $folderTujuan = FCPATH . 'uploads/umkm';
        if (! is_dir($folderTujuan)) {
            mkdir($folderTujuan, 0755, true);
        }
        $fileIndex = $folderTujuan . '/index.html';
        if (! is_file($fileIndex)) {
            @file_put_contents($fileIndex, '');
        }

        // Kompresi & resize menggunakan PHP GD
        if (function_exists('imagecreatetruecolor')) {
            $sumber = match ($mime) {
                'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($tempPath),
                'image/png'               => @imagecreatefrompng($tempPath),
                'image/webp'              => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tempPath) : false,
                default                   => false,
            };

            if ($sumber !== false) {
                // Perbaiki orientasi EXIF untuk foto kamera ponsel JPEG
                if (in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($tempPath);
                    $orientasi = (int) ($exif['Orientation'] ?? 1);
                    if ($orientasi === 3) {
                        $sumber = imagerotate($sumber, 180, 0);
                    } elseif ($orientasi === 6) {
                        $sumber = imagerotate($sumber, -90, 0);
                    } elseif ($orientasi === 8) {
                        $sumber = imagerotate($sumber, 90, 0);
                    }
                }

                $lebarAsli  = imagesx($sumber);
                $tinggiAsli = imagesy($sumber);
                $maksSisi   = 1200;

                if ($lebarAsli > $maksSisi || $tinggiAsli > $maksSisi) {
                    $rasio      = min($maksSisi / $lebarAsli, $maksSisi / $tinggiAsli);
                    $lebarBaru  = max(1, (int) round($lebarAsli * $rasio));
                    $tinggiBaru = max(1, (int) round($tinggiAsli * $rasio));
                } else {
                    $lebarBaru  = $lebarAsli;
                    $tinggiBaru = $tinggiAsli;
                }

                $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);

                if (function_exists('imagewebp')) {
                    imagealphablending($kanvas, false);
                    imagesavealpha($kanvas, true);
                    $transparan = imagecolorallocatealpha($kanvas, 255, 255, 255, 127);
                    imagefilledrectangle($kanvas, 0, 0, $lebarBaru, $tinggiBaru, $transparan);
                    imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli);

                    $namaBaru   = 'umkm_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.webp';
                    $pathTujuan = $folderTujuan . '/' . $namaBaru;
                    $berhasil   = @imagewebp($kanvas, $pathTujuan, 80);
                } else {
                    $putih = imagecolorallocate($kanvas, 255, 255, 255);
                    imagefilledrectangle($kanvas, 0, 0, $lebarBaru, $tinggiBaru, $putih);
                    imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli);

                    $namaBaru   = 'umkm_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.jpg';
                    $pathTujuan = $folderTujuan . '/' . $namaBaru;
                    $berhasil   = @imagejpeg($kanvas, $pathTujuan, 80);
                }

                imagedestroy($kanvas);
                imagedestroy($sumber);

                if ($berhasil && is_file($pathTujuan)) {
                    if (! empty($fotoLama) && basename($fotoLama) !== $namaBaru) {
                        $this->hapusFileFoto($fotoLama);
                    }
                    return $namaBaru;
                }
            }
        }

        // Cadangan apabila ekstensi GD tidak aktif di server
        $namaBaru = $file->getRandomName();
        $file->move($folderTujuan, $namaBaru);

        if (! empty($fotoLama) && basename($fotoLama) !== $namaBaru) {
            $this->hapusFileFoto($fotoLama);
        }

        return $namaBaru;
    }

    private function hapusFileFoto(?string $namaFile): void
    {
        if (! empty($namaFile)) {
            $path = FCPATH . 'uploads/umkm/' . basename($namaFile);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    private function ambilDaftarDusun(): array
    {
        $tabelDusun = $this->db->tableExists('wilayah_dusun')
            ? 'wilayah_dusun'
            : ($this->db->tableExists('dusun') ? 'dusun' : null);

        if ($tabelDusun === null) {
            return [];
        }

        return $this->db->table($tabelDusun)->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
