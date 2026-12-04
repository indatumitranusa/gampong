<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;
use ZipArchive;

class PpidController extends BaseController
{
    /**
     * Klasifikasi informasi publik resmi berdasarkan UU No. 14 Tahun 2008 dan PerKI No. 1 Tahun 2018.
     */
    private function daftarKlasifikasiResmi(): array
    {
        return [
            'berkala' => [
                'nama'      => 'Informasi Berkala',
                'deskripsi' => 'Wajib diumumkan secara rutin minimal 6 bulan sekali meliputi Profil, RKP, APBG, Realisasi, dan LPPG',
                'badge'     => 'lencana-hijau',
            ],
            'serta_merta' => [
                'nama'      => 'Informasi Serta-Merta',
                'deskripsi' => 'Wajib diumumkan segera tanpa penundaan terkait peringatan bencana, wabah, atau gangguan layanan vital',
                'badge'     => 'lencana-kuning',
            ],
            'setiap_saat' => [
                'nama'      => 'Informasi Tersedia Setiap Saat',
                'deskripsi' => 'Wajib tersedia setiap waktu meliputi DIP, Qanun atau Peraturan Gampong, SK Keuchik, Aset, dan SOP',
                'badge'     => 'lencana-biru',
            ],
            'dikecualikan' => [
                'nama'      => 'Informasi Dikecualikan',
                'deskripsi' => 'Informasi rahasia berdasarkan uji konsekuensi Pasal 17 UU KIP yang hanya menampilkan lembar dasar pengecualian',
                'badge'     => 'lencana-abu',
            ],
        ];
    }

    /**
     * Jenis dokumen PPID standar pemerintahan gampong atau desa.
     */
    private function daftarJenisDokumen(): array
    {
        return [
            'Qanun / Peraturan Gampong',
            'Peraturan Keuchik / Kepala Desa',
            'Keputusan Keuchik / SK',
            'Laporan Keuangan & APBG',
            'Laporan Realisasi Pelaksanaan APBG',
            'Laporan Penyelenggaraan Pemerintahan (LPPG)',
            'Dokumen Perencanaan (RPJMG / RKPG)',
            'Daftar Informasi Publik (DIP)',
            'SOP Pelayanan Informasi Publik',
            'Inventaris & Aset Gampong',
            'Berita Acara Musyawarah Gampong',
            'Pengumuman Darurat / Serta-Merta',
            'Penetapan Informasi Dikecualikan',
        ];
    }

