<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PengaturanDesaController extends BaseController
{
    /**
     * Daftar seluruh kunci pengaturan identitas desa, pimpinan, dan aset visual.
     */
    private array $daftarKunci = [
        'kode_wilayah_kemendagri',
        'provinsi',
        'sebutan_kabupaten',
        'nama_kabupaten',
        'sebutan_kecamatan',
        'nama_kecamatan',
        'sebutan_desa',
        'nama_desa',
        'klasifikasi_desa',
        'sebutan_dusun',
        'alamat_kantor',
        'kode_pos',
        'telepon_desa',
        'email_desa',
        'website_desa',
        'sebutan_kepala_desa',
        'nama_kepala_desa',
        'nip_kepala_desa',
        'sebutan_sekretaris_desa',
        'nama_sekretaris_desa',
        'nip_sekretaris_desa',
        'logo_kabupaten',
        'logo_desa',
        'logo_tpg',
        'favicon',
    ];

    /**
     * Memastikan tabel pengaturan_desa beserta seluruh kolom identitas, pimpinan, dan visual tersedia.
     */
    private function pastikanTabelPengaturan($db): void
    {
        if (! $db->tableExists('pengaturan_desa')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `pengaturan_desa` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kunci` VARCHAR(100) NOT NULL,
                    `nilai` TEXT NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_pengaturan_kunci` (`kunci`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $kolomTabel = $db->getFieldNames('pengaturan_desa');
        if (in_array('kunci', $kolomTabel, true) && in_array('nilai', $kolomTabel, true)) {
            return;
        }

        $definisiKolom = [
            'kode_wilayah_kemendagri' => 'VARCHAR(30) NULL',
            'provinsi'                => 'VARCHAR(100) NULL',
            'sebutan_kabupaten'       => 'VARCHAR(50) NULL',
            'nama_kabupaten'          => 'VARCHAR(100) NULL',
            'sebutan_kecamatan'       => 'VARCHAR(50) NULL',
            'nama_kecamatan'          => 'VARCHAR(100) NULL',
            'sebutan_desa'            => 'VARCHAR(50) NULL',
            'nama_desa'               => 'VARCHAR(100) NULL',
            'klasifikasi_desa'        => "VARCHAR(30) NULL DEFAULT 'swakarya'",
            'sebutan_dusun'           => 'VARCHAR(50) NULL',
            'alamat_kantor'           => 'TEXT NULL',
            'kode_pos'                => 'VARCHAR(10) NULL',
            'telepon_desa'            => 'VARCHAR(50) NULL',
            'email_desa'              => 'VARCHAR(120) NULL',
            'website_desa'            => 'VARCHAR(150) NULL',
            'sebutan_kepala_desa'     => 'VARCHAR(80) NULL',
            'nama_kepala_desa'        => 'VARCHAR(150) NULL',
            'nip_kepala_desa'         => 'VARCHAR(50) NULL',
            'sebutan_sekretaris_desa' => 'VARCHAR(80) NULL',
            'nama_sekretaris_desa'    => 'VARCHAR(150) NULL',
            'nip_sekretaris_desa'     => 'VARCHAR(50) NULL',
            'logo_kabupaten'          => 'VARCHAR(255) NULL',
            'logo_desa'               => 'VARCHAR(255) NULL',
            'logo_tpg'                => 'VARCHAR(255) NULL',
            'favicon'                 => 'VARCHAR(255) NULL',
        ];

        foreach ($definisiKolom as $namaKolom => $tipeSql) {
            if (! in_array($namaKolom, $kolomTabel, true)) {
                $db->query("ALTER TABLE `pengaturan_desa` ADD COLUMN `{$namaKolom}` {$tipeSql}");
            }
        }
    }

    /**
     * Mengambil seluruh konfigurasi pengaturan desa dari tabel kunci-nilai maupun tabel kolom tunggal.
     */
    private function ambilSemuaPengaturan($db): array
    {
        $this->pastikanTabelPengaturan($db);

        $dataDefault = [
            'kode_wilayah_kemendagri' => '',
            'provinsi'                => 'Aceh',
            'sebutan_kabupaten'       => 'Kabupaten',
            'nama_kabupaten'          => 'Aceh Timur',
            'sebutan_kecamatan'       => 'Kecamatan',
            'nama_kecamatan'          => '',
            'sebutan_desa'            => 'Gampong',
            'nama_desa'               => '',
            'klasifikasi_desa'        => 'swakarya',
            'sebutan_dusun'           => 'Dusun',
            'alamat_kantor'           => '',
            'kode_pos'                => '',
            'telepon_desa'            => '',
            'email_desa'              => '',
            'website_desa'            => '',
            'sebutan_kepala_desa'     => 'Keuchik',
            'nama_kepala_desa'        => '',
            'nip_kepala_desa'         => '',
            'sebutan_sekretaris_desa' => 'Sekretaris Gampong',
            'nama_sekretaris_desa'    => '',
            'nip_sekretaris_desa'     => '',
            'logo_kabupaten'          => '',
            'logo_desa'               => '',
            'logo_tpg'                => '',
            'favicon'                 => '',
        ];

        $kolomTabel = $db->getFieldNames('pengaturan_desa');

        if (in_array('kunci', $kolomTabel, true) && in_array('nilai', $kolomTabel, true)) {
            $rows = $db->table('pengaturan_desa')->get()->getResultArray();
            foreach ($rows as $row) {
                $k = (string) ($row['kunci'] ?? '');
                if ($k !== '' && $row['nilai'] !== null) {
                    $dataDefault[$k] = (string) $row['nilai'];
                }
            }
        } else {
            $barisTunggal = $db->table('pengaturan_desa')->orderBy('id', 'ASC')->get()->getRowArray();
            if ($barisTunggal) {
                foreach ($this->daftarKunci as $kunci) {
                    if (array_key_exists($kunci, $barisTunggal) && $barisTunggal[$kunci] !== null) {
                        $dataDefault[$kunci] = (string) $barisTunggal[$kunci];
                    }
                }

                if ($dataDefault['telepon_desa'] === '') {
                    $dataDefault['telepon_desa'] = (string) ($barisTunggal['telepon'] ?? $barisTunggal['no_telepon'] ?? '');
                }
                if ($dataDefault['email_desa'] === '') {
                    $dataDefault['email_desa'] = (string) ($barisTunggal['email'] ?? '');
                }
                if ($dataDefault['website_desa'] === '') {
                    $dataDefault['website_desa'] = (string) ($barisTunggal['website'] ?? '');
                }
            }
        }

        if (! in_array($dataDefault['klasifikasi_desa'], ['swadaya', 'swakarya', 'swasembada'], true)) {
            $dataDefault['klasifikasi_desa'] = 'swakarya';
        }

        return $dataDefault;
    }

    /**
     * Menyimpan pasangan kunci-nilai ke tabel pengaturan_desa dan menyegarkan cache aplikasi.
     */
    private function simpanPasanganPengaturan($db, array $dataSimpan): void
    {
        $this->pastikanTabelPengaturan($db);

        $kolomTabel = $db->getFieldNames('pengaturan_desa');
        $sekarang   = date('Y-m-d H:i:s');

        if (in_array('kunci', $kolomTabel, true) && in_array('nilai', $kolomTabel, true)) {
            foreach ($dataSimpan as $kunci => $nilai) {
                $ada = $db->table('pengaturan_desa')->where('kunci', $kunci)->get()->getRowArray();
                if ($ada) {
                    $updateData = ['nilai' => $nilai];
                    if (in_array('updated_at', $kolomTabel, true)) {
                        $updateData['updated_at'] = $sekarang;
                    }
                    $db->table('pengaturan_desa')->where('id', (int) $ada['id'])->update($updateData);
                } else {
                    $insertData = [
                        'kunci' => $kunci,
                        'nilai' => $nilai,
                    ];
                    if (in_array('created_at', $kolomTabel, true)) {
                        $insertData['created_at'] = $sekarang;
                    }
                    if (in_array('updated_at', $kolomTabel, true)) {
                        $insertData['updated_at'] = $sekarang;
                    }
                    $db->table('pengaturan_desa')->insert($insertData);
                }
            }
        } else {
            $aliasKolom = [
                'telepon'    => $dataSimpan['telepon_desa'] ?? null,
                'no_telepon' => $dataSimpan['telepon_desa'] ?? null,
                'email'      => $dataSimpan['email_desa'] ?? null,
                'website'    => $dataSimpan['website_desa'] ?? null,
            ];
            foreach ($aliasKolom as $kolAlias => $valAlias) {
                if ($valAlias !== null && in_array($kolAlias, $kolomTabel, true)) {
                    $dataSimpan[$kolAlias] = $valAlias;
                }
            }

            $kolomValid = array_intersect_key($dataSimpan, array_flip($kolomTabel));
            if (in_array('updated_at', $kolomTabel, true)) {
                $kolomValid['updated_at'] = $sekarang;
            }

            $barisAda = $db->table('pengaturan_desa')->orderBy('id', 'ASC')->get()->getRowArray();
            if ($barisAda) {
                $db->table('pengaturan_desa')->where('id', (int) $barisAda['id'])->update($kolomValid);
            } else {
                if (in_array('created_at', $kolomTabel, true)) {
                    $kolomValid['created_at'] = $sekarang;
                }
                $db->table('pengaturan_desa')->insert($kolomValid);
            }
        }

        try {
            cache()->clean();
        } catch (\Throwable $e) {
            // Abaikan apabila driver cache tidak aktif
        }
    }

    /**
     * Menghapus berkas gambar lama dari direktori penyimpanan lokal secara bersih.
     */
    private function hapusBerkasLama(string $pathTersimpan): void
    {
        $path = trim($pathTersimpan);
        if ($path === '') {
            return;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            $urlPath = (string) parse_url($path, PHP_URL_PATH);
            $posUploads = strpos($urlPath, 'uploads/');
            if ($posUploads === false) {
                return;
            }
            $path = substr($urlPath, $posUploads);
        }

        $relatif = ltrim($path, '/');
        if ($relatif === '') {
            return;
        }

        $lokasiPenuh = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relatif);
        if (is_file($lokasiPenuh)) {
            @unlink($lokasiPenuh);
        }
    }

    /**
     * Mengompres dan mengubah ukuran gambar secara otomatis dengan PHP GD agar ringan dan mempertahankan transparansi.
     */
    private function kompresDanSimpanGambar(string $sumberFile, string $folderTujuan, string $prefixNama, string $ekstensiAsli, int $maksDimensi = 512): string
    {
        $ext = strtolower($ekstensiAsli);
        $tokenAcak = date('YmdHis') . '_' . bin2hex(random_bytes(3));

        // Format vektor/ikon langsung disimpan tanpa rasterisasi
        if (in_array($ext, ['svg', 'ico'], true) || ! extension_loaded('gd')) {
            $namaFile = $prefixNama . '_' . $tokenAcak . '.' . $ext;
            copy($sumberFile, $folderTujuan . DIRECTORY_SEPARATOR . $namaFile);
            return 'uploads/desa/' . $namaFile;
        }

        $infoGambar = @getimagesize($sumberFile);
        if (! $infoGambar || empty($infoGambar[0]) || empty($infoGambar[1])) {
            $namaFile = $prefixNama . '_' . $tokenAcak . '.' . $ext;
            copy($sumberFile, $folderTujuan . DIRECTORY_SEPARATOR . $namaFile);
            return 'uploads/desa/' . $namaFile;
        }

        [$lebarAsli, $tinggiAsli, $tipeGambar] = $infoGambar;

        $sumberGd = match ($tipeGambar) {
            IMAGETYPE_PNG  => @imagecreatefrompng($sumberFile),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($sumberFile),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($sumberFile) : false,
            default        => false,
        };

        if (! $sumberGd) {
            $namaFile = $prefixNama . '_' . $tokenAcak . '.' . $ext;
            copy($sumberFile, $folderTujuan . DIRECTORY_SEPARATOR . $namaFile);
            return 'uploads/desa/' . $namaFile;
        }

        // Hitung dimensi proporsional jika melebihi batas maksimal
        $lebarBaru  = $lebarAsli;
        $tinggiBaru = $tinggiAsli;
        if ($lebarAsli > $maksDimensi || $tinggiAsli > $maksDimensi) {
            $rasio = min($maksDimensi / $lebarAsli, $maksDimensi / $tinggiAsli);
            $lebarBaru  = max(1, (int) round($lebarAsli * $rasio));
            $tinggiBaru = max(1, (int) round($tinggiAsli * $rasio));
        }

        $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);
        imagealphablending($kanvas, false);
        imagesavealpha($kanvas, true);
        $transparan = imagecolorallocatealpha($kanvas, 0, 0, 0, 127);
        imagefilledrectangle($kanvas, 0, 0, $lebarBaru, $tinggiBaru, $transparan);

        imagecopyresampled($kanvas, $sumberGd, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli);

        if (function_exists('imagewebp')) {
            $namaFile = $prefixNama . '_' . $tokenAcak . '.webp';
            imagewebp($kanvas, $folderTujuan . DIRECTORY_SEPARATOR . $namaFile, 82);
        } else {
            $namaFile = $prefixNama . '_' . $tokenAcak . '.png';
            imagepng($kanvas, $folderTujuan . DIRECTORY_SEPARATOR . $namaFile, 8);
        }

        imagedestroy($sumberGd);
        imagedestroy($kanvas);

        return 'uploads/desa/' . $namaFile;
    }

    /**
     * Halaman utama Pengaturan Desa bertab.
     */
    public function index()
    {
        if (! punya_akses('pengaturan_desa', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Pengaturan Desa.');
        }

        $db         = \Config\Database::connect();
        $pengaturan = $this->ambilSemuaPengaturan($db);
        $sebutan    = $pengaturan['sebutan_desa'] !== '' ? $pengaturan['sebutan_desa'] : 'Desa';
        $tabAktif   = (string) ($this->request->getGet('tab') ?: 'identitas');

        if (! in_array($tabAktif, ['identitas', 'pimpinan', 'visual'], true)) {
            $tabAktif = 'identitas';
        }

        return view('admin/pemerintahan/pengaturan_desa', [
            'judul_halaman' => 'Pengaturan ' . $sebutan,
            'pengaturan'    => $pengaturan,
            'tabAktif'      => $tabAktif,
            'bolehUbah'     => punya_akses('pengaturan_desa', 'ubah'),
        ]);
    }

    /**
     * Menyimpan perubahan konfigurasi identitas wilayah, pimpinan, serta unggahan logo terkompresi.
     */
    public function simpan()
    {
        if (! punya_akses('pengaturan_desa', 'ubah')) {
            return redirect()->to(site_url('admin/pengaturan-desa'))->with('error', 'Anda tidak memiliki hak akses mengubah Pengaturan Desa.');
        }

        $db             = \Config\Database::connect();
        $pengaturanLama = $this->ambilSemuaPengaturan($db);
        $tabAsal        = (string) ($this->request->getPost('tab_aktif') ?: 'identitas');

        if (! in_array($tabAsal, ['identitas', 'pimpinan', 'visual'], true)) {
            $tabAsal = 'identitas';
        }

        $kodeKemendagri = preg_replace('/[^0-9.]/', '', trim((string) $this->request->getPost('kode_wilayah_kemendagri')));
        $namaDesa       = trim((string) $this->request->getPost('nama_desa'));
        $sebutanDesa    = trim((string) ($this->request->getPost('sebutan_desa') ?: 'Desa'));

        if ($namaDesa === '') {
            return redirect()->to(site_url('admin/pengaturan-desa?tab=identitas'))
                ->withInput()
                ->with('error', 'Nama ' . $sebutanDesa . ' wajib diisi.');
        }

        $emailDesa = strtolower(trim((string) $this->request->getPost('email_desa')));
        if ($emailDesa !== '' && ! filter_var($emailDesa, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to(site_url('admin/pengaturan-desa?tab=identitas'))
                ->withInput()
                ->with('error', 'Format alamat email resmi tidak valid.');
        }

        $klasifikasiIn   = strtolower(trim((string) $this->request->getPost('klasifikasi_desa')));
        $klasifikasiDesa = in_array($klasifikasiIn, ['swadaya', 'swakarya', 'swasembada'], true)
            ? $klasifikasiIn
            : ($pengaturanLama['klasifikasi_desa'] ?: 'swakarya');

        $dataSimpan = [
            'kode_wilayah_kemendagri' => $kodeKemendagri,
            'provinsi'                => trim((string) $this->request->getPost('provinsi')),
            'sebutan_kabupaten'       => trim((string) ($this->request->getPost('sebutan_kabupaten') ?: 'Kabupaten')),
            'nama_kabupaten'          => trim((string) $this->request->getPost('nama_kabupaten')),
            'sebutan_kecamatan'       => trim((string) ($this->request->getPost('sebutan_kecamatan') ?: 'Kecamatan')),
            'nama_kecamatan'          => trim((string) $this->request->getPost('nama_kecamatan')),
            'sebutan_desa'            => $sebutanDesa,
            'nama_desa'               => $namaDesa,
            'klasifikasi_desa'        => $klasifikasiDesa,
            'sebutan_dusun'           => trim((string) ($this->request->getPost('sebutan_dusun') ?: 'Dusun')),
            'alamat_kantor'           => trim((string) $this->request->getPost('alamat_kantor')),
            'kode_pos'                => preg_replace('/\D/', '', (string) $this->request->getPost('kode_pos')),
            'telepon_desa'            => preg_replace('/[^0-9+\-\s()]/', '', trim((string) $this->request->getPost('telepon_desa'))),
            'email_desa'              => $emailDesa,
            'website_desa'            => trim((string) $this->request->getPost('website_desa')),
            'sebutan_kepala_desa'     => trim((string) ($this->request->getPost('sebutan_kepala_desa') ?: 'Kepala Desa')),
            'nama_kepala_desa'        => trim((string) $this->request->getPost('nama_kepala_desa')),
            'nip_kepala_desa'         => preg_replace('/[^0-9\s]/', '', trim((string) $this->request->getPost('nip_kepala_desa'))),
            'sebutan_sekretaris_desa' => trim((string) ($this->request->getPost('sebutan_sekretaris_desa') ?: 'Sekretaris Desa')),
            'nama_sekretaris_desa'    => trim((string) $this->request->getPost('nama_sekretaris_desa')),
            'nip_sekretaris_desa'     => preg_replace('/[^0-9\s]/', '', trim((string) $this->request->getPost('nip_sekretaris_desa'))),
        ];

        $daftarAsetVisual = [
            'logo_kabupaten' => ['label' => 'Logo Kabupaten', 'ekstensi' => ['png', 'jpg', 'jpeg', 'webp', 'svg'], 'maks_kb' => 5120, 'dimensi' => 512],
            'logo_desa'      => ['label' => 'Logo Desa/Gampong', 'ekstensi' => ['png', 'jpg', 'jpeg', 'webp', 'svg'], 'maks_kb' => 5120, 'dimensi' => 512],
            'logo_tpg'       => ['label' => 'Logo TPG', 'ekstensi' => ['png', 'jpg', 'jpeg', 'webp', 'svg'], 'maks_kb' => 5120, 'dimensi' => 512],
            'favicon'        => ['label' => 'Favicon', 'ekstensi' => ['png', 'jpg', 'jpeg', 'ico', 'webp', 'svg'], 'maks_kb' => 2048, 'dimensi' => 128],
        ];

        $folderTujuan = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'desa';
        if (! is_dir($folderTujuan)) {
            mkdir($folderTujuan, 0755, true);
        }

        foreach ($daftarAsetVisual as $field => $aturan) {
            $croppedBase64 = trim((string) $this->request->getPost('cropped_' . $field));
            $file          = $this->request->getFile($field);
            $adaFileUpload = $file && $file->getError() !== UPLOAD_ERR_NO_FILE;

            if ($croppedBase64 !== '' && str_starts_with($croppedBase64, 'data:image/')) {
                if (preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,(.+)$/i', $croppedBase64, $cocok)) {
                    $extData = strtolower($cocok[1]) === 'jpeg' ? 'jpg' : strtolower($cocok[1]);
                    $biner   = base64_decode($cocok[2], true);

                    if ($biner !== false && strlen($biner) > 0) {
                        $tempFile = tempnam(sys_get_temp_dir(), 'crop_');
                        file_put_contents($tempFile, $biner);

                        $pathHasil = $this->kompresDanSimpanGambar($tempFile, $folderTujuan, $field, $extData, $aturan['dimensi']);
                        @unlink($tempFile);

                        $this->hapusBerkasLama((string) ($pengaturanLama[$field] ?? ''));
                        $dataSimpan[$field] = $pathHasil;
                        continue;
                    }
                }
            }

            if (! $adaFileUpload) {
                continue;
            }

            if (! $file->isValid()) {
                return redirect()->to(site_url('admin/pengaturan-desa?tab=visual'))
                    ->withInput()
                    ->with('error', 'Berkas ' . $aturan['label'] . ' gagal diunggah: ' . $file->getErrorString());
            }

            $ekstensi = strtolower((string) $file->getClientExtension());
            if (! in_array($ekstensi, $aturan['ekstensi'], true)) {
                return redirect()->to(site_url('admin/pengaturan-desa?tab=visual'))
                    ->withInput()
                    ->with('error', 'Format berkas ' . $aturan['label'] . ' harus berupa: ' . strtoupper(implode(', ', $aturan['ekstensi'])) . '.');
            }

            if ($file->getSizeByUnit('kb') > $aturan['maks_kb']) {
                return redirect()->to(site_url('admin/pengaturan-desa?tab=visual'))
                    ->withInput()
                    ->with('error', 'Ukuran berkas awal ' . $aturan['label'] . ' maksimal ' . ($aturan['maks_kb'] / 1024) . ' MB.');
            }

            $pathHasil = $this->kompresDanSimpanGambar($file->getTempName(), $folderTujuan, $field, $ekstensi, $aturan['dimensi']);

            // Hapus gambar lama secara otomatis saat diganti dengan gambar baru
            $this->hapusBerkasLama((string) ($pengaturanLama[$field] ?? ''));
            $dataSimpan[$field] = $pathHasil;
        }

        $this->simpanPasanganPengaturan($db, $dataSimpan);

        return redirect()->to(site_url('admin/pengaturan-desa?tab=' . $tabAsal))
            ->with('sukses', 'Pengaturan ' . $sebutanDesa . ' berhasil disimpan dan dikompres.');
    }

    /**
     * Menghapus aset logo/favicon yang terpasang.
     */
    public function hapusLogo(string $jenis)
    {
        if (! punya_akses('pengaturan_desa', 'ubah')) {
            return redirect()->to(site_url('admin/pengaturan-desa?tab=visual'))->with('error', 'Anda tidak memiliki hak akses menghapus logo.');
        }

        $jenisValid = [
            'logo_kabupaten' => 'Logo Kabupaten',
            'logo_desa'      => 'Logo Desa/Gampong',
            'logo_tpg'       => 'Logo TPG',
            'favicon'        => 'Favicon',
        ];

        if (! isset($jenisValid[$jenis])) {
            return redirect()->to(site_url('admin/pengaturan-desa?tab=visual'))->with('error', 'Jenis aset visual tidak dikenal.');
        }

        $db             = \Config\Database::connect();
        $pengaturanLama = $this->ambilSemuaPengaturan($db);

        $this->hapusBerkasLama((string) ($pengaturanLama[$jenis] ?? ''));
        $this->simpanPasanganPengaturan($db, [$jenis => '']);

        return redirect()->to(site_url('admin/pengaturan-desa?tab=visual'))
            ->with('sukses', $jenisValid[$jenis] . ' berhasil dihapus.');
    }
}
