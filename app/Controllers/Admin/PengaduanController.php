<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class PengaduanController extends BaseController
{
    private function daftarKategori(): array
    {
        return [
            'Infrastruktur & Pembangunan',
            'Pelayanan Administrasi Gampong',
            'Bantuan Sosial & Kesejahteraan',
            'Kebersihan & Lingkungan Hidup',
            'Keamanan & Ketertiban Gampong',
            'Kesehatan, Posyandu & Stunting',
            'Pertanian, Irigasi & Ekonomi',
            'Aspirasi & Usulan Musyawarah',
        ];
    }

    private function daftarStatus(): array
    {
        return [
            'menunggu' => ['nama' => 'Menunggu Verifikasi', 'badge' => 'lencana-kuning'],
            'diproses' => ['nama' => 'Sedang Ditindaklanjuti', 'badge' => 'lencana-biru'],
            'selesai'  => ['nama' => 'Selesai Ditangani', 'badge' => 'lencana-hijau'],
            'ditolak'  => ['nama' => 'Ditolak / Tidak Valid', 'badge' => 'lencana-abu'],
        ];
    }

    private function bolehAkses(string $aksi = 'lihat'): bool
    {
        $admin = perangkat_login() ?? [];
        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }
        if (punya_akses('pengaduan', $aksi) || punya_akses('pengaduan', 'kelola')) {
            return true;
        }
        if ($aksi === 'lihat' && punya_akses_modul('pengaduan')) {
            return true;
        }
        return false;
    }

    /**
     * Memastikan tabel pengaduan_warga dan pengaduan_riwayat tersedia.
     */
    public static function pastikanTabelPengaduan($db): void
    {
        if (! $db->tableExists('pengaduan_warga')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `pengaduan_warga` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `nomor_tiket` VARCHAR(40) NOT NULL,
                    `id_warga` INT UNSIGNED NULL,
                    `nik_pelapor` VARCHAR(25) NULL,
                    `nama_pelapor` VARCHAR(150) NOT NULL,
                    `no_hp_pelapor` VARCHAR(30) NULL,
                    `dusun` VARCHAR(100) NULL,
                    `anonim` TINYINT(1) NOT NULL DEFAULT 0,
                    `kategori` VARCHAR(100) NOT NULL,
                    `judul` VARCHAR(255) NOT NULL,
                    `lokasi_kejadian` VARCHAR(200) NULL,
                    `tanggal_kejadian` DATE NULL,
                    `isi_pengaduan` TEXT NOT NULL,
                    `lampiran_bukti` VARCHAR(255) NULL,
                    `lampiran_nama_asli` VARCHAR(255) NULL,
                    `status` VARCHAR(25) NOT NULL DEFAULT 'menunggu',
                    `prioritas` VARCHAR(20) NOT NULL DEFAULT 'normal',
                    `disposisi_ke` VARCHAR(120) NULL,
                    `tanggapan_resmi` TEXT NULL,
                    `lampiran_tindak_lanjut` VARCHAR(255) NULL,
                    `id_penanggap` INT UNSIGNED NULL,
                    `nama_penanggap` VARCHAR(150) NULL,
                    `tanggal_ditanggapi` DATETIME NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pengaduan_tiket` (`nomor_tiket`),
                    KEY `idx_pengaduan_status` (`status`),
                    KEY `idx_pengaduan_warga` (`id_warga`),
                    KEY `idx_pengaduan_kategori` (`kategori`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (! $db->tableExists('pengaduan_riwayat')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `pengaduan_riwayat` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `id_pengaduan` INT UNSIGNED NOT NULL,
                    `pengirim_tipe` VARCHAR(20) NOT NULL DEFAULT 'perangkat',
                    `nama_pengirim` VARCHAR(150) NOT NULL,
                    `jabatan_pengirim` VARCHAR(100) NULL,
                    `status_baru` VARCHAR(25) NULL,
                    `pesan` TEXT NOT NULL,
                    `lampiran_file` VARCHAR(255) NULL,
                    `created_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_riwayat_pengaduan` (`id_pengaduan`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }
    }

    private function pastikanFolderPengaduan(): string
    {
        $path = rtrim(FCPATH . 'uploads/pengaduan', '/') . '/';
        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }
        return $path;
    }

    private function hapusBerkasFisik(?string $namaFile): void
    {
        $bersih = basename(trim((string) $namaFile));
        if ($bersih === '') {
            return;
        }
        $lokasi = FCPATH . 'uploads/pengaduan/' . $bersih;
        if (is_file($lokasi)) {
            @unlink($lokasi);
        }
    }

    /**
     * Mengunggah serta mengompresi gambar/dokumen bukti secara otomatis.
     */
    public static function prosesUnggahBukti($request, string $fieldName): array
    {
        $file = $request->getFile($fieldName);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ada' => false, 'sukses' => true];
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return ['ada' => true, 'sukses' => false, 'pesan' => 'Berkas gagal diunggah: ' . $file->getErrorString()];
        }

        $eksDiizinkan = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        $eks = strtolower((string) $file->getExtension());
        if (! in_array($eks, $eksDiizinkan, true)) {
            return ['ada' => true, 'sukses' => false, 'pesan' => 'Format lampiran harus berupa gambar JPG, PNG, WEBP, atau dokumen PDF.'];
        }

        if ((int) $file->getSize() > 15 * 1024 * 1024) {
            return ['ada' => true, 'sukses' => false, 'pesan' => 'Ukuran lampiran maksimal 15 MB.'];
        }

        $folder = rtrim(FCPATH . 'uploads/pengaduan', '/') . '/';
        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $namaAsli   = (string) $file->getClientName();
        $namaSimpan = 'adu_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $eks;
        $pathPenuh  = $folder . $namaSimpan;

        $file->move($folder, $namaSimpan);

        // Kompresi otomatis berkas gambar agar ringan
        if (in_array($eks, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatefromstring')) {
            $biner = @file_get_contents($pathPenuh);
            $img   = $biner !== false ? @imagecreatefromstring($biner) : false;

            if ($img !== false) {
                $lebarAsli  = imagesx($img);
                $tinggiAsli = imagesy($img);
                $maxLebar   = 1400;

                if ($lebarAsli > $maxLebar) {
                    $tinggiBaru = (int) round(($tinggiAsli / $lebarAsli) * $maxLebar);
                    $kanvas     = imagecreatetruecolor($maxLebar, $tinggiBaru);

                    if (in_array($eks, ['png', 'webp'], true)) {
                        imagealphablending($kanvas, false);
                        imagesavealpha($kanvas, true);
                    }

                    imagecopyresampled($kanvas, $img, 0, 0, 0, 0, $maxLebar, $tinggiBaru, $lebarAsli, $tinggiAsli);
                    imagedestroy($img);
                    $img = $kanvas;
                }

                $pathTemp = $pathPenuh . '.tmp';
                $okKompres = false;

                if ($eks === 'png') {
                    imagesavealpha($img, true);
                    $okKompres = imagepng($img, $pathTemp, 8);
                } elseif ($eks === 'webp' && function_exists('imagewebp')) {
                    $okKompres = imagewebp($img, $pathTemp, 78);
                } else {
                    $okKompres = imagejpeg($img, $pathTemp, 78);
                }
                imagedestroy($img);

                if ($okKompres && is_file($pathTemp)) {
                    if (filesize($pathTemp) > 0 && filesize($pathTemp) < filesize($pathPenuh)) {
                        @rename($pathTemp, $pathPenuh);
                    } else {
                        @unlink($pathTemp);
                    }
                }
            }
        }

        return [
            'ada'            => true,
            'sukses'         => true,
            'nama_file'      => $namaSimpan,
            'nama_file_asli' => $namaAsli,
        ];
    }

    /**
     * Halaman daftar pengaduan dan aspirasi warga.
     */
    public function index()
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Pengaduan Warga.');
        }

        $db = Database::connect();
        self::pastikanTabelPengaduan($db);

        $sebutanDesa    = pengaturan_desa('sebutan_desa', 'Gampong');
        $filterStatus   = trim((string) ($this->request->getGet('status') ?? 'semua'));
        $filterKategori = trim((string) ($this->request->getGet('kategori') ?? 'semua'));
        $kataKunci      = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('pengaduan_warga');

        if (in_array($filterStatus, ['menunggu', 'diproses', 'selesai', 'ditolak'], true)) {
            $builder->where('status', $filterStatus);
        }

        if ($filterKategori !== '' && $filterKategori !== 'semua') {
            $builder->where('kategori', $filterKategori);
        }

        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('nomor_tiket', $kataKunci)
                ->orLike('judul', $kataKunci)
                ->orLike('nama_pelapor', $kataKunci)
                ->orLike('dusun', $kataKunci)
                ->orLike('lokasi_kejadian', $kataKunci)
                ->groupEnd();
        }

        $daftarPengaduan = $builder
            ->orderBy("FIELD(status, 'menunggu', 'diproses', 'selesai', 'ditolak')", '', false)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $semua = $db->table('pengaduan_warga')->select('status')->get()->getResultArray();
        $stat  = ['total' => count($semua), 'menunggu' => 0, 'diproses' => 0, 'selesai' => 0];
        foreach ($semua as $r) {
            $st = (string) ($r['status'] ?? 'menunggu');
            if (isset($stat[$st])) {
                $stat[$st]++;
            }
        }

        return view('admin/pengaduan/index', [
            'judul_halaman'   => 'Pengaduan & Aspirasi Warga ' . $sebutanDesa,
            'sebutanDesa'     => $sebutanDesa,
            'daftarPengaduan' => $daftarPengaduan,
            'statusList'      => $this->daftarStatus(),
            'kategoriList'    => $this->daftarKategori(),
            'filterStatus'    => $filterStatus,
            'filterKategori'  => $filterKategori,
            'kataKunci'       => $kataKunci,
            'ringkasan'       => $stat,
            'bolehTanggapi'   => $this->bolehAkses('tanggapi') || $this->bolehAkses('ubah'),
            'bolehHapus'      => $this->bolehAkses('hapus'),
        ]);
    }

    /**
     * Halaman detail laporan warga, rekam jejak diskusi, dan formulir tindak lanjut.
     */
    public function detail(int $id)
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Anda tidak memiliki hak akses melihat detail pengaduan.');
        }

        $db = Database::connect();
        self::pastikanTabelPengaduan($db);

        $pengaduan = $db->table('pengaduan_warga')->where('id', $id)->get()->getRowArray();
        if (! $pengaduan) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Data pengaduan warga tidak ditemukan.');
        }

        $riwayat = $db->table('pengaduan_riwayat')
            ->where('id_pengaduan', $id)
            ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');

        return view('admin/pengaduan/detail', [
            'judul_halaman' => 'Detail Pengaduan #' . $pengaduan['nomor_tiket'],
            'sebutanDesa'   => $sebutanDesa,
            'pengaduan'     => $pengaduan,
            'riwayat'       => $riwayat,
            'statusList'    => $this->daftarStatus(),
            'bolehTanggapi' => $this->bolehAkses('tanggapi') || $this->bolehAkses('ubah'),
            'bolehHapus'    => $this->bolehAkses('hapus'),
        ]);
    }

    /**
     * Menyimpan tindak lanjut, perubahan status, disposisi, dan lampiran bukti penyelesaian.
     */
    public function tanggapi(int $id)
    {
        if (! $this->bolehAkses('tanggapi') && ! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Anda tidak memiliki hak akses menanggapi pengaduan.');
        }

        $db = Database::connect();
        self::pastikanTabelPengaduan($db);

        $pengaduan = $db->table('pengaduan_warga')->where('id', $id)->get()->getRowArray();
        if (! $pengaduan) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Data pengaduan tidak ditemukan.');
        }

        $adminLogin   = perangkat_login() ?? [];
        $statusBaru   = trim((string) ($this->request->getPost('status') ?? $pengaduan['status']));
        $prioritas    = trim((string) ($this->request->getPost('prioritas') ?? ($pengaduan['prioritas'] ?? 'normal')));
        $disposisiKe  = trim((string) ($this->request->getPost('disposisi_ke') ?? ''));
        $tanggapan    = trim((string) ($this->request->getPost('tanggapan_resmi') ?? ''));

        if (! in_array($statusBaru, ['menunggu', 'diproses', 'selesai', 'ditolak'], true)) {
            $statusBaru = 'diproses';
        }
        if (! in_array($prioritas, ['rendah', 'normal', 'tinggi', 'darurat'], true)) {
            $prioritas = 'normal';
        }
        if ($tanggapan === '') {
            return redirect()->back()->withInput()->with('error', 'Isi tanggapan atau keterangan tindak lanjut wajib diisi.');
        }

        $upload = self::prosesUnggahBukti($this->request, 'lampiran_tindak_lanjut');
        if (! $upload['sukses']) {
            return redirect()->back()->withInput()->with('error', $upload['pesan'] ?? 'Gagal mengunggah lampiran tindak lanjut.');
        }

        $namaLampiranBaru = $pengaduan['lampiran_tindak_lanjut'] ?? null;
        if (! empty($upload['ada']) && ! empty($upload['nama_file'])) {
            $namaLampiranBaru = $upload['nama_file'];
        }

        $sekarang      = date('Y-m-d H:i:s');
        $namaPetugas   = (string) ($adminLogin['nama_lengkap'] ?? 'Perangkat Gampong');
        $jabatanPetugas = (string) ($adminLogin['jabatan'] ?? 'Admin Layanan');

        $db->table('pengaduan_warga')->where('id', $id)->update([
            'status'                 => $statusBaru,
            'prioritas'              => $prioritas,
            'disposisi_ke'           => $disposisiKe !== '' ? $disposisiKe : null,
            'tanggapan_resmi'        => $tanggapan,
            'lampiran_tindak_lanjut' => $namaLampiranBaru,
            'id_penanggap'           => ! empty($adminLogin['id']) ? (int) $adminLogin['id'] : null,
            'nama_penanggap'         => $namaPetugas,
            'tanggal_ditanggapi'     => $sekarang,
            'updated_at'             => $sekarang,
        ]);

        $db->table('pengaduan_riwayat')->insert([
            'id_pengaduan'     => $id,
            'pengirim_tipe'    => 'perangkat',
            'nama_pengirim'    => $namaPetugas,
            'jabatan_pengirim' => $jabatanPetugas,
            'status_baru'      => $statusBaru,
            'pesan'            => $tanggapan,
            'lampiran_file'    => ! empty($upload['ada']) ? ($upload['nama_file'] ?? null) : null,
            'created_at'       => $sekarang,
        ]);

        return redirect()->to(site_url('admin/pengaduan/detail/' . $id))
            ->with('sukses', 'Tanggapan resmi dan pembaruan status pengaduan berhasil disimpan.');
    }

    /**
     * Mengunduh lampiran bukti utama pengaduan.
     */
    public function unduhBukti(int $id)
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Anda tidak memiliki hak akses mengunduh lampiran.');
        }

        $db  = Database::connect();
        $dok = $db->table('pengaduan_warga')->where('id', $id)->get()->getRowArray();
        if (! $dok || empty($dok['lampiran_bukti'])) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Lampiran bukti tidak ditemukan.');
        }

        $file = basename((string) $dok['lampiran_bukti']);
        $path = FCPATH . 'uploads/pengaduan/' . $file;
        if (! is_file($path)) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Berkas fisik tidak ditemukan di server.');
        }

        return $this->response->download($path, null)->setFileName('Bukti_' . $dok['nomor_tiket'] . '.' . pathinfo($file, PATHINFO_EXTENSION));
    }

    /**
     * Mengunduh lampiran pada riwayat tanggapan.
     */
    public function unduhLampiranRiwayat(int $idRiwayat)
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Anda tidak memiliki hak akses mengunduh lampiran.');
        }

        $db  = Database::connect();
        $rw  = $db->table('pengaduan_riwayat')->where('id', $idRiwayat)->get()->getRowArray();
        if (! $rw || empty($rw['lampiran_file'])) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Lampiran tidak ditemukan.');
        }

        $file = basename((string) $rw['lampiran_file']);
        $path = FCPATH . 'uploads/pengaduan/' . $file;
        if (! is_file($path)) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Berkas fisik tidak ditemukan di server.');
        }

        return $this->response->download($path, null)->setFileName('TindakLanjut_' . $idRiwayat . '.' . pathinfo($file, PATHINFO_EXTENSION));
    }

    /**
     * Menghapus pengaduan beserta seluruh berkas lampiran fisiknya.
     */
    public function hapus(int $id)
    {
        if (! $this->bolehAkses('hapus')) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Anda tidak memiliki hak akses menghapus pengaduan.');
        }

        $db = Database::connect();
        self::pastikanTabelPengaduan($db);

        $dok = $db->table('pengaduan_warga')->where('id', $id)->get()->getRowArray();
        if (! $dok) {
            return redirect()->to(site_url('admin/pengaduan'))->with('error', 'Data pengaduan tidak ditemukan.');
        }

        $this->hapusBerkasFisik($dok['lampiran_bukti'] ?? null);
        $this->hapusBerkasFisik($dok['lampiran_tindak_lanjut'] ?? null);

        $riwayatList = $db->table('pengaduan_riwayat')->where('id_pengaduan', $id)->get()->getResultArray();
        foreach ($riwayatList as $rw) {
            $this->hapusBerkasFisik($rw['lampiran_file'] ?? null);
        }

        $db->table('pengaduan_riwayat')->where('id_pengaduan', $id)->delete();
        $db->table('pengaduan_warga')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/pengaduan'))
            ->with('sukses', 'Pengaduan #' . $dok['nomor_tiket'] . ' berhasil dihapus.');
    }
}
