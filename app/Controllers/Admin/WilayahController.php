<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ExcelPendudukService;

class WilayahController extends BaseController
{
    /**
     * Memastikan tabel dusun, perangkat_desa, serta registrasi modul wilayah siap digunakan.
     */
    private function pastikanTabelWilayah($db): void
    {
        if (! $db->tableExists('dusun')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `dusun` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kode_dusun` VARCHAR(20) NULL,
                    `nama_dusun` VARCHAR(120) NOT NULL,
                    `nik_kepala_dusun` VARCHAR(16) NULL,
                    `nama_kepala_dusun` VARCHAR(150) NULL,
                    `no_hp_kepala_dusun` VARCHAR(25) NULL,
                    `cakupan_wilayah` VARCHAR(255) NULL,
                    `batas_wilayah` TEXT NULL,
                    `keterangan` TEXT NULL,
                    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_dusun_nama` (`nama_dusun`),
                    KEY `idx_dusun_aktif` (`aktif`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $kolomAda      = $db->getFieldNames('dusun');
            $kolomTambahan = [
                'kode_dusun'         => "ALTER TABLE `dusun` ADD COLUMN `kode_dusun` VARCHAR(20) NULL AFTER `id`",
                'nik_kepala_dusun'   => "ALTER TABLE `dusun` ADD COLUMN `nik_kepala_dusun` VARCHAR(16) NULL AFTER `nama_dusun`",
                'nama_kepala_dusun'  => "ALTER TABLE `dusun` ADD COLUMN `nama_kepala_dusun` VARCHAR(150) NULL AFTER `nik_kepala_dusun`",
                'no_hp_kepala_dusun' => "ALTER TABLE `dusun` ADD COLUMN `no_hp_kepala_dusun` VARCHAR(25) NULL AFTER `nama_kepala_dusun`",
                'cakupan_wilayah'    => "ALTER TABLE `dusun` ADD COLUMN `cakupan_wilayah` VARCHAR(255) NULL AFTER `no_hp_kepala_dusun`",
                'batas_wilayah'      => "ALTER TABLE `dusun` ADD COLUMN `batas_wilayah` TEXT NULL AFTER `cakupan_wilayah`",
                'keterangan'         => "ALTER TABLE `dusun` ADD COLUMN `keterangan` TEXT NULL AFTER `batas_wilayah`",
                'aktif'              => "ALTER TABLE `dusun` ADD COLUMN `aktif` TINYINT(1) NOT NULL DEFAULT 1 AFTER `keterangan`",
                'created_at'         => "ALTER TABLE `dusun` ADD COLUMN `created_at` DATETIME NULL",
                'updated_at'         => "ALTER TABLE `dusun` ADD COLUMN `updated_at` DATETIME NULL",
            ];

            foreach ($kolomTambahan as $namaKolom => $sqlAlter) {
                if (! in_array($namaKolom, $kolomAda, true)) {
                    $db->query($sqlAlter);
                }
            }
        }

        // Tabel perangkat_desa disiapkan bersama agar data Kepala Wilayah langsung terhubung
        if (! $db->tableExists('perangkat_desa')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `perangkat_desa` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `id_penduduk` INT UNSIGNED NULL,
                    `id_dusun` INT UNSIGNED NULL,
                    `jenis_unsur` VARCHAR(30) NOT NULL DEFAULT 'PERANGKAT_UTAMA',
                    `jabatan` VARCHAR(120) NOT NULL,
                    `nip_niap` VARCHAR(50) NULL,
                    `nik` VARCHAR(16) NULL,
                    `nama_lengkap` VARCHAR(150) NOT NULL,
                    `tempat_lahir` VARCHAR(100) NULL,
                    `tanggal_lahir` DATE NULL,
                    `jenis_kelamin` VARCHAR(20) NULL,
                    `pendidikan_terakhir` VARCHAR(80) NULL,
                    `no_hp` VARCHAR(25) NULL,
                    `alamat` TEXT NULL,
                    `nomor_sk` VARCHAR(100) NULL,
                    `tanggal_sk` DATE NULL,
                    `masa_jabatan` VARCHAR(60) NULL,
                    `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 10,
                    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_perangkat_unsur` (`jenis_unsur`),
                    KEY `idx_perangkat_dusun` (`id_dusun`),
                    KEY `idx_perangkat_nik` (`nik`),
                    KEY `idx_perangkat_aktif` (`aktif`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        } else {
            $kolPerangkat = $db->getFieldNames('perangkat_desa');
            $tambahPerangkat = [
                'id_penduduk'         => "ALTER TABLE `perangkat_desa` ADD COLUMN `id_penduduk` INT UNSIGNED NULL AFTER `id`",
                'id_dusun'            => "ALTER TABLE `perangkat_desa` ADD COLUMN `id_dusun` INT UNSIGNED NULL AFTER `id_penduduk`",
                'jenis_unsur'         => "ALTER TABLE `perangkat_desa` ADD COLUMN `jenis_unsur` VARCHAR(30) NOT NULL DEFAULT 'PERANGKAT_UTAMA' AFTER `id_dusun`",
                'nip_niap'            => "ALTER TABLE `perangkat_desa` ADD COLUMN `nip_niap` VARCHAR(50) NULL AFTER `jabatan`",
                'nik'                 => "ALTER TABLE `perangkat_desa` ADD COLUMN `nik` VARCHAR(16) NULL AFTER `nip_niap`",
                'tempat_lahir'        => "ALTER TABLE `perangkat_desa` ADD COLUMN `tempat_lahir` VARCHAR(100) NULL AFTER `nama_lengkap`",
                'tanggal_lahir'       => "ALTER TABLE `perangkat_desa` ADD COLUMN `tanggal_lahir` DATE NULL AFTER `tempat_lahir`",
                'jenis_kelamin'       => "ALTER TABLE `perangkat_desa` ADD COLUMN `jenis_kelamin` VARCHAR(20) NULL AFTER `tanggal_lahir`",
                'pendidikan_terakhir' => "ALTER TABLE `perangkat_desa` ADD COLUMN `pendidikan_terakhir` VARCHAR(80) NULL AFTER `jenis_kelamin`",
                'no_hp'               => "ALTER TABLE `perangkat_desa` ADD COLUMN `no_hp` VARCHAR(25) NULL AFTER `pendidikan_terakhir`",
                'alamat'              => "ALTER TABLE `perangkat_desa` ADD COLUMN `alamat` TEXT NULL AFTER `no_hp`",
                'nomor_sk'            => "ALTER TABLE `perangkat_desa` ADD COLUMN `nomor_sk` VARCHAR(100) NULL AFTER `alamat`",
                'tanggal_sk'          => "ALTER TABLE `perangkat_desa` ADD COLUMN `tanggal_sk` DATE NULL AFTER `nomor_sk`",
                'masa_jabatan'        => "ALTER TABLE `perangkat_desa` ADD COLUMN `masa_jabatan` VARCHAR(60) NULL AFTER `tanggal_sk`",
                'urutan'              => "ALTER TABLE `perangkat_desa` ADD COLUMN `urutan` SMALLINT UNSIGNED NOT NULL DEFAULT 10 AFTER `masa_jabatan`",
            ];
            foreach ($tambahPerangkat as $kol => $sql) {
                if (! in_array($kol, $kolPerangkat, true)) {
                    $db->query($sql);
                }
            }
        }

        $this->aktifkanRegistrasiModul($db);
    }

    /**
     * Mendaftarkan kode modul 'wilayah' secara otomatis apabila sistem menggunakan tabel hak akses / modul.
     */
    private function aktifkanRegistrasiModul($db): void
    {
        $sekarang = date('Y-m-d H:i:s');

        if ($db->tableExists('modul')) {
            $kolModul  = $db->getFieldNames('modul');
            $kolKode   = in_array('kode_modul', $kolModul, true) ? 'kode_modul' : (in_array('kode', $kolModul, true) ? 'kode' : null);
            $kolNama   = in_array('nama_modul', $kolModul, true) ? 'nama_modul' : (in_array('nama', $kolModul, true) ? 'nama' : null);

            if ($kolKode !== null) {
                $ada = $db->table('modul')->where($kolKode, 'wilayah')->countAllResults() > 0;
                if (! $ada) {
                    $ins = [$kolKode => 'wilayah'];
                    if ($kolNama !== null) {
                        $ins[$kolNama] = 'Wilayah & Kepala Dusun';
                    }
                    if (in_array('aktif', $kolModul, true)) {
                        $ins['aktif'] = 1;
                    }
                    if (in_array('created_at', $kolModul, true)) {
                        $ins['created_at'] = $sekarang;
                    }
                    $db->table('modul')->insert($ins);
                }
            }
        }

        if ($db->tableExists('hak_akses')) {
            $kolAkses = $db->getFieldNames('hak_akses');
            $kolModul = in_array('modul', $kolAkses, true) ? 'modul' : (in_array('kode_modul', $kolAkses, true) ? 'kode_modul' : null);
            $kolPeran = in_array('peran', $kolAkses, true) ? 'peran' : (in_array('role', $kolAkses, true) ? 'role' : null);

            if ($kolModul !== null && $kolPeran !== null) {
                foreach (['super_admin', 'admin', 'keuchik', 'sekdes'] as $peran) {
                    $sudah = $db->table('hak_akses')
                        ->where($kolPeran, $peran)
                        ->where($kolModul, 'wilayah')
                        ->countAllResults() > 0;

                    if (! $sudah) {
                        $rowAkses = [
                            $kolPeran => $peran,
                            $kolModul => 'wilayah',
                        ];
                        foreach (['lihat', 'tambah', 'ubah', 'hapus', 'buat'] as $aksi) {
                            if (in_array($aksi, $kolAkses, true)) {
                                $rowAkses[$aksi] = 1;
                            }
                        }
                        if (in_array('created_at', $kolAkses, true)) {
                            $rowAkses['created_at'] = $sekarang;
                        }
                        $db->table('hak_akses')->insert($rowAkses);
                    }
                }
            }
        }
    }

    /**
     * Mengecek izin akses modul wilayah (termasuk fallback hak akses pengaturan).
     */
    private function bolehAksesWilayah(string $aksi = 'lihat'): bool
    {
        if (punya_akses('pengaturan_wilayah', $aksi) || punya_akses('pengaturan_wilayah', 'ubah') || punya_akses('wilayah', $aksi)) {
            return true;
        }
        if ($aksi === 'lihat' && (punya_akses('pengaturan_wilayah', 'lihat') || punya_akses_modul('pengaturan_wilayah'))) {
            return true;
        }
        return punya_akses('pengaturan_desa', 'ubah');
    }
    /**
     * Konversi tanggal dd/mm/yyyy atau yyyy-mm-dd ke Y-m-d.
     */
    private function konversiTanggalKeDb(string $tanggal): ?string
    {
        $bersih = trim($tanggal);
        if ($bersih === '') {
            return null;
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $bersih, $m)) {
            $hari  = (int) $m[1];
            $bulan = (int) $m[2];
            $tahun = (int) $m[3];
            return checkdate($bulan, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari) : null;
        }
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $bersih, $m)) {
            $tahun = (int) $m[1];
            $bulan = (int) $m[2];
            $hari  = (int) $m[3];
            return checkdate($bulan, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari) : null;
        }
        return null;
    }

    /**
     * Menyinkronkan pejabat Kepala Wilayah aktif ke tabel perangkat_desa dan tabel dusun.
     */
    private function sinkronKepalaWilayahKePerangkat($db, int $idDusun, string $namaDusun, string $nik, string $namaLengkap, string $noHp): void
    {
        $sebutanKadus = trim((string) pengaturan_desa('sebutan_kepala_dusun', 'Kepala Dusun')) ?: 'Kepala Dusun';
        $namaJabatan  = trim($sebutanKadus . ' ' . $namaDusun);
        $sekarang     = date('Y-m-d H:i:s');

        $aktifLama = $db->table('perangkat_desa')
            ->where('jenis_unsur', 'KEPALA_WILAYAH')
            ->where('id_dusun', $idDusun)
            ->where('aktif', 1)
            ->get()
            ->getRowArray();

        if ($namaLengkap === '') {
            if ($aktifLama) {
                $db->table('perangkat_desa')->where('id', (int) $aktifLama['id'])->update([
                    'aktif'      => 0,
                    'updated_at' => $sekarang,
                ]);
            }
            return;
        }

        // Ambil biodata pelengkap dari tabel penduduk jika NIK cocok
        $warga = ($nik !== '' && $db->tableExists('penduduk'))
            ? $db->table('penduduk')->where('nik', $nik)->get()->getRowArray()
            : null;

        $payload = [
            'id_penduduk'         => $warga ? (int) $warga['id'] : ($aktifLama['id_penduduk'] ?? null),
            'id_dusun'            => $idDusun,
            'jenis_unsur'         => 'KEPALA_WILAYAH',
            'jabatan'             => $namaJabatan,
            'nik'                 => $nik !== '' ? $nik : null,
            'nama_lengkap'        => $namaLengkap,
            'tempat_lahir'        => $warga['tempat_lahir'] ?? ($aktifLama['tempat_lahir'] ?? null),
            'tanggal_lahir'       => (! empty($warga['tanggal_lahir']) && $warga['tanggal_lahir'] !== '0000-00-00')
                ? $warga['tanggal_lahir']
                : ($aktifLama['tanggal_lahir'] ?? null),
            'jenis_kelamin'       => $warga['jenis_kelamin'] ?? ($aktifLama['jenis_kelamin'] ?? null),
            'pendidikan_terakhir' => $warga['pendidikan_kk'] ?? ($warga['pendidikan_terakhir'] ?? ($aktifLama['pendidikan_terakhir'] ?? null)),
            'no_hp'               => $noHp !== '' ? $noHp : null,
            'alamat'              => $warga['alamat_sekarang'] ?? $namaDusun,
            'aktif'               => 1,
            'updated_at'          => $sekarang,
        ];

        if ($aktifLama) {
            $db->table('perangkat_desa')->where('id', (int) $aktifLama['id'])->update($payload);
        } else {
            $payload['urutan']     = 20 + $idDusun;
            $payload['created_at'] = $sekarang;
            $db->table('perangkat_desa')->insert($payload);
        }
    }

    /**
     * Halaman utama daftar dusun dan statistik kependudukan per wilayah.
     */
    public function index()
    {
        if (! $this->bolehAksesWilayah('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Pengaturan Wilayah.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $q       = trim((string) $this->request->getGet('q'));
        $builder = $db->table('dusun');

        if ($q !== '') {
            $builder->groupStart()
                ->like('nama_dusun', $q)
                ->orLike('kode_dusun', $q)
                ->orLike('nama_kepala_dusun', $q)
                ->orLike('cakupan_wilayah', $q)
                ->groupEnd();
        }

        $daftarDusun = $builder
            ->orderBy('kode_dusun', 'ASC')
            ->orderBy('nama_dusun', 'ASC')
            ->get()
            ->getResultArray();

        $statPerDusun = [];
        if ($db->tableExists('penduduk')) {
            $kolPenduduk    = $db->getFieldNames('penduduk');
            $adaStatusDasar = in_array('status_dasar', $kolPenduduk, true);
            $adaNomorKk     = in_array('nomor_kk', $kolPenduduk, true);
            $adaJk          = in_array('jenis_kelamin', $kolPenduduk, true);

            $kondisiHidup = $adaStatusDasar ? "status_dasar = 'Hidup'" : '1 = 1';
            $ekspresiKk   = $adaNomorKk
                ? "COUNT(DISTINCT CASE WHEN {$kondisiHidup} AND nomor_kk IS NOT NULL AND nomor_kk != '' THEN nomor_kk END)"
                : '0';
            $ekspresiLk   = $adaJk
                ? "SUM(CASE WHEN {$kondisiHidup} AND UPPER(jenis_kelamin) IN ('L', 'LAKI-LAKI') THEN 1 ELSE 0 END)"
                : '0';
            $ekspresiPr   = $adaJk
                ? "SUM(CASE WHEN {$kondisiHidup} AND UPPER(jenis_kelamin) IN ('P', 'PEREMPUAN') THEN 1 ELSE 0 END)"
                : '0';

            $rowsStat = $db->query("
                SELECT
                    id_dusun,
                    SUM(CASE WHEN {$kondisiHidup} THEN 1 ELSE 0 END) AS jumlah_jiwa,
                    {$ekspresiKk} AS jumlah_kk,
                    {$ekspresiLk} AS jumlah_lk,
                    {$ekspresiPr} AS jumlah_pr
                FROM penduduk
                WHERE id_dusun IS NOT NULL AND id_dusun > 0
                GROUP BY id_dusun
            ")->getResultArray();

            foreach ($rowsStat as $st) {
                $statPerDusun[(int) $st['id_dusun']] = [
                    'jumlah_jiwa' => (int) ($st['jumlah_jiwa'] ?? 0),
                    'jumlah_kk'   => (int) ($st['jumlah_kk'] ?? 0),
                    'jumlah_lk'   => (int) ($st['jumlah_lk'] ?? 0),
                    'jumlah_pr'   => (int) ($st['jumlah_pr'] ?? 0),
                ];
            }
        }

        $totalDusun = count($daftarDusun);
        $dusunAktif = 0;
        $totalKk    = 0;
        $totalJiwa  = 0;

        foreach ($daftarDusun as &$d) {
            $idDusun = (int) $d['id'];
            $st      = $statPerDusun[$idDusun] ?? [
                'jumlah_jiwa' => 0,
                'jumlah_kk'   => 0,
                'jumlah_lk'   => 0,
                'jumlah_pr'   => 0,
            ];

            $d['statistik'] = $st;
            if ((int) ($d['aktif'] ?? 1) === 1) {
                $dusunAktif++;
            }
            $totalKk   += $st['jumlah_kk'];
            $totalJiwa += $st['jumlah_jiwa'];
        }
        unset($d);

        return view('admin/wilayah/index', [
            'judul_halaman' => 'Pengaturan Wilayah & Dusun',
            'daftarDusun'   => $daftarDusun,
            'q'             => $q,
            'bolehKelola'   => $this->bolehAksesWilayah('ubah'),
            'sebutanKadus'  => trim((string) pengaturan_desa('sebutan_kepala_dusun', 'Kepala Dusun')) ?: 'Kepala Dusun',
            'ringkasan'     => [
                'total_dusun' => $totalDusun,
                'dusun_aktif' => $dusunAktif,
                'total_kk'    => $totalKk,
                'total_jiwa'  => $totalJiwa,
            ],
        ]);
    }

    /**
     * Endpoint AJAX pencarian penduduk untuk mengisi biodata Kepala Dusun secara otomatis.
     */
    public function cariWarga()
    {
        if (! $this->bolehAksesWilayah('lihat')) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q, 'UTF-8') < 2) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $db = \Config\Database::connect();
        if (! $db->tableExists('penduduk')) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $builder = $db->table('penduduk')
            ->select('penduduk.*, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->groupStart()
                ->like('penduduk.nik', $q)
                ->orLike('penduduk.nama_lengkap', $q)
            ->groupEnd();

        $kolPenduduk = $db->getFieldNames('penduduk');
        if (in_array('status_dasar', $kolPenduduk, true)) {
            $builder->where('penduduk.status_dasar', 'Hidup');
        }

        $rows  = $builder->orderBy('penduduk.nama_lengkap', 'ASC')->limit(12)->get()->getResultArray();
        $hasil = [];

        foreach ($rows as $r) {
            $noHp = (string) ($r['no_hp'] ?? ($r['telepon'] ?? ($r['no_telepon'] ?? '')));
            $hasil[] = [
                'id'           => (int) $r['id'],
                'nik'          => (string) ($r['nik'] ?? ''),
                'nama_lengkap' => (string) ($r['nama_lengkap'] ?? ''),
                'no_hp'        => $noHp,
                'id_dusun'     => (int) ($r['id_dusun'] ?? 0),
                'nama_dusun'   => (string) ($r['nama_dusun'] ?? ''),
            ];
        }

        return $this->response->setJSON(['hasil' => $hasil]);
    }

    /**
     * Form tambah data dusun baru.
     */
    public function tambah()
    {
        if (! $this->bolehAksesWilayah('tambah')) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Anda tidak memiliki hak akses menambah wilayah dusun.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $jumlahAda = $db->table('dusun')->countAllResults();
        $saranKode = 'DSN-' . str_pad((string) ($jumlahAda + 1), 2, '0', STR_PAD_LEFT);

        return view('admin/wilayah/form', [
            'judul_halaman' => 'Tambah Wilayah Dusun',
            'mode'          => 'tambah',
            'dusun'         => [
                'kode_dusun'         => $saranKode,
                'nama_dusun'         => '',
                'nik_kepala_dusun'   => '',
                'nama_kepala_dusun'  => '',
                'no_hp_kepala_dusun' => '',
                'cakupan_wilayah'    => '',
                'batas_wilayah'      => '',
                'keterangan'         => '',
                'aktif'              => 1,
            ],
        ]);
    }

    /**
     * Menyimpan data dusun baru ke database dan menyinkronkan Kepala Dusun.
     */
    public function simpan()
    {
        if (! $this->bolehAksesWilayah('tambah')) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Anda tidak memiliki hak akses menyimpan wilayah dusun.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $excel     = new ExcelPendudukService();
        $namaDusun = $excel->formatTitleCase((string) $this->request->getPost('nama_dusun'));

        if ($namaDusun === '') {
            return redirect()->back()->withInput()->with('error', 'Nama dusun wajib diisi.');
        }

        $duplikat = $db->table('dusun')
            ->where('LOWER(nama_dusun)', mb_strtolower($namaDusun, 'UTF-8'))
            ->countAllResults() > 0;

        if ($duplikat) {
            return redirect()->back()->withInput()->with('error', 'Nama dusun "' . $namaDusun . '" sudah terdaftar.');
        }

        $kodeDusun = strtoupper((string) preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $this->request->getPost('kode_dusun')));
        $nikKadus  = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nik_kepala_dusun'));
        if ($nikKadus !== '' && ! preg_match('/^\d{16}$/', $nikKadus)) {
            return redirect()->back()->withInput()->with('error', 'NIK Kepala Dusun harus terdiri dari 16 digit angka.');
        }

        $namaKadus = $excel->formatNamaGelar((string) $this->request->getPost('nama_kepala_dusun'));
        $noHpKadus = (string) preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_hp_kepala_dusun'));
        $sekarang  = date('Y-m-d H:i:s');

        $db->table('dusun')->insert([
            'kode_dusun'         => $kodeDusun !== '' ? $kodeDusun : null,
            'nama_dusun'         => $namaDusun,
            'nik_kepala_dusun'   => $nikKadus !== '' ? $nikKadus : null,
            'nama_kepala_dusun'  => $namaKadus !== '' ? $namaKadus : null,
            'no_hp_kepala_dusun' => $noHpKadus !== '' ? $noHpKadus : null,
            'cakupan_wilayah'    => trim((string) $this->request->getPost('cakupan_wilayah')) ?: null,
            'batas_wilayah'      => trim((string) $this->request->getPost('batas_wilayah')) ?: null,
            'keterangan'         => trim((string) $this->request->getPost('keterangan')) ?: null,
            'aktif'              => $this->request->getPost('aktif') === '0' ? 0 : 1,
            'created_at'         => $sekarang,
            'updated_at'         => $sekarang,
        ]);

        $idBaru = (int) $db->insertID();
        if ($idBaru > 0) {
            $this->sinkronKepalaWilayahKePerangkat($db, $idBaru, $namaDusun, $nikKadus, $namaKadus, $noHpKadus);
        }

        return redirect()->to(site_url('admin/wilayah'))->with('sukses', 'Wilayah ' . $namaDusun . ' berhasil ditambahkan.');
    }

    /**
     * Form ubah data dusun.
     */
    public function ubah(int $id)
    {
        if (! $this->bolehAksesWilayah('ubah')) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Anda tidak memiliki hak akses mengubah wilayah dusun.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $dusun = $db->table('dusun')->where('id', $id)->get()->getRowArray();
        if (! $dusun) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Data wilayah dusun tidak ditemukan.');
        }

        return view('admin/wilayah/form', [
            'judul_halaman' => 'Ubah Wilayah Dusun',
            'mode'          => 'ubah',
            'dusun'         => $dusun,
        ]);
    }

    /**
     * Memperbarui data dusun yang sudah ada dan menyinkronkan Kepala Dusun.
     */
    public function perbarui(int $id)
    {
        if (! $this->bolehAksesWilayah('ubah')) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Anda tidak memiliki hak akses memperbarui wilayah dusun.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $dusunLama = $db->table('dusun')->where('id', $id)->get()->getRowArray();
        if (! $dusunLama) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Data wilayah dusun tidak ditemukan.');
        }

        $excel     = new ExcelPendudukService();
        $namaDusun = $excel->formatTitleCase((string) $this->request->getPost('nama_dusun'));

        if ($namaDusun === '') {
            return redirect()->back()->withInput()->with('error', 'Nama dusun wajib diisi.');
        }

        $duplikat = $db->table('dusun')
            ->where('LOWER(nama_dusun)', mb_strtolower($namaDusun, 'UTF-8'))
            ->where('id !=', $id)
            ->countAllResults() > 0;

        if ($duplikat) {
            return redirect()->back()->withInput()->with('error', 'Nama dusun "' . $namaDusun . '" sudah digunakan.');
        }

        $kodeDusun = strtoupper((string) preg_replace('/[^A-Za-z0-9\-_]/', '', (string) $this->request->getPost('kode_dusun')));
        $nikKadus  = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nik_kepala_dusun'));
        if ($nikKadus !== '' && ! preg_match('/^\d{16}$/', $nikKadus)) {
            return redirect()->back()->withInput()->with('error', 'NIK Kepala Dusun harus terdiri dari 16 digit angka.');
        }

        $namaKadus = $excel->formatNamaGelar((string) $this->request->getPost('nama_kepala_dusun'));
        $noHpKadus = (string) preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_hp_kepala_dusun'));

        $db->table('dusun')->where('id', $id)->update([
            'kode_dusun'         => $kodeDusun !== '' ? $kodeDusun : null,
            'nama_dusun'         => $namaDusun,
            'nik_kepala_dusun'   => $nikKadus !== '' ? $nikKadus : null,
            'nama_kepala_dusun'  => $namaKadus !== '' ? $namaKadus : null,
            'no_hp_kepala_dusun' => $noHpKadus !== '' ? $noHpKadus : null,
            'cakupan_wilayah'    => trim((string) $this->request->getPost('cakupan_wilayah')) ?: null,
            'batas_wilayah'      => trim((string) $this->request->getPost('batas_wilayah')) ?: null,
            'keterangan'         => trim((string) $this->request->getPost('keterangan')) ?: null,
            'aktif'              => $this->request->getPost('aktif') === '0' ? 0 : 1,
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        $this->sinkronKepalaWilayahKePerangkat($db, $id, $namaDusun, $nikKadus, $namaKadus, $noHpKadus);

        return redirect()->to(site_url('admin/wilayah'))->with('sukses', 'Perubahan wilayah ' . $namaDusun . ' berhasil disimpan.');
    }

    /**
     * Menghapus data dusun apabila tidak terikat dengan data penduduk maupun surat keluar.
     */
    public function hapus(int $id)
    {
        if (! $this->bolehAksesWilayah('hapus')) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Anda tidak memiliki hak akses menghapus wilayah dusun.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $dusun = $db->table('dusun')->where('id', $id)->get()->getRowArray();
        if (! $dusun) {
            return redirect()->to(site_url('admin/wilayah'))->with('error', 'Data wilayah dusun tidak ditemukan.');
        }

        if ($db->tableExists('penduduk')) {
            $jumlahPenduduk = $db->table('penduduk')->where('id_dusun', $id)->countAllResults();
            if ($jumlahPenduduk > 0) {
                return redirect()->to(site_url('admin/wilayah'))->with(
                    'error',
                    'Wilayah ' . $dusun['nama_dusun'] . ' tidak dapat dihapus karena masih terhubung dengan ' . $jumlahPenduduk . ' data penduduk.'
                );
            }
        }

        if ($db->tableExists('surat_keluar')) {
            $jumlahSurat = $db->table('surat_keluar')->where('id_dusun', $id)->countAllResults();
            if ($jumlahSurat > 0) {
                return redirect()->to(site_url('admin/wilayah'))->with(
                    'error',
                    'Wilayah ' . $dusun['nama_dusun'] . ' tidak dapat dihapus karena tercatat pada ' . $jumlahSurat . ' arsip surat keluar.'
                );
            }
        }

        $db->table('perangkat_desa')
            ->where('jenis_unsur', 'KEPALA_WILAYAH')
            ->where('id_dusun', $id)
            ->delete();

        $db->table('dusun')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/wilayah'))->with('sukses', 'Wilayah ' . $dusun['nama_dusun'] . ' berhasil dihapus.');
    }

    /**
     * Sub-modul Khusus Penetapan & SK Kepala Wilayah (Kepala Dusun / Ulee Jurong / Kepala Lingkungan).
     */
    public function kepalaWilayah()
    {
        if (! $this->bolehAksesWilayah('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke halaman Kepala Wilayah.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $sebutanKadus = trim((string) pengaturan_desa('sebutan_kepala_dusun', 'Kepala Dusun')) ?: 'Kepala Dusun';
        $daftarDusun  = $db->table('dusun')->orderBy('kode_dusun', 'ASC')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        // Sinkronisasi awal apabila tabel dusun sudah punya Kepala Dusun tapi belum masuk ke perangkat_desa
        foreach ($daftarDusun as $dsn) {
            $namaKds = trim((string) ($dsn['nama_kepala_dusun'] ?? ''));
            if ($namaKds !== '') {
                $cekAda = $db->table('perangkat_desa')
                    ->where('jenis_unsur', 'KEPALA_WILAYAH')
                    ->where('id_dusun', (int) $dsn['id'])
                    ->countAllResults() > 0;

                if (! $cekAda) {
                    $this->sinkronKepalaWilayahKePerangkat(
                        $db,
                        (int) $dsn['id'],
                        (string) $dsn['nama_dusun'],
                        (string) ($dsn['nik_kepala_dusun'] ?? ''),
                        $namaKds,
                        (string) ($dsn['no_hp_kepala_dusun'] ?? '')
                    );
                }
            }
        }

        $daftarPejabat = $db->table('perangkat_desa')
            ->select('perangkat_desa.*, dusun.nama_dusun, dusun.kode_dusun')
            ->join('dusun', 'dusun.id = perangkat_desa.id_dusun', 'left')
            ->where('perangkat_desa.jenis_unsur', 'KEPALA_WILAYAH')
            ->orderBy('perangkat_desa.aktif', 'DESC')
            ->orderBy('dusun.kode_dusun', 'ASC')
            ->orderBy('dusun.nama_dusun', 'ASC')
            ->orderBy('perangkat_desa.id', 'DESC')
            ->get()
            ->getResultArray();

        $editId     = (int) ($this->request->getGet('ubah') ?? 0);
        $pejabatEdit = null;
        if ($editId > 0) {
            foreach ($daftarPejabat as $p) {
                if ((int) $p['id'] === $editId) {
                    $pejabatEdit = $p;
                    break;
                }
            }
        }

        return view('admin/wilayah/kepala_wilayah', [
            'judul_halaman' => 'Pengaturan ' . $sebutanKadus . ' (Kepala Wilayah)',
            'sebutanKadus'  => $sebutanKadus,
            'daftarDusun'   => $daftarDusun,
            'daftarPejabat' => $daftarPejabat,
            'pejabatEdit'   => $pejabatEdit,
            'bolehKelola'   => $this->bolehAksesWilayah('ubah'),
        ]);
    }

    /**
     * Menyimpan penetapan baru atau pembaruan SK Kepala Wilayah dan menyinkronkannya ke tabel dusun.
     */
    public function simpanKepalaWilayah()
    {
        if (! $this->bolehAksesWilayah('ubah')) {
            return redirect()->to(site_url('admin/wilayah/kepala-wilayah'))->with('error', 'Anda tidak memiliki hak akses menyimpan data Kepala Wilayah.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $excel       = new ExcelPendudukService();
        $id          = (int) ($this->request->getPost('id') ?? 0);
        $idDusun     = (int) ($this->request->getPost('id_dusun') ?? 0);
        $dusun       = $idDusun > 0 ? $db->table('dusun')->where('id', $idDusun)->get()->getRowArray() : null;

        if (! $dusun) {
            return redirect()->back()->withInput()->with('error', 'Pilih wilayah dusun yang valid terlebih dahulu.');
        }

        $nik = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        if (! preg_match('/^\d{16}$/', $nik)) {
            return redirect()->back()->withInput()->with('error', 'NIK wajib terdiri dari 16 digit angka.');
        }

        $namaLengkap = $excel->formatNamaGelar((string) $this->request->getPost('nama_lengkap'));
        if ($namaLengkap === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap pejabat wajib diisi.');
        }

        $tglSkRaw = trim((string) $this->request->getPost('tanggal_sk'));
        $tglSkDb  = $this->konversiTanggalKeDb($tglSkRaw);
        if ($tglSkRaw !== '' && $tglSkDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal SK wajib dd/mm/yyyy yang valid.');
        }

        $sebutanKadus = trim((string) pengaturan_desa('sebutan_kepala_dusun', 'Kepala Dusun')) ?: 'Kepala Dusun';
        $jabatanCustom = trim((string) $this->request->getPost('jabatan'));
        $jabatanFinal  = $jabatanCustom !== '' ? $jabatanCustom : trim($sebutanKadus . ' ' . $dusun['nama_dusun']);

        $noHp        = (string) preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_hp'));
        $nipNiap     = trim((string) $this->request->getPost('nip_niap'));
        $nomorSk     = trim((string) $this->request->getPost('nomor_sk'));
        $masaJabatan = trim((string) $this->request->getPost('masa_jabatan'));
        $statusAktif = $this->request->getPost('aktif') === '0' ? 0 : 1;
        $sekarang    = date('Y-m-d H:i:s');

        $warga = $db->tableExists('penduduk')
            ? $db->table('penduduk')->where('nik', $nik)->get()->getRowArray()
            : null;

        // Jika status diset Aktif, nonaktifkan pejabat kepala dusun sebelumnya pada dusun yang sama agar riwayat tetap rapi
        if ($statusAktif === 1) {
            $qNonaktif = $db->table('perangkat_desa')
                ->where('jenis_unsur', 'KEPALA_WILAYAH')
                ->where('id_dusun', $idDusun)
                ->where('aktif', 1);
            if ($id > 0) {
                $qNonaktif->where('id !=', $id);
            }
            $qNonaktif->update([
                'aktif'      => 0,
                'updated_at' => $sekarang,
            ]);
        }

        $payload = [
            'id_penduduk'         => $warga ? (int) $warga['id'] : null,
            'id_dusun'            => $idDusun,
            'jenis_unsur'         => 'KEPALA_WILAYAH',
            'jabatan'             => $jabatanFinal,
            'nip_niap'            => $nipNiap !== '' ? $nipNiap : null,
            'nik'                 => $nik,
            'nama_lengkap'        => $namaLengkap,
            'tempat_lahir'        => $warga['tempat_lahir'] ?? null,
            'tanggal_lahir'       => (! empty($warga['tanggal_lahir']) && $warga['tanggal_lahir'] !== '0000-00-00') ? $warga['tanggal_lahir'] : null,
            'jenis_kelamin'       => $warga['jenis_kelamin'] ?? null,
            'pendidikan_terakhir' => $warga['pendidikan_kk'] ?? ($warga['pendidikan_terakhir'] ?? null),
            'no_hp'               => $noHp !== '' ? $noHp : null,
            'alamat'              => $warga['alamat_sekarang'] ?? $dusun['nama_dusun'],
            'nomor_sk'            => $nomorSk !== '' ? $nomorSk : null,
            'tanggal_sk'          => $tglSkDb,
            'masa_jabatan'        => $masaJabatan !== '' ? $masaJabatan : null,
            'aktif'               => $statusAktif,
            'updated_at'          => $sekarang,
        ];

        if ($id > 0) {
            $db->table('perangkat_desa')->where('id', $id)->update($payload);
        } else {
            $payload['urutan']     = 20 + $idDusun;
            $payload['created_at'] = $sekarang;
            $db->table('perangkat_desa')->insert($payload);
        }

        // Sinkron balik ke tabel dusun
        if ($statusAktif === 1) {
            $db->table('dusun')->where('id', $idDusun)->update([
                'nik_kepala_dusun'   => $nik,
                'nama_kepala_dusun'  => $namaLengkap,
                'no_hp_kepala_dusun' => $noHp !== '' ? $noHp : null,
                'updated_at'         => $sekarang,
            ]);
        } else {
            $penggantiAktif = $db->table('perangkat_desa')
                ->where('jenis_unsur', 'KEPALA_WILAYAH')
                ->where('id_dusun', $idDusun)
                ->where('aktif', 1)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            $db->table('dusun')->where('id', $idDusun)->update([
                'nik_kepala_dusun'   => $penggantiAktif['nik'] ?? null,
                'nama_kepala_dusun'  => $penggantiAktif['nama_lengkap'] ?? null,
                'no_hp_kepala_dusun' => $penggantiAktif['no_hp'] ?? null,
                'updated_at'         => $sekarang,
            ]);
        }

        return redirect()->to(site_url('admin/wilayah/kepala-wilayah'))->with('sukses', 'Data ' . $jabatanFinal . ' berhasil disimpan dan disinkronkan.');
    }

    /**
     * Menghapus riwayat jabatan Kepala Wilayah dan menyegarkan data dusun terkait.
     */
    public function hapusKepalaWilayah(int $id)
    {
        if (! $this->bolehAksesWilayah('hapus')) {
            return redirect()->to(site_url('admin/wilayah/kepala-wilayah'))->with('error', 'Anda tidak memiliki hak akses menghapus data Kepala Wilayah.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelWilayah($db);

        $pejabat = $db->table('perangkat_desa')
            ->where('id', $id)
            ->where('jenis_unsur', 'KEPALA_WILAYAH')
            ->get()
            ->getRowArray();

        if (! $pejabat) {
            return redirect()->to(site_url('admin/wilayah/kepala-wilayah'))->with('error', 'Data pejabat kepala wilayah tidak ditemukan.');
        }

        $idDusun = (int) ($pejabat['id_dusun'] ?? 0);
        $db->table('perangkat_desa')->where('id', $id)->delete();

        if ($idDusun > 0) {
            $penggantiAktif = $db->table('perangkat_desa')
                ->where('jenis_unsur', 'KEPALA_WILAYAH')
                ->where('id_dusun', $idDusun)
                ->where('aktif', 1)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            $db->table('dusun')->where('id', $idDusun)->update([
                'nik_kepala_dusun'   => $penggantiAktif['nik'] ?? null,
                'nama_kepala_dusun'  => $penggantiAktif['nama_lengkap'] ?? null,
                'no_hp_kepala_dusun' => $penggantiAktif['no_hp'] ?? null,
                'updated_at'         => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to(site_url('admin/wilayah/kepala-wilayah'))->with('sukses', 'Data pejabat kepala wilayah berhasil dihapus.');
    }
}
