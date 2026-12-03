<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PerangkatController extends BaseController
{
    /**
     * Memeriksa hak akses modul Perangkat Gampong.
     */
    private function bolehAksesPerangkat(string $aksi = 'lihat'): bool
    {
        if (punya_akses('perangkat_desa', $aksi) || punya_akses('perangkat_desa', 'ubah') || punya_akses('perangkat', $aksi)) {
            return true;
        }
        if ($aksi === 'lihat' && (punya_akses('perangkat_desa', 'lihat') || punya_akses_modul('perangkat_desa'))) {
            return true;
        }
        return punya_akses('pengaturan_desa', 'ubah');
    }

    /**
     * Memastikan tabel perangkat_desa beserta seluruh kolomnya tersedia.
     */
    private function pastikanTabelPerangkat($db): void
    {
        if (! $db->tableExists('perangkat_desa')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `perangkat_desa` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kelompok` VARCHAR(40) NOT NULL DEFAULT 'kaur',
                    `kode_jabatan` VARCHAR(60) NOT NULL,
                    `nama_jabatan` VARCHAR(150) NOT NULL,
                    `id_dusun` INT UNSIGNED NULL,
                    `nik` VARCHAR(20) NULL,
                    `nip_niap` VARCHAR(50) NULL,
                    `nama_lengkap` VARCHAR(150) NOT NULL,
                    `tempat_lahir` VARCHAR(100) NULL,
                    `tanggal_lahir` DATE NULL,
                    `jenis_kelamin` ENUM('L','P') NULL,
                    `pendidikan_terakhir` VARCHAR(60) NULL,
                    `no_hp` VARCHAR(30) NULL,
                    `nomor_sk` VARCHAR(100) NULL,
                    `tanggal_sk` DATE NULL,
                    `masa_jabatan` VARCHAR(50) NULL,
                    `bisa_ttd_surat` TINYINT(1) NOT NULL DEFAULT 0,
                    `urutan` INT NOT NULL DEFAULT 10,
                    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_perangkat_kelompok` (`kelompok`),
                    KEY `idx_perangkat_kode` (`kode_jabatan`),
                    KEY `idx_perangkat_dusun` (`id_dusun`),
                    KEY `idx_perangkat_nik` (`nik`),
                    KEY `idx_perangkat_aktif` (`aktif`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $kolomAda = $db->getFieldNames('perangkat_desa');
        $kolomWajib = [
            'kelompok'            => "VARCHAR(40) NOT NULL DEFAULT 'kaur'",
            'kode_jabatan'        => "VARCHAR(60) NOT NULL DEFAULT ''",
            'nama_jabatan'        => "VARCHAR(150) NOT NULL DEFAULT ''",
            'id_dusun'            => 'INT UNSIGNED NULL',
            'nik'                 => 'VARCHAR(20) NULL',
            'nip_niap'            => 'VARCHAR(50) NULL',
            'nama_lengkap'        => "VARCHAR(150) NOT NULL DEFAULT ''",
            'tempat_lahir'        => 'VARCHAR(100) NULL',
            'tanggal_lahir'       => 'DATE NULL',
            'jenis_kelamin'       => "ENUM('L','P') NULL",
            'pendidikan_terakhir' => 'VARCHAR(60) NULL',
            'no_hp'               => 'VARCHAR(30) NULL',
            'nomor_sk'            => 'VARCHAR(100) NULL',
            'tanggal_sk'          => 'DATE NULL',
            'masa_jabatan'        => 'VARCHAR(50) NULL',
            'bisa_ttd_surat'      => 'TINYINT(1) NOT NULL DEFAULT 0',
            'urutan'              => 'INT NOT NULL DEFAULT 10',
            'aktif'               => 'TINYINT(1) NOT NULL DEFAULT 1',
            'created_at'          => 'DATETIME NULL',
            'updated_at'          => 'DATETIME NULL',
        ];

        foreach ($kolomWajib as $kol => $definisi) {
            if (! in_array($kol, $kolomAda, true)) {
                $db->query("ALTER TABLE `perangkat_desa` ADD COLUMN `{$kol}` {$definisi}");
            }
        }
    }

    /**
     * Membaca aturan struktur jabatan Kasi & Kaur berdasarkan klasifikasi desa.
     */
    private function ambilKonfigurasiStruktur(): array
    {
        $klasifikasi = strtolower(trim((string) pengaturan_desa('klasifikasi_desa', 'swakarya')));
        if (! in_array($klasifikasi, ['swadaya', 'swakarya', 'swasembada'], true)) {
            $klasifikasi = 'swakarya';
        }

        $sebutanDesa   = trim((string) pengaturan_desa('sebutan_desa', 'Gampong')) ?: 'Gampong';
        $sebutanKades  = trim((string) pengaturan_desa('sebutan_kepala_desa', 'Keuchik')) ?: 'Keuchik';
        $sebutanSekdes = trim((string) pengaturan_desa('sebutan_sekretaris_desa', 'Sekretaris Gampong')) ?: 'Sekretaris Gampong';
        $sebutanKadus  = trim((string) pengaturan_desa('sebutan_kepala_dusun', 'Kepala Dusun')) ?: 'Kepala Dusun';

        $opsiKaur = [
            'kaur_tu_umum' => [
                'kode'     => 'kaur_tu_umum',
                'label'    => 'Kaur Tata Usaha dan Umum',
                'kelompok' => 'kaur',
                'urutan'   => 3,
            ],
            'kaur_keuangan' => [
                'kode'     => 'kaur_keuangan',
                'label'    => 'Kaur Keuangan',
                'kelompok' => 'kaur',
                'urutan'   => 4,
            ],
        ];

        if (in_array($klasifikasi, ['swakarya', 'swasembada'], true)) {
            $opsiKaur['kaur_perencanaan'] = [
                'kode'     => 'kaur_perencanaan',
                'label'    => 'Kaur Perencanaan',
                'kelompok' => 'kaur',
                'urutan'   => 5,
            ];
        }

        $opsiKasi = [
            'kasi_pemerintahan' => [
                'kode'     => 'kasi_pemerintahan',
                'label'    => 'Kasi Pemerintahan',
                'kelompok' => 'kasi',
                'urutan'   => 6,
            ],
        ];

        if ($klasifikasi === 'swadaya') {
            $opsiKasi['kasi_kesra_pelayanan'] = [
                'kode'     => 'kasi_kesra_pelayanan',
                'label'    => 'Kasi Kesejahteraan dan Pelayanan',
                'kelompok' => 'kasi',
                'urutan'   => 7,
            ];
        } elseif ($klasifikasi === 'swakarya') {
            $opsiKasi['kasi_kesejahteraan'] = [
                'kode'     => 'kasi_kesejahteraan',
                'label'    => 'Kasi Kesejahteraan',
                'kelompok' => 'kasi',
                'urutan'   => 7,
            ];
            $opsiKasi['kasi_pelayanan'] = [
                'kode'     => 'kasi_pelayanan',
                'label'    => 'Kasi Pelayanan',
                'kelompok' => 'kasi',
                'urutan'   => 8,
            ];
            $opsiKasi['kasi_kesra_pelayanan'] = [
                'kode'     => 'kasi_kesra_pelayanan',
                'label'    => 'Kasi Kesejahteraan dan Pelayanan (Jabatan Gabungan)',
                'kelompok' => 'kasi',
                'urutan'   => 7,
            ];
        } else {
            $opsiKasi['kasi_kesejahteraan'] = [
                'kode'     => 'kasi_kesejahteraan',
                'label'    => 'Kasi Kesejahteraan',
                'kelompok' => 'kasi',
                'urutan'   => 7,
            ];
            $opsiKasi['kasi_pelayanan'] = [
                'kode'     => 'kasi_pelayanan',
                'label'    => 'Kasi Pelayanan',
                'kelompok' => 'kasi',
                'urutan'   => 8,
            ];
        }

        $opsiLembaga = [
            'tpg_ketua' => [
                'kode'     => 'tpg_ketua',
                'label'    => 'Ketua Tuha Peut ' . $sebutanDesa . ' (TPG)',
                'kelompok' => 'lembaga',
                'urutan'   => 20,
            ],
            'tpg_wakil' => [
                'kode'     => 'tpg_wakil',
                'label'    => 'Wakil Ketua Tuha Peut ' . $sebutanDesa,
                'kelompok' => 'lembaga',
                'urutan'   => 21,
            ],
            'tpg_sekretaris' => [
                'kode'     => 'tpg_sekretaris',
                'label'    => 'Sekretaris Tuha Peut ' . $sebutanDesa,
                'kelompok' => 'lembaga',
                'urutan'   => 22,
            ],
            'tpg_anggota' => [
                'kode'     => 'tpg_anggota',
                'label'    => 'Anggota Tuha Peut ' . $sebutanDesa,
                'kelompok' => 'lembaga',
                'urutan'   => 23,
            ],
            'imum_meunasah' => [
                'kode'     => 'imum_meunasah',
                'label'    => 'Imum Meunasah / Teungku Imum',
                'kelompok' => 'lembaga',
                'urutan'   => 24,
            ],
            'tuha_lapan' => [
                'kode'     => 'tuha_lapan',
                'label'    => 'Unsur Tuha Lapan',
                'kelompok' => 'lembaga',
                'urutan'   => 25,
            ],
            'staf_operator' => [
                'kode'     => 'staf_operator',
                'label'    => 'Operator & Staf Administrasi ' . $sebutanDesa,
                'kelompok' => 'lembaga',
                'urutan'   => 26,
            ],
            'unsur_lainnya' => [
                'kode'     => 'unsur_lainnya',
                'label'    => 'Unsur Lembaga / Perangkat Lainnya',
                'kelompok' => 'lembaga',
                'urutan'   => 30,
            ],
        ];

        $aturanKuota = match ($klasifikasi) {
            'swadaya' => [
                'nama_klasifikasi' => $sebutanDesa . ' Swadaya',
                'min_kaur'         => 2,
                'maks_kaur'        => 2,
                'min_kasi'         => 2,
                'maks_kasi'        => 2,
                'keterangan'       => 'Wajib 2 Kaur (TU & Umum, Keuangan) dan 2 Kasi (Pemerintahan, Kesejahteraan & Pelayanan).',
            ],
            'swasembada' => [
                'nama_klasifikasi' => $sebutanDesa . ' Swasembada',
                'min_kaur'         => 3,
                'maks_kaur'        => 3,
                'min_kasi'         => 3,
                'maks_kasi'        => 3,
                'keterangan'       => 'Lengkap 3 Kaur (TU & Umum, Keuangan, Perencanaan) dan 3 Kasi (Pemerintahan, Kesejahteraan, Pelayanan).',
            ],
            default => [
                'nama_klasifikasi' => $sebutanDesa . ' Swakarya',
                'min_kaur'         => 2,
                'maks_kaur'        => 3,
                'min_kasi'         => 2,
                'maks_kasi'        => 3,
                'keterangan'       => 'Maksimal 3 Kaur dan 3 Kasi (minimal 2 urusan dan 2 seksi sesuai kebutuhan dan kemampuan ' . strtolower($sebutanDesa) . ').',
            ],
        };

        $katalogJabatan = array_merge(
            [
                'keuchik' => [
                    'kode'     => 'keuchik',
                    'label'    => $sebutanKades,
                    'kelompok' => 'pimpinan',
                    'urutan'   => 1,
                ],
                'sekdes' => [
                    'kode'     => 'sekdes',
                    'label'    => $sebutanSekdes,
                    'kelompok' => 'sekretariat',
                    'urutan'   => 2,
                ],
            ],
            $opsiKaur,
            $opsiKasi,
            [
                'kepala_dusun' => [
                    'kode'     => 'kepala_dusun',
                    'label'    => $sebutanKadus,
                    'kelompok' => 'kewilayahan',
                    'urutan'   => 10,
                ],
            ],
            $opsiLembaga
        );

        return [
            'klasifikasi'   => $klasifikasi,
            'aturan'        => $aturanKuota,
            'sebutanDesa'   => $sebutanDesa,
            'sebutanKades'  => $sebutanKades,
            'sebutanSekdes' => $sebutanSekdes,
            'sebutanKadus'  => $sebutanKadus,
            'opsiKaur'      => $opsiKaur,
            'opsiKasi'      => $opsiKasi,
            'opsiLembaga'   => $opsiLembaga,
            'katalog'       => $katalogJabatan,
        ];
    }

    /**
     * Memeriksa apakah NIK sudah terdaftar aktif pada jabatan lain di perangkat_desa maupun kepala_wilayah.
     */
    private function cekJabatanAktifByNik($db, string $nik, int $excludeId = 0): ?array
    {
        if ($nik === '') {
            return null;
        }

        if ($db->tableExists('perangkat_desa')) {
            $adaPerangkat = $db->table('perangkat_desa')
                ->where('nik', $nik)
                ->where('aktif', 1)
                ->where('id !=', $excludeId)
                ->get()
                ->getRowArray();

            if ($adaPerangkat) {
                return [
                    'nama_jabatan' => (string) ($adaPerangkat['nama_jabatan'] ?? ($adaPerangkat['jabatan'] ?? 'Perangkat')),
                    'nama_lengkap' => (string) ($adaPerangkat['nama_lengkap'] ?? ''),
                ];
            }
        }

        if ($db->tableExists('kepala_wilayah')) {
            $adaKadus = $db->table('kepala_wilayah')
                ->where('nik', $nik)
                ->where('aktif', 1)
                ->get()
                ->getRowArray();

            if ($adaKadus) {
                return [
                    'nama_jabatan' => (string) ($adaKadus['jabatan'] ?? 'Kepala Dusun'),
                    'nama_lengkap' => (string) ($adaKadus['nama_lengkap'] ?? ''),
                ];
            }
        }

        return null;
    }

    /**
     * Membaca nilai kolom penduduk secara aman (mendukung plain text maupun terenkripsi).
     */
    private function bacaFieldPenduduk(array $row, array $kandidatKolom): string
    {
        foreach ($kandidatKolom as $kol) {
            if (array_key_exists($kol, $row) && $row[$kol] !== null && trim((string) $row[$kol]) !== '') {
                $val = trim((string) $row[$kol]);
                if (function_exists('dekripsi_data')) {
                    $dec = trim((string) dekripsi_data($val));
                    if ($dec !== '') {
                        return $dec;
                    }
                }
                return $val;
            }
        }
        return '';
    }

    /**
     * Menyelaraskan nilai pendidikan dari tabel penduduk ke opsi dropdown form perangkat tanpa salah deteksi substring.
     */
    private function normalisasiPendidikan(string $raw): string
    {
        $teksAsli = trim($raw);
        if ($teksAsli === '') {
            return '';
        }

        // Dukungan kode numerik standar Dukcapil (1 s.d. 10)
        if (ctype_digit($teksAsli)) {
            return match ((int) $teksAsli) {
                1       => 'Tidak / Belum Sekolah',
                2       => 'Belum Tamat SD / Sederajat',
                3       => 'SD / Sederajat',
                4       => 'SMP / Sederajat',
                5       => 'SMA / SMK / MA',
                6, 7    => 'D-I / D-II / D-III',
                8       => 'D-IV / S-1',
                9       => 'S-2',
                10      => 'S-3',
                default => $teksAsli,
            };
        }

        $teks = strtoupper((string) preg_replace('/\s+/', ' ', $teksAsli));

        if (preg_match('/\b(BELUM|TIDAK)\s+TAMAT\s+(SD|SEKOLAH\s+DASAR)\b/', $teks)) {
            return 'Belum Tamat SD / Sederajat';
        }
        if (preg_match('/\b(TIDAK|BELUM)\s*(\/\s*BELUM\s*)?SEKOLAH\b/', $teks)) {
            return 'Tidak / Belum Sekolah';
        }
        if (preg_match('/\b(DAYAH|PESANTREN)\b/', $teks)) {
            return 'Dayah / Pesantren';
        }
        if (preg_match('/\b(SARJANA\s+MUDA|S\.?\s*MUDA)\b/', $teks)) {
            return 'D-I / D-II / D-III';
        }
        if (preg_match('/\b(S[\s\-]?3|STRATA[\s\-]?(III|3)|DOKTOR(AL)?)\b/', $teks)) {
            return 'S-3';
        }
        if (preg_match('/\b(S[\s\-]?2|STRATA[\s\-]?(II|2)|MAGISTER|PASCA\s?SARJANA)\b/', $teks)) {
            return 'S-2';
        }
        if (preg_match('/\b(D[\s\-]?(IV|4)|DIPLOMA[\s\-]?(IV|4)|S[\s\-]?1|STRATA[\s\-]?(I|1)|SARJANA)\b/', $teks)) {
            return 'D-IV / S-1';
        }
        if (preg_match('/\b(D[\s\-]?(III|II|I|3|2|1)|DIPLOMA[\s\-]?(III|II|I|3|2|1)|DIPLOMA|AKADEMI)\b/', $teks)) {
            return 'D-I / D-II / D-III';
        }
        if (preg_match('/\b(SLTA|SMA|SMK|SMU|STM|SMEA|MA|MADRASAH\s+ALIYAH)\b/', $teks)) {
            return 'SMA / SMK / MA';
        }
        if (preg_match('/\b(SLTP|SMP|MTSN?|MADRASAH\s+TSANAWIYAH)\b/', $teks)) {
            return 'SMP / Sederajat';
        }
        if (preg_match('/\b(SDN?|MI|MIN|MADRASAH\s+IBTIDAIYAH|SEKOLAH\s+DASAR)\b/', $teks)) {
            return 'SD / Sederajat';
        }

        return $teksAsli;
    }

    /**
     * Mengambil nilai pendidikan terakhir penduduk dari kolom teks maupun tabel referensi pendidikan.
     */
    private function ambilPendidikanPenduduk($db, array $row): string
    {
        $pendRaw = $this->bacaFieldPenduduk($row, [
            'pendidikan_terakhir',
            'pendidikan_kk',
            'pendidikan',
            'pendidikan_dalam_kk',
            'tingkat_pendidikan',
            'jenjang_pendidikan',
            'pendidikan_sedang',
            'pendidikan_tempuh',
        ]);

        if ($pendRaw === '') {
            $idPend = (int) $this->bacaFieldPenduduk($row, ['id_pendidikan_kk', 'id_pendidikan', 'pendidikan_id']);
            if ($idPend > 0) {
                foreach (['pendidikan', 'ref_pendidikan', 'master_pendidikan', 'tabel_pendidikan'] as $tblRef) {
                    if ($db->tableExists($tblRef)) {
                        $refRow = $db->table($tblRef)->where('id', $idPend)->get()->getRowArray();
                        if ($refRow) {
                            $pendRaw = (string) ($refRow['nama'] ?? ($refRow['nama_pendidikan'] ?? ($refRow['pendidikan'] ?? ($refRow['keterangan'] ?? ''))));
                            break;
                        }
                    }
                }
                if ($pendRaw === '') {
                    $pendRaw = (string) $idPend;
                }
            }
        }

        return $this->normalisasiPendidikan($pendRaw);
    }

    /**
     * Memetakan satu baris data penduduk menjadi array biodata terstandar.
     */
    private function formatBiodataPenduduk($db, array $r, int $excludeId = 0): array
    {
        $nikVal   = (string) preg_replace('/\D/', '', $this->bacaFieldPenduduk($r, ['nik']));
        $namaVal  = $this->bacaFieldPenduduk($r, ['nama_lengkap', 'nama']);
        $tmpLahir = $this->bacaFieldPenduduk($r, ['tempat_lahir', 'tmp_lahir']);
        $tglRaw   = $this->bacaFieldPenduduk($r, ['tanggal_lahir', 'tgl_lahir']);
        $tglSlash = '';
        $tglSql   = null;

        if ($tglRaw !== '' && $tglRaw !== '0000-00-00') {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglRaw)) {
                $tglSql   = $tglRaw;
                $tglSlash = date('d/m/Y', strtotime($tglRaw));
            } elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $tglRaw, $m)) {
                $tglSlash = $tglRaw;
                $tglSql   = $m[3] . '-' . $m[2] . '-' . $m[1];
            }
        }

        $jkRaw = strtoupper($this->bacaFieldPenduduk($r, ['jenis_kelamin', 'jk']));
        $jkVal = match (true) {
            $jkRaw === 'L' || str_starts_with($jkRaw, 'LAKI')      => 'L',
            $jkRaw === 'P' || str_starts_with($jkRaw, 'PEREMPUAN') => 'P',
            default                                                => '',
        };

        $pendNorm = $this->ambilPendidikanPenduduk($db, $r);
        $hpVal    = $this->bacaFieldPenduduk($r, ['no_hp', 'telepon', 'no_telepon', 'hp']);

        return [
            'nik'                 => $nikVal,
            'nama_lengkap'        => $namaVal,
            'tempat_lahir'        => $tmpLahir,
            'tanggal_lahir'       => $tglSlash,
            'tanggal_lahir_sql'   => $tglSql,
            'jenis_kelamin'       => $jkVal,
            'pendidikan_terakhir' => $pendNorm,
            'no_hp'               => $hpVal,
            'nama_dusun'          => trim((string) ($r['nama_dusun'] ?? '')),
            'jabatan_aktif'       => $this->cekJabatanAktifByNik($db, $nikVal, $excludeId),
        ];
    }

    /**
     * Menarik satu biodata lengkap penduduk berdasarkan NIK 16 digit persis.
     */
    private function ambilBiodataPendudukByNik($db, string $nik, int $excludeId = 0): ?array
    {
        $nikBersih = (string) preg_replace('/\D/', '', $nik);
        if (strlen($nikBersih) !== 16 || ! $db->tableExists('penduduk')) {
            return null;
        }

        $kolomAda = $db->getFieldNames('penduduk');
        $builder  = $db->table('penduduk p');
        if ($db->tableExists('dusun') && in_array('id_dusun', $kolomAda, true)) {
            $builder->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
        } else {
            $builder->select('p.*, NULL AS nama_dusun');
        }

        $row = $builder->where('p.nik', $nikBersih)->get()->getRowArray();

        if (! $row) {
            $bCadangan = $db->table('penduduk p');
            if ($db->tableExists('dusun') && in_array('id_dusun', $kolomAda, true)) {
                $bCadangan->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
            } else {
                $bCadangan->select('p.*, NULL AS nama_dusun');
            }

            foreach ($bCadangan->get()->getResultArray() as $item) {
                $rawNik = (string) ($item['nik'] ?? '');
                $nikDec = function_exists('dekripsi_data')
                    ? (string) preg_replace('/\D/', '', (string) dekripsi_data($rawNik))
                    : (string) preg_replace('/\D/', '', $rawNik);

                if ($nikDec === $nikBersih) {
                    $row = $item;
                    break;
                }
            }
        }

        return $row ? $this->formatBiodataPenduduk($db, $row, $excludeId) : null;
    }

    /**
     * Sinkronisasi dua arah dengan Pengaturan Desa (Keuchik & Sekdes) dan Kepala Wilayah (Kepala Dusun).
     */
    private function sinkronOtomatis($db, array $konfig): void
    {
        $this->pastikanTabelPerangkat($db);
        $sekarang = date('Y-m-d H:i:s');

        $pimpinanPengaturan = [
            [
                'kode'     => 'keuchik',
                'kelompok' => 'pimpinan',
                'jabatan'  => $konfig['sebutanKades'],
                'nama'     => trim((string) pengaturan_desa('nama_kepala_desa', '')),
                'nip'      => trim((string) pengaturan_desa('nip_kepala_desa', '')),
                'urutan'   => 1,
            ],
            [
                'kode'     => 'sekdes',
                'kelompok' => 'sekretariat',
                'jabatan'  => $konfig['sebutanSekdes'],
                'nama'     => trim((string) pengaturan_desa('nama_sekretaris_desa', '')),
                'nip'      => trim((string) pengaturan_desa('nip_sekretaris_desa', '')),
                'urutan'   => 2,
            ],
        ];

        foreach ($pimpinanPengaturan as $p) {
            if ($p['nama'] === '') {
                continue;
            }
            $barisAktif = $db->table('perangkat_desa')
                ->where('kode_jabatan', $p['kode'])
                ->where('aktif', 1)
                ->get()
                ->getRowArray();

            if (! $barisAktif) {
                $db->table('perangkat_desa')->insert([
                    'kelompok'       => $p['kelompok'],
                    'kode_jabatan'   => $p['kode'],
                    'nama_jabatan'   => $p['jabatan'],
                    'nama_lengkap'   => $p['nama'],
                    'nip_niap'       => $p['nip'] !== '' ? $p['nip'] : null,
                    'bisa_ttd_surat' => 1,
                    'urutan'         => $p['urutan'],
                    'aktif'          => 1,
                    'created_at'     => $sekarang,
                    'updated_at'     => $sekarang,
                ]);
            } elseif (trim((string) $barisAktif['nama_lengkap']) === '') {
                $db->table('perangkat_desa')->where('id', (int) $barisAktif['id'])->update([
                    'nama_lengkap' => $p['nama'],
                    'nip_niap'     => $p['nip'] !== '' ? $p['nip'] : $barisAktif['nip_niap'],
                    'updated_at'   => $sekarang,
                ]);
            }
        }

        if ($db->tableExists('dusun')) {
            $daftarDusun   = $db->table('dusun')->orderBy('id', 'ASC')->get()->getResultArray();
            $adaTabelKadus = $db->tableExists('kepala_wilayah');

            foreach ($daftarDusun as $idx => $dsn) {
                $idDusun    = (int) $dsn['id'];
                $namaDusun  = trim((string) ($dsn['nama_dusun'] ?? ''));
                $kadusAktif = null;

                if ($adaTabelKadus) {
                    $kadusAktif = $db->table('kepala_wilayah')
                        ->where('id_dusun', $idDusun)
                        ->where('aktif', 1)
                        ->orderBy('id', 'DESC')
                        ->get()
                        ->getRowArray();
                }

                $namaKadus = trim((string) ($kadusAktif['nama_lengkap'] ?? $dsn['nama_kepala_dusun'] ?? ''));
                $nikKadus  = trim((string) ($kadusAktif['nik'] ?? $dsn['nik_kepala_dusun'] ?? ''));
                $hpKadus   = trim((string) ($kadusAktif['no_hp'] ?? $dsn['no_hp_kepala_dusun'] ?? ''));
                $jabKadus  = trim((string) ($kadusAktif['jabatan'] ?? ($konfig['sebutanKadus'] . ' ' . $namaDusun)));
                $noSk      = trim((string) ($kadusAktif['nomor_sk'] ?? ''));
                $tglSk     = $kadusAktif['tanggal_sk'] ?? null;
                $masaJab   = trim((string) ($kadusAktif['masa_jabatan'] ?? ''));

                $cekPerangkatDusun = $db->table('perangkat_desa')
                    ->where('kode_jabatan', 'kepala_dusun')
                    ->where('id_dusun', $idDusun)
                    ->where('aktif', 1)
                    ->get()
                    ->getRowArray();

                if ($namaKadus !== '') {
                    $warga = $nikKadus !== '' ? $this->ambilBiodataPendudukByNik($db, $nikKadus) : null;

                    $payloadKadus = [
                        'kelompok'            => 'kewilayahan',
                        'kode_jabatan'        => 'kepala_dusun',
                        'nama_jabatan'        => $jabKadus,
                        'id_dusun'            => $idDusun,
                        'nik'                 => $nikKadus !== '' ? $nikKadus : null,
                        'nama_lengkap'        => $namaKadus,
                        'tempat_lahir'        => ($warga['tempat_lahir'] ?? '') !== '' ? $warga['tempat_lahir'] : ($cekPerangkatDusun['tempat_lahir'] ?? null),
                        'tanggal_lahir'       => $warga['tanggal_lahir_sql'] ?? ($cekPerangkatDusun['tanggal_lahir'] ?? null),
                        'jenis_kelamin'       => ($warga['jenis_kelamin'] ?? '') !== '' ? $warga['jenis_kelamin'] : ($cekPerangkatDusun['jenis_kelamin'] ?? null),
                        'pendidikan_terakhir' => ($warga['pendidikan_terakhir'] ?? '') !== '' ? $warga['pendidikan_terakhir'] : ($cekPerangkatDusun['pendidikan_terakhir'] ?? null),
                        'no_hp'               => $hpKadus !== '' ? $hpKadus : (($warga['no_hp'] ?? '') !== '' ? $warga['no_hp'] : null),
                        'nomor_sk'            => $noSk !== '' ? $noSk : null,
                        'tanggal_sk'          => ! empty($tglSk) ? $tglSk : null,
                        'masa_jabatan'        => $masaJab !== '' ? $masaJab : null,
                        'urutan'              => 10 + $idx,
                        'aktif'               => 1,
                        'updated_at'          => $sekarang,
                    ];

                    if ($cekPerangkatDusun) {
                        $db->table('perangkat_desa')->where('id', (int) $cekPerangkatDusun['id'])->update($payloadKadus);
                    } else {
                        $payloadKadus['bisa_ttd_surat'] = 0;
                        $payloadKadus['created_at']     = $sekarang;
                        $db->table('perangkat_desa')->insert($payloadKadus);
                    }
                } elseif ($cekPerangkatDusun) {
                    $db->table('perangkat_desa')->where('id', (int) $cekPerangkatDusun['id'])->update([
                        'aktif'      => 0,
                        'updated_at' => $sekarang,
                    ]);
                }
            }
        }
    }

    /**
     * Menyelaraskan Keuchik / Sekdes aktif kembali ke tabel pengaturan_desa agar selalu sinkron dengan kop & pengesahan surat.
     */
    private function sinkronKePengaturanDesa($db, string $kodeJabatan, string $namaLengkap, string $nipNiap): void
    {
        if (! in_array($kodeJabatan, ['keuchik', 'sekdes'], true) || ! $db->tableExists('pengaturan_desa')) {
            return;
        }

        $pasangan = $kodeJabatan === 'keuchik'
            ? ['nama_kepala_desa' => $namaLengkap, 'nip_kepala_desa' => $nipNiap]
            : ['nama_sekretaris_desa' => $namaLengkap, 'nip_sekretaris_desa' => $nipNiap];

        $kolomTabel = $db->getFieldNames('pengaturan_desa');
        $sekarang   = date('Y-m-d H:i:s');

        if (in_array('kunci', $kolomTabel, true) && in_array('nilai', $kolomTabel, true)) {
            foreach ($pasangan as $kunci => $nilai) {
                $ada = $db->table('pengaturan_desa')->where('kunci', $kunci)->get()->getRowArray();
                if ($ada) {
                    $db->table('pengaturan_desa')->where('id', (int) $ada['id'])->update([
                        'nilai'      => $nilai,
                        'updated_at' => $sekarang,
                    ]);
                } else {
                    $db->table('pengaturan_desa')->insert([
                        'kunci'      => $kunci,
                        'nilai'      => $nilai,
                        'created_at' => $sekarang,
                        'updated_at' => $sekarang,
                    ]);
                }
            }
        } else {
            $baris = $db->table('pengaturan_desa')->orderBy('id', 'ASC')->get()->getRowArray();
            if ($baris) {
                $db->table('pengaturan_desa')->where('id', (int) $baris['id'])->update($pasangan);
            }
        }

        try {
            cache()->clean();
        } catch (\Throwable $e) {
        }
    }

    /**
     * Mengubah tanggal dd/mm/yyyy menjadi Y-m-d untuk disimpan ke MySQL.
     */
    private function konversiTanggalKeSql(?string $tanggalInput): ?string
    {
        $teks = trim((string) $tanggalInput);
        if ($teks === '') {
            return null;
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $teks, $m)) {
            if (checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                return $m[3] . '-' . $m[2] . '-' . $m[1];
            }
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks)) {
            return $teks;
        }
        return null;
    }

    /**
     * Endpoint AJAX menarik seluruh biodata penduduk berdasarkan pencarian nama/NIK atau NIK 16 digit persis.
     */
    public function cariPenduduk()
    {
        if (! $this->bolehAksesPerangkat('lihat')) {
            return $this->response->setStatusCode(403)->setJSON(['hasil' => [], 'duplikat' => null]);
        }

        $db        = \Config\Database::connect();
        $q         = trim((string) ($this->request->getGet('q') ?? ''));
        $nikExact  = (string) preg_replace('/\D/', '', (string) ($this->request->getGet('nik') ?? ''));
        $excludeId = (int) ($this->request->getGet('exclude_id') ?? 0);

        if ($nikExact === '' && mb_strlen($q) < 2) {
            return $this->response->setJSON(['hasil' => [], 'duplikat' => null]);
        }

        $duplikatNikExact = strlen($nikExact) === 16
            ? $this->cekJabatanAktifByNik($db, $nikExact, $excludeId)
            : null;

        if (! $db->tableExists('penduduk')) {
            return $this->response->setJSON(['hasil' => [], 'duplikat' => $duplikatNikExact]);
        }

        if ($nikExact !== '') {
            $biodata = $this->ambilBiodataPendudukByNik($db, $nikExact, $excludeId);
            return $this->response->setJSON([
                'hasil'    => $biodata ? [$biodata] : [],
                'duplikat' => $duplikatNikExact,
            ]);
        }

        $kolomAda = $db->getFieldNames('penduduk');
        $builder  = $db->table('penduduk p');

        if ($db->tableExists('dusun') && in_array('id_dusun', $kolomAda, true)) {
            $builder->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
        } else {
            $builder->select('p.*, NULL AS nama_dusun');
        }

        if (in_array('status_dasar', $kolomAda, true)) {
            $builder->whereNotIn('p.status_dasar', ['MENINGGAL', 'Meninggal', 'PINDAH', 'Pindah', 'HILANG', 'Hilang']);
        }
        if (in_array('aktif', $kolomAda, true)) {
            $builder->where('p.aktif', 1);
        }

        $builder->groupStart()
            ->like('p.nik', $q)
            ->orLike('p.nama_lengkap', $q)
            ->groupEnd()
            ->orderBy('p.nama_lengkap', 'ASC')
            ->limit(15);

        $rows = $builder->get()->getResultArray();

        // Cadangan apabila kolom nik/nama_lengkap di tabel penduduk disimpan terenkripsi
        if (empty($rows) && function_exists('dekripsi_data')) {
            $bCadangan = $db->table('penduduk p');
            if ($db->tableExists('dusun') && in_array('id_dusun', $kolomAda, true)) {
                $bCadangan->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
            } else {
                $bCadangan->select('p.*, NULL AS nama_dusun');
            }
            if (in_array('status_dasar', $kolomAda, true)) {
                $bCadangan->whereNotIn('p.status_dasar', ['MENINGGAL', 'Meninggal', 'PINDAH', 'Pindah', 'HILANG', 'Hilang']);
            }
            if (in_array('aktif', $kolomAda, true)) {
                $bCadangan->where('p.aktif', 1);
            }

            $semua  = $bCadangan->get()->getResultArray();
            $needle = mb_strtolower($q);

            foreach ($semua as $item) {
                $nikDec  = (string) preg_replace('/\D/', '', (string) dekripsi_data((string) ($item['nik'] ?? '')));
                $namaDec = (string) dekripsi_data((string) ($item['nama_lengkap'] ?? ''));

                if (str_contains($nikDec, $needle) || str_contains(mb_strtolower($namaDec), $needle)) {
                    $rows[] = $item;
                    if (count($rows) >= 15) {
                        break;
                    }
                }
            }
        }

        $hasil = [];
        foreach ($rows as $r) {
            $hasil[] = $this->formatBiodataPenduduk($db, $r, $excludeId);
        }

        return $this->response->setJSON([
            'hasil'    => $hasil,
            'duplikat' => $duplikatNikExact,
        ]);
    }

    /**
     * Halaman utama Manajemen Perangkat Gampong & Struktur Organisasi.
     */
    public function index()
    {
        if (! $this->bolehAksesPerangkat('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Perangkat.');
        }

        $db     = \Config\Database::connect();
        $konfig = $this->ambilKonfigurasiStruktur();
        $this->sinkronOtomatis($db, $konfig);

        $filterKelompok = trim((string) ($this->request->getGet('kelompok') ?? ''));
        $filterStatus   = trim((string) ($this->request->getGet('status') ?? 'aktif'));
        $kataKunci      = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('perangkat_desa p');
        if ($db->tableExists('dusun')) {
            $builder->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
        } else {
            $builder->select('p.*, NULL AS nama_dusun');
        }

        if ($filterKelompok !== '' && in_array($filterKelompok, ['pimpinan', 'sekretariat', 'kaur', 'kasi', 'kewilayahan', 'lembaga'], true)) {
            $builder->where('p.kelompok', $filterKelompok);
        }
        if ($filterStatus === 'aktif') {
            $builder->where('p.aktif', 1);
        } elseif ($filterStatus === 'nonaktif') {
            $builder->where('p.aktif', 0);
        }
        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('p.nama_lengkap', $kataKunci)
                ->orLike('p.nama_jabatan', $kataKunci)
                ->orLike('p.nik', $kataKunci)
                ->orLike('p.nip_niap', $kataKunci)
                ->groupEnd();
        }

        $daftarPerangkat = $builder
            ->orderBy('p.aktif', 'DESC')
            ->orderBy('p.urutan', 'ASC')
            ->orderBy('p.id', 'ASC')
            ->get()
            ->getResultArray();

        $semuaAktif       = $db->table('perangkat_desa')->where('aktif', 1)->get()->getResultArray();
        $jumlahKaurAktif  = 0;
        $jumlahKasiAktif  = 0;
        $jumlahKadusAktif = 0;
        $jumlahTtdAktif   = 0;

        foreach ($semuaAktif as $row) {
            if (($row['kelompok'] ?? '') === 'kaur') {
                $jumlahKaurAktif++;
            } elseif (($row['kelompok'] ?? '') === 'kasi') {
                $jumlahKasiAktif++;
            } elseif (($row['kelompok'] ?? '') === 'kewilayahan') {
                $jumlahKadusAktif++;
            }
            if ((int) ($row['bisa_ttd_surat'] ?? 0) === 1) {
                $jumlahTtdAktif++;
            }
        }

        $idUbah        = (int) ($this->request->getGet('ubah') ?? 0);
        $perangkatEdit = null;
        if ($idUbah > 0) {
            $perangkatEdit = $db->table('perangkat_desa')->where('id', $idUbah)->get()->getRowArray();
            if ($perangkatEdit && ! empty($perangkatEdit['nik'])) {
                $wargaEdit = $this->ambilBiodataPendudukByNik($db, (string) $perangkatEdit['nik'], $idUbah);
                if ($wargaEdit) {
                    if (trim((string) ($perangkatEdit['pendidikan_terakhir'] ?? '')) === '' && $wargaEdit['pendidikan_terakhir'] !== '') {
                        $perangkatEdit['pendidikan_terakhir'] = $wargaEdit['pendidikan_terakhir'];
                    }
                    if (trim((string) ($perangkatEdit['tempat_lahir'] ?? '')) === '' && $wargaEdit['tempat_lahir'] !== '') {
                        $perangkatEdit['tempat_lahir'] = $wargaEdit['tempat_lahir'];
                    }
                    if (empty($perangkatEdit['tanggal_lahir']) && $wargaEdit['tanggal_lahir_sql'] !== null) {
                        $perangkatEdit['tanggal_lahir'] = $wargaEdit['tanggal_lahir_sql'];
                    }
                    if (trim((string) ($perangkatEdit['jenis_kelamin'] ?? '')) === '' && $wargaEdit['jenis_kelamin'] !== '') {
                        $perangkatEdit['jenis_kelamin'] = $wargaEdit['jenis_kelamin'];
                    }
                    if (trim((string) ($perangkatEdit['no_hp'] ?? '')) === '' && $wargaEdit['no_hp'] !== '') {
                        $perangkatEdit['no_hp'] = $wargaEdit['no_hp'];
                    }
                }
            }
        }

        return view('admin/pemerintahan/perangkat', [
            'judul_halaman'   => 'Perangkat ' . $konfig['sebutanDesa'],
            'konfig'          => $konfig,
            'daftarPerangkat' => $daftarPerangkat,
            'perangkatEdit'   => $perangkatEdit,
            'filterKelompok'  => $filterKelompok,
            'filterStatus'    => $filterStatus,
            'kataKunci'       => $kataKunci,
            'ringkasan'       => [
                'total_aktif' => count($semuaAktif),
                'kaur_aktif'  => $jumlahKaurAktif,
                'kasi_aktif'  => $jumlahKasiAktif,
                'kadus_aktif' => $jumlahKadusAktif,
                'ttd_aktif'   => $jumlahTtdAktif,
            ],
            'bolehKelola'     => $this->bolehAksesPerangkat('ubah'),
        ]);
    }

    /**
     * Menyimpan data baru atau perubahan perangkat gampong sesuai batas klasifikasi desa dan anti-duplikat NIK.
     */
    public function simpan()
    {
        if (! $this->bolehAksesPerangkat('ubah')) {
            return redirect()->to(site_url('admin/perangkat'))->with('error', 'Anda tidak memiliki hak akses mengelola data perangkat.');
        }

        $db     = \Config\Database::connect();
        $konfig = $this->ambilKonfigurasiStruktur();
        $this->pastikanTabelPerangkat($db);

        $idEdit      = (int) ($this->request->getPost('id') ?? 0);
        $kodeJabatan = trim((string) ($this->request->getPost('kode_jabatan') ?? ''));
        $katalog     = $konfig['katalog'];

        if (! isset($katalog[$kodeJabatan])) {
            return redirect()->to(site_url('admin/perangkat'))
                ->withInput()
                ->with('error', 'Jabatan yang dipilih tidak sesuai dengan klasifikasi ' . $konfig['aturan']['nama_klasifikasi'] . '.');
        }

        if ($kodeJabatan === 'kepala_dusun') {
            return redirect()->to(site_url('admin/wilayah/kepala-wilayah'))
                ->with('sukses', 'Pengangkatan dan perubahan SK ' . $konfig['sebutanKadus'] . ' dikelola terpusat pada halaman Kepala Wilayah dan otomatis tersinkron ke sini.');
        }

        $infoJabatan = $katalog[$kodeJabatan];
        $kelompok    = $infoJabatan['kelompok'];
        $namaJabatan = trim((string) ($this->request->getPost('nama_jabatan') ?? ''));
        if ($namaJabatan === '') {
            $namaJabatan = $infoJabatan['label'];
        }

        $nik = (string) preg_replace('/\D/', '', (string) ($this->request->getPost('nik') ?? ''));
        if (strlen($nik) !== 16) {
            return redirect()->to(site_url('admin/perangkat' . ($idEdit > 0 ? '?ubah=' . $idEdit : '')))
                ->withInput()
                ->with('error', 'NIK wajib diisi lengkap 16 digit angka.');
        }

        $warga = $this->ambilBiodataPendudukByNik($db, $nik, $idEdit);

        $namaLengkap = trim((string) ($this->request->getPost('nama_lengkap') ?? ''));
        if ($namaLengkap === '' && $warga) {
            $namaLengkap = $warga['nama_lengkap'];
        }
        if ($namaLengkap === '') {
            return redirect()->to(site_url('admin/perangkat' . ($idEdit > 0 ? '?ubah=' . $idEdit : '')))
                ->withInput()
                ->with('error', 'Nama lengkap pejabat wajib diisi.');
        }

        $aktif = (int) ($this->request->getPost('aktif') ?? 1) === 1 ? 1 : 0;

        if ($aktif === 1) {
            $duplikatNik = $this->cekJabatanAktifByNik($db, $nik, $idEdit);
            if ($duplikatNik !== null) {
                return redirect()->to(site_url('admin/perangkat' . ($idEdit > 0 ? '?ubah=' . $idEdit : '')))
                    ->withInput()
                    ->with('error', 'NIK ' . $nik . ' sudah terdaftar aktif pada jabatan ' . $duplikatNik['nama_jabatan'] . ' atas nama ' . $duplikatNik['nama_lengkap'] . '. Satu NIK tidak boleh merangkap 2 jabatan.');
            }
        }

        $bisaTtd     = (int) ($this->request->getPost('bisa_ttd_surat') ?? 0) === 1 ? 1 : 0;
        $nipNiap     = (string) preg_replace('/[^0-9A-Za-z.\-\/\s]/', '', trim((string) ($this->request->getPost('nip_niap') ?? '')));
        $tempatLahir = trim((string) ($this->request->getPost('tempat_lahir') ?? ''));
        if ($tempatLahir === '' && $warga) {
            $tempatLahir = $warga['tempat_lahir'];
        }

        $tglLahirSql = $this->konversiTanggalKeSql((string) ($this->request->getPost('tanggal_lahir') ?? ''));
        if ($tglLahirSql === null && $warga) {
            $tglLahirSql = $warga['tanggal_lahir_sql'];
        }

        $jkInput  = strtoupper(trim((string) ($this->request->getPost('jenis_kelamin') ?? '')));
        $jenisKel = in_array($jkInput, ['L', 'P'], true)
            ? $jkInput
            : (($warga && in_array($warga['jenis_kelamin'], ['L', 'P'], true)) ? $warga['jenis_kelamin'] : null);

        $pendInput  = trim((string) ($this->request->getPost('pendidikan_terakhir') ?? ''));
        $pendidikan = $pendInput !== ''
            ? $this->normalisasiPendidikan($pendInput)
            : ($warga['pendidikan_terakhir'] ?? '');

        $noHp = (string) preg_replace('/[^0-9+\-\s]/', '', trim((string) ($this->request->getPost('no_hp') ?? '')));
        if ($noHp === '' && $warga) {
            $noHp = $warga['no_hp'];
        }

        $nomorSk     = trim((string) ($this->request->getPost('nomor_sk') ?? ''));
        $tglSkSql    = $this->konversiTanggalKeSql((string) ($this->request->getPost('tanggal_sk') ?? ''));
        $masaJabatan = trim((string) ($this->request->getPost('masa_jabatan') ?? ''));
        $urutan      = (int) ($this->request->getPost('urutan') ?? $infoJabatan['urutan']);

        if ($aktif === 1) {
            if ($kelompok === 'kaur') {
                $kaurAktifLain = $db->table('perangkat_desa')
                    ->where('kelompok', 'kaur')
                    ->where('aktif', 1)
                    ->where('kode_jabatan !=', $kodeJabatan)
                    ->where('id !=', $idEdit)
                    ->countAllResults();

                if (($kaurAktifLain + 1) > $konfig['aturan']['maks_kaur']) {
                    return redirect()->to(site_url('admin/perangkat' . ($idEdit > 0 ? '?ubah=' . $idEdit : '')))
                        ->withInput()
                        ->with('error', 'Kuota aktif Kaur pada klasifikasi ' . $konfig['aturan']['nama_klasifikasi'] . ' maksimal ' . $konfig['aturan']['maks_kaur'] . ' orang. Nonaktifkan salah satu Kaur terlebih dahulu.');
                }
            }

            if ($kelompok === 'kasi') {
                $kasiAktifLain = $db->table('perangkat_desa')
                    ->where('kelompok', 'kasi')
                    ->where('aktif', 1)
                    ->where('kode_jabatan !=', $kodeJabatan)
                    ->where('id !=', $idEdit)
                    ->get()
                    ->getResultArray();

                if ((count($kasiAktifLain) + 1) > $konfig['aturan']['maks_kasi']) {
                    return redirect()->to(site_url('admin/perangkat' . ($idEdit > 0 ? '?ubah=' . $idEdit : '')))
                        ->withInput()
                        ->with('error', 'Kuota aktif Kasi pada klasifikasi ' . $konfig['aturan']['nama_klasifikasi'] . ' maksimal ' . $konfig['aturan']['maks_kasi'] . ' orang. Nonaktifkan salah satu Kasi terlebih dahulu.');
                }

                $kodeLain = array_column($kasiAktifLain, 'kode_jabatan');
                if ($kodeJabatan === 'kasi_kesra_pelayanan' && (in_array('kasi_kesejahteraan', $kodeLain, true) || in_array('kasi_pelayanan', $kodeLain, true))) {
                    return redirect()->to(site_url('admin/perangkat' . ($idEdit > 0 ? '?ubah=' . $idEdit : '')))
                        ->withInput()
                        ->with('error', 'Jabatan gabungan Kasi Kesejahteraan dan Pelayanan tidak dapat diaktifkan bersamaan dengan Kasi Kesejahteraan atau Kasi Pelayanan terpisah.');
                }
                if (in_array($kodeJabatan, ['kasi_kesejahteraan', 'kasi_pelayanan'], true) && in_array('kasi_kesra_pelayanan', $kodeLain, true)) {
                    return redirect()->to(site_url('admin/perangkat' . ($idEdit > 0 ? '?ubah=' . $idEdit : '')))
                        ->withInput()
                        ->with('error', 'Nonaktifkan terlebih dahulu jabatan gabungan Kasi Kesejahteraan dan Pelayanan sebelum mengaktifkan jabatan Kasi terpisah.');
                }
            }

            $jabatanTunggal = in_array($kelompok, ['pimpinan', 'sekretariat', 'kaur', 'kasi'], true)
                || in_array($kodeJabatan, ['tpg_ketua', 'tpg_wakil', 'tpg_sekretaris', 'imum_meunasah'], true);

            if ($jabatanTunggal) {
                $db->table('perangkat_desa')
                    ->where('kode_jabatan', $kodeJabatan)
                    ->where('aktif', 1)
                    ->where('id !=', $idEdit)
                    ->update([
                        'aktif'      => 0,
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }
        }

        $sekarang = date('Y-m-d H:i:s');
        $payload  = [
            'kelompok'            => $kelompok,
            'kode_jabatan'        => $kodeJabatan,
            'nama_jabatan'        => $namaJabatan,
            'nik'                 => $nik,
            'nip_niap'            => $nipNiap !== '' ? $nipNiap : null,
            'nama_lengkap'        => $namaLengkap,
            'tempat_lahir'        => $tempatLahir !== '' ? $tempatLahir : null,
            'tanggal_lahir'       => $tglLahirSql,
            'jenis_kelamin'       => $jenisKel,
            'pendidikan_terakhir' => $pendidikan !== '' ? $pendidikan : null,
            'no_hp'               => $noHp !== '' ? $noHp : null,
            'nomor_sk'            => $nomorSk !== '' ? $nomorSk : null,
            'tanggal_sk'          => $tglSkSql,
            'masa_jabatan'        => $masaJabatan !== '' ? $masaJabatan : null,
            'bisa_ttd_surat'      => $bisaTtd,
            'urutan'              => $urutan > 0 ? $urutan : $infoJabatan['urutan'],
            'aktif'               => $aktif,
            'updated_at'          => $sekarang,
        ];

        if ($idEdit > 0) {
            $db->table('perangkat_desa')->where('id', $idEdit)->update($payload);
        } else {
            $payload['created_at'] = $sekarang;
            $db->table('perangkat_desa')->insert($payload);
        }

        if ($aktif === 1 && in_array($kodeJabatan, ['keuchik', 'sekdes'], true)) {
            $this->sinkronKePengaturanDesa($db, $kodeJabatan, $namaLengkap, $nipNiap);
        }

        return redirect()->to(site_url('admin/perangkat'))
            ->with('sukses', 'Data perangkat ' . esc($namaJabatan) . ' (' . esc($namaLengkap) . ') berhasil disimpan.');
    }

    /**
     * Mengubah status penanda tangan surat secara cepat dari tabel daftar perangkat.
     */
    public function toggleTtd(int $id)
    {
        if (! $this->bolehAksesPerangkat('ubah')) {
            return redirect()->to(site_url('admin/perangkat'))->with('error', 'Anda tidak memiliki hak akses mengubah kewenangan tanda tangan.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelPerangkat($db);

        $baris = $db->table('perangkat_desa')->where('id', $id)->get()->getRowArray();
        if (! $baris) {
            return redirect()->to(site_url('admin/perangkat'))->with('error', 'Data perangkat tidak ditemukan.');
        }

        $statusBaru = (int) ($baris['bisa_ttd_surat'] ?? 0) === 1 ? 0 : 1;
        $db->table('perangkat_desa')->where('id', $id)->update([
            'bisa_ttd_surat' => $statusBaru,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/perangkat'))
            ->with('sukses', 'Kewenangan tanda tangan surat untuk ' . $baris['nama_lengkap'] . ' berhasil diperbarui.');
    }

    /**
     * Menghapus data perangkat non-kewilayahan.
     */
    public function hapus(int $id)
    {
        if (! $this->bolehAksesPerangkat('ubah')) {
            return redirect()->to(site_url('admin/perangkat'))->with('error', 'Anda tidak memiliki hak akses menghapus data perangkat.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelPerangkat($db);

        $baris = $db->table('perangkat_desa')->where('id', $id)->get()->getRowArray();
        if (! $baris) {
            return redirect()->to(site_url('admin/perangkat'))->with('error', 'Data perangkat tidak ditemukan.');
        }

        if (($baris['kode_jabatan'] ?? '') === 'kepala_dusun') {
            return redirect()->to(site_url('admin/wilayah/kepala-wilayah'))
                ->with('error', 'Data Kepala Wilayah dikelola dari menu Kepala Wilayah agar sinkron dengan data dusun.');
        }

        $db->table('perangkat_desa')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/perangkat'))
            ->with('sukses', 'Data perangkat ' . $baris['nama_lengkap'] . ' berhasil dihapus.');
    }
}
