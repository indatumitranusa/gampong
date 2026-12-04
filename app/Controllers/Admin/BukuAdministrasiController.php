<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class BukuAdministrasiController extends BaseController
{
    /**
     * Memeriksa hak akses pengguna pada modul buku_administrasi.
     */
    private function cekIzin(string $aksi = 'lihat'): bool
    {
        $admin = perangkat_login() ?? [];
        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }
        if (function_exists('punya_akses')) {
            return punya_akses('buku_administrasi', $aksi);
        }
        return true;
    }

    /**
     * Definisi metadata lengkap 9 Buku Administrasi Umum sesuai Permendagri No. 47 Tahun 2016.
     */
    private function daftarMetadataBuku(): array
    {
        $sebutanDesa  = pengaturan_desa('sebutan_desa', 'Gampong');
        $sebutanKades = pengaturan_desa('sebutan_kepala_desa', 'Keuchik');

        return [
            'peraturan-desa' => [
                'kode'      => 'Model A.1',
                'slug'      => 'peraturan-desa',
                'tabel'     => 'buku_peraturan_desa',
                'judul'     => 'Buku Peraturan di ' . $sebutanDesa,
                'singkat'   => 'Peraturan ' . $sebutanDesa,
                'deskripsi' => 'Mencatat Peraturan ' . $sebutanDesa . ', Peraturan ' . $sebutanKades . ', dan Peraturan Bersama Kepala ' . $sebutanDesa . '.',
                'auto_sync' => false,
                'kolom_tgl' => 'tanggal_ditetapkan',
                'urut_sql'  => 'tanggal_ditetapkan DESC, id DESC',
            ],
            'keputusan-kades' => [
                'kode'      => 'Model A.2',
                'slug'      => 'keputusan-kades',
                'tabel'     => 'buku_keputusan_kades',
                'judul'     => 'Buku Keputusan ' . $sebutanKades,
                'singkat'   => 'Keputusan ' . $sebutanKades,
                'deskripsi' => 'Mencatat seluruh Surat Keputusan yang ditetapkan oleh ' . $sebutanKades . '.',
                'auto_sync' => false,
                'kolom_tgl' => 'tanggal_keputusan',
                'urut_sql'  => 'tanggal_keputusan DESC, id DESC',
            ],
            'inventaris-desa' => [
                'kode'      => 'Model A.3',
                'slug'      => 'inventaris-desa',
                'tabel'     => 'buku_inventaris_desa',
                'judul'     => 'Buku Inventaris dan Kekayaan ' . $sebutanDesa,
                'singkat'   => 'Inventaris & Kekayaan',
                'deskripsi' => 'Mencatat seluruh aset, barang bergerak, bangunan, asal perolehan, kondisi awal/akhir tahun, dan penghapusan aset.',
                'auto_sync' => false,
                'kolom_tgl' => 'tanggal_perolehan',
                'urut_sql'  => 'tahun_anggaran DESC, id DESC',
            ],
            'aparat-desa' => [
                'kode'      => 'Model A.4',
                'slug'      => 'aparat-desa',
                'tabel'     => 'buku_aparat_desa',
                'judul'     => 'Buku Aparat Pemerintah ' . $sebutanDesa,
                'singkat'   => 'Aparat Pemerintah',
                'deskripsi' => 'Mencatat data lengkap perangkat pemerintahan, NIAP/NIP, pendidikan, serta SK pengangkatan dan pemberhentian.',
                'auto_sync' => true,
                'sumber'    => 'Tersinkronisasi otomatis dengan modul Perangkat ' . $sebutanDesa,
                'kolom_tgl' => 'tanggal_pengangkatan',
                'urut_sql'  => 'urutan ASC, id ASC',
            ],
            'tanah-kas-desa' => [
                'kode'      => 'Model A.5',
                'slug'      => 'tanah-kas-desa',
                'tabel'     => 'buku_tanah_kas_desa',
                'judul'     => 'Buku Tanah Kas ' . $sebutanDesa,
                'singkat'   => 'Tanah Kas ' . $sebutanDesa,
                'deskripsi' => 'Mencatat asal, luas, kelas, peruntukan, patok batas, papan nama, dan mutasi Tanah Kas ' . $sebutanDesa . '.',
                'auto_sync' => false,
                'kolom_tgl' => 'tanggal_perolehan',
                'urut_sql'  => 'id DESC',
            ],
            'tanah-di-desa' => [
                'kode'      => 'Model A.6',
                'slug'      => 'tanah-di-desa',
                'tabel'     => 'buku_tanah_desa',
                'judul'     => 'Buku Tanah di ' . $sebutanDesa,
                'singkat'   => 'Tanah di ' . $sebutanDesa,
                'deskripsi' => 'Mencatat kepemilikan tanah perorangan/badan hukum, status hak tanah, luas, serta penggunaan lahan.',
                'auto_sync' => false,
                'kolom_tgl' => 'created_at',
                'urut_sql'  => 'id DESC',
            ],
            'agenda' => [
                'kode'      => 'Model A.7',
                'slug'      => 'agenda',
                'tabel'     => 'buku_agenda',
                'judul'     => 'Buku Agenda Surat Masuk & Keluar',
                'singkat'   => 'Agenda Surat',
                'deskripsi' => 'Mencatat surat masuk secara manual serta menyinkronkan surat keluar secara otomatis dari modul Pelayanan Surat.',
                'auto_sync' => true,
                'sumber'    => 'Surat Keluar tersinkronisasi otomatis dengan modul Pelayanan Surat',
                'kolom_tgl' => 'tanggal_agenda',
                'urut_sql'  => 'tanggal_agenda DESC, id DESC',
            ],
            'ekspedisi' => [
                'kode'      => 'Model A.8',
                'slug'      => 'ekspedisi',
                'tabel'     => 'buku_ekspedisi',
                'judul'     => 'Buku Ekspedisi',
                'singkat'   => 'Buku Ekspedisi',
                'deskripsi' => 'Mencatat tanda terima dan riwayat pengiriman surat keluar beserta tujuan dan penerima surat.',
                'auto_sync' => true,
                'sumber'    => 'Tersinkronisasi otomatis dari Surat Keluar Pelayanan Surat',
                'kolom_tgl' => 'tanggal_pengiriman',
                'urut_sql'  => 'tanggal_pengiriman DESC, id DESC',
            ],
            'lembaran-desa' => [
                'kode'      => 'Model A.9',
                'slug'      => 'lembaran-desa',
                'tabel'     => 'buku_lembaran_desa',
                'judul'     => 'Buku Lembaran ' . $sebutanDesa . ' dan Berita ' . $sebutanDesa,
                'singkat'   => 'Lembaran & Berita',
                'deskripsi' => 'Mencatat pengundangan Peraturan ' . $sebutanDesa . ' dalam Lembaran dan Peraturan ' . $sebutanKades . ' dalam Berita.',
                'auto_sync' => false,
                'kolom_tgl' => 'tanggal_diundangkan',
                'urut_sql'  => 'tanggal_diundangkan DESC, id DESC',
            ],
        ];
    }

    /**
     * Membuat seluruh tabel Buku Administrasi Umum secara otomatis jika belum tersedia.
     */
    private function pastikanSkemaDatabase($db): void
    {
        // 1. Model A.1: Buku Peraturan di Desa
        if (! $db->tableExists('buku_peraturan_desa')) {
            $db->query("CREATE TABLE `buku_peraturan_desa` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `jenis_peraturan` VARCHAR(100) NOT NULL DEFAULT 'Peraturan Desa',
                `nomor_ditetapkan` VARCHAR(100) NOT NULL,
                `tanggal_ditetapkan` DATE NOT NULL,
                `tentang` VARCHAR(255) NOT NULL,
                `uraian_singkat` TEXT NULL,
                `tanggal_kesepakatan` DATE NULL,
                `nomor_dilaporkan` VARCHAR(100) NULL,
                `tanggal_dilaporkan` DATE NULL,
                `nomor_diundangkan` VARCHAR(100) NULL,
                `tanggal_diundangkan` DATE NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 2. Model A.2: Buku Keputusan Kepala Desa / Keuchik
        if (! $db->tableExists('buku_keputusan_kades')) {
            $db->query("CREATE TABLE `buku_keputusan_kades` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `nomor_keputusan` VARCHAR(100) NOT NULL,
                `tanggal_keputusan` DATE NOT NULL,
                `tentang` VARCHAR(255) NOT NULL,
                `uraian_singkat` TEXT NULL,
                `nomor_dilaporkan` VARCHAR(100) NULL,
                `tanggal_dilaporkan` DATE NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 3. Model A.3: Buku Inventaris dan Kekayaan Desa
        if (! $db->tableExists('buku_inventaris_desa')) {
            $db->query("CREATE TABLE `buku_inventaris_desa` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tahun_anggaran` YEAR NOT NULL,
                `kode_barang` VARCHAR(60) NULL,
                `jenis_barang` VARCHAR(200) NOT NULL,
                `tanggal_perolehan` DATE NULL,
                `asal_dibeli_sendiri` INT NOT NULL DEFAULT 0,
                `asal_bantuan_pemerintah` INT NOT NULL DEFAULT 0,
                `asal_bantuan_provinsi` INT NOT NULL DEFAULT 0,
                `asal_bantuan_kabkota` INT NOT NULL DEFAULT 0,
                `asal_sumbangan` INT NOT NULL DEFAULT 0,
                `awal_baik` INT NOT NULL DEFAULT 0,
                `awal_rusak` INT NOT NULL DEFAULT 0,
                `hapus_rusak` INT NOT NULL DEFAULT 0,
                `hapus_dijual` INT NOT NULL DEFAULT 0,
                `hapus_disumbangkan` INT NOT NULL DEFAULT 0,
                `tanggal_penghapusan` DATE NULL,
                `akhir_baik` INT NOT NULL DEFAULT 0,
                `akhir_rusak` INT NOT NULL DEFAULT 0,
                `nilai_perolehan` DECIMAL(16,2) NOT NULL DEFAULT 0,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 4. Model A.4: Buku Aparat Pemerintah Desa (Dapat sinkron dari perangkat_desa)
        if (! $db->tableExists('buku_aparat_desa')) {
            $db->query("CREATE TABLE `buku_aparat_desa` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `sumber_modul` VARCHAR(40) NOT NULL DEFAULT 'manual',
                `sumber_id` INT UNSIGNED NULL,
                `urutan` INT NOT NULL DEFAULT 99,
                `nama_lengkap` VARCHAR(160) NOT NULL,
                `niap` VARCHAR(60) NULL,
                `nip` VARCHAR(60) NULL,
                `jenis_kelamin` VARCHAR(20) NOT NULL DEFAULT 'Laki-laki',
                `tempat_lahir` VARCHAR(100) NULL,
                `tanggal_lahir` DATE NULL,
                `agama` VARCHAR(40) NULL DEFAULT 'Islam',
                `pangkat_golongan` VARCHAR(60) NULL,
                `jabatan` VARCHAR(120) NOT NULL,
                `pendidikan_terakhir` VARCHAR(80) NULL,
                `nomor_pengangkatan` VARCHAR(100) NULL,
                `tanggal_pengangkatan` DATE NULL,
                `nomor_pemberhentian` VARCHAR(100) NULL,
                `tanggal_pemberhentian` DATE NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_sumber_aparat` (`sumber_modul`, `sumber_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 5. Model A.5: Buku Tanah Kas Desa
        if (! $db->tableExists('buku_tanah_kas_desa')) {
            $db->query("CREATE TABLE `buku_tanah_kas_desa` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `asal_tanah` VARCHAR(160) NOT NULL,
                `nomor_sertifikat` VARCHAR(120) NULL,
                `luas_m2` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `kelas_tanah` VARCHAR(50) NULL,
                `perolehan_sumber` VARCHAR(80) NOT NULL DEFAULT 'Asli Milik Desa',
                `tanggal_perolehan` DATE NULL,
                `jenis_tkd` VARCHAR(80) NOT NULL DEFAULT 'Tanah Darat / Kering',
                `patok_batas` VARCHAR(20) NOT NULL DEFAULT 'Ada',
                `papan_nama` VARCHAR(20) NOT NULL DEFAULT 'Ada',
                `lokasi` VARCHAR(255) NOT NULL,
                `peruntukan` VARCHAR(200) NULL,
                `mutasi` VARCHAR(200) NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 6. Model A.6: Buku Tanah di Desa
        if (! $db->tableExists('buku_tanah_desa')) {
            $db->query("CREATE TABLE `buku_tanah_desa` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `nama_pemilik` VARCHAR(180) NOT NULL,
                `jenis_pemilik` VARCHAR(40) NOT NULL DEFAULT 'Perorangan',
                `luas_m2` DECIMAL(12,2) NOT NULL DEFAULT 0,
                `status_hak` VARCHAR(60) NOT NULL DEFAULT 'HM (Hak Milik)',
                `penggunaan_tanah` VARCHAR(100) NOT NULL DEFAULT 'Perumahan',
                `nomor_persil_sertifikat` VARCHAR(100) NULL,
                `lokasi` VARCHAR(255) NULL,
                `mutasi_tanah` VARCHAR(200) NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 7. Model A.7: Buku Agenda (Surat Masuk & Surat Keluar Otomatis Sinkron)
        if (! $db->tableExists('buku_agenda')) {
            $db->query("CREATE TABLE `buku_agenda` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `jenis_agenda` ENUM('masuk','keluar') NOT NULL DEFAULT 'masuk',
                `sumber_modul` VARCHAR(40) NOT NULL DEFAULT 'manual',
                `sumber_id` INT UNSIGNED NULL,
                `tanggal_agenda` DATE NOT NULL,
                `nomor_surat` VARCHAR(120) NOT NULL,
                `tanggal_surat` DATE NOT NULL,
                `pengirim_tujuan` VARCHAR(200) NOT NULL,
                `isi_singkat` TEXT NOT NULL,
                `kode_klasifikasi` VARCHAR(50) NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_agenda_jenis` (`jenis_agenda`, `tanggal_agenda`),
                KEY `idx_agenda_sumber` (`sumber_modul`, `sumber_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 8. Model A.8: Buku Ekspedisi (Otomatis Sinkron dengan Surat Keluar)
        if (! $db->tableExists('buku_ekspedisi')) {
            $db->query("CREATE TABLE `buku_ekspedisi` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `sumber_modul` VARCHAR(40) NOT NULL DEFAULT 'manual',
                `sumber_id` INT UNSIGNED NULL,
                `tanggal_pengiriman` DATE NOT NULL,
                `tanggal_surat` DATE NOT NULL,
                `nomor_surat` VARCHAR(120) NOT NULL,
                `isi_singkat` TEXT NOT NULL,
                `ditujukan_kepada` VARCHAR(200) NOT NULL,
                `nama_penerima` VARCHAR(150) NULL,
                `tanggal_diterima` DATE NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_ekspedisi_sumber` (`sumber_modul`, `sumber_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        // 9. Model A.9: Buku Lembaran Desa dan Berita Desa
        if (! $db->tableExists('buku_lembaran_desa')) {
            $db->query("CREATE TABLE `buku_lembaran_desa` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `jenis_lembaran` VARCHAR(80) NOT NULL DEFAULT 'Lembaran Desa',
                `nomor_diundangkan` VARCHAR(100) NOT NULL,
                `tanggal_diundangkan` DATE NOT NULL,
                `tentang` VARCHAR(255) NOT NULL,
                `nomor_ditetapkan` VARCHAR(100) NOT NULL,
                `tanggal_ditetapkan` DATE NOT NULL,
                `keterangan` TEXT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    /**
     * Mesin Sinkronisasi Otomatis antara Modul Pelayanan Surat dengan Buku Agenda Surat Keluar & Buku Ekspedisi.
     */
    private function sinkronkanPelayananSurat($db): array
    {
        $hasil = ['surat_tersinkron' => 0, 'ekspedisi_tersinkron' => 0];

        // Deteksi otomatis nama tabel surat keluar pada modul Pelayanan Surat
        $kandidatTabelSurat = ['surat_keluar', 'arsip_surat', 'surat'];
        $tabelSurat         = null;
        foreach ($kandidatTabelSurat as $kandidat) {
            if ($db->tableExists($kandidat)) {
                $tabelSurat = $kandidat;
                break;
            }
        }

        if ($tabelSurat === null) {
            return $hasil;
        }

        $kolomSurat = $db->getFieldNames($tabelSurat);
        $builder    = $db->table($tabelSurat . ' s')->select('s.*');

        // Gabungkan nama jenis surat jika tabel referensi tersedia
        $tabelJenis = null;
        foreach (['jenis_surat', 'surat_jenis'] as $kandidatJenis) {
            if ($db->tableExists($kandidatJenis)) {
                $tabelJenis = $kandidatJenis;
                break;
            }
        }

        if ($tabelJenis !== null) {
            $kolomJenis = $db->getFieldNames($tabelJenis);
            $fkJenis    = in_array('id_jenis_surat', $kolomSurat, true) ? 'id_jenis_surat'
                : (in_array('jenis_surat_id', $kolomSurat, true) ? 'jenis_surat_id' : null);
            $namaJenisCol = in_array('nama_surat', $kolomJenis, true) ? 'nama_surat'
                : (in_array('nama_jenis', $kolomJenis, true) ? 'nama_jenis'
                : (in_array('nama', $kolomJenis, true) ? 'nama' : null));

            if ($fkJenis !== null && $namaJenisCol !== null) {
                $builder->select('js.' . $namaJenisCol . ' AS ref_nama_jenis_surat')
                    ->join($tabelJenis . ' js', 'js.id = s.' . $fkJenis, 'left');
            }
        }

        // Gabungkan data pemohon penduduk jika tersedia
        if ($db->tableExists('penduduk')) {
            $fkPenduduk = in_array('id_penduduk', $kolomSurat, true) ? 'id_penduduk'
                : (in_array('penduduk_id', $kolomSurat, true) ? 'penduduk_id' : null);
            if ($fkPenduduk !== null) {
                $builder->select('p.nama_lengkap AS ref_nama_penduduk, p.nik AS ref_nik_penduduk')
                    ->join('penduduk p', 'p.id = s.' . $fkPenduduk, 'left');
            }
        }

        $daftarSurat = $builder->get()->getResultArray();
        $idSuratAktif = [];

        foreach ($daftarSurat as $surat) {
            $idSurat = (int) ($surat['id'] ?? 0);
            if ($idSurat <= 0) {
                continue;
            }

            // Lewati surat yang berstatus batal atau draft jika kolom status ada
            $statusSurat = strtolower(trim((string) ($surat['status'] ?? $surat['status_surat'] ?? '')));
            if (in_array($statusSurat, ['batal', 'dibatalkan', 'draft', 'ditolak'], true)) {
                continue;
            }

            $idSuratAktif[] = $idSurat;

            $nomorSurat = trim((string) ($surat['nomor_surat'] ?? $surat['no_surat'] ?? ('SURAT-' . $idSurat)));
            if ($nomorSurat === '') {
                $nomorSurat = 'SURAT-' . $idSurat;
            }

            $tglMentah = trim((string) ($surat['tanggal_surat'] ?? $surat['tgl_surat'] ?? $surat['created_at'] ?? date('Y-m-d')));
            $tglSurat  = substr($tglMentah, 0, 10);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglSurat)) {
                $tglSurat = date('Y-m-d');
            }

            $namaPemohon = trim((string) (
                $surat['nama_pemohon']
                ?? $surat['nama_warga']
                ?? $surat['ref_nama_penduduk']
                ?? $surat['tujuan']
                ?? $surat['kepada']
                ?? 'Masyarakat / Instansi Terkait'
            ));

            $tujuanSurat = trim((string) ($surat['tujuan'] ?? $surat['kepada'] ?? ''));
            $penerimaTujuan = $tujuanSurat !== '' && strcasecmp($tujuanSurat, $namaPemohon) !== 0
                ? $tujuanSurat . ' (a.n. ' . $namaPemohon . ')'
                : $namaPemohon;

            $jenisSuratNama = trim((string) (
                $surat['ref_nama_jenis_surat']
                ?? $surat['jenis_surat']
                ?? $surat['nama_surat']
                ?? 'Surat Keterangan'
            ));

            $perihalSurat = trim((string) ($surat['perihal'] ?? $surat['keperluan'] ?? ''));
            $isiSingkat   = $perihalSurat !== '' && strcasecmp($perihalSurat, $jenisSuratNama) !== 0
                ? $jenisSuratNama . ' — ' . $perihalSurat
                : $jenisSuratNama . ' untuk ' . $namaPemohon;

            $kodeKlasifikasi = trim((string) ($surat['kode_klasifikasi'] ?? $surat['kode_surat'] ?? ''));
            $keteranganAuto  = 'Sinkron otomatis dari Pelayanan Surat';
            if (! empty($surat['ref_nik_penduduk'])) {
                $keteranganAuto .= ' (NIK: ' . $surat['ref_nik_penduduk'] . ')';
            }

            // 1. Sinkronkan ke Buku Agenda Surat Keluar (Model A.7)
            $cekAgenda = $db->table('buku_agenda')
                ->where('jenis_agenda', 'keluar')
                ->where('sumber_modul', 'pelayanan_surat')
                ->where('sumber_id', $idSurat)
                ->get()
                ->getRowArray();

            $payloadAgenda = [
                'jenis_agenda'     => 'keluar',
                'sumber_modul'     => 'pelayanan_surat',
                'sumber_id'        => $idSurat,
                'tanggal_agenda'   => $tglSurat,
                'nomor_surat'      => $nomorSurat,
                'tanggal_surat'    => $tglSurat,
                'pengirim_tujuan'  => $penerimaTujuan,
                'isi_singkat'      => $isiSingkat,
                'kode_klasifikasi' => $kodeKlasifikasi !== '' ? $kodeKlasifikasi : null,
                'keterangan'       => $keteranganAuto,
                'updated_at'       => date('Y-m-d H:i:s'),
            ];

            if ($cekAgenda) {
                $db->table('buku_agenda')->where('id', (int) $cekAgenda['id'])->update($payloadAgenda);
            } else {
                $payloadAgenda['created_at'] = date('Y-m-d H:i:s');
                $db->table('buku_agenda')->insert($payloadAgenda);
            }
            $hasil['surat_tersinkron']++;

            // 2. Sinkronkan ke Buku Ekspedisi (Model A.8)
            $cekEkspedisi = $db->table('buku_ekspedisi')
                ->where('sumber_modul', 'pelayanan_surat')
                ->where('sumber_id', $idSurat)
                ->get()
                ->getRowArray();

            $payloadEkspedisi = [
                'sumber_modul'       => 'pelayanan_surat',
                'sumber_id'          => $idSurat,
                'tanggal_pengiriman' => $tglSurat,
                'tanggal_surat'      => $tglSurat,
                'nomor_surat'        => $nomorSurat,
                'isi_singkat'        => $isiSingkat,
                'ditujukan_kepada'   => $penerimaTujuan,
                'nama_penerima'      => $cekEkspedisi['nama_penerima'] ?? $namaPemohon,
                'tanggal_diterima'   => $cekEkspedisi['tanggal_diterima'] ?? $tglSurat,
                'keterangan'         => $cekEkspedisi['keterangan'] ?? 'Otomatis dari Pelayanan Surat',
                'updated_at'         => date('Y-m-d H:i:s'),
            ];

            if ($cekEkspedisi) {
                $db->table('buku_ekspedisi')->where('id', (int) $cekEkspedisi['id'])->update($payloadEkspedisi);
            } else {
                $payloadEkspedisi['created_at'] = date('Y-m-d H:i:s');
                $db->table('buku_ekspedisi')->insert($payloadEkspedisi);
            }
            $hasil['ekspedisi_tersinkron']++;
        }

        // Bersihkan entri otomatis yang surat aslinya telah dihapus atau dibatalkan
        if (empty($idSuratAktif)) {
            $db->table('buku_agenda')
                ->where('jenis_agenda', 'keluar')
                ->where('sumber_modul', 'pelayanan_surat')
                ->delete();
            $db->table('buku_ekspedisi')
                ->where('sumber_modul', 'pelayanan_surat')
                ->delete();
        } else {
            $db->table('buku_agenda')
                ->where('jenis_agenda', 'keluar')
                ->where('sumber_modul', 'pelayanan_surat')
                ->whereNotIn('sumber_id', $idSuratAktif)
                ->delete();
            $db->table('buku_ekspedisi')
                ->where('sumber_modul', 'pelayanan_surat')
                ->whereNotIn('sumber_id', $idSuratAktif)
                ->delete();
        }

        return $hasil;
    }

    /**
     * Menyinkronkan data perangkat desa aktif ke Buku Aparat Pemerintah Desa (Model A.4).
     */
    private function sinkronkanAparatDesa($db): int
    {
        if (! $db->tableExists('perangkat_desa')) {
            return 0;
        }

        $kolomPerangkat = $db->getFieldNames('perangkat_desa');
        $builder        = $db->table('perangkat_desa');
        if (in_array('status', $kolomPerangkat, true)) {
            $builder->where('status', 'aktif');
        } elseif (in_array('aktif', $kolomPerangkat, true)) {
            $builder->where('aktif', 1);
        }

        $daftarPerangkat = $builder->get()->getResultArray();
        $idAktif         = [];
        $jumlah          = 0;

        foreach ($daftarPerangkat as $p) {
            $idP = (int) ($p['id'] ?? 0);
            if ($idP <= 0) {
                continue;
            }
            $idAktif[] = $idP;

            $cek = $db->table('buku_aparat_desa')
                ->where('sumber_modul', 'perangkat_desa')
                ->where('sumber_id', $idP)
                ->get()
                ->getRowArray();

            $payload = [
                'sumber_modul'         => 'perangkat_desa',
                'sumber_id'            => $idP,
                'urutan'               => (int) ($p['urutan'] ?? 50),
                'nama_lengkap'         => trim((string) ($p['nama_lengkap'] ?? $p['nama'] ?? '-')),
                'niap'                 => $p['niap'] ?? ($cek['niap'] ?? null),
                'nip'                  => $p['nip'] ?? ($cek['nip'] ?? null),
                'jenis_kelamin'        => $p['jenis_kelamin'] ?? ($cek['jenis_kelamin'] ?? 'Laki-laki'),
                'tempat_lahir'         => $p['tempat_lahir'] ?? ($cek['tempat_lahir'] ?? null),
                'tanggal_lahir'        => ! empty($p['tanggal_lahir']) ? $p['tanggal_lahir'] : ($cek['tanggal_lahir'] ?? null),
                'agama'                => $p['agama'] ?? ($cek['agama'] ?? 'Islam'),
                'pangkat_golongan'     => $p['pangkat_golongan'] ?? ($cek['pangkat_golongan'] ?? null),
                'jabatan'              => trim((string) ($p['jabatan'] ?? '-')),
                'pendidikan_terakhir'  => $p['pendidikan_terakhir'] ?? $p['pendidikan'] ?? ($cek['pendidikan_terakhir'] ?? null),
                'nomor_pengangkatan'   => $p['nomor_sk'] ?? $p['no_sk'] ?? ($cek['nomor_pengangkatan'] ?? null),
                'tanggal_pengangkatan' => ! empty($p['tanggal_sk']) ? $p['tanggal_sk'] : ($cek['tanggal_pengangkatan'] ?? null),
                'keterangan'           => $cek['keterangan'] ?? 'Sinkron otomatis dari Data Perangkat',
                'updated_at'           => date('Y-m-d H:i:s'),
            ];

            if ($cek) {
                $db->table('buku_aparat_desa')->where('id', (int) $cek['id'])->update($payload);
            } else {
                $payload['created_at'] = date('Y-m-d H:i:s');
                $db->table('buku_aparat_desa')->insert($payload);
            }
            $jumlah++;
        }

        if (empty($idAktif)) {
            $db->table('buku_aparat_desa')->where('sumber_modul', 'perangkat_desa')->delete();
        } else {
            $db->table('buku_aparat_desa')
                ->where('sumber_modul', 'perangkat_desa')
                ->whereNotIn('sumber_id', $idAktif)
                ->delete();
        }

        return $jumlah;
    }

    /**
     * Halaman Utama Modul Buku Administrasi Pemerintahan Desa/Gampong.
     */
    public function index()
    {
        if (! $this->cekIzin('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Buku Administrasi.');
        }

        $db = Database::connect();
        $this->pastikanSkemaDatabase($db);
        $infoSyncSurat  = $this->sinkronkanPelayananSurat($db);
        $jumlahAparat   = $this->sinkronkanAparatDesa($db);

        $daftarBuku = $this->daftarMetadataBuku();
        foreach ($daftarBuku as $slug => &$meta) {
            $meta['total_data'] = $db->table($meta['tabel'])->countAllResults();
            if ($slug === 'agenda') {
                $meta['total_masuk']  = $db->table('buku_agenda')->where('jenis_agenda', 'masuk')->countAllResults();
                $meta['total_keluar'] = $db->table('buku_agenda')->where('jenis_agenda', 'keluar')->countAllResults();
            }
        }
        unset($meta);

        // Statistik ringkas Administrasi Penduduk (Model B.1 - B.5)
        $statPenduduk = [
            'penduduk_aktif' => $db->tableExists('penduduk') ? $db->table('penduduk')->countAllResults() : 0,
            'keluarga_kk'    => $db->tableExists('keluarga') ? $db->table('keluarga')->countAllResults() : 0,
            'mutasi'         => $db->tableExists('mutasi_penduduk') ? $db->table('mutasi_penduduk')->countAllResults() : 0,
        ];

        return view('admin/buku_administrasi/index', [
            'judul_halaman' => 'Buku Administrasi ' . pengaturan_desa('sebutan_desa', 'Gampong'),
            'sebutanDesa'   => pengaturan_desa('sebutan_desa', 'Gampong'),
            'sebutanKades'  => pengaturan_desa('sebutan_kepala_desa', 'Keuchik'),
            'daftarBuku'    => $daftarBuku,
            'infoSyncSurat' => $infoSyncSurat,
            'jumlahAparat'  => $jumlahAparat,
            'statPenduduk'  => $statPenduduk,
        ]);
    }

    /**
     * Halaman Rincian & Pengelolaan Satu Buku Administrasi.
     */
    public function buku(string $slug)
    {
        if (! $this->cekIzin('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses.');
        }

        $daftarBuku = $this->daftarMetadataBuku();
        if (! isset($daftarBuku[$slug])) {
            return redirect()->to(site_url('admin/buku-administrasi'))->with('error', 'Jenis buku administrasi tidak ditemukan.');
        }

        $db = Database::connect();
        $this->pastikanSkemaDatabase($db);

        if ($slug === 'agenda' || $slug === 'ekspedisi') {
            $this->sinkronkanPelayananSurat($db);
        } elseif ($slug === 'aparat-desa') {
            $this->sinkronkanAparatDesa($db);
        }

        $meta        = $daftarBuku[$slug];
        $tahunFilter = trim((string) ($this->request->getGet('tahun') ?? ''));
        $kataKunci   = trim((string) ($this->request->getGet('q') ?? ''));
        $tabAgenda   = trim((string) ($this->request->getGet('tab') ?? 'keluar'));
        if (! in_array($tabAgenda, ['masuk', 'keluar'], true)) {
            $tabAgenda = 'keluar';
        }

        $builder = $db->table($meta['tabel']);

        if ($slug === 'agenda') {
            $builder->where('jenis_agenda', $tabAgenda);
        }

        if ($tahunFilter !== '' && preg_match('/^\d{4}$/', $tahunFilter)) {
            if ($slug === 'inventaris-desa') {
                $builder->where('tahun_anggaran', (int) $tahunFilter);
            } elseif (! empty($meta['kolom_tgl'])) {
                $builder->where('YEAR(' . $meta['kolom_tgl'] . ')', (int) $tahunFilter);
            }
        }

        if ($kataKunci !== '') {
            $kolomTeks = array_filter($db->getFieldNames($meta['tabel']), static function ($k) {
                return ! in_array($k, ['id', 'sumber_id', 'created_at', 'updated_at'], true);
            });
            if (! empty($kolomTeks)) {
                $builder->groupStart();
                foreach ($kolomTeks as $idx => $kolom) {
                    if ($idx === 0) {
                        $builder->like($kolom, $kataKunci);
                    } else {
                        $builder->orLike($kolom, $kataKunci);
                    }
                }
                $builder->groupEnd();
            }
        }

        $rows = $builder->orderBy($meta['urut_sql'])->get()->getResultArray();

        $jumlahMasuk  = $slug === 'agenda' ? $db->table('buku_agenda')->where('jenis_agenda', 'masuk')->countAllResults() : 0;
        $jumlahKeluar = $slug === 'agenda' ? $db->table('buku_agenda')->where('jenis_agenda', 'keluar')->countAllResults() : 0;

        return view('admin/buku_administrasi/detail', [
            'judul_halaman' => $meta['judul'],
            'sebutanDesa'   => pengaturan_desa('sebutan_desa', 'Gampong'),
            'sebutanKades'  => pengaturan_desa('sebutan_kepala_desa', 'Keuchik'),
            'meta'          => $meta,
            'daftarBuku'    => $daftarBuku,
            'rows'          => $rows,
            'tahunFilter'   => $tahunFilter,
            'kataKunci'     => $kataKunci,
            'tabAgenda'     => $tabAgenda,
            'jumlahMasuk'   => $jumlahMasuk,
            'jumlahKeluar'  => $jumlahKeluar,
            'bisaTambah'    => $this->cekIzin('tambah'),
            'bisaUbah'      => $this->cekIzin('ubah'),
            'bisaHapus'     => $this->cekIzin('hapus'),
        ]);
    }

    /**
     * Sinkronisasi manual paksa dari modul Pelayanan Surat dan Perangkat Desa.
     */
    public function sinkronManual()
    {
        $db = Database::connect();
        $this->pastikanSkemaDatabase($db);
        $infoSurat  = $this->sinkronkanPelayananSurat($db);
        $jmlAparat  = $this->sinkronkanAparatDesa($db);

        $redirectTo = trim((string) ($this->request->getPost('redirect_to') ?? ''));
        $tujuan     = $redirectTo !== '' ? $redirectTo : site_url('admin/buku-administrasi');

        return redirect()->to($tujuan)->with(
            'sukses',
            'Sinkronisasi selesai: ' . $infoSurat['surat_tersinkron'] . ' surat keluar & ' . $jmlAparat . ' data aparat berhasil diperbarui.'
        );
    }

    /**
     * Menyimpan (Tambah / Ubah) entri pada salah satu buku administrasi.
     */
    public function simpan(string $slug)
    {
        $daftarBuku = $this->daftarMetadataBuku();
        if (! isset($daftarBuku[$slug])) {
            return redirect()->to(site_url('admin/buku-administrasi'))->with('error', 'Buku tidak valid.');
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        if (($id > 0 && ! $this->cekIzin('ubah')) || ($id === 0 && ! $this->cekIzin('tambah'))) {
            return redirect()->back()->with('error', 'Anda tidak memiliki izin untuk menyimpan perubahan ini.');
        }

        $db = Database::connect();
        $this->pastikanSkemaDatabase($db);

        $meta   = $daftarBuku[$slug];
        $post   = $this->request->getPost();
        $sekarang = date('Y-m-d H:i:s');
        $data   = ['updated_at' => $sekarang];

        $tglOrNull = static function ($val) {
            $v = trim((string) $val);
            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        };

        switch ($slug) {
            case 'peraturan-desa':
                $data += [
                    'jenis_peraturan'     => trim((string) ($post['jenis_peraturan'] ?? 'Peraturan Desa')),
                    'nomor_ditetapkan'    => trim((string) ($post['nomor_ditetapkan'] ?? '')),
                    'tanggal_ditetapkan'  => $tglOrNull($post['tanggal_ditetapkan'] ?? '') ?? date('Y-m-d'),
                    'tentang'             => trim((string) ($post['tentang'] ?? '')),
                    'uraian_singkat'      => trim((string) ($post['uraian_singkat'] ?? '')),
                    'tanggal_kesepakatan' => $tglOrNull($post['tanggal_kesepakatan'] ?? ''),
                    'nomor_dilaporkan'    => trim((string) ($post['nomor_dilaporkan'] ?? '')),
                    'tanggal_dilaporkan'  => $tglOrNull($post['tanggal_dilaporkan'] ?? ''),
                    'nomor_diundangkan'   => trim((string) ($post['nomor_diundangkan'] ?? '')),
                    'tanggal_diundangkan' => $tglOrNull($post['tanggal_diundangkan'] ?? ''),
                    'keterangan'          => trim((string) ($post['keterangan'] ?? '')),
                ];
                break;

            case 'keputusan-kades':
                $data += [
                    'nomor_keputusan'    => trim((string) ($post['nomor_keputusan'] ?? '')),
                    'tanggal_keputusan'  => $tglOrNull($post['tanggal_keputusan'] ?? '') ?? date('Y-m-d'),
                    'tentang'            => trim((string) ($post['tentang'] ?? '')),
                    'uraian_singkat'     => trim((string) ($post['uraian_singkat'] ?? '')),
                    'nomor_dilaporkan'   => trim((string) ($post['nomor_dilaporkan'] ?? '')),
                    'tanggal_dilaporkan' => $tglOrNull($post['tanggal_dilaporkan'] ?? ''),
                    'keterangan'         => trim((string) ($post['keterangan'] ?? '')),
                ];
                break;

            case 'inventaris-desa':
                $data += [
                    'tahun_anggaran'          => (int) ($post['tahun_anggaran'] ?? date('Y')),
                    'kode_barang'             => trim((string) ($post['kode_barang'] ?? '')),
                    'jenis_barang'            => trim((string) ($post['jenis_barang'] ?? '')),
                    'tanggal_perolehan'       => $tglOrNull($post['tanggal_perolehan'] ?? ''),
                    'asal_dibeli_sendiri'     => max(0, (int) ($post['asal_dibeli_sendiri'] ?? 0)),
                    'asal_bantuan_pemerintah' => max(0, (int) ($post['asal_bantuan_pemerintah'] ?? 0)),
                    'asal_bantuan_provinsi'   => max(0, (int) ($post['asal_bantuan_provinsi'] ?? 0)),
                    'asal_bantuan_kabkota'    => max(0, (int) ($post['asal_bantuan_kabkota'] ?? 0)),
                    'asal_sumbangan'          => max(0, (int) ($post['asal_sumbangan'] ?? 0)),
                    'awal_baik'               => max(0, (int) ($post['awal_baik'] ?? 0)),
                    'awal_rusak'              => max(0, (int) ($post['awal_rusak'] ?? 0)),
                    'hapus_rusak'             => max(0, (int) ($post['hapus_rusak'] ?? 0)),
                    'hapus_dijual'            => max(0, (int) ($post['hapus_dijual'] ?? 0)),
                    'hapus_disumbangkan'      => max(0, (int) ($post['hapus_disumbangkan'] ?? 0)),
                    'tanggal_penghapusan'     => $tglOrNull($post['tanggal_penghapusan'] ?? ''),
                    'akhir_baik'              => max(0, (int) ($post['akhir_baik'] ?? 0)),
                    'akhir_rusak'             => max(0, (int) ($post['akhir_rusak'] ?? 0)),
                    'nilai_perolehan'         => (float) preg_replace('/[^\d.]/', '', (string) ($post['nilai_perolehan'] ?? '0')),
                    'keterangan'              => trim((string) ($post['keterangan'] ?? '')),
                ];
                break;

            case 'aparat-desa':
                $data += [
                    'urutan'                => max(1, (int) ($post['urutan'] ?? 10)),
                    'nama_lengkap'          => trim((string) ($post['nama_lengkap'] ?? '')),
                    'niap'                  => trim((string) ($post['niap'] ?? '')),
                    'nip'                   => trim((string) ($post['nip'] ?? '')),
                    'jenis_kelamin'         => trim((string) ($post['jenis_kelamin'] ?? 'Laki-laki')),
                    'tempat_lahir'          => trim((string) ($post['tempat_lahir'] ?? '')),
                    'tanggal_lahir'         => $tglOrNull($post['tanggal_lahir'] ?? ''),
                    'agama'                 => trim((string) ($post['agama'] ?? 'Islam')),
                    'pangkat_golongan'      => trim((string) ($post['pangkat_golongan'] ?? '')),
                    'jabatan'               => trim((string) ($post['jabatan'] ?? '')),
                    'pendidikan_terakhir'   => trim((string) ($post['pendidikan_terakhir'] ?? '')),
                    'nomor_pengangkatan'    => trim((string) ($post['nomor_pengangkatan'] ?? '')),
                    'tanggal_pengangkatan'  => $tglOrNull($post['tanggal_pengangkatan'] ?? ''),
                    'nomor_pemberhentian'   => trim((string) ($post['nomor_pemberhentian'] ?? '')),
                    'tanggal_pemberhentian' => $tglOrNull($post['tanggal_pemberhentian'] ?? ''),
                    'keterangan'            => trim((string) ($post['keterangan'] ?? '')),
                ];
                if ($id === 0) {
                    $data['sumber_modul'] = 'manual';
                }
                break;

            case 'tanah-kas-desa':
                $data += [
                    'asal_tanah'        => trim((string) ($post['asal_tanah'] ?? '')),
                    'nomor_sertifikat'  => trim((string) ($post['nomor_sertifikat'] ?? '')),
                    'luas_m2'           => (float) str_replace(',', '.', (string) ($post['luas_m2'] ?? '0')),
                    'kelas_tanah'       => trim((string) ($post['kelas_tanah'] ?? '')),
                    'perolehan_sumber'  => trim((string) ($post['perolehan_sumber'] ?? 'Asli Milik Desa')),
                    'tanggal_perolehan' => $tglOrNull($post['tanggal_perolehan'] ?? ''),
                    'jenis_tkd'         => trim((string) ($post['jenis_tkd'] ?? 'Tanah Darat / Kering')),
                    'patok_batas'       => trim((string) ($post['patok_batas'] ?? 'Ada')),
                    'papan_nama'        => trim((string) ($post['papan_nama'] ?? 'Ada')),
                    'lokasi'            => trim((string) ($post['lokasi'] ?? '')),
                    'peruntukan'        => trim((string) ($post['peruntukan'] ?? '')),
                    'mutasi'            => trim((string) ($post['mutasi'] ?? '')),
                    'keterangan'        => trim((string) ($post['keterangan'] ?? '')),
                ];
                break;

            case 'tanah-di-desa':
                $data += [
                    'nama_pemilik'            => trim((string) ($post['nama_pemilik'] ?? '')),
                    'jenis_pemilik'           => trim((string) ($post['jenis_pemilik'] ?? 'Perorangan')),
                    'luas_m2'                 => (float) str_replace(',', '.', (string) ($post['luas_m2'] ?? '0')),
                    'status_hak'              => trim((string) ($post['status_hak'] ?? 'HM (Hak Milik)')),
                    'penggunaan_tanah'        => trim((string) ($post['penggunaan_tanah'] ?? 'Perumahan')),
                    'nomor_persil_sertifikat' => trim((string) ($post['nomor_persil_sertifikat'] ?? '')),
                    'lokasi'                  => trim((string) ($post['lokasi'] ?? '')),
                    'mutasi_tanah'            => trim((string) ($post['mutasi_tanah'] ?? '')),
                    'keterangan'              => trim((string) ($post['keterangan'] ?? '')),
                ];
                break;

            case 'agenda':
                $jenisAgenda = ($post['jenis_agenda'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
                $data += [
                    'jenis_agenda'     => $jenisAgenda,
                    'tanggal_agenda'   => $tglOrNull($post['tanggal_agenda'] ?? '') ?? date('Y-m-d'),
                    'nomor_surat'      => trim((string) ($post['nomor_surat'] ?? '')),
                    'tanggal_surat'    => $tglOrNull($post['tanggal_surat'] ?? '') ?? date('Y-m-d'),
                    'pengirim_tujuan'  => trim((string) ($post['pengirim_tujuan'] ?? '')),
                    'isi_singkat'      => trim((string) ($post['isi_singkat'] ?? '')),
                    'kode_klasifikasi' => trim((string) ($post['kode_klasifikasi'] ?? '')),
                    'keterangan'       => trim((string) ($post['keterangan'] ?? '')),
                ];
                if ($id === 0) {
                    $data['sumber_modul'] = 'manual';
                }
                break;

            case 'ekspedisi':
                $data += [
                    'tanggal_pengiriman' => $tglOrNull($post['tanggal_pengiriman'] ?? '') ?? date('Y-m-d'),
                    'tanggal_surat'      => $tglOrNull($post['tanggal_surat'] ?? '') ?? date('Y-m-d'),
                    'nomor_surat'        => trim((string) ($post['nomor_surat'] ?? '')),
                    'isi_singkat'        => trim((string) ($post['isi_singkat'] ?? '')),
                    'ditujukan_kepada'   => trim((string) ($post['ditujukan_kepada'] ?? '')),
                    'nama_penerima'      => trim((string) ($post['nama_penerima'] ?? '')),
                    'tanggal_diterima'   => $tglOrNull($post['tanggal_diterima'] ?? ''),
                    'keterangan'         => trim((string) ($post['keterangan'] ?? '')),
                ];
                if ($id === 0) {
                    $data['sumber_modul'] = 'manual';
                }
                break;

            case 'lembaran-desa':
                $data += [
                    'jenis_lembaran'      => trim((string) ($post['jenis_lembaran'] ?? 'Lembaran Desa')),
                    'nomor_diundangkan'   => trim((string) ($post['nomor_diundangkan'] ?? '')),
                    'tanggal_diundangkan' => $tglOrNull($post['tanggal_diundangkan'] ?? '') ?? date('Y-m-d'),
                    'tentang'             => trim((string) ($post['tentang'] ?? '')),
                    'nomor_ditetapkan'    => trim((string) ($post['nomor_ditetapkan'] ?? '')),
                    'tanggal_ditetapkan'  => $tglOrNull($post['tanggal_ditetapkan'] ?? '') ?? date('Y-m-d'),
                    'keterangan'          => trim((string) ($post['keterangan'] ?? '')),
                ];
                break;
        }

        if ($id > 0) {
            $db->table($meta['tabel'])->where('id', $id)->update($data);
            $pesan = 'Data pada ' . $meta['judul'] . ' berhasil diperbarui.';
        } else {
            $data['created_at'] = $sekarang;
            $db->table($meta['tabel'])->insert($data);
            $pesan = 'Data baru berhasil ditambahkan ke ' . $meta['judul'] . '.';
        }

        $queryTab = ($slug === 'agenda') ? ('?tab=' . (($post['jenis_agenda'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk')) : '';
        return redirect()->to(site_url('admin/buku-administrasi/buku/' . $slug . $queryTab))->with('sukses', $pesan);
    }

    /**
     * Menghapus satu baris manual dari buku administrasi.
     */
    public function hapus(string $slug, int $id)
    {
        if (! $this->cekIzin('hapus')) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak akses menghapus data.');
        }

        $daftarBuku = $this->daftarMetadataBuku();
        if (! isset($daftarBuku[$slug])) {
            return redirect()->to(site_url('admin/buku-administrasi'))->with('error', 'Buku tidak valid.');
        }

        $db   = Database::connect();
        $meta = $daftarBuku[$slug];
        $row  = $db->table($meta['tabel'])->where('id', $id)->get()->getRowArray();

        if (! $row) {
            return redirect()->back()->with('error', 'Data tidak ditemukan.');
        }

        if (($row['sumber_modul'] ?? 'manual') !== 'manual') {
            return redirect()->back()->with('error', 'Data hasil sinkronisasi otomatis hanya dapat dihapus melalui modul asalnya.');
        }

        $db->table($meta['tabel'])->where('id', $id)->delete();

        $queryTab = ($slug === 'agenda' && ! empty($row['jenis_agenda'])) ? ('?tab=' . $row['jenis_agenda']) : '';
        return redirect()->to(site_url('admin/buku-administrasi/buku/' . $slug . $queryTab))
            ->with('sukses', 'Entri berhasil dihapus dari ' . $meta['judul'] . '.');
    }

    /**
     * Tampilan Cetak Format Resmi Permendagri No. 47 Tahun 2016 (A4 Landscape).
     */
    public function cetak(string $slug)
    {
        $daftarBuku = $this->daftarMetadataBuku();
        if (! isset($daftarBuku[$slug])) {
            return redirect()->to(site_url('admin/buku-administrasi'));
        }

        $db = Database::connect();
        $this->pastikanSkemaDatabase($db);
        if ($slug === 'agenda' || $slug === 'ekspedisi') {
            $this->sinkronkanPelayananSurat($db);
        } elseif ($slug === 'aparat-desa') {
            $this->sinkronkanAparatDesa($db);
        }

        $meta        = $daftarBuku[$slug];
        $tahunFilter = trim((string) ($this->request->getGet('tahun') ?? ''));
        $tabAgenda   = ($this->request->getGet('tab') ?? 'keluar') === 'masuk' ? 'masuk' : 'keluar';

        $builder = $db->table($meta['tabel']);
        if ($slug === 'agenda') {
            $builder->where('jenis_agenda', $tabAgenda);
        }
        if ($tahunFilter !== '' && preg_match('/^\d{4}$/', $tahunFilter)) {
            if ($slug === 'inventaris-desa') {
                $builder->where('tahun_anggaran', (int) $tahunFilter);
            } elseif (! empty($meta['kolom_tgl'])) {
                $builder->where('YEAR(' . $meta['kolom_tgl'] . ')', (int) $tahunFilter);
            }
        }

        $rows = $builder->orderBy($meta['urut_sql'])->get()->getResultArray();

        return view('admin/buku_administrasi/cetak', [
            'meta'         => $meta,
            'rows'         => $rows,
            'tahunFilter'  => $tahunFilter,
            'tabAgenda'    => $tabAgenda,
            'sebutanDesa'  => pengaturan_desa('sebutan_desa', 'Gampong'),
            'namaDesa'     => pengaturan_desa('nama_desa', ''),
            'kecamatan'    => pengaturan_desa('kecamatan', ''),
            'kabupaten'    => pengaturan_desa('kabupaten', ''),
            'sebutanKades' => pengaturan_desa('sebutan_kepala_desa', 'Keuchik'),
            'namaKades'    => pengaturan_desa('nama_kepala_desa', '.........................'),
            'sebutanSekdes' => pengaturan_desa('sebutan_sekretaris_desa', pengaturan_desa('sebutan_sekdes', 'Sekretaris ' . pengaturan_desa('sebutan_desa', 'Gampong'))),
            'namaSekdes'   => pengaturan_desa('nama_sekretaris_desa', '.........................'),
        ]);
    }

    /**
     * Ekspor Spreadsheet (.xls) sesuai kolom resmi buku administrasi.
     */
    public function eksporExcel(string $slug)
    {
        $daftarBuku = $this->daftarMetadataBuku();
        if (! isset($daftarBuku[$slug])) {
            return redirect()->to(site_url('admin/buku-administrasi'));
        }

        $db = Database::connect();
        $this->pastikanSkemaDatabase($db);
        if ($slug === 'agenda' || $slug === 'ekspedisi') {
            $this->sinkronkanPelayananSurat($db);
        } elseif ($slug === 'aparat-desa') {
            $this->sinkronkanAparatDesa($db);
        }

        $meta      = $daftarBuku[$slug];
        $tabAgenda = ($this->request->getGet('tab') ?? 'keluar') === 'masuk' ? 'masuk' : 'keluar';

        $builder = $db->table($meta['tabel']);
        if ($slug === 'agenda') {
            $builder->where('jenis_agenda', $tabAgenda);
        }
        $rows = $builder->orderBy($meta['urut_sql'])->get()->getResultArray();

        $namaFile = 'buku_' . str_replace('-', '_', $slug) . ($slug === 'agenda' ? '_' . $tabAgenda : '') . '_' . date('Ymd') . '.xls';

        $html = view('admin/buku_administrasi/cetak', [
            'meta'         => $meta,
            'rows'         => $rows,
            'tahunFilter'  => '',
            'tabAgenda'    => $tabAgenda,
            'modeExcel'    => true,
            'sebutanDesa'  => pengaturan_desa('sebutan_desa', 'Gampong'),
            'namaDesa'     => pengaturan_desa('nama_desa', ''),
            'kecamatan'    => pengaturan_desa('kecamatan', ''),
            'kabupaten'    => pengaturan_desa('kabupaten', ''),
            'sebutanKades' => pengaturan_desa('sebutan_kepala_desa', 'Keuchik'),
            'namaKades'    => pengaturan_desa('nama_kepala_desa', ''),
            'sebutanSekdes' => pengaturan_desa('sebutan_sekretaris_desa', pengaturan_desa('sebutan_sekdes', 'Sekretaris ' . pengaturan_desa('sebutan_desa', 'Gampong'))),
            'namaSekdes'   => pengaturan_desa('nama_sekretaris_desa', ''),
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"')
            ->setBody($html);
    }
}