    /**
     * Memeriksa hak akses pengguna terhadap modul PPID.
     */
    private function bolehAkses(string $aksi = 'lihat'): bool
    {
        $admin = perangkat_login() ?? [];
        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }
        if (punya_akses('ppid', $aksi) || punya_akses('ppid', 'kelola')) {
            return true;
        }
        if ($aksi === 'lihat' && punya_akses_modul('ppid')) {
            return true;
        }
        return false;
    }

    /**
     * Mengonversi tanggal berformat standar dd/mm/yyyy menjadi Y-m-d untuk penyimpanan database.
     */
    private function parseTanggalStandar(?string $tanggal, ?string $default = null): ?string
    {
        $bersih = trim((string) $tanggal);
        if ($bersih === '') {
            return $default;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $bersih, $m)) {
            $hari  = (int) $m[1];
            $bulan = (int) $m[2];
            $tahun = (int) $m[3];
            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }
            return $default;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $bersih, $m)) {
            $tahun = (int) $m[1];
            $bulan = (int) $m[2];
            $hari  = (int) $m[3];
            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }
        }

        return $default;
    }

    /**
     * Memastikan tabel ppid_informasi tersedia beserta seluruh kolom regulasi dan rekam jejaknya.
     */
    private function pastikanTabelPpid($db): void
    {
        if (! $db->tableExists('ppid_informasi')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `ppid_informasi` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `nomor_dokumen` VARCHAR(120) NOT NULL,
                    `judul` VARCHAR(255) NOT NULL,
                    `slug` VARCHAR(270) NOT NULL,
                    `klasifikasi` VARCHAR(30) NOT NULL DEFAULT 'setiap_saat',
                    `jenis_dokumen` VARCHAR(120) NOT NULL,
                    `tahun_dokumen` SMALLINT UNSIGNED NOT NULL,
                    `ringkasan` TEXT NULL,
                    `pejabat_penguasa` VARCHAR(150) NOT NULL,
                    `penanggung_jawab` VARCHAR(150) NULL,
                    `waktu_tempat_pembuatan` VARCHAR(180) NULL,
                    `bentuk_informasi` VARCHAR(80) NOT NULL DEFAULT 'Softcopy & Hardcopy',
                    `jangka_waktu_retensi` VARCHAR(80) NOT NULL DEFAULT 'Permanen',
                    `nama_file` VARCHAR(255) NULL,
                    `nama_file_asli` VARCHAR(255) NULL,
                    `ekstensi_file` VARCHAR(15) NULL,
                    `ukuran_asli` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `ukuran_file` BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    `status_aturan` VARCHAR(25) NOT NULL DEFAULT 'berlaku',
                    `menggantikan_id` INT UNSIGNED NULL,
                    `diganti_oleh_id` INT UNSIGNED NULL,
                    `tanggal_diganti` DATETIME NULL,
                    `catatan_perubahan` TEXT NULL,
                    `tampil_publik` TINYINT(1) NOT NULL DEFAULT 1,
                    `diunduh` INT UNSIGNED NOT NULL DEFAULT 0,
                    `id_operator` INT UNSIGNED NULL,
                    `tanggal_penetapan` DATE NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_ppid_slug` (`slug`),
                    KEY `idx_ppid_klasifikasi` (`klasifikasi`),
                    KEY `idx_ppid_status_aturan` (`status_aturan`),
                    KEY `idx_ppid_tahun` (`tahun_dokumen`),
                    KEY `idx_ppid_menggantikan` (`menggantikan_id`),
                    KEY `idx_ppid_diganti_oleh` (`diganti_oleh_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $kolomAda = $db->getFieldNames('ppid_informasi');
        $kolomWajib = [
            'nomor_dokumen'          => "VARCHAR(120) NOT NULL DEFAULT '-' AFTER `id`",
            'slug'                   => 'VARCHAR(270) NOT NULL AFTER `judul`',
            'klasifikasi'            => "VARCHAR(30) NOT NULL DEFAULT 'setiap_saat' AFTER `slug`",
            'jenis_dokumen'          => "VARCHAR(120) NOT NULL DEFAULT 'Qanun / Peraturan Gampong' AFTER `klasifikasi`",
            'tahun_dokumen'          => 'SMALLINT UNSIGNED NOT NULL DEFAULT 2026 AFTER `jenis_dokumen`',
            'ringkasan'              => 'TEXT NULL AFTER `tahun_dokumen`',
            'pejabat_penguasa'       => "VARCHAR(150) NOT NULL DEFAULT 'PPID Pelaksana' AFTER `ringkasan`",
            'penanggung_jawab'       => 'VARCHAR(150) NULL AFTER `pejabat_penguasa`',
            'waktu_tempat_pembuatan' => 'VARCHAR(180) NULL AFTER `penanggung_jawab`',
            'bentuk_informasi'       => "VARCHAR(80) NOT NULL DEFAULT 'Softcopy & Hardcopy' AFTER `waktu_tempat_pembuatan`",
            'jangka_waktu_retensi'   => "VARCHAR(80) NOT NULL DEFAULT 'Permanen' AFTER `bentuk_informasi`",
            'nama_file'              => 'VARCHAR(255) NULL AFTER `jangka_waktu_retensi`',
            'nama_file_asli'         => 'VARCHAR(255) NULL AFTER `nama_file`',
            'ekstensi_file'          => 'VARCHAR(15) NULL AFTER `nama_file_asli`',
            'ukuran_asli'            => 'BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `ekstensi_file`',
            'ukuran_file'            => 'BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER `ukuran_asli`',
            'status_aturan'          => "VARCHAR(25) NOT NULL DEFAULT 'berlaku' AFTER `ukuran_file`",
            'menggantikan_id'        => 'INT UNSIGNED NULL AFTER `status_aturan`',
            'diganti_oleh_id'        => 'INT UNSIGNED NULL AFTER `menggantikan_id`',
            'tanggal_diganti'        => 'DATETIME NULL AFTER `diganti_oleh_id`',
            'catatan_perubahan'      => 'TEXT NULL AFTER `tanggal_diganti`',
            'tampil_publik'          => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER `catatan_perubahan`',
            'diunduh'                => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER `tampil_publik`',
            'id_operator'            => 'INT UNSIGNED NULL AFTER `diunduh`',
            'tanggal_penetapan'      => 'DATE NULL AFTER `id_operator`',
            'created_at'             => 'DATETIME NULL',
            'updated_at'             => 'DATETIME NULL',
        ];

        foreach ($kolomWajib as $kol => $definisi) {
            if (! in_array($kol, $kolomAda, true)) {
                $db->query("ALTER TABLE `ppid_informasi` ADD COLUMN `{$kol}` {$definisi}");
            }
        }
    }

    /**
     * Membuat slug unik untuk dokumen PPID.
     */
    private function buatSlugUnik($db, string $teks, int $idKecuali = 0): string
    {
        $dasar = strtolower(trim($teks));
        $dasar = (string) preg_replace('/[^a-z0-9\s-]/', '', $dasar);
        $dasar = (string) preg_replace('/[\s-]+/', '-', $dasar);
        $dasar = trim($dasar, '-');

        if ($dasar === '') {
            $dasar = 'ppid-' . date('YmdHis');
        }

        $dasar = substr($dasar, 0, 230);
        $slug  = $dasar;
        $urut  = 2;

        while (true) {
            $builder = $db->table('ppid_informasi')->where('slug', $slug);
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
     * Memastikan direktori penyimpanan berkas PPID tersedia.
     */
    private function pastikanFolderPpid(): string
    {
        $path = rtrim(FCPATH . 'uploads/ppid', '/') . '/';
        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }
        return $path;
    }

    /**
     * Menghapus berkas fisik lama secara aman khusus untuk mode timpa berkas.
     */
    private function hapusBerkasFisik(?string $namaFile): void
    {
        $bersih = basename(trim((string) $namaFile));
        if ($bersih === '') {
            return;
        }
        $lokasi = FCPATH . 'uploads/ppid/' . $bersih;
        if (is_file($lokasi)) {
            @unlink($lokasi);
        }
    }

    /**
     * Mengunggah dan mengompresi berkas secara otomatis agar ringan tanpa merusak dokumen.
     */
    private function prosesUnggahDanKompres(string $fieldInput = 'berkas_dokumen'): array
    {
        $file = $this->request->getFile($fieldInput);
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['sukses' => false, 'pesan' => 'Tidak ada berkas yang dipilih.'];
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return ['sukses' => false, 'pesan' => 'Berkas gagal diunggah: ' . $file->getErrorString()];
        }

        $ekstensiDiizinkan = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp'];
        $eks = strtolower((string) $file->getExtension());
        if (! in_array($eks, $ekstensiDiizinkan, true)) {
            return [
                'sukses' => false,
                'pesan'  => 'Format berkas tidak didukung. Gunakan PDF, DOC/DOCX, XLS/XLSX, PPT/PPTX, atau gambar JPG/PNG/WEBP.',
            ];
        }

        $ukuranMentah = (int) $file->getSize();
        if ($ukuranMentah > 25 * 1024 * 1024) {
            return [
                'sukses' => false,
                'pesan'  => 'Ukuran berkas melebihi batas maksimal 25 MB.',
            ];
        }

        $ukuranAsliKlien = (int) ($this->request->getPost('ukuran_berkas_asli') ?? 0);
        $ukuranAsli      = $ukuranAsliKlien > $ukuranMentah ? $ukuranAsliKlien : $ukuranMentah;
        $namaAsli        = (string) $file->getClientName();

        $folderTujuan = $this->pastikanFolderPpid();
        $namaSimpan   = 'ppid_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $eks;
        $pathLengkap  = $folderTujuan . $namaSimpan;

        $file->move($folderTujuan, $namaSimpan);

        // 1. Kompresi otomatis untuk berkas gambar
        if (in_array($eks, ['jpg', 'jpeg', 'png', 'webp'], true) && function_exists('imagecreatefromstring')) {
            $biner = @file_get_contents($pathLengkap);
            $img   = $biner !== false ? @imagecreatefromstring($biner) : false;

            if ($img !== false) {
                $lebarAsli  = imagesx($img);
                $tinggiAsli = imagesy($img);
                $maxLebar   = 1600;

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

                $pathTemp = $pathLengkap . '.tmp';
                $berhasilKompres = false;

                if ($eks === 'png') {
                    imagesavealpha($img, true);
                    $berhasilKompres = imagepng($img, $pathTemp, 8);
                } elseif ($eks === 'webp' && function_exists('imagewebp')) {
                    $berhasilKompres = imagewebp($img, $pathTemp, 80);
                } else {
                    $berhasilKompres = imagejpeg($img, $pathTemp, 80);
                }
                imagedestroy($img);

                if ($berhasilKompres && is_file($pathTemp)) {
                    $ukuranBaru = (int) filesize($pathTemp);
                    if ($ukuranBaru > 0 && $ukuranBaru < filesize($pathLengkap)) {
                        @rename($pathTemp, $pathLengkap);
                    } else {
                        @unlink($pathTemp);
                    }
                }
            }
        }

        // 2. Kompresi ulang arsip OOXML dengan tingkat DEFLATE maksimal
        if (in_array($eks, ['docx', 'xlsx', 'pptx'], true) && class_exists(ZipArchive::class)) {
            $zipSumber = new ZipArchive();
            if ($zipSumber->open($pathLengkap) === true) {
                $pathTempZip = $pathLengkap . '.zip.tmp';
                $zipTujuan   = new ZipArchive();

                if ($zipTujuan->open($pathTempZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                    for ($i = 0; $i < $zipSumber->numFiles; $i++) {
                        $namaEntri = $zipSumber->getNameIndex($i);
                        $isiEntri  = $zipSumber->getFromIndex($i);
                        if ($namaEntri !== false && $isiEntri !== false) {
                            $zipTujuan->addFromString($namaEntri, $isiEntri);
                            $zipTujuan->setCompressionName($namaEntri, ZipArchive::CM_DEFLATE, 9);
                        }
                    }
                    $zipTujuan->close();
                }
                $zipSumber->close();

                if (is_file($pathTempZip)) {
                    $ukuranZipBaru = (int) filesize($pathTempZip);
                    if ($ukuranZipBaru > 200 && $ukuranZipBaru < filesize($pathLengkap)) {
                        @rename($pathTempZip, $pathLengkap);
                    } else {
                        @unlink($pathTempZip);
                    }
                }
            }
        }

        // 3. Kompresi aliran objek PDF apabila utilitas qpdf tersedia di server
        if ($eks === 'pdf' && function_exists('exec')) {
            $pathTempPdf = $pathLengkap . '.pdf.tmp';
            $cmd         = 'qpdf --stream-data=compress --object-streams=generate ' . escapeshellarg($pathLengkap) . ' ' . escapeshellarg($pathTempPdf) . ' 2>/dev/null';
            @exec($cmd, $out, $kodeKeluar);

            if ($kodeKeluar === 0 && is_file($pathTempPdf)) {
                $ukuranPdfBaru = (int) filesize($pathTempPdf);
                if ($ukuranPdfBaru > 200 && $ukuranPdfBaru < filesize($pathLengkap)) {
                    @rename($pathTempPdf, $pathLengkap);
                } else {
                    @unlink($pathTempPdf);
                }
            } elseif (is_file($pathTempPdf)) {
                @unlink($pathTempPdf);
            }
        }

        $ukuranAkhir = is_file($pathLengkap) ? (int) filesize($pathLengkap) : $ukuranMentah;

        return [
            'sukses'         => true,
            'nama_file'      => $namaSimpan,
            'nama_file_asli' => $namaAsli,
            'ekstensi'       => $eks,
            'ukuran_asli'    => $ukuranAsli,
            'ukuran_file'    => $ukuranAkhir,
        ];
    }

    /**
     * Menyusun rantai rekam jejak regulasi dari versi paling awal hingga versi terbaru.
     */
    private function ambilRantaiRekamJejak($db, array $item): array
    {
        $dikunjungi = [];
        $kursor     = $item;

        while (! empty($kursor['menggantikan_id'])) {
            $idInduk = (int) $kursor['menggantikan_id'];
            if ($idInduk <= 0 || isset($dikunjungi[$idInduk])) {
                break;
            }
            $dikunjungi[$idInduk] = true;
            $induk = $db->table('ppid_informasi')->where('id', $idInduk)->get()->getRowArray();
            if (! $induk) {
                break;
            }
            $kursor = $induk;
        }

        $rantai     = [];
        $dikunjungi = [];
        while ($kursor) {
            $idSekarang = (int) ($kursor['id'] ?? 0);
            if ($idSekarang <= 0 || isset($dikunjungi[$idSekarang])) {
                break;
            }
            $dikunjungi[$idSekarang] = true;
            $rantai[] = $kursor;

            $idPengganti = (int) ($kursor['diganti_oleh_id'] ?? 0);
            if ($idPengganti <= 0) {
                break;
            }
            $kursor = $db->table('ppid_informasi')->where('id', $idPengganti)->get()->getRowArray();
        }

        return $rantai;
    }

    /**
     * Halaman utama Daftar Informasi Publik & Rekam Jejak Regulasi.
     */
    public function index()
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul PPID.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $sebutanDesa        = pengaturan_desa('sebutan_desa', 'Gampong');
        $namaDesa           = pengaturan_desa('nama_desa', 'Bantayan Barat');
        $filterKlasifikasi  = trim((string) ($this->request->getGet('klasifikasi') ?? 'semua'));
        $filterStatusAturan = trim((string) ($this->request->getGet('status_aturan') ?? 'semua'));
        $filterTahun        = trim((string) ($this->request->getGet('tahun') ?? 'semua'));
        $kataKunci          = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('ppid_informasi p')
            ->select('p.*, lama.nomor_dokumen AS nomor_aturan_lama, lama.judul AS judul_aturan_lama, baru.nomor_dokumen AS nomor_aturan_baru, baru.judul AS judul_aturan_baru')
            ->join('ppid_informasi lama', 'lama.id = p.menggantikan_id', 'left')
            ->join('ppid_informasi baru', 'baru.id = p.diganti_oleh_id', 'left');

        if (in_array($filterKlasifikasi, ['berkala', 'serta_merta', 'setiap_saat', 'dikecualikan'], true)) {
            $builder->where('p.klasifikasi', $filterKlasifikasi);
        }

        if (in_array($filterStatusAturan, ['berlaku', 'diganti', 'dicabut'], true)) {
            $builder->where('p.status_aturan', $filterStatusAturan);
        }

        if ($filterTahun !== '' && $filterTahun !== 'semua' && ctype_digit($filterTahun)) {
            $builder->where('p.tahun_dokumen', (int) $filterTahun);
        }

        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('p.nomor_dokumen', $kataKunci)
                ->orLike('p.judul', $kataKunci)
                ->orLike('p.jenis_dokumen', $kataKunci)
                ->orLike('p.pejabat_penguasa', $kataKunci)
                ->orLike('p.ringkasan', $kataKunci)
                ->groupEnd();
        }

        $daftarPpid = $builder
            ->orderBy("FIELD(p.status_aturan, 'berlaku', 'diganti', 'dicabut')", '', false)
            ->orderBy('p.tahun_dokumen', 'DESC')
            ->orderBy('p.tanggal_penetapan', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        $semuaData     = $db->table('ppid_informasi')->select('status_aturan, diunduh, tahun_dokumen')->get()->getResultArray();
        $totalDokumen  = count($semuaData);
        $jumlahBerlaku = 0;
        $jumlahDiganti = 0;
        $totalUnduh    = 0;
        $tahunMap      = [];

        foreach ($semuaData as $row) {
            if (($row['status_aturan'] ?? '') === 'berlaku') {
                $jumlahBerlaku++;
            } elseif (($row['status_aturan'] ?? '') === 'diganti') {
                $jumlahDiganti++;
            }
            $totalUnduh += (int) ($row['diunduh'] ?? 0);
            if (! empty($row['tahun_dokumen'])) {
                $tahunMap[(int) $row['tahun_dokumen']] = true;
            }
        }
        krsort($tahunMap);

        return view('admin/ppid/index', [
            'judul_halaman'      => 'PPID & Daftar Informasi Publik ' . $sebutanDesa,
            'sebutanDesa'        => $sebutanDesa,
            'namaDesa'           => $namaDesa,
            'daftarPpid'         => $daftarPpid,
            'klasifikasiList'    => $this->daftarKlasifikasiResmi(),
            'jenisDokumenList'   => $this->daftarJenisDokumen(),
            'filterKlasifikasi'  => $filterKlasifikasi,
            'filterStatusAturan' => $filterStatusAturan,
            'filterTahun'        => $filterTahun,
            'daftarTahun'        => array_keys($tahunMap),
            'kataKunci'          => $kataKunci,
            'ringkasan'          => [
                'total'       => $totalDokumen,
                'berlaku'     => $jumlahBerlaku,
                'diganti'     => $jumlahDiganti,
                'total_unduh' => $totalUnduh,
            ],
            'bolehTambah'        => $this->bolehAkses('tambah'),
            'bolehUbah'          => $this->bolehAkses('ubah'),
            'bolehHapus'         => $this->bolehAkses('hapus'),
        ]);
    }

    /**
     * Halaman form tambah dokumen PPID baru.
     */
    public function tambah()
    {
        if (! $this->bolehAkses('tambah')) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Anda tidak memiliki hak akses menambah informasi PPID.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $sebutanDesa    = pengaturan_desa('sebutan_desa', 'Gampong');
        $namaDesa       = pengaturan_desa('nama_desa', 'Bantayan Barat');
        $idMenggantikan = (int) ($this->request->getGet('menggantikan') ?? 0);
        $aturanLama     = null;

        if ($idMenggantikan > 0) {
            $aturanLama = $db->table('ppid_informasi')->where('id', $idMenggantikan)->get()->getRowArray();
        }

        $daftarAturanAktif = $db->table('ppid_informasi')
            ->select('id, nomor_dokumen, judul, tahun_dokumen, jenis_dokumen')
            ->where('status_aturan', 'berlaku')
            ->orderBy('tahun_dokumen', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/ppid/form', [
            'judul_halaman'     => $aturanLama ? 'Terbitkan Aturan Baru Pengganti Aturan Lama' : 'Tambah Informasi Publik / Dokumen PPID',
            'sebutanDesa'       => $sebutanDesa,
            'namaDesa'          => $namaDesa,
            'ppid'              => null,
            'aturanLama'        => $aturanLama,
            'daftarAturanAktif' => $daftarAturanAktif,
            'riwayatAturan'     => $aturanLama ? $this->ambilRantaiRekamJejak($db, $aturanLama) : [],
            'klasifikasiList'   => $this->daftarKlasifikasiResmi(),
            'jenisDokumenList'  => $this->daftarJenisDokumen(),
            'adminLogin'        => perangkat_login() ?? [],
            'modeDefault'       => 'baru',
        ]);
    }

    /**
     * Halaman form ubah dokumen PPID.
     */
    public function ubah(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Anda tidak memiliki hak akses mengubah informasi PPID.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $ppid = $db->table('ppid_informasi')->where('id', $id)->get()->getRowArray();
        if (! $ppid) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Data dokumen PPID tidak ditemukan.');
        }

        $aturanLama = null;
        if (! empty($ppid['menggantikan_id'])) {
            $aturanLama = $db->table('ppid_informasi')->where('id', (int) $ppid['menggantikan_id'])->get()->getRowArray();
        }

        $daftarAturanAktif = $db->table('ppid_informasi')
            ->select('id, nomor_dokumen, judul, tahun_dokumen, jenis_dokumen')
            ->where('status_aturan', 'berlaku')
            ->where('id !=', $id)
            ->orderBy('tahun_dokumen', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');
        $namaDesa    = pengaturan_desa('nama_desa', 'Bantayan Barat');
        $modeQuery   = trim((string) ($this->request->getGet('mode') ?? 'timpa'));

        return view('admin/ppid/form', [
            'judul_halaman'     => 'Ubah / Perbarui Dokumen PPID',
            'sebutanDesa'       => $sebutanDesa,
            'namaDesa'          => $namaDesa,
            'ppid'              => $ppid,
            'aturanLama'        => $aturanLama,
            'daftarAturanAktif' => $daftarAturanAktif,
            'riwayatAturan'     => $this->ambilRantaiRekamJejak($db, $ppid),
            'klasifikasiList'   => $this->daftarKlasifikasiResmi(),
            'jenisDokumenList'  => $this->daftarJenisDokumen(),
            'adminLogin'        => perangkat_login() ?? [],
            'modeDefault'       => $modeQuery === 'aturan_baru' ? 'aturan_baru' : 'timpa',
        ]);
    }

    /**
     * Menyimpan dokumen PPID baru ke database.
     */
    public function simpan()
    {
        if (! $this->bolehAkses('tambah')) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Anda tidak memiliki hak akses menambah informasi PPID.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $sebutanDesa      = pengaturan_desa('sebutan_desa', 'Gampong');
        $namaDesa         = pengaturan_desa('nama_desa', 'Bantayan Barat');
        $adminLogin       = perangkat_login() ?? [];
        $nomorDokumen     = trim((string) ($this->request->getPost('nomor_dokumen') ?? ''));
        $judul            = trim((string) ($this->request->getPost('judul') ?? ''));
        $klasifikasi      = trim((string) ($this->request->getPost('klasifikasi') ?? 'setiap_saat'));
        $jenisDokumen     = trim((string) ($this->request->getPost('jenis_dokumen') ?? 'Qanun / Peraturan Gampong'));
        $tahunDokumen     = (int) ($this->request->getPost('tahun_dokumen') ?? date('Y'));
        $ringkasan        = trim((string) ($this->request->getPost('ringkasan') ?? ''));
        $pejabatPenguasa  = trim((string) ($this->request->getPost('pejabat_penguasa') ?? 'PPID Pelaksana'));
        $penanggungJawab  = trim((string) ($this->request->getPost('penanggung_jawab') ?? ''));
        $waktuTempat      = trim((string) ($this->request->getPost('waktu_tempat_pembuatan') ?? ''));
        $bentukInformasi  = trim((string) ($this->request->getPost('bentuk_informasi') ?? 'Softcopy & Hardcopy'));
        $jangkaRetensi    = trim((string) ($this->request->getPost('jangka_waktu_retensi') ?? 'Permanen'));
        $statusAturan     = trim((string) ($this->request->getPost('status_aturan') ?? 'berlaku'));
        $menggantikanId   = (int) ($this->request->getPost('menggantikan_id') ?? 0);
        $catatanPerubahan = trim((string) ($this->request->getPost('catatan_perubahan') ?? ''));
        $tampilPublik     = (int) ($this->request->getPost('tampil_publik') ?? 0) === 1 ? 1 : 0;
        $tglPenetapanRaw  = trim((string) ($this->request->getPost('tanggal_penetapan') ?? ''));

        if ($nomorDokumen === '' || $judul === '') {
            return redirect()->back()->withInput()->with('error', 'Nomor dokumen/aturan dan judul informasi wajib diisi.');
        }

        if (! array_key_exists($klasifikasi, $this->daftarKlasifikasiResmi())) {
            $klasifikasi = 'setiap_saat';
        }

        if (! in_array($statusAturan, ['berlaku', 'diganti', 'dicabut'], true)) {
            $statusAturan = 'berlaku';
        }

        if ($tahunDokumen < 1945 || $tahunDokumen > 2100) {
            $tahunDokumen = (int) date('Y');
        }

        $tglPenetapan = $this->parseTanggalStandar($tglPenetapanRaw, null);
        if ($tglPenetapanRaw !== '' && $tglPenetapan === null) {
            return redirect()->back()->withInput()->with('error', 'Tanggal penetapan tidak valid. Gunakan format standar dd/mm/yyyy.');
        }
        if ($tglPenetapan === null) {
            $tglPenetapan = date('Y-m-d');
        }

        if ($waktuTempat === '') {
            $waktuTempat = trim($sebutanDesa . ' ' . $namaDesa) . ', ' . $tahunDokumen;
        }

        $hasilUpload = $this->prosesUnggahDanKompres('berkas_dokumen');
        $fileObj     = $this->request->getFile('berkas_dokumen');
        $adaFile     = $fileObj && $fileObj->getError() !== UPLOAD_ERR_NO_FILE;

        if ($adaFile && ! $hasilUpload['sukses']) {
            return redirect()->back()->withInput()->with('error', $hasilUpload['pesan'] ?? 'Gagal mengunggah berkas.');
        }

        if (! $adaFile && $klasifikasi !== 'dikecualikan') {
            return redirect()->back()->withInput()->with('error', 'Berkas dokumen digital wajib diunggah kecuali untuk klasifikasi Informasi Dikecualikan.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $slug     = $this->buatSlugUnik($db, $nomorDokumen . '-' . $judul);

        $db->table('ppid_informasi')->insert([
            'nomor_dokumen'          => $nomorDokumen,
            'judul'                  => $judul,
            'slug'                   => $slug,
            'klasifikasi'            => $klasifikasi,
            'jenis_dokumen'          => $jenisDokumen,
            'tahun_dokumen'          => $tahunDokumen,
            'ringkasan'              => $ringkasan !== '' ? $ringkasan : null,
            'pejabat_penguasa'       => $pejabatPenguasa !== '' ? $pejabatPenguasa : 'PPID Pelaksana',
            'penanggung_jawab'       => $penanggungJawab !== '' ? $penanggungJawab : null,
            'waktu_tempat_pembuatan' => $waktuTempat,
            'bentuk_informasi'       => $bentukInformasi !== '' ? $bentukInformasi : 'Softcopy & Hardcopy',
            'jangka_waktu_retensi'   => $jangkaRetensi !== '' ? $jangkaRetensi : 'Permanen',
            'nama_file'              => $hasilUpload['nama_file'] ?? null,
            'nama_file_asli'         => $hasilUpload['nama_file_asli'] ?? null,
            'ekstensi_file'          => $hasilUpload['ekstensi'] ?? null,
            'ukuran_asli'            => $hasilUpload['ukuran_asli'] ?? 0,
            'ukuran_file'            => $hasilUpload['ukuran_file'] ?? 0,
            'status_aturan'          => $statusAturan,
            'menggantikan_id'        => $menggantikanId > 0 ? $menggantikanId : null,
            'catatan_perubahan'      => $catatanPerubahan !== '' ? $catatanPerubahan : null,
            'tampil_publik'          => $tampilPublik,
            'diunduh'                => 0,
            'id_operator'            => ! empty($adminLogin['id']) ? (int) $adminLogin['id'] : null,
            'tanggal_penetapan'      => $tglPenetapan,
            'created_at'             => $sekarang,
            'updated_at'             => $sekarang,
        ]);

        $idBaru = (int) $db->insertID();

        if ($menggantikanId > 0 && $idBaru > 0) {
            $aturanLama = $db->table('ppid_informasi')->where('id', $menggantikanId)->get()->getRowArray();
            if ($aturanLama) {
                $db->table('ppid_informasi')->where('id', $menggantikanId)->update([
                    'status_aturan'     => 'diganti',
                    'diganti_oleh_id'   => $idBaru,
                    'tanggal_diganti'   => $sekarang,
                    'catatan_perubahan' => $catatanPerubahan !== ''
                        ? $catatanPerubahan
                        : 'Aturan diganti dengan ' . $nomorDokumen . ' (' . $judul . ')',
                    'updated_at'        => $sekarang,
                ]);
            }
        }

        return redirect()->to(site_url('admin/ppid'))
            ->with('sukses', 'Dokumen informasi publik "' . $nomorDokumen . '" berhasil disimpan.');
    }

    /**
     * Memperbarui dokumen PPID.
     */
    public function perbarui(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Anda tidak memiliki hak akses mengubah informasi PPID.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $dataLama = $db->table('ppid_informasi')->where('id', $id)->get()->getRowArray();
        if (! $dataLama) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Data dokumen PPID tidak ditemukan.');
        }

        $sebutanDesa      = pengaturan_desa('sebutan_desa', 'Gampong');
        $namaDesa         = pengaturan_desa('nama_desa', 'Bantayan Barat');
        $adminLogin       = perangkat_login() ?? [];
        $modePembaruan    = trim((string) ($this->request->getPost('mode_pembaruan') ?? 'timpa'));
        $nomorDokumen     = trim((string) ($this->request->getPost('nomor_dokumen') ?? ''));
        $judul            = trim((string) ($this->request->getPost('judul') ?? ''));
        $klasifikasi      = trim((string) ($this->request->getPost('klasifikasi') ?? 'setiap_saat'));
        $jenisDokumen     = trim((string) ($this->request->getPost('jenis_dokumen') ?? 'Qanun / Peraturan Gampong'));
        $tahunDokumen     = (int) ($this->request->getPost('tahun_dokumen') ?? date('Y'));
        $ringkasan        = trim((string) ($this->request->getPost('ringkasan') ?? ''));
        $pejabatPenguasa  = trim((string) ($this->request->getPost('pejabat_penguasa') ?? 'PPID Pelaksana'));
        $penanggungJawab  = trim((string) ($this->request->getPost('penanggung_jawab') ?? ''));
        $waktuTempat      = trim((string) ($this->request->getPost('waktu_tempat_pembuatan') ?? ''));
        $bentukInformasi  = trim((string) ($this->request->getPost('bentuk_informasi') ?? 'Softcopy & Hardcopy'));
        $jangkaRetensi    = trim((string) ($this->request->getPost('jangka_waktu_retensi') ?? 'Permanen'));
        $statusAturan     = trim((string) ($this->request->getPost('status_aturan') ?? 'berlaku'));
        $catatanPerubahan = trim((string) ($this->request->getPost('catatan_perubahan') ?? ''));
        $tampilPublik     = (int) ($this->request->getPost('tampil_publik') ?? 0) === 1 ? 1 : 0;
        $tglPenetapanRaw  = trim((string) ($this->request->getPost('tanggal_penetapan') ?? ''));

        if ($nomorDokumen === '' || $judul === '') {
            return redirect()->back()->withInput()->with('error', 'Nomor dokumen/aturan dan judul informasi wajib diisi.');
        }

        if (! array_key_exists($klasifikasi, $this->daftarKlasifikasiResmi())) {
            $klasifikasi = 'setiap_saat';
        }

        if (! in_array($statusAturan, ['berlaku', 'diganti', 'dicabut'], true)) {
            $statusAturan = 'berlaku';
        }

        if ($tahunDokumen < 1945 || $tahunDokumen > 2100) {
            $tahunDokumen = (int) date('Y');
        }

        $tglPenetapan = $this->parseTanggalStandar($tglPenetapanRaw, null);
        if ($tglPenetapanRaw !== '' && $tglPenetapan === null) {
            return redirect()->back()->withInput()->with('error', 'Tanggal penetapan tidak valid. Gunakan format standar dd/mm/yyyy.');
        }
        if ($tglPenetapan === null) {
            $tglPenetapan = $dataLama['tanggal_penetapan'] ?? date('Y-m-d');
        }

        if ($waktuTempat === '') {
            $waktuTempat = trim($sebutanDesa . ' ' . $namaDesa) . ', ' . $tahunDokumen;
        }

        $fileObj  = $this->request->getFile('berkas_dokumen');
        $adaFile  = $fileObj && $fileObj->getError() !== UPLOAD_ERR_NO_FILE;
        $sekarang = date('Y-m-d H:i:s');

        // CABANG A: GANTI ATURAN LAMA DENGAN ATURAN BARU
        if ($modePembaruan === 'aturan_baru') {
            if (! $adaFile && $klasifikasi !== 'dikecualikan') {
                return redirect()->back()->withInput()->with('error', 'Unggah berkas aturan baru agar dokumen pengganti memiliki berkas resmi, sementara berkas lama tetap tersimpan sebagai rekam jejak.');
            }

            $hasilUpload = $adaFile ? $this->prosesUnggahDanKompres('berkas_dokumen') : ['sukses' => true];
            if ($adaFile && ! $hasilUpload['sukses']) {
                return redirect()->back()->withInput()->with('error', $hasilUpload['pesan'] ?? 'Gagal mengunggah berkas aturan baru.');
            }

            $slugBaru = $this->buatSlugUnik($db, $nomorDokumen . '-' . $judul);

            $db->table('ppid_informasi')->insert([
                'nomor_dokumen'          => $nomorDokumen,
                'judul'                  => $judul,
                'slug'                   => $slugBaru,
                'klasifikasi'            => $klasifikasi,
                'jenis_dokumen'          => $jenisDokumen,
                'tahun_dokumen'          => $tahunDokumen,
                'ringkasan'              => $ringkasan !== '' ? $ringkasan : null,
                'pejabat_penguasa'       => $pejabatPenguasa !== '' ? $pejabatPenguasa : 'PPID Pelaksana',
                'penanggung_jawab'       => $penanggungJawab !== '' ? $penanggungJawab : null,
                'waktu_tempat_pembuatan' => $waktuTempat,
                'bentuk_informasi'       => $bentukInformasi !== '' ? $bentukInformasi : 'Softcopy & Hardcopy',
                'jangka_waktu_retensi'   => $jangkaRetensi !== '' ? $jangkaRetensi : 'Permanen',
                'nama_file'              => $hasilUpload['nama_file'] ?? null,
                'nama_file_asli'         => $hasilUpload['nama_file_asli'] ?? null,
                'ekstensi_file'          => $hasilUpload['ekstensi'] ?? null,
                'ukuran_asli'            => $hasilUpload['ukuran_asli'] ?? 0,
                'ukuran_file'            => $hasilUpload['ukuran_file'] ?? 0,
                'status_aturan'          => 'berlaku',
                'menggantikan_id'        => $id,
                'catatan_perubahan'      => $catatanPerubahan !== '' ? $catatanPerubahan : 'Menggantikan aturan ' . $dataLama['nomor_dokumen'],
                'tampil_publik'          => $tampilPublik,
                'diunduh'                => 0,
                'id_operator'            => ! empty($adminLogin['id']) ? (int) $adminLogin['id'] : null,
                'tanggal_penetapan'      => $tglPenetapan,
                'created_at'             => $sekarang,
                'updated_at'             => $sekarang,
            ]);

            $idAturanBaru = (int) $db->insertID();

            $db->table('ppid_informasi')->where('id', $id)->update([
                'status_aturan'     => 'diganti',
                'diganti_oleh_id'   => $idAturanBaru,
                'tanggal_diganti'   => $sekarang,
                'catatan_perubahan' => $catatanPerubahan !== ''
                    ? $catatanPerubahan
                    : 'Aturan diganti dengan ' . $nomorDokumen . ' (' . $judul . ')',
                'updated_at'        => $sekarang,
            ]);

            return redirect()->to(site_url('admin/ppid'))
                ->with('sukses', 'Aturan baru "' . $nomorDokumen . '" diterbitkan. Aturan lama otomatis berstatus "Aturan Diganti dengan Aturan Baru" dan berkasnya tetap tersimpan sebagai rekam jejak.');
        }

        // CABANG B: TIMPA BERKAS PADA ATURAN YANG SAMA
        $namaFileSimpan = $dataLama['nama_file'] ?? null;
        $namaFileAsli   = $dataLama['nama_file_asli'] ?? null;
        $ekstensiFile   = $dataLama['ekstensi_file'] ?? null;
        $ukuranAsli     = (int) ($dataLama['ukuran_asli'] ?? 0);
        $ukuranFile     = (int) ($dataLama['ukuran_file'] ?? 0);

        if ($adaFile) {
            $hasilUpload = $this->prosesUnggahDanKompres('berkas_dokumen');
            if (! $hasilUpload['sukses']) {
                return redirect()->back()->withInput()->with('error', $hasilUpload['pesan'] ?? 'Gagal mengunggah berkas pengganti.');
            }

            $this->hapusBerkasFisik($namaFileSimpan);

            $namaFileSimpan = $hasilUpload['nama_file'];
            $namaFileAsli   = $hasilUpload['nama_file_asli'];
            $ekstensiFile   = $hasilUpload['ekstensi'];
            $ukuranAsli     = $hasilUpload['ukuran_asli'];
            $ukuranFile     = $hasilUpload['ukuran_file'];
        }

        $slug = $this->buatSlugUnik($db, $nomorDokumen . '-' . $judul, $id);

        $db->table('ppid_informasi')->where('id', $id)->update([
            'nomor_dokumen'          => $nomorDokumen,
            'judul'                  => $judul,
            'slug'                   => $slug,
            'klasifikasi'            => $klasifikasi,
            'jenis_dokumen'          => $jenisDokumen,
            'tahun_dokumen'          => $tahunDokumen,
            'ringkasan'              => $ringkasan !== '' ? $ringkasan : null,
            'pejabat_penguasa'       => $pejabatPenguasa !== '' ? $pejabatPenguasa : 'PPID Pelaksana',
            'penanggung_jawab'       => $penanggungJawab !== '' ? $penanggungJawab : null,
            'waktu_tempat_pembuatan' => $waktuTempat,
            'bentuk_informasi'       => $bentukInformasi !== '' ? $bentukInformasi : 'Softcopy & Hardcopy',
            'jangka_waktu_retensi'   => $jangkaRetensi !== '' ? $jangkaRetensi : 'Permanen',
            'nama_file'              => $namaFileSimpan,
            'nama_file_asli'         => $namaFileAsli,
            'ekstensi_file'          => $ekstensiFile,
            'ukuran_asli'            => $ukuranAsli,
            'ukuran_file'            => $ukuranFile,
            'status_aturan'          => $statusAturan,
            'catatan_perubahan'      => $catatanPerubahan !== '' ? $catatanPerubahan : null,
            'tampil_publik'          => $tampilPublik,
            'tanggal_penetapan'      => $tglPenetapan,
            'updated_at'             => $sekarang,
        ]);

        return redirect()->to(site_url('admin/ppid'))
            ->with('sukses', 'Dokumen PPID "' . $nomorDokumen . '" berhasil diperbarui' . ($adaFile ? ' dan berkas lama telah ditimpa dengan versi terbaru.' : '.'));
    }

    /**
     * Mengunduh berkas dokumen PPID serta mencatat jumlah unduhan.
     */
    public function unduh(int $id)
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Anda tidak memiliki hak akses mengunduh berkas PPID.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $dok = $db->table('ppid_informasi')->where('id', $id)->get()->getRowArray();
        if (! $dok || empty($dok['nama_file'])) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Berkas dokumen tidak tersedia.');
        }

        $namaFisik = basename(trim((string) $dok['nama_file']));
        $pathFile  = FCPATH . 'uploads/ppid/' . $namaFisik;

        if (! is_file($pathFile)) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Berkas fisik tidak ditemukan di penyimpanan server.');
        }

        $db->table('ppid_informasi')->where('id', $id)->set('diunduh', 'diunduh + 1', false)->update();

        $eks       = pathinfo($namaFisik, PATHINFO_EXTENSION);
        $namaClean = preg_replace('/[^A-Za-z0-9._-]/', '_', $dok['nomor_dokumen'] . '_' . $dok['judul']);
        $namaUnduh = substr((string) $namaClean, 0, 120) . ($eks !== '' ? '.' . $eks : '');

        return $this->response->download($pathFile, null)->setFileName($namaUnduh);
    }

    /**
     * Mengubah visibilitas publik dokumen di portal gampong secara cepat.
     */
    public function togglePublik(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Anda tidak memiliki hak akses mengubah visibilitas publik.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $dok = $db->table('ppid_informasi')->where('id', $id)->get()->getRowArray();
        if (! $dok) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Data dokumen PPID tidak ditemukan.');
        }

        $nilaiBaru = (int) ($dok['tampil_publik'] ?? 0) === 1 ? 0 : 1;
        $db->table('ppid_informasi')->where('id', $id)->update([
            'tampil_publik' => $nilaiBaru,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/ppid'))
            ->with('sukses', $nilaiBaru === 1 ? 'Dokumen ditampilkan di portal publik PPID.' : 'Dokumen disembunyikan dari portal publik.');
    }

    /**
     * Menghapus entri dokumen PPID beserta berkas fisiknya dan merapikan tautan rekam jejak terkait.
     */
    public function hapus(int $id)
    {
        if (! $this->bolehAkses('hapus')) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Anda tidak memiliki hak akses menghapus dokumen PPID.');
        }

        $db = Database::connect();
        $this->pastikanTabelPpid($db);

        $dok = $db->table('ppid_informasi')->where('id', $id)->get()->getRowArray();
        if (! $dok) {
            return redirect()->to(site_url('admin/ppid'))->with('error', 'Data dokumen PPID tidak ditemukan.');
        }

        if (! empty($dok['menggantikan_id'])) {
            $idInduk   = (int) $dok['menggantikan_id'];
            $idPenerus = ! empty($dok['diganti_oleh_id']) ? (int) $dok['diganti_oleh_id'] : null;

            $db->table('ppid_informasi')->where('id', $idInduk)->update([
                'diganti_oleh_id' => $idPenerus,
                'status_aturan'   => $idPenerus ? 'diganti' : 'berlaku',
                'tanggal_diganti' => $idPenerus ? ($dok['tanggal_diganti'] ?? date('Y-m-d H:i:s')) : null,
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
        }

        if (! empty($dok['diganti_oleh_id'])) {
            $db->table('ppid_informasi')->where('id', (int) $dok['diganti_oleh_id'])->update([
                'menggantikan_id' => ! empty($dok['menggantikan_id']) ? (int) $dok['menggantikan_id'] : null,
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
        }

        $this->hapusBerkasFisik($dok['nama_file'] ?? null);
        $db->table('ppid_informasi')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/ppid'))
            ->with('sukses', 'Dokumen PPID "' . $dok['nomor_dokumen'] . '" berhasil dihapus.');
    }
}
