<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ExcelPendudukService;

class SuratController extends BaseController
{
    /**
     * Memastikan tabel jenis_surat dan surat_keluar tersedia serta terisi templat baku.
     */
    private function pastikanTabelSurat($db): void
    {
        if (! $db->tableExists('jenis_surat')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `jenis_surat` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kode_surat` VARCHAR(30) NOT NULL,
                    `klasifikasi_nomor` VARCHAR(30) NOT NULL DEFAULT '470',
                    `nama_surat` VARCHAR(150) NOT NULL,
                    `deskripsi` VARCHAR(255) NULL,
                    `judul_cetak` VARCHAR(180) NOT NULL,
                    `paragraf_pembuka` TEXT NOT NULL,
                    `paragraf_penutup` TEXT NOT NULL,
                    `kolom_tambahan` TEXT NULL,
                    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_kode_surat` (`kode_surat`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        if (! $db->tableExists('surat_keluar')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `surat_keluar` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `id_jenis_surat` INT UNSIGNED NOT NULL,
                    `nomor_urut` INT UNSIGNED NOT NULL DEFAULT 1,
                    `tahun_surat` SMALLINT UNSIGNED NOT NULL,
                    `nomor_surat` VARCHAR(120) NOT NULL,
                    `tanggal_surat` DATE NOT NULL,
                    `id_penduduk` INT UNSIGNED NULL,
                    `nik` VARCHAR(16) NOT NULL,
                    `nomor_kk` VARCHAR(16) NULL,
                    `nama_lengkap` VARCHAR(150) NOT NULL,
                    `jenis_kelamin` VARCHAR(20) NULL,
                    `tempat_lahir` VARCHAR(100) NULL,
                    `tanggal_lahir` DATE NULL,
                    `agama` VARCHAR(50) NULL,
                    `status_perkawinan` VARCHAR(50) NULL,
                    `jenis_pekerjaan` VARCHAR(100) NULL,
                    `kewarganegaraan` VARCHAR(20) NOT NULL DEFAULT 'WNI',
                    `id_dusun` INT UNSIGNED NULL,
                    `alamat_lengkap` TEXT NULL,
                    `data_tambahan` TEXT NULL,
                    `keperluan` VARCHAR(255) NULL,
                    `penanda_tangan_jabatan` VARCHAR(120) NULL,
                    `penanda_tangan_nama` VARCHAR(150) NULL,
                    `penanda_tangan_nip` VARCHAR(50) NULL,
                    `atas_nama` TINYINT(1) NOT NULL DEFAULT 0,
                    `status_surat` VARCHAR(30) NOT NULL DEFAULT 'TERBIT',
                    `kode_verifikasi` VARCHAR(64) NOT NULL,
                    `dibuat_oleh` INT UNSIGNED NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_kode_verifikasi` (`kode_verifikasi`),
                    KEY `idx_surat_jenis` (`id_jenis_surat`),
                    KEY `idx_surat_nik` (`nik`),
                    KEY `idx_surat_tanggal` (`tanggal_surat`),
                    KEY `idx_surat_dusun` (`id_dusun`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        // Isi templat surat standar apabila tabel jenis_surat masih kosong
        if ($db->table('jenis_surat')->countAllResults() === 0) {
            $sekarang = date('Y-m-d H:i:s');
            $templatBaku = [
                [
                    'kode_surat'        => 'SKD',
                    'klasifikasi_nomor' => '470',
                    'nama_surat'        => 'Surat Keterangan Domisili',
                    'deskripsi'         => 'Menerangkan tempat tinggal dan domisili resmi penduduk di wilayah setempat.',
                    'judul_cetak'       => 'SURAT KETERANGAN DOMISILI',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya bahwa penduduk tersebut di bawah ini:',
                    'paragraf_penutup'  => 'Nama tersebut di atas adalah benar warga yang berdomisili dan bertempat tinggal di wilayah kami sesuai data kependudukan yang berlaku. Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.',
                    'kolom_tambahan'    => json_encode([
                        ['name' => 'lama_domisili', 'label' => 'Lama Berdomisili', 'type' => 'text', 'placeholder' => 'Contoh: Sejak Tahun 2015 / 10 Tahun', 'required' => false],
                    ], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
                [
                    'kode_surat'        => 'SKTM',
                    'klasifikasi_nomor' => '401',
                    'nama_surat'        => 'Surat Keterangan Tidak Mampu',
                    'deskripsi'         => 'Pengantar keringanan biaya pendidikan, kesehatan, beasiswa, atau bantuan sosial.',
                    'judul_cetak'       => 'SURAT KETERANGAN TIDAK MAMPU',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya bahwa:',
                    'paragraf_penutup'  => 'Berdasarkan pengamatan serta data kondisi sosial ekonomi keluarga yang bersangkutan, nama tersebut di atas tergolong keluarga kurang mampu atau prasejahtera. Demikian surat keterangan ini diberikan untuk dipergunakan sebagaimana mestinya.',
                    'kolom_tambahan'    => json_encode([
                        ['name' => 'penghasilan_bulanan', 'label' => 'Perkiraan Penghasilan per Bulan', 'type' => 'text', 'placeholder' => 'Contoh: Rp 1.000.000', 'required' => false],
                        ['name' => 'jumlah_tanggungan', 'label' => 'Jumlah Tanggungan Keluarga', 'type' => 'text', 'placeholder' => 'Contoh: 4 Orang', 'required' => false],
                    ], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
                [
                    'kode_surat'        => 'SKU',
                    'klasifikasi_nomor' => '503',
                    'nama_surat'        => 'Surat Keterangan Usaha',
                    'deskripsi'         => 'Menerangkan kepemilikan dan kegiatan usaha mikro/kecil warga untuk perbankan atau perizinan.',
                    'judul_cetak'       => 'SURAT KETERANGAN USAHA',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya bahwa:',
                    'paragraf_penutup'  => 'Nama tersebut di atas benar memiliki dan menjalankan kegiatan usaha yang masih aktif berjalan hingga saat surat ini diterbitkan. Demikian surat keterangan usaha ini dibuat untuk dipergunakan sebagaimana mestinya.',
                    'kolom_tambahan'    => json_encode([
                        ['name' => 'nama_usaha', 'label' => 'Nama Usaha / Toko', 'type' => 'text', 'placeholder' => 'Contoh: UD. Tunas Jaya', 'required' => true],
                        ['name' => 'jenis_usaha', 'label' => 'Bidang / Jenis Usaha', 'type' => 'text', 'placeholder' => 'Contoh: Perdagangan Kelontong / Pertanian', 'required' => true],
                        ['name' => 'alamat_usaha', 'label' => 'Lokasi Tempat Usaha', 'type' => 'text', 'placeholder' => 'Alamat lengkap lokasi usaha', 'required' => true],
                        ['name' => 'tahun_mulai', 'label' => 'Tahun Mulai Usaha', 'type' => 'text', 'placeholder' => 'Contoh: 2021', 'required' => false],
                    ], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
                [
                    'kode_surat'        => 'SKBM',
                    'klasifikasi_nomor' => '474.2',
                    'nama_surat'        => 'Surat Keterangan Belum Menikah',
                    'deskripsi'         => 'Menerangkan status perkawinan penduduk masih lajang untuk keperluan pernikahan atau lamaran kerja.',
                    'judul_cetak'       => 'SURAT KETERANGAN BELUM MENIKAH',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya bahwa:',
                    'paragraf_penutup'  => 'Sepanjang pengetahuan kami dan sesuai catatan administrasi kependudukan yang ada, nama tersebut di atas benar berstatus belum pernah menikah. Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.',
                    'kolom_tambahan'    => json_encode([], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
                [
                    'kode_surat'        => 'SKK',
                    'klasifikasi_nomor' => '474.3',
                    'nama_surat'        => 'Surat Keterangan Kematian',
                    'deskripsi'         => 'Surat keterangan peristiwa meninggal dunia warga sebagai dasar penerbitan Akta Kematian Dukcapil.',
                    'judul_cetak'       => 'SURAT KETERANGAN KEMATIAN',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan bahwa penduduk dengan identitas berikut:',
                    'paragraf_penutup'  => 'Telah meninggal dunia sesuai rincian peristiwa tersebut di atas. Demikian surat keterangan kematian ini dibuat berdasarkan laporan keluarga untuk dipergunakan sebagaimana mestinya.',
                    'kolom_tambahan'    => json_encode([
                        ['name' => 'hari_meninggal', 'label' => 'Hari Meninggal', 'type' => 'text', 'placeholder' => 'Contoh: Senin', 'required' => true],
                        ['name' => 'tanggal_meninggal', 'label' => 'Tanggal Meninggal', 'type' => 'text', 'placeholder' => 'dd/mm/yyyy', 'required' => true],
                        ['name' => 'pukul_meninggal', 'label' => 'Pukul Meninggal', 'type' => 'text', 'placeholder' => 'Contoh: 08.30 WIB', 'required' => false],
                        ['name' => 'tempat_meninggal', 'label' => 'Tempat Meninggal', 'type' => 'text', 'placeholder' => 'Contoh: Rumah Kediaman / RSUD', 'required' => true],
                        ['name' => 'penyebab_meninggal', 'label' => 'Sebab Kematian', 'type' => 'text', 'placeholder' => 'Contoh: Sakit Biasa / Usia Lanjut', 'required' => false],
                        ['name' => 'nama_pelapor', 'label' => 'Nama Pelapor & Hubungan', 'type' => 'text', 'placeholder' => 'Contoh: Ahmad (Anak Kandung)', 'required' => false],
                    ], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
                [
                    'kode_surat'        => 'SKL',
                    'klasifikasi_nomor' => '474.1',
                    'nama_surat'        => 'Surat Keterangan Kelahiran',
                    'deskripsi'         => 'Keterangan kelahiran bayi dari pasangan penduduk setempat untuk pengurusan Akta Kelahiran.',
                    'judul_cetak'       => 'SURAT KETERANGAN KELAHIRAN',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya bahwa telah lahir seorang anak dari penduduk kami:',
                    'paragraf_penutup'  => 'Demikian surat keterangan kelahiran ini dibuat dengan sebenarnya sebagai bahan pengurusan administrasi kependudukan dan pencatatan sipil.',
                    'kolom_tambahan'    => json_encode([
                        ['name' => 'nama_bayi', 'label' => 'Nama Lengkap Bayi / Anak', 'type' => 'text', 'placeholder' => 'Nama lengkap anak yang lahir', 'required' => true],
                        ['name' => 'jk_bayi', 'label' => 'Jenis Kelamin Anak', 'type' => 'text', 'placeholder' => 'Laki-Laki / Perempuan', 'required' => true],
                        ['name' => 'tanggal_lahir_bayi', 'label' => 'Hari & Tanggal Lahir', 'type' => 'text', 'placeholder' => 'Contoh: Kamis, 03/12/2026', 'required' => true],
                        ['name' => 'tempat_lahir_bayi', 'label' => 'Tempat Kelahiran', 'type' => 'text', 'placeholder' => 'Contoh: Puskesmas / Bidan / Rumah', 'required' => true],
                        ['name' => 'anak_ke', 'label' => 'Anak Ke-', 'type' => 'text', 'placeholder' => 'Contoh: 2 (Kedua)', 'required' => false],
                        ['name' => 'nama_pasangan', 'label' => 'Nama Lengkap Suami / Istri', 'type' => 'text', 'placeholder' => 'Nama lengkap pasangan orang tua bayi', 'required' => true],
                    ], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
                [
                    'kode_surat'        => 'SKP',
                    'klasifikasi_nomor' => '475',
                    'nama_surat'        => 'Surat Pengantar Pindah Domisili',
                    'deskripsi'         => 'Pengantar perpindahan penduduk keluar wilayah desa/gampong menuju daerah tujuan baru.',
                    'judul_cetak'       => 'SURAT PENGANTAR PINDAH DOMISILI',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan permohonan pindah penduduk atas nama:',
                    'paragraf_penutup'  => 'Demikian surat pengantar pindah domisili ini diberikan untuk dipergunakan dalam proses penerbitan Surat Keterangan Pindah Warga Negara Indonesia pada instansi terkait.',
                    'kolom_tambahan'    => json_encode([
                        ['name' => 'alamat_tujuan', 'label' => 'Alamat Tujuan Pindah', 'type' => 'text', 'placeholder' => 'Jalan / Dusun tujuan pindah', 'required' => true],
                        ['name' => 'desa_kec_tujuan', 'label' => 'Desa & Kecamatan Tujuan', 'type' => 'text', 'placeholder' => 'Nama Desa/Kelurahan dan Kecamatan tujuan', 'required' => true],
                        ['name' => 'kab_prov_tujuan', 'label' => 'Kabupaten/Kota & Provinsi Tujuan', 'type' => 'text', 'placeholder' => 'Contoh: Kota Banda Aceh, Provinsi Aceh', 'required' => true],
                        ['name' => 'alasan_pindah', 'label' => 'Alasan Pindah', 'type' => 'text', 'placeholder' => 'Contoh: Pekerjaan / Ikut Suami / Pendidikan', 'required' => false],
                        ['name' => 'jumlah_pengikut', 'label' => 'Jumlah Anggota Keluarga Ikut Pindah', 'type' => 'text', 'placeholder' => 'Contoh: 2 Orang / Pindah Sendiri', 'required' => false],
                    ], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
                [
                    'kode_surat'        => 'SKCK',
                    'klasifikasi_nomor' => '331',
                    'nama_surat'        => 'Surat Pengantar Catatan Kepolisian',
                    'deskripsi'         => 'Surat pengantar kelakuan baik dari pemerintahan desa/gampong untuk pengurusan SKCK di Kepolisian.',
                    'judul_cetak'       => 'SURAT PENGANTAR CATATAN KEPOLISIAN',
                    'paragraf_pembuka'  => 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya bahwa:',
                    'paragraf_penutup'  => 'Sepanjang pengetahuan kami, yang bersangkutan berkelakuan baik dalam kehidupan bermasyarakat serta tidak pernah tersangkut perkara pidana maupun organisasi terlarang. Demikian surat pengantar ini dibuat untuk pengurusan Surat Keterangan Catatan Kepolisian.',
                    'kolom_tambahan'    => json_encode([], JSON_UNESCAPED_UNICODE),
                    'aktif'             => 1,
                    'created_at'        => $sekarang,
                    'updated_at'        => $sekarang,
                ],
            ];

            $db->table('jenis_surat')->insertBatch($templatBaku);
        }
    }

    /**
     * Mengambil pecahan kode wilayah desa 6 angka awal dan 4 angka akhir.
     */
    private function ambilPecahanKodeDesa(): array
    {
        $kodeWilayah = (string) pengaturan_desa('kode_wilayah_kemendagri', '');
        $hanyaAngka  = (string) preg_replace('/\D/', '', $kodeWilayah);

        $defaultAwal  = strlen($hanyaAngka) >= 6 ? substr($hanyaAngka, 0, 6) : '110314';
        $defaultAkhir = strlen($hanyaAngka) >= 10 ? substr($hanyaAngka, 6, 4) : '2020';

        $kodeAwal  = (string) preg_replace('/\D/', '', (string) pengaturan_desa('surat_kode_desa_awal', $defaultAwal));
        $kodeAkhir = (string) preg_replace('/\D/', '', (string) pengaturan_desa('surat_kode_desa_akhir', $defaultAkhir));

        return [
            'kode_6_awal'  => strlen($kodeAwal) === 6 ? $kodeAwal : $defaultAwal,
            'kode_4_akhir' => strlen($kodeAkhir) === 4 ? $kodeAkhir : $defaultAkhir,
        ];
    }

    /**
     * Menghasilkan nomor urut berikutnya dengan format:
     * {nomor_urut}/{kode_klasifikasi}/{nomor_desa_6_awal}/{nomor_desa_4_akhir}/{tahun_surat}
     */
    private function hasilkanNomorSuratOtomatis($db, array $jenisSurat, string $tanggalDb): array
    {
        $tahun = (int) date('Y', strtotime($tanggalDb));

        $rowMax = $db->table('surat_keluar')
            ->selectMax('nomor_urut', 'maks_urut')
            ->where('tahun_surat', $tahun)
            ->where('status_surat !=', 'DIBATALKAN')
            ->get()
            ->getRowArray();

        $maksDb          = (int) ($rowMax['maks_urut'] ?? 0);
        $tahunPengaturan = (int) pengaturan_desa('surat_tahun_urut_awal', (string) $tahun);
        $urutAwal        = ($tahunPengaturan === $tahun)
            ? max(1, (int) pengaturan_desa('surat_nomor_urut_awal', '1'))
            : 1;

        $nomorUrut = max($maksDb + 1, $urutAwal);

        $digitUrut = (int) pengaturan_desa('surat_digit_urut', '3');
        $digitUrut = in_array($digitUrut, [2, 3, 4], true) ? $digitUrut : 3;
        $urutPad   = str_pad((string) $nomorUrut, $digitUrut, '0', STR_PAD_LEFT);

        $klasifikasi = trim((string) ($jenisSurat['klasifikasi_nomor'] ?? '470')) ?: '470';
        $pecahanKode = $this->ambilPecahanKodeDesa();
        $kode6Awal   = $pecahanKode['kode_6_awal'];
        $kode4Akhir  = $pecahanKode['kode_4_akhir'];

        $nomorFormatted = $urutPad . '/' . $klasifikasi . '/' . $kode6Awal . '/' . $kode4Akhir . '/' . $tahun;

        return [
            'nomor_urut'   => $nomorUrut,
            'tahun_surat'  => $tahun,
            'nomor_surat'  => $nomorFormatted,
            'digit_urut'   => $digitUrut,
            'kode_6_awal'  => $kode6Awal,
            'kode_4_akhir' => $kode4Akhir,
        ];
    }

    /**
     * Konversi tanggal dd/mm/yyyy atau yyyy-mm-dd ke Y-m-d.
     */
    private function konversiTanggalKeDb(string $tanggal): ?string
    {
        $bersih = trim($tanggal);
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
     * Menyeragamkan variasi penulisan jenis kelamin dari database penduduk
     * agar selalu cocok dengan opsi dropdown form (Laki-Laki / Perempuan).
     */
    private function normalisasiJenisKelamin(?string $jk): string
    {
        $bersih = strtoupper(trim((string) $jk));
        if (in_array($bersih, ['P', 'PEREMPUAN', 'WANITA'], true)) {
            return 'Perempuan';
        }
        return 'Laki-Laki';
    }

    /**
     * Menyeragamkan penulisan agama agar cocok dengan opsi dropdown form.
     */
    private function normalisasiAgama(?string $agama): string
    {
        $bersih = strtoupper(trim((string) $agama));
        $peta = [
            'ISLAM'     => 'Islam',
            'KRISTEN'   => 'Kristen',
            'KATOLIK'   => 'Katolik',
            'HINDU'     => 'Hindu',
            'BUDDHA'    => 'Buddha',
            'BUDHA'     => 'Buddha',
            'KHONGHUCU' => 'Khonghucu',
            'KONGHUCU'  => 'Khonghucu',
        ];
        return $peta[$bersih] ?? 'Islam';
    }

    /**
     * Menyeragamkan penulisan status perkawinan agar cocok dengan opsi dropdown form.
     */
    private function normalisasiStatusPerkawinan(?string $status): string
    {
        $bersih = strtoupper(trim((string) $status));
        $peta = [
            'BELUM KAWIN'           => 'Belum Kawin',
            'KAWIN'                 => 'Kawin Tercatat',
            'KAWIN TERCATAT'        => 'Kawin Tercatat',
            'KAWIN BELUM TERCATAT'  => 'Kawin Belum Tercatat',
            'CERAI HIDUP'           => 'Cerai Hidup',
            'CERAI MATI'            => 'Cerai Mati',
        ];
        return $peta[$bersih] ?? 'Belum Kawin';
    }

    /**
     * Halaman utama Daftar Pelayanan & Arsip Surat Keluar.
     */
    public function index()
    {
        if (! punya_akses('surat', 'lihat') && ! punya_akses('surat', 'buat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Pelayanan Surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $terkunciDusun = filter_dusun_aktif();
        $pilihanLimit  = [10, 30, 100];
        $perPageReq    = (int) ($this->request->getGet('per_page') ?? 30);
        $perPage       = in_array($perPageReq, $pilihanLimit, true) ? $perPageReq : 30;

        $filter = [
            'q'          => trim((string) $this->request->getGet('q')),
            'jenis'      => trim((string) $this->request->getGet('jenis')),
            'dusun'      => $terkunciDusun ? (string) $terkunciDusun : trim((string) $this->request->getGet('dusun')),
            'status'     => strtoupper(trim((string) $this->request->getGet('status'))),
            'tgl_dari'   => trim((string) $this->request->getGet('tgl_dari')),
            'tgl_sampai' => trim((string) $this->request->getGet('tgl_sampai')),
        ];

        $builder = $db->table('surat_keluar')
            ->select('surat_keluar.*, jenis_surat.nama_surat, jenis_surat.kode_surat, dusun.nama_dusun')
            ->join('jenis_surat', 'jenis_surat.id = surat_keluar.id_jenis_surat', 'left')
            ->join('dusun', 'dusun.id = surat_keluar.id_dusun', 'left');

        if ($filter['q'] !== '') {
            $q = $filter['q'];
            $builder->groupStart()
                ->like('surat_keluar.nomor_surat', $q)
                ->orLike('surat_keluar.nik', $q)
                ->orLike('surat_keluar.nama_lengkap', $q)
                ->orLike('surat_keluar.keperluan', $q)
                ->groupEnd();
        }

        if ($filter['jenis'] !== '') {
            $builder->where('surat_keluar.id_jenis_surat', (int) $filter['jenis']);
        }

        if ($filter['dusun'] !== '') {
            $builder->where('surat_keluar.id_dusun', (int) $filter['dusun']);
        }

        if ($filter['status'] !== '') {
            $builder->where('surat_keluar.status_surat', $filter['status']);
        }

        if ($filter['tgl_dari'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter['tgl_dari'])) {
            $builder->where('surat_keluar.tanggal_surat >=', $filter['tgl_dari']);
        }

        if ($filter['tgl_sampai'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter['tgl_sampai'])) {
            $builder->where('surat_keluar.tanggal_surat <=', $filter['tgl_sampai']);
        }

        $halamanSaatIni = max(1, (int) ($this->request->getGet('page_surat') ?? 1));
        $offset         = ($halamanSaatIni - 1) * $perPage;

        $totalBaris  = (clone $builder)->countAllResults(false);
        $daftarSurat = $builder
            ->orderBy('surat_keluar.tanggal_surat', 'DESC')
            ->orderBy('surat_keluar.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $pager = service('pager');
        $pager->store('surat', $halamanSaatIni, $perPage, $totalBaris);

        // Statistik ringkas tahun dan bulan berjalan
        $tahunIni = (int) date('Y');
        $bulanIni = (int) date('n');
        $statBase = $db->table('surat_keluar');
        if ($terkunciDusun) {
            $statBase->where('id_dusun', (int) $terkunciDusun);
        }

        $stat = [
            'tahun'       => $tahunIni,
            'terbit_thn'  => (clone $statBase)->where('tahun_surat', $tahunIni)->where('status_surat', 'TERBIT')->countAllResults(),
            'terbit_bln'  => (clone $statBase)->where('tahun_surat', $tahunIni)->where('MONTH(tanggal_surat)', $bulanIni)->where('status_surat', 'TERBIT')->countAllResults(),
            'dibatalkan'  => (clone $statBase)->where('tahun_surat', $tahunIni)->where('status_surat', 'DIBATALKAN')->countAllResults(),
            'total_jenis' => $db->table('jenis_surat')->where('aktif', 1)->countAllResults(),
        ];

        $daftarJenis = $db->table('jenis_surat')->where('aktif', 1)->orderBy('id', 'ASC')->get()->getResultArray();
        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/surat/index', [
            'judul_halaman' => 'Pelayanan Surat & Arsip Surat Keluar',
            'daftarSurat'   => $daftarSurat,
            'pager'         => $pager,
            'perPage'       => $perPage,
            'pilihanLimit'  => $pilihanLimit,
            'filter'        => $filter,
            'daftarJenis'   => $daftarJenis,
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'statistik'     => $stat,
        ]);
    }

    /**
     * Endpoint AJAX pencarian penduduk untuk pengisian biodata pemohon surat secara otomatis.
     */
    public function cariWarga()
    {
        if (! punya_akses('surat', 'lihat') && ! punya_akses('surat', 'buat')) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $q             = trim((string) $this->request->getGet('q'));
        $terkunciDusun = filter_dusun_aktif();

        if (mb_strlen($q, 'UTF-8') < 2) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $db      = \Config\Database::connect();
        $builder = $db->table('penduduk')
            ->select('penduduk.*, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->groupStart()
                ->like('penduduk.nik', $q)
                ->orLike('penduduk.nomor_kk', $q)
                ->orLike('penduduk.nama_lengkap', $q)
            ->groupEnd();

        if ($terkunciDusun) {
            $builder->where('penduduk.id_dusun', (int) $terkunciDusun);
        }

        $rows  = $builder->orderBy('penduduk.status_dasar', 'ASC')->orderBy('penduduk.nama_lengkap', 'ASC')->limit(15)->get()->getResultArray();
        $hasil = [];

        foreach ($rows as $r) {
            $tglLahirIndo = (! empty($r['tanggal_lahir']) && $r['tanggal_lahir'] !== '0000-00-00')
                ? date('d/m/Y', strtotime($r['tanggal_lahir']))
                : '';

            $hasil[] = [
                'id'                => (int) $r['id'],
                'nik'               => (string) $r['nik'],
                'nomor_kk'          => (string) ($r['nomor_kk'] ?? ''),
                'nama_lengkap'      => (string) $r['nama_lengkap'],
                'jenis_kelamin'     => $this->normalisasiJenisKelamin($r['jenis_kelamin'] ?? ''),
                'tempat_lahir'      => (string) ($r['tempat_lahir'] ?? ''),
                'tanggal_lahir'     => $tglLahirIndo,
                'agama'             => $this->normalisasiAgama($r['agama'] ?? 'Islam'),
                'status_perkawinan' => $this->normalisasiStatusPerkawinan($r['status_perkawinan'] ?? 'Belum Kawin'),
                'jenis_pekerjaan'   => (string) ($r['jenis_pekerjaan'] ?? ''),
                'kewarganegaraan'   => strtoupper(trim((string) ($r['kewarganegaraan'] ?? 'WNI'))) ?: 'WNI',
                'id_dusun'          => (int) ($r['id_dusun'] ?? 0),
                'nama_dusun'        => (string) ($r['nama_dusun'] ?? ''),
                'alamat_sekarang'   => (string) ($r['alamat_sekarang'] ?? ''),
                'status_dasar'      => (string) ($r['status_dasar'] ?? 'Hidup'),
            ];
        }

        return $this->response->setJSON(['hasil' => $hasil]);
    }

    /**
     * Form pembuatan surat keterangan/pengantar baru.
     */
    public function buat()
    {
        if (! punya_akses('surat', 'buat') && ! punya_akses('surat', 'tambah')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses menerbitkan surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $daftarJenis = $db->table('jenis_surat')->where('aktif', 1)->orderBy('id', 'ASC')->get()->getResultArray();
        if (empty($daftarJenis)) {
            return redirect()->to(site_url('admin/surat/jenis'))->with('error', 'Belum ada jenis layanan surat yang aktif.');
        }

        $idJenisTerpilih = (int) ($this->request->getGet('jenis') ?: $daftarJenis[0]['id']);
        $jenisAktif      = null;
        foreach ($daftarJenis as $j) {
            if ((int) $j['id'] === $idJenisTerpilih) {
                $jenisAktif = $j;
                break;
            }
        }
        if (! $jenisAktif) {
            $jenisAktif = $daftarJenis[0];
        }

        $tanggalHariIni = date('Y-m-d');
        $nomorOtomatis  = $this->hasilkanNomorSuratOtomatis($db, $jenisAktif, $tanggalHariIni);
        $daftarDusun    = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        // Daftar penanda tangan resmi dari Pengaturan Desa
        $namaDesa      = trim((string) pengaturan_desa('nama_desa', ''));
        $sebutanKades  = trim((string) pengaturan_desa('sebutan_kepala_desa', 'Keuchik'));
        $namaKades     = trim((string) pengaturan_desa('nama_kepala_desa', ''));
        $nipKades      = trim((string) pengaturan_desa('nip_kepala_desa', ''));
        $sebutanSekdes = trim((string) pengaturan_desa('sebutan_sekretaris_desa', 'Sekretaris Gampong'));
        $namaSekdes    = trim((string) pengaturan_desa('nama_sekretaris_desa', ''));
        $nipSekdes     = trim((string) pengaturan_desa('nip_sekretaris_desa', ''));

        $jabatanKadesLengkap = trim($sebutanKades . ' ' . $namaDesa);

        $penandaTangan = [
            'kades' => [
                'label'   => $jabatanKadesLengkap . ($namaKades !== '' ? ' (' . $namaKades . ')' : ''),
                'jabatan' => $jabatanKadesLengkap,
                'nama'    => $namaKades,
                'nip'     => $nipKades,
            ],
            'sekdes' => [
                'label'   => 'a.n. ' . $jabatanKadesLengkap . ' / ' . $sebutanSekdes . ($namaSekdes !== '' ? ' (' . $namaSekdes . ')' : ''),
                'jabatan' => $sebutanSekdes,
                'nama'    => $namaSekdes,
                'nip'     => $nipSekdes,
            ],
        ];

        return view('admin/surat/form', [
            'judul_halaman' => 'Buat Surat Keterangan / Pengantar',
            'mode'          => 'buat',
            'surat'         => null,
            'daftarJenis'   => $daftarJenis,
            'jenisAktif'    => $jenisAktif,
            'nomorOtomatis' => $nomorOtomatis,
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => filter_dusun_aktif(),
            'penandaTangan' => $penandaTangan,
        ]);
    }

    /**
     * Menyimpan surat baru dan menerbitkan kode verifikasi QR.
     */
    public function simpan()
    {
        if (! punya_akses('surat', 'buat') && ! punya_akses('surat', 'tambah')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses menyimpan surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $excel         = new ExcelPendudukService();
        $terkunciDusun = filter_dusun_aktif();
        $idJenisSurat  = (int) $this->request->getPost('id_jenis_surat');
        $jenisSurat    = $db->table('jenis_surat')->where('id', $idJenisSurat)->get()->getRowArray();

        if (! $jenisSurat) {
            return redirect()->back()->withInput()->with('error', 'Jenis layanan surat tidak valid.');
        }

        $tglSuratDb = $this->konversiTanggalKeDb((string) $this->request->getPost('tanggal_surat'));
        if ($tglSuratDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Surat wajib dd/mm/yyyy yang valid.');
        }

        $nik = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        if (! preg_match('/^\d{16}$/', $nik)) {
            return redirect()->back()->withInput()->with('error', 'NIK pemohon wajib 16 digit angka.');
        }

        $namaLengkap = $excel->formatNamaGelar((string) $this->request->getPost('nama_lengkap'));
        if ($namaLengkap === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap pemohon wajib diisi.');
        }

        $tglLahirRaw = trim((string) $this->request->getPost('tanggal_lahir'));
        $tglLahirDb  = $tglLahirRaw !== '' ? $this->konversiTanggalKeDb($tglLahirRaw) : null;
        if ($tglLahirRaw !== '' && $tglLahirDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Lahir pemohon wajib dd/mm/yyyy yang valid.');
        }

        $idDusun   = $terkunciDusun ? (int) $terkunciDusun : (int) $this->request->getPost('id_dusun');
        $dusunRow  = $idDusun > 0 ? $db->table('dusun')->where('id', $idDusun)->get()->getRowArray() : null;
        $alamatRaw = trim((string) $this->request->getPost('alamat_lengkap'));
        $alamat    = $alamatRaw !== '' ? $excel->formatTitleCase($alamatRaw) : ($dusunRow['nama_dusun'] ?? '');

        // Penomoran surat otomatis atau kustom yang disinkronkan
        $autoInfo       = $this->hasilkanNomorSuratOtomatis($db, $jenisSurat, $tglSuratDb);
        $nomorInput     = trim((string) $this->request->getPost('nomor_surat'));
        $nomorUrutInput = (int) $this->request->getPost('nomor_urut');

        if ($nomorUrutInput <= 0 && preg_match('/^(\d+)\//', $nomorInput, $mUrut)) {
            $nomorUrutInput = (int) $mUrut[1];
        }

        $nomorUrutFinal = $nomorUrutInput > 0 ? $nomorUrutInput : $autoInfo['nomor_urut'];
        $nomorSurat     = $nomorInput !== '' ? strtoupper($nomorInput) : $autoInfo['nomor_surat'];

        // Kumpulkan data isian khusus per jenis surat
        $kolomDefinisi = json_decode((string) ($jenisSurat['kolom_tambahan'] ?? '[]'), true) ?: [];
        $dataTambahan  = [];
        $postTambahan  = (array) $this->request->getPost('tambahan');
        foreach ($kolomDefinisi as $def) {
            $kName = (string) ($def['name'] ?? '');
            if ($kName !== '') {
                $dataTambahan[$kName] = trim((string) ($postTambahan[$kName] ?? ''));
            }
        }

        // Data penanda tangan
        $modeTtd       = (string) ($this->request->getPost('mode_ttd') ?: 'kades');
        $namaDesa      = trim((string) pengaturan_desa('nama_desa', ''));
        $sebutanKades  = trim((string) pengaturan_desa('sebutan_kepala_desa', 'Keuchik'));
        $namaKades     = trim((string) pengaturan_desa('nama_kepala_desa', ''));
        $nipKades      = trim((string) pengaturan_desa('nip_kepala_desa', ''));
        $sebutanSekdes = trim((string) pengaturan_desa('sebutan_sekretaris_desa', 'Sekretaris Gampong'));
        $namaSekdes    = trim((string) pengaturan_desa('nama_sekretaris_desa', ''));
        $nipSekdes     = trim((string) pengaturan_desa('nip_sekretaris_desa', ''));

        if ($modeTtd === 'sekdes') {
            $atasNama   = 1;
            $ttdJabatan = $sebutanSekdes;
            $ttdNama    = $namaSekdes;
            $ttdNip     = $nipSekdes;
        } else {
            $atasNama   = 0;
            $ttdJabatan = trim($sebutanKades . ' ' . $namaDesa);
            $ttdNama    = $namaKades;
            $ttdNip     = $nipKades;
        }

        $sekarang       = date('Y-m-d H:i:s');
        $idOperator     = (int) (session()->get('admin_id') ?? 0);
        $idPenduduk     = (int) ($this->request->getPost('id_penduduk') ?? 0);
        $nomorKk        = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nomor_kk'));
        $kodeVerifikasi = bin2hex(random_bytes(16));

        $db->table('surat_keluar')->insert([
            'id_jenis_surat'         => $idJenisSurat,
            'nomor_urut'             => $nomorUrutFinal,
            'tahun_surat'            => $autoInfo['tahun_surat'],
            'nomor_surat'            => $nomorSurat,
            'tanggal_surat'          => $tglSuratDb,
            'id_penduduk'            => $idPenduduk > 0 ? $idPenduduk : null,
            'nik'                    => $nik,
            'nomor_kk'               => $nomorKk !== '' ? $nomorKk : null,
            'nama_lengkap'           => $namaLengkap,
            'jenis_kelamin'          => $this->normalisasiJenisKelamin((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'           => $excel->formatTitleCase((string) $this->request->getPost('tempat_lahir')),
            'tanggal_lahir'          => $tglLahirDb,
            'agama'                  => $this->normalisasiAgama((string) ($this->request->getPost('agama') ?: 'Islam')),
            'status_perkawinan'      => $this->normalisasiStatusPerkawinan((string) ($this->request->getPost('status_perkawinan') ?: 'Belum Kawin')),
            'jenis_pekerjaan'        => trim((string) $this->request->getPost('jenis_pekerjaan')),
            'kewarganegaraan'        => strtoupper(trim((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI'))),
            'id_dusun'               => $idDusun > 0 ? $idDusun : null,
            'alamat_lengkap'         => $alamat,
            'data_tambahan'          => json_encode($dataTambahan, JSON_UNESCAPED_UNICODE),
            'keperluan'              => trim((string) $this->request->getPost('keperluan')),
            'penanda_tangan_jabatan' => $ttdJabatan,
            'penanda_tangan_nama'    => $ttdNama,
            'penanda_tangan_nip'     => $ttdNip !== '' ? $ttdNip : null,
            'atas_nama'              => $atasNama,
            'status_surat'           => 'TERBIT',
            'kode_verifikasi'        => $kodeVerifikasi,
            'dibuat_oleh'            => $idOperator > 0 ? $idOperator : null,
            'created_at'             => $sekarang,
            'updated_at'             => $sekarang,
        ]);

        $idBaru = (int) $db->insertID();
        $aksi   = (string) ($this->request->getPost('aksi_simpan') ?: 'simpan');

        if ($aksi === 'simpan_cetak' && $idBaru > 0) {
            return redirect()->to(site_url('admin/surat/cetak/' . $idBaru));
        }

        return redirect()->to(site_url('admin/surat'))->with('sukses', 'Surat nomor ' . $nomorSurat . ' atas nama ' . $namaLengkap . ' berhasil diterbitkan.');
    }

    /**
     * Form ubah surat keluar yang sudah tersimpan.
     */
    public function ubah(int $id)
    {
        if (! punya_akses('surat', 'ubah')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses mengubah surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $terkunciDusun = filter_dusun_aktif();
        $surat         = $db->table('surat_keluar')->where('id', $id)->get()->getRowArray();

        if (! $surat || ($terkunciDusun && (int) ($surat['id_dusun'] ?? 0) !== (int) $terkunciDusun)) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Data surat tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        $surat['jenis_kelamin']     = $this->normalisasiJenisKelamin($surat['jenis_kelamin'] ?? '');
        $surat['agama']             = $this->normalisasiAgama($surat['agama'] ?? 'Islam');
        $surat['status_perkawinan'] = $this->normalisasiStatusPerkawinan($surat['status_perkawinan'] ?? 'Belum Kawin');

        $daftarJenis = $db->table('jenis_surat')->orderBy('id', 'ASC')->get()->getResultArray();
        $jenisAktif  = $db->table('jenis_surat')->where('id', (int) $surat['id_jenis_surat'])->get()->getRowArray() ?? ($daftarJenis[0] ?? []);
        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();
        $pecahanKode = $this->ambilPecahanKodeDesa();

        $namaDesa      = trim((string) pengaturan_desa('nama_desa', ''));
        $sebutanKades  = trim((string) pengaturan_desa('sebutan_kepala_desa', 'Keuchik'));
        $namaKades     = trim((string) pengaturan_desa('nama_kepala_desa', ''));
        $nipKades      = trim((string) pengaturan_desa('nip_kepala_desa', ''));
        $sebutanSekdes = trim((string) pengaturan_desa('sebutan_sekretaris_desa', 'Sekretaris Gampong'));
        $namaSekdes    = trim((string) pengaturan_desa('nama_sekretaris_desa', ''));
        $nipSekdes     = trim((string) pengaturan_desa('nip_sekretaris_desa', ''));

        $jabatanKadesLengkap = trim($sebutanKades . ' ' . $namaDesa);

        $penandaTangan = [
            'kades' => [
                'label'   => $jabatanKadesLengkap . ($namaKades !== '' ? ' (' . $namaKades . ')' : ''),
                'jabatan' => $jabatanKadesLengkap,
                'nama'    => $namaKades,
                'nip'     => $nipKades,
            ],
            'sekdes' => [
                'label'   => 'a.n. ' . $jabatanKadesLengkap . ' / ' . $sebutanSekdes . ($namaSekdes !== '' ? ' (' . $namaSekdes . ')' : ''),
                'jabatan' => $sebutanSekdes,
                'nama'    => $namaSekdes,
                'nip'     => $nipSekdes,
            ],
        ];

        return view('admin/surat/form', [
            'judul_halaman' => 'Ubah Data Surat Keluar',
            'mode'          => 'ubah',
            'surat'         => $surat,
            'daftarJenis'   => $daftarJenis,
            'jenisAktif'    => $jenisAktif,
            'nomorOtomatis' => [
                'nomor_urut'   => (int) $surat['nomor_urut'],
                'tahun_surat'  => (int) $surat['tahun_surat'],
                'nomor_surat'  => $surat['nomor_surat'],
                'digit_urut'   => (int) pengaturan_desa('surat_digit_urut', '3'),
                'kode_6_awal'  => $pecahanKode['kode_6_awal'],
                'kode_4_akhir' => $pecahanKode['kode_4_akhir'],
            ],
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'penandaTangan' => $penandaTangan,
        ]);
    }

    /**
     * Memperbarui data surat keluar yang sudah ada.
     */
    public function perbarui(int $id)
    {
        if (! punya_akses('surat', 'ubah')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses memperbarui surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $terkunciDusun = filter_dusun_aktif();
        $suratLama     = $db->table('surat_keluar')->where('id', $id)->get()->getRowArray();

        if (! $suratLama || ($terkunciDusun && (int) ($suratLama['id_dusun'] ?? 0) !== (int) $terkunciDusun)) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Data surat tidak ditemukan.');
        }

        $excel        = new ExcelPendudukService();
        $idJenisSurat = (int) $this->request->getPost('id_jenis_surat');
        $jenisSurat   = $db->table('jenis_surat')->where('id', $idJenisSurat)->get()->getRowArray();

        if (! $jenisSurat) {
            return redirect()->back()->withInput()->with('error', 'Jenis layanan surat tidak valid.');
        }

        $tglSuratDb = $this->konversiTanggalKeDb((string) $this->request->getPost('tanggal_surat'));
        if ($tglSuratDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Surat wajib dd/mm/yyyy yang valid.');
        }

        $nik = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        if (! preg_match('/^\d{16}$/', $nik)) {
            return redirect()->back()->withInput()->with('error', 'NIK pemohon wajib 16 digit angka.');
        }

        $namaLengkap = $excel->formatNamaGelar((string) $this->request->getPost('nama_lengkap'));
        if ($namaLengkap === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap pemohon wajib diisi.');
        }

        $tglLahirRaw = trim((string) $this->request->getPost('tanggal_lahir'));
        $tglLahirDb  = $tglLahirRaw !== '' ? $this->konversiTanggalKeDb($tglLahirRaw) : null;
        if ($tglLahirRaw !== '' && $tglLahirDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Lahir wajib dd/mm/yyyy yang valid.');
        }

        $idDusun   = $terkunciDusun ? (int) $terkunciDusun : (int) $this->request->getPost('id_dusun');
        $dusunRow  = $idDusun > 0 ? $db->table('dusun')->where('id', $idDusun)->get()->getRowArray() : null;
        $alamatRaw = trim((string) $this->request->getPost('alamat_lengkap'));
        $alamat    = $alamatRaw !== '' ? $excel->formatTitleCase($alamatRaw) : ($dusunRow['nama_dusun'] ?? '');

        $nomorInput     = trim((string) $this->request->getPost('nomor_surat'));
        $nomorSurat     = $nomorInput !== '' ? strtoupper($nomorInput) : (string) $suratLama['nomor_surat'];
        $nomorUrutInput = (int) $this->request->getPost('nomor_urut');

        if ($nomorUrutInput <= 0 && preg_match('/^(\d+)\//', $nomorSurat, $mUrut)) {
            $nomorUrutInput = (int) $mUrut[1];
        }
        $nomorUrutFinal = $nomorUrutInput > 0 ? $nomorUrutInput : (int) $suratLama['nomor_urut'];

        $kolomDefinisi = json_decode((string) ($jenisSurat['kolom_tambahan'] ?? '[]'), true) ?: [];
        $dataTambahan  = [];
        $postTambahan  = (array) $this->request->getPost('tambahan');
        foreach ($kolomDefinisi as $def) {
            $kName = (string) ($def['name'] ?? '');
            if ($kName !== '') {
                $dataTambahan[$kName] = trim((string) ($postTambahan[$kName] ?? ''));
            }
        }

        $modeTtd       = (string) ($this->request->getPost('mode_ttd') ?: 'kades');
        $namaDesa      = trim((string) pengaturan_desa('nama_desa', ''));
        $sebutanKades  = trim((string) pengaturan_desa('sebutan_kepala_desa', 'Keuchik'));
        $namaKades     = trim((string) pengaturan_desa('nama_kepala_desa', ''));
        $nipKades      = trim((string) pengaturan_desa('nip_kepala_desa', ''));
        $sebutanSekdes = trim((string) pengaturan_desa('sebutan_sekretaris_desa', 'Sekretaris Gampong'));
        $namaSekdes    = trim((string) pengaturan_desa('nama_sekretaris_desa', ''));
        $nipSekdes     = trim((string) pengaturan_desa('nip_sekretaris_desa', ''));

        if ($modeTtd === 'sekdes') {
            $atasNama   = 1;
            $ttdJabatan = $sebutanSekdes;
            $ttdNama    = $namaSekdes;
            $ttdNip     = $nipSekdes;
        } else {
            $atasNama   = 0;
            $ttdJabatan = trim($sebutanKades . ' ' . $namaDesa);
            $ttdNama    = $namaKades;
            $ttdNip     = $nipKades;
        }

        $idPenduduk = (int) ($this->request->getPost('id_penduduk') ?? 0);
        $nomorKk    = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nomor_kk'));

        $db->table('surat_keluar')->where('id', $id)->update([
            'id_jenis_surat'         => $idJenisSurat,
            'nomor_urut'             => $nomorUrutFinal,
            'nomor_surat'            => $nomorSurat,
            'tanggal_surat'          => $tglSuratDb,
            'tahun_surat'            => (int) date('Y', strtotime($tglSuratDb)),
            'id_penduduk'            => $idPenduduk > 0 ? $idPenduduk : null,
            'nik'                    => $nik,
            'nomor_kk'               => $nomorKk !== '' ? $nomorKk : null,
            'nama_lengkap'           => $namaLengkap,
            'jenis_kelamin'          => $this->normalisasiJenisKelamin((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'           => $excel->formatTitleCase((string) $this->request->getPost('tempat_lahir')),
            'tanggal_lahir'          => $tglLahirDb,
            'agama'                  => $this->normalisasiAgama((string) ($this->request->getPost('agama') ?: 'Islam')),
            'status_perkawinan'      => $this->normalisasiStatusPerkawinan((string) ($this->request->getPost('status_perkawinan') ?: 'Belum Kawin')),
            'jenis_pekerjaan'        => trim((string) $this->request->getPost('jenis_pekerjaan')),
            'kewarganegaraan'        => strtoupper(trim((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI'))),
            'id_dusun'               => $idDusun > 0 ? $idDusun : null,
            'alamat_lengkap'         => $alamat,
            'data_tambahan'          => json_encode($dataTambahan, JSON_UNESCAPED_UNICODE),
            'keperluan'              => trim((string) $this->request->getPost('keperluan')),
            'penanda_tangan_jabatan' => $ttdJabatan,
            'penanda_tangan_nama'    => $ttdNama,
            'penanda_tangan_nip'     => $ttdNip !== '' ? $ttdNip : null,
            'atas_nama'              => $atasNama,
            'updated_at'             => date('Y-m-d H:i:s'),
        ]);

        $aksi = (string) ($this->request->getPost('aksi_simpan') ?: 'simpan');
        if ($aksi === 'simpan_cetak') {
            return redirect()->to(site_url('admin/surat/cetak/' . $id));
        }

        return redirect()->to(site_url('admin/surat'))->with('sukses', 'Perubahan surat nomor ' . $nomorSurat . ' berhasil disimpan.');
    }

    /**
     * Halaman cetak dokumen surat resmi (F4/A4) dengan Kop Surat 5 Baris dan Kode QR Verifikasi.
     */
    public function cetak(int $id)
    {
        if (! punya_akses('surat', 'lihat')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses mencetak surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $terkunciDusun = filter_dusun_aktif();
        $surat         = $db->table('surat_keluar')
            ->select('surat_keluar.*, jenis_surat.nama_surat, jenis_surat.kode_surat, jenis_surat.judul_cetak, jenis_surat.paragraf_pembuka, jenis_surat.paragraf_penutup, jenis_surat.kolom_tambahan, dusun.nama_dusun')
            ->join('jenis_surat', 'jenis_surat.id = surat_keluar.id_jenis_surat', 'left')
            ->join('dusun', 'dusun.id = surat_keluar.id_dusun', 'left')
            ->where('surat_keluar.id', $id)
            ->get()
            ->getRowArray();

        if (! $surat || ($terkunciDusun && (int) ($surat['id_dusun'] ?? 0) !== (int) $terkunciDusun)) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Dokumen surat tidak ditemukan.');
        }

        return view('admin/surat/cetak', [
            'judul_halaman'   => ($surat['judul_cetak'] ?? 'Cetak Surat') . ' - ' . $surat['nama_lengkap'],
            'surat'           => $surat,
            'urlVerifikasi'   => site_url('verifikasi-surat/' . $surat['kode_verifikasi']),
            'pengaturanCetak' => [
                'ukuran_kertas' => pengaturan_desa('surat_ukuran_kertas', 'f4'),
                'tampilkan_qr'  => pengaturan_desa('surat_tampilkan_qr', '1'),
                'catatan_kaki'  => pengaturan_desa('surat_catatan_kaki', ''),
            ],
        ]);
    }

    /**
     * Membatalkan surat yang telah diterbitkan.
     */
    public function batalkan(int $id)
    {
        if (! punya_akses('surat', 'ubah')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses membatalkan surat.');
        }

        $db    = \Config\Database::connect();
        $surat = $db->table('surat_keluar')->where('id', $id)->get()->getRowArray();
        if (! $surat) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Surat tidak ditemukan.');
        }

        $db->table('surat_keluar')->where('id', $id)->update([
            'status_surat' => 'DIBATALKAN',
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/surat'))->with('sukses', 'Surat nomor ' . $surat['nomor_surat'] . ' telah dibatalkan.');
    }

    /**
     * Menghapus arsip surat keluar.
     */
    public function hapus(int $id)
    {
        if (! punya_akses('surat', 'hapus')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses menghapus arsip surat.');
        }

        $db    = \Config\Database::connect();
        $surat = $db->table('surat_keluar')->where('id', $id)->get()->getRowArray();
        if (! $surat) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Surat tidak ditemukan.');
        }

        $db->table('surat_keluar')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/surat'))->with('sukses', 'Arsip surat nomor ' . $surat['nomor_surat'] . ' berhasil dihapus.');
    }

    /**
     * Halaman pengelolaan daftar jenis & redaksi templat surat.
     */
    public function jenisSurat()
    {
        if (! punya_akses('surat', 'template') && ! punya_akses('surat', 'lihat')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses ke pengaturan jenis surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $daftarJenis = $db->table('jenis_surat')->orderBy('id', 'ASC')->get()->getResultArray();

        return view('admin/surat/jenis_surat', [
            'judul_halaman' => 'Pengaturan Jenis & Templat Surat',
            'daftarJenis'   => $daftarJenis,
            'bolehUbah'     => punya_akses('surat', 'template') || punya_akses('surat', 'ubah') || punya_akses('surat', 'tambah'),
        ]);
    }

    /**
     * Menyimpan penambahan atau pembaruan templat jenis surat.
     */
    public function simpanJenisSurat()
    {
        if (! punya_akses('surat', 'template') && ! punya_akses('surat', 'ubah')) {
            return redirect()->to(site_url('admin/surat/jenis'))->with('error', 'Anda tidak memiliki hak akses menyimpan jenis surat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $id          = (int) ($this->request->getPost('id') ?? 0);
        $kodeSurat   = strtoupper((string) preg_replace('/[^A-Za-z0-9\-]/', '', (string) $this->request->getPost('kode_surat')));
        $klasifikasi = trim((string) ($this->request->getPost('klasifikasi_nomor') ?: '470'));
        $namaSurat   = trim((string) $this->request->getPost('nama_surat'));
        $judulCetak  = strtoupper(trim((string) ($this->request->getPost('judul_cetak') ?: $namaSurat)));
        $deskripsi   = trim((string) $this->request->getPost('deskripsi'));
        $pembuka     = trim((string) $this->request->getPost('paragraf_pembuka'));
        $penutup     = trim((string) $this->request->getPost('paragraf_penutup'));

        if ($kodeSurat === '' || $namaSurat === '' || $pembuka === '' || $penutup === '') {
            return redirect()->to(site_url('admin/surat/jenis'))->with('error', 'Kode surat, nama surat, paragraf pembuka, dan paragraf penutup wajib diisi.');
        }

        $sekarang = date('Y-m-d H:i:s');

        if ($id > 0) {
            $db->table('jenis_surat')->where('id', $id)->update([
                'kode_surat'        => $kodeSurat,
                'klasifikasi_nomor' => $klasifikasi,
                'nama_surat'        => $namaSurat,
                'deskripsi'         => $deskripsi,
                'judul_cetak'       => $judulCetak,
                'paragraf_pembuka'  => $pembuka,
                'paragraf_penutup'  => $penutup,
                'updated_at'        => $sekarang,
            ]);
            return redirect()->to(site_url('admin/surat/jenis'))->with('sukses', 'Templat ' . $namaSurat . ' berhasil diperbarui.');
        }

        $duplikat = $db->table('jenis_surat')->where('kode_surat', $kodeSurat)->countAllResults() > 0;
        if ($duplikat) {
            return redirect()->to(site_url('admin/surat/jenis'))->with('error', 'Kode surat ' . $kodeSurat . ' sudah terdaftar.');
        }

        $db->table('jenis_surat')->insert([
            'kode_surat'        => $kodeSurat,
            'klasifikasi_nomor' => $klasifikasi,
            'nama_surat'        => $namaSurat,
            'deskripsi'         => $deskripsi,
            'judul_cetak'       => $judulCetak,
            'paragraf_pembuka'  => $pembuka,
            'paragraf_penutup'  => $penutup,
            'kolom_tambahan'    => json_encode([], JSON_UNESCAPED_UNICODE),
            'aktif'             => 1,
            'created_at'        => $sekarang,
            'updated_at'        => $sekarang,
        ]);

        return redirect()->to(site_url('admin/surat/jenis'))->with('sukses', 'Jenis layanan ' . $namaSurat . ' berhasil ditambahkan.');
    }

    /**
     * Mengaktifkan atau menonaktifkan jenis layanan surat.
     */
    public function toggleJenisSurat(int $id)
    {
        if (! punya_akses('surat', 'template') && ! punya_akses('surat', 'ubah')) {
            return redirect()->to(site_url('admin/surat/jenis'))->with('error', 'Anda tidak memiliki hak akses mengubah status jenis surat.');
        }

        $db    = \Config\Database::connect();
        $jenis = $db->table('jenis_surat')->where('id', $id)->get()->getRowArray();
        if (! $jenis) {
            return redirect()->to(site_url('admin/surat/jenis'))->with('error', 'Jenis surat tidak ditemukan.');
        }

        $statusBaru = ((int) $jenis['aktif'] === 1) ? 0 : 1;
        $db->table('jenis_surat')->where('id', $id)->update([
            'aktif'      => $statusBaru,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/surat/jenis'))->with('sukses', 'Status layanan ' . $jenis['nama_surat'] . ' diperbarui.');
    }

    /**
     * Halaman publik verifikasi keaslian dokumen surat saat kode QR dipindai.
     */
    public function verifikasiPublik(string $kode)
    {
        $db = \Config\Database::connect();
        $this->pastikanTabelSurat($db);

        $kodeBersih = (string) preg_replace('/[^a-f0-9]/i', '', $kode);
        $surat      = null;

        if ($kodeBersih !== '') {
            $surat = $db->table('surat_keluar')
                ->select('surat_keluar.*, jenis_surat.nama_surat, jenis_surat.judul_cetak')
                ->join('jenis_surat', 'jenis_surat.id = surat_keluar.id_jenis_surat', 'left')
                ->where('surat_keluar.kode_verifikasi', $kodeBersih)
                ->get()
                ->getRowArray();
        }

        return view('admin/surat/verifikasi_publik', [
            'surat' => $surat,
        ]);
    }

    /**
     * Halaman Pengaturan Penomoran, Ukuran Kertas Default, dan Verifikasi QR Surat.
     */
    public function pengaturanSurat()
    {
        if (! punya_akses('surat', 'pengaturan') && ! punya_akses('surat', 'ubah')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses ke Pengaturan Surat.');
        }

        $pecahanKode = $this->ambilPecahanKodeDesa();

        $pengaturan = [
            'surat_kode_desa_awal'  => $pecahanKode['kode_6_awal'],
            'surat_kode_desa_akhir' => $pecahanKode['kode_4_akhir'],
            'surat_digit_urut'      => pengaturan_desa('surat_digit_urut', '3'),
            'surat_nomor_urut_awal' => pengaturan_desa('surat_nomor_urut_awal', '1'),
            'surat_ukuran_kertas'   => pengaturan_desa('surat_ukuran_kertas', 'f4'),
            'surat_tampilkan_qr'    => pengaturan_desa('surat_tampilkan_qr', '1'),
            'surat_penanda_default' => pengaturan_desa('surat_penanda_default', 'kades'),
            'surat_catatan_kaki'    => pengaturan_desa('surat_catatan_kaki', ''),
        ];

        return view('admin/surat/pengaturan', [
            'judul_halaman' => 'Pengaturan Pelayanan Surat',
            'pengaturan'    => $pengaturan,
        ]);
    }

    /**
     * Menyimpan konfigurasi penomoran dan cetakan surat ke tabel pengaturan desa.
     */
    public function simpanPengaturanSurat()
    {
        if (! punya_akses('surat', 'pengaturan') && ! punya_akses('surat', 'ubah')) {
            return redirect()->to(site_url('admin/surat'))->with('error', 'Anda tidak memiliki hak akses menyimpan pengaturan surat.');
        }

        $pecahanDefault = $this->ambilPecahanKodeDesa();
        $kodeAwalIn     = (string) preg_replace('/\D/', '', (string) $this->request->getPost('surat_kode_desa_awal'));
        $kodeAkhirIn    = (string) preg_replace('/\D/', '', (string) $this->request->getPost('surat_kode_desa_akhir'));

        $kode6Awal  = strlen($kodeAwalIn) === 6 ? $kodeAwalIn : $pecahanDefault['kode_6_awal'];
        $kode4Akhir = strlen($kodeAkhirIn) === 4 ? $kodeAkhirIn : $pecahanDefault['kode_4_akhir'];

        $digitUrut  = (int) ($this->request->getPost('surat_digit_urut') ?? 3);
        $digitUrut  = in_array($digitUrut, [2, 3, 4], true) ? $digitUrut : 3;
        $urutAwal   = max(1, (int) ($this->request->getPost('surat_nomor_urut_awal') ?? 1));
        $kertas     = in_array($this->request->getPost('surat_ukuran_kertas'), ['f4', 'a4'], true) ? $this->request->getPost('surat_ukuran_kertas') : 'f4';
        $tampilQr   = $this->request->getPost('surat_tampilkan_qr') === '1' ? '1' : '0';
        $ttdDefault = in_array($this->request->getPost('surat_penanda_default'), ['kades', 'sekdes'], true) ? $this->request->getPost('surat_penanda_default') : 'kades';
        $catatan    = trim((string) $this->request->getPost('surat_catatan_kaki'));

        $db = \Config\Database::connect();
        $this->simpanPengaturanKeDb($db, [
            'surat_kode_desa_awal'  => $kode6Awal,
            'surat_kode_desa_akhir' => $kode4Akhir,
            'surat_digit_urut'      => (string) $digitUrut,
            'surat_nomor_urut_awal' => (string) $urutAwal,
            'surat_tahun_urut_awal' => date('Y'),
            'surat_ukuran_kertas'   => $kertas,
            'surat_tampilkan_qr'    => $tampilQr,
            'surat_penanda_default' => $ttdDefault,
            'surat_catatan_kaki'    => $catatan,
        ]);

        return redirect()->to(site_url('admin/surat/pengaturan'))->with('sukses', 'Pengaturan pelayanan surat berhasil disimpan.');
    }

/**
     * Menyimpan konfigurasi surat baik pada tabel key-value maupun tabel satu-baris pengaturan_desa.
     */
    private function simpanPengaturanKeDb($db, array $data): void
    {
        $namaTabel = null;
        foreach (['pengaturan_desa', 'pengaturan', 'settings'] as $kandidat) {
            if ($db->tableExists($kandidat)) {
                $namaTabel = $kandidat;
                break;
            }
        }
        if ($namaTabel === null) {
            return;
        }

        $kolom    = $db->getFieldNames($namaTabel);
        $kolKunci = null;
        foreach (['kunci', 'key', 'nama_pengaturan', 'setting_key'] as $kKunci) {
            if (in_array($kKunci, $kolom, true)) {
                $kolKunci = $kKunci;
                break;
            }
        }

        $kolNilai = null;
        foreach (['nilai', 'value', 'isi', 'nilai_pengaturan', 'setting_value'] as $kNilai) {
            if (in_array($kNilai, $kolom, true)) {
                $kolNilai = $kNilai;
                break;
            }
        }

        $sekarang = date('Y-m-d H:i:s');

        // Mode 1: Tabel pasangan kunci-nilai (key-value)
        if ($kolKunci !== null && $kolNilai !== null) {
            foreach ($data as $k => $v) {
                $ada = $db->table($namaTabel)->where($kolKunci, $k)->countAllResults() > 0;
                if ($ada) {
                    $upd = [$kolNilai => (string) $v];
                    if (in_array('updated_at', $kolom, true)) {
                        $upd['updated_at'] = $sekarang;
                    }
                    $db->table($namaTabel)->where($kolKunci, $k)->update($upd);
                } else {
                    $ins = [$kolKunci => $k, $kolNilai => (string) $v];
                    if (in_array('created_at', $kolom, true)) {
                        $ins['created_at'] = $sekarang;
                    }
                    if (in_array('updated_at', $kolom, true)) {
                        $ins['updated_at'] = $sekarang;
                    }
                    $db->table($namaTabel)->insert($ins);
                }
            }
        } else {
            // Mode 2: Tabel satu baris (setiap kunci pengaturan adalah kolom pada tabel)
            $tabelEsc = $db->escapeIdentifiers($namaTabel);
            foreach ($data as $k => $v) {
                if (! preg_match('/^[a-zA-Z0-9_]+$/', $k)) {
                    continue;
                }
                if (! in_array($k, $kolom, true)) {
                    $tipeKolom = ($k === 'surat_catatan_kaki') ? 'TEXT NULL' : 'VARCHAR(100) NULL';
                    $kolEsc    = $db->escapeIdentifiers($k);
                    $db->query("ALTER TABLE {$tabelEsc} ADD COLUMN {$kolEsc} {$tipeKolom}");
                    $kolom[] = $k;
                }
            }

            $payload = [];
            foreach ($data as $k => $v) {
                if (in_array($k, $kolom, true)) {
                    $payload[$k] = (string) $v;
                }
            }

            if (! empty($payload)) {
                $barisPertama = $db->table($namaTabel)->get(1)->getRowArray();
                if ($barisPertama) {
                    if (in_array('updated_at', $kolom, true)) {
                        $payload['updated_at'] = $sekarang;
                    }
                    $builder = $db->table($namaTabel);
                    if (isset($barisPertama['id'])) {
                        $builder->where('id', $barisPertama['id']);
                    }
                    $builder->update($payload);
                } else {
                    if (in_array('created_at', $kolom, true)) {
                        $payload['created_at'] = $sekarang;
                    }
                    if (in_array('updated_at', $kolom, true)) {
                        $payload['updated_at'] = $sekarang;
                    }
                    $db->table($namaTabel)->insert($payload);
                }
            }
        }

        // Bersihkan cache sesi pengaturan desa jika helper menyimpannya di session
        session()->remove(['pengaturan_desa', 'cache_pengaturan_desa']);
    }
}
