<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class AkunPerangkatController extends BaseController
{
    /**
     * Memeriksa izin akses modul Akun Perangkat.
     */
    private function bolehAkses(string $aksi = 'lihat'): bool
    {
        if (punya_akses('akun_perangkat', $aksi)) {
            return true;
        }
        if ($aksi === 'lihat' && punya_akses_modul('akun_perangkat')) {
            return true;
        }
        return false;
    }

    /**
     * Memastikan tabel akun_perangkat beserta seluruh kolomnya tersedia.
     */
    private function pastikanTabelAkunPerangkat($db): void
    {
        if (! $db->tableExists('akun_perangkat')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `akun_perangkat` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `nik` VARCHAR(20) NULL,
                    `nama_lengkap` VARCHAR(150) NOT NULL,
                    `username` VARCHAR(60) NOT NULL,
                    `password_hash` VARCHAR(255) NOT NULL,
                    `jabatan` VARCHAR(120) NOT NULL,
                    `id_dusun` INT UNSIGNED NULL,
                    `super_admin` TINYINT(1) NOT NULL DEFAULT 0,
                    `hak_akses` LONGTEXT NULL,
                    `status_aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `terakhir_login` DATETIME NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_akun_perangkat_username` (`username`),
                    KEY `idx_akun_perangkat_dusun` (`id_dusun`),
                    KEY `idx_akun_perangkat_status` (`status_aktif`),
                    KEY `idx_akun_perangkat_super` (`super_admin`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $kolomAda = $db->getFieldNames('akun_perangkat');
        $kolomWajib = [
            'nik'            => 'VARCHAR(20) NULL AFTER `id`',
            'id_dusun'       => 'INT UNSIGNED NULL AFTER `jabatan`',
            'super_admin'    => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `id_dusun`',
            'hak_akses'      => 'LONGTEXT NULL AFTER `super_admin`',
            'status_aktif'   => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER `hak_akses`',
            'terakhir_login' => 'DATETIME NULL AFTER `status_aktif`',
            'created_at'     => 'DATETIME NULL',
            'updated_at'     => 'DATETIME NULL',
        ];

        foreach ($kolomWajib as $kol => $definisi) {
            if (! in_array($kol, $kolomAda, true)) {
                $db->query("ALTER TABLE `akun_perangkat` ADD COLUMN `{$kol}` {$definisi}");
            }
        }
    }

    /**
     * Membaca field penduduk dengan dukungan berbagai nama kolom dan dekripsi otomatis.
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
     * Membuat saran username bersih dari nama lengkap tanpa gelar umum.
     */
    private function buatSaranUsername(string $namaLengkap): string
    {
        $bersih = preg_replace('/\b(H|Hj|Dr|Drs|Dra|Ir|Prof|Tgk|Teungku|S\.Pd|S\.Kom|S\.E|S\.H|S\.Ag|S\.Sos|S\.Kep|A\.Md|M\.Pd|M\.Si|M\.M)\.?/i', '', $namaLengkap);
        $bersih = strtolower(trim((string) $bersih));
        $bersih = (string) preg_replace('/[^a-z0-9\s]/', '', $bersih);
        $bagian = preg_split('/\s+/', $bersih, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (empty($bagian)) {
            return '';
        }
        if (count($bagian) === 1) {
            return substr($bagian[0], 0, 24);
        }
        return substr($bagian[0] . '.' . $bagian[1], 0, 28);
    }

    /**
     * Menyusun preset paket hak akses berdasarkan kamus daftar_modul_otoritas().
     */
    private function ambilPresetOtoritas(array $kamusModul): array
    {
        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');

        $semuaOperasional = [];
        foreach ($kamusModul as $kodeModul => $meta) {
            if (($meta['grup'] ?? '') === 'Sistem & Infrastruktur' && $kodeModul !== 'pengaturan_publik') {
                continue;
            }
            foreach (array_keys($meta['aksi'] ?? []) as $aksi) {
                $semuaOperasional[$kodeModul][$aksi] = true;
            }
        }

        $sekdesOperator = [];
        $modulSekdes = [
            'penduduk', 'keluarga', 'mutasi',
            'surat', 'buku_administrasi', 'bansos', 'umkm', 'berita', 'ppid', 'pengaduan', 'event',
            'pengaturan_desa', 'pengaturan_wilayah', 'perangkat_desa', 'pengaturan_notifikasi',
            'akun_warga', 'pengaturan_publik',
        ];
        foreach ($modulSekdes as $kodeModul) {
            if (! isset($kamusModul[$kodeModul])) {
                continue;
            }
            foreach (array_keys($kamusModul[$kodeModul]['aksi'] ?? []) as $aksi) {
                $sekdesOperator[$kodeModul][$aksi] = true;
            }
        }

        $kaurKasi = [
            'penduduk'          => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'keluarga'          => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'mutasi'            => ['lihat' => true, 'tambah' => true],
            'surat'             => ['lihat' => true, 'buat' => true],
            'buku_administrasi' => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'bansos'            => ['lihat' => true, 'warga' => true],
            'umkm'              => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'berita'            => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'ppid'              => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'pengaduan'         => ['lihat' => true, 'tanggapi' => true],
            'event'             => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'akun_warga'        => ['lihat' => true, 'tambah' => true, 'ubah' => true],
        ];

        $kepalaDusun = [
            'penduduk'   => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'keluarga'   => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'mutasi'     => ['lihat' => true, 'tambah' => true],
            'surat'      => ['lihat' => true, 'buat' => true],
            'bansos'     => ['lihat' => true, 'warga' => true],
            'pengaduan'  => ['lihat' => true, 'tanggapi' => true],
            'akun_warga' => ['lihat' => true, 'tambah' => true, 'ubah' => true],
        ];

        $kaderLembaga = [
            'penduduk'  => ['lihat' => true],
            'keluarga'  => ['lihat' => true],
            'bansos'    => ['lihat' => true],
            'umkm'      => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'berita'    => ['lihat' => true],
            'ppid'      => ['lihat' => true],
            'event'     => ['lihat' => true, 'tambah' => true, 'ubah' => true],
            'pengaduan' => ['lihat' => true],
        ];

        return [
            'admin_gampong' => [
                'label' => 'Administrator ' . $sebutanDesa . ' (Semua Modul Operasional & Akun)',
                'akses' => $semuaOperasional,
            ],
            'sekdes_operator' => [
                'label' => 'Sekretaris ' . $sebutanDesa . ' / Operator Utama',
                'akses' => $sekdesOperator,
            ],
            'kaur_kasi' => [
                'label' => 'Kaur / Kasi Pelayanan & Administrasi',
                'akses' => $kaurKasi,
            ],
            'kepala_dusun' => [
                'label' => (pengaturan_desa('sebutan_kepala_dusun', 'Kepala Dusun') ?: 'Kepala Dusun') . ' (Terbatas Wilayah Dusun)',
                'akses' => $kepalaDusun,
            ],
            'kader_lembaga' => [
                'label' => 'Kader Posyandu / TPG / PKK / Lembaga',
                'akses' => $kaderLembaga,
            ],
        ];
    }

    /**
     * Membersihkan array hak_akses dari input form agar hanya berisi modul & aksi yang terdaftar di kamus.
     */
    private function normalisasiHakAksesInput($rawInput, array $kamusModul): array
    {
        if (! is_array($rawInput)) {
            return [];
        }

        $hasil = [];
        foreach ($kamusModul as $kodeModul => $meta) {
            if (! isset($rawInput[$kodeModul]) || ! is_array($rawInput[$kodeModul])) {
                continue;
            }
            foreach (array_keys($meta['aksi'] ?? []) as $kodeAksi) {
                if (! empty($rawInput[$kodeModul][$kodeAksi])) {
                    $hasil[$kodeModul][$kodeAksi] = true;
                }
            }
        }

        return $hasil;
    }

    /**
     * Endpoint AJAX menarik data dari perangkat_desa aktif dan penduduk untuk mengisi form akun perangkat.
     */
    public function cariSumber()
    {
        if (! $this->bolehAkses('lihat')) {
            return $this->response->setStatusCode(403)->setJSON(['hasil' => []]);
        }

        $db = Database::connect();
        $q  = trim((string) ($this->request->getGet('q') ?? ''));

        if (mb_strlen($q, 'UTF-8') < 2) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $hasil    = [];
        $nikSudah = [];

        // 1. Prioritaskan dari daftar perangkat_desa aktif
        if ($db->tableExists('perangkat_desa')) {
            $kolPerangkat = $db->getFieldNames('perangkat_desa');
            $builder      = $db->table('perangkat_desa p');

            if ($db->tableExists('dusun') && in_array('id_dusun', $kolPerangkat, true)) {
                $builder->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
            } else {
                $builder->select('p.*, NULL AS nama_dusun');
            }

            $builder->where('p.aktif', 1)
                ->groupStart()
                    ->like('p.nama_lengkap', $q)
                    ->orLike('p.nik', $q);

            if (in_array('nama_jabatan', $kolPerangkat, true)) {
                $builder->orLike('p.nama_jabatan', $q);
            }
            if (in_array('jabatan', $kolPerangkat, true)) {
                $builder->orLike('p.jabatan', $q);
            }

            $rowsPerangkat = $builder->groupEnd()
                ->orderBy('p.nama_lengkap', 'ASC')
                ->limit(10)
                ->get()
                ->getResultArray();

            foreach ($rowsPerangkat as $pr) {
                $nikVal  = (string) preg_replace('/\D/', '', (string) ($pr['nik'] ?? ''));
                $namaVal = trim((string) ($pr['nama_lengkap'] ?? ''));
                $jabVal  = trim((string) ($pr['nama_jabatan'] ?? ($pr['jabatan'] ?? 'Perangkat')));
                $kodeJab = strtolower(trim((string) ($pr['kode_jabatan'] ?? '')));
                $kelompok = strtolower(trim((string) ($pr['kelompok'] ?? '')));

                $saranPreset = match (true) {
                    $kodeJab === 'keuchik'                                  => 'admin_gampong',
                    $kodeJab === 'sekdes'                                   => 'sekdes_operator',
                    in_array($kelompok, ['kaur', 'kasi'], true)             => 'kaur_kasi',
                    $kodeJab === 'kepala_dusun' || $kelompok === 'kewilayahan' => 'kepala_dusun',
                    default                                                 => 'kader_lembaga',
                };

                if ($nikVal !== '') {
                    $nikSudah[$nikVal] = true;
                }

                $hasil[] = [
                    'sumber'         => 'Perangkat Gampong',
                    'nik'            => $nikVal,
                    'nama_lengkap'   => $namaVal,
                    'jabatan'        => $jabVal,
                    'id_dusun'       => ! empty($pr['id_dusun']) ? (int) $pr['id_dusun'] : 0,
                    'nama_dusun'     => trim((string) ($pr['nama_dusun'] ?? '')),
                    'saran_username' => $this->buatSaranUsername($namaVal),
                    'saran_preset'   => $saranPreset,
                ];
            }
        }

        // 2. Lengkapi dari database penduduk untuk kader posyandu / TPG / PKK yang belum masuk struktur utama
        if (count($hasil) < 12 && $db->tableExists('penduduk')) {
            $kolPenduduk = $db->getFieldNames('penduduk');
            $bPenduduk   = $db->table('penduduk p');

            if ($db->tableExists('dusun') && in_array('id_dusun', $kolPenduduk, true)) {
                $bPenduduk->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
            } else {
                $bPenduduk->select('p.*, NULL AS nama_dusun');
            }

            if (in_array('status_dasar', $kolPenduduk, true)) {
                $bPenduduk->whereNotIn('p.status_dasar', ['MENINGGAL', 'Meninggal', 'PINDAH', 'Pindah', 'HILANG', 'Hilang']);
            }
            if (in_array('aktif', $kolPenduduk, true)) {
                $bPenduduk->where('p.aktif', 1);
            }

            $rowsPenduduk = $bPenduduk->groupStart()
                ->like('p.nik', $q)
                ->orLike('p.nama_lengkap', $q)
                ->groupEnd()
                ->orderBy('p.nama_lengkap', 'ASC')
                ->limit(10)
                ->get()
                ->getResultArray();

            if (empty($rowsPenduduk) && function_exists('dekripsi_data')) {
                $bCadangan = $db->table('penduduk p');
                if ($db->tableExists('dusun') && in_array('id_dusun', $kolPenduduk, true)) {
                    $bCadangan->select('p.*, d.nama_dusun')->join('dusun d', 'd.id = p.id_dusun', 'left');
                } else {
                    $bCadangan->select('p.*, NULL AS nama_dusun');
                }
                if (in_array('status_dasar', $kolPenduduk, true)) {
                    $bCadangan->whereNotIn('p.status_dasar', ['MENINGGAL', 'Meninggal', 'PINDAH', 'Pindah', 'HILANG', 'Hilang']);
                }
                if (in_array('aktif', $kolPenduduk, true)) {
                    $bCadangan->where('p.aktif', 1);
                }

                $needle = mb_strtolower($q, 'UTF-8');
                foreach ($bCadangan->get()->getResultArray() as $item) {
                    $nikDec  = (string) preg_replace('/\D/', '', (string) dekripsi_data((string) ($item['nik'] ?? '')));
                    $namaDec = (string) dekripsi_data((string) ($item['nama_lengkap'] ?? ''));

                    if (str_contains($nikDec, $needle) || str_contains(mb_strtolower($namaDec, 'UTF-8'), $needle)) {
                        $rowsPenduduk[] = $item;
                        if (count($rowsPenduduk) >= 10) {
                            break;
                        }
                    }
                }
            }

            foreach ($rowsPenduduk as $w) {
                $nikVal  = (string) preg_replace('/\D/', '', $this->bacaFieldPenduduk($w, ['nik']));
                $namaVal = $this->bacaFieldPenduduk($w, ['nama_lengkap', 'nama']);

                if ($nikVal !== '' && isset($nikSudah[$nikVal])) {
                    continue;
                }

                $hasil[] = [
                    'sumber'         => 'Database Penduduk',
                    'nik'            => $nikVal,
                    'nama_lengkap'   => $namaVal,
                    'jabatan'        => '',
                    'id_dusun'       => 0,
                    'nama_dusun'     => trim((string) ($w['nama_dusun'] ?? '')),
                    'saran_username' => $this->buatSaranUsername($namaVal),
                    'saran_preset'   => 'kader_lembaga',
                ];

                if (count($hasil) >= 15) {
                    break;
                }
            }
        }

        return $this->response->setJSON(['hasil' => $hasil]);
    }

    /**
     * Halaman utama Manajemen Akun Perangkat & Matriks Hak Akses.
     */
    public function index()
    {
        if (! $this->bolehAkses('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Akun Perangkat.');
        }

        $db          = Database::connect();
        $this->pastikanTabelAkunPerangkat($db);

        $adminLogin  = perangkat_login() ?? [];
        $isSuper     = (int) ($adminLogin['super_admin'] ?? 0) === 1;
        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');
        $kamusModul  = daftar_modul_otoritas();

        // Kelompokkan kamus modul untuk matriks checkbox
        $grupModul = [];
        foreach ($kamusModul as $kodeModul => $meta) {
            $namaGrup = (string) ($meta['grup'] ?? 'Lainnya');
            $grupModul[$namaGrup][$kodeModul] = $meta;
        }

        $filterStatus = trim((string) ($this->request->getGet('status') ?? 'semua'));
        $kataKunci    = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $db->table('akun_perangkat a');
        if ($db->tableExists('dusun')) {
            $builder->select('a.*, d.nama_dusun')->join('dusun d', 'd.id = a.id_dusun', 'left');
        } else {
            $builder->select('a.*, NULL AS nama_dusun');
        }

        // Sembunyikan akun super_admin dari operator biasa
        if (! $isSuper) {
            $builder->where('a.super_admin', 0);
        }

        if ($filterStatus === 'aktif') {
            $builder->where('a.status_aktif', 1);
        } elseif ($filterStatus === 'nonaktif') {
            $builder->where('a.status_aktif', 0);
        }

        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('a.nama_lengkap', $kataKunci)
                ->orLike('a.username', $kataKunci)
                ->orLike('a.jabatan', $kataKunci)
                ->orLike('a.nik', $kataKunci)
                ->groupEnd();
        }

        $daftarAkun = $builder
            ->orderBy('a.super_admin', 'DESC')
            ->orderBy('a.status_aktif', 'DESC')
            ->orderBy('a.id', 'ASC')
            ->get()
            ->getResultArray();

        // Hitung ringkasan statistik (mengikuti visibilitas super_admin)
        $bStat = $db->table('akun_perangkat');
        if (! $isSuper) {
            $bStat->where('super_admin', 0);
        }
        $semuaAkun = $bStat->get()->getResultArray();

        $totalAkun    = count($semuaAkun);
        $akunAktif    = 0;
        $akunNonaktif = 0;
        $akunWilayah  = 0;

        foreach ($semuaAkun as $ak) {
            if ((int) ($ak['status_aktif'] ?? 0) === 1) {
                $akunAktif++;
            } else {
                $akunNonaktif++;
            }
            if (! empty($ak['id_dusun'])) {
                $akunWilayah++;
            }
        }

        $daftarDusun = $db->tableExists('dusun')
            ? $db->table('dusun')->orderBy('kode_dusun', 'ASC')->orderBy('nama_dusun', 'ASC')->get()->getResultArray()
            : [];

        $idUbah   = (int) ($this->request->getGet('ubah') ?? 0);
        $akunEdit = null;
        if ($idUbah > 0) {
            $qEdit = $db->table('akun_perangkat')->where('id', $idUbah);
            if (! $isSuper) {
                $qEdit->where('super_admin', 0);
            }
            $akunEdit = $qEdit->get()->getRowArray();
            if ($akunEdit) {
                $decoded = json_decode((string) ($akunEdit['hak_akses'] ?? ''), true);
                $akunEdit['hak_akses_arr'] = is_array($decoded) ? $decoded : [];
            }
        }

        return view('admin/akun/perangkat', [
            'judul_halaman'   => 'Akun Perangkat ' . $sebutanDesa . ' & Hak Akses',
            'sebutanDesa'     => $sebutanDesa,
            'daftarAkun'      => $daftarAkun,
            'akunEdit'        => $akunEdit,
            'daftarDusun'     => $daftarDusun,
            'grupModul'       => $grupModul,
            'presetOtoritas'  => $this->ambilPresetOtoritas($kamusModul),
            'filterStatus'    => $filterStatus,
            'kataKunci'       => $kataKunci,
            'isSuperAdmin'    => $isSuper,
            'idLoginSekarang' => (int) ($adminLogin['id'] ?? 0),
            'ringkasan'       => [
                'total_akun'    => $totalAkun,
                'akun_aktif'    => $akunAktif,
                'akun_nonaktif' => $akunNonaktif,
                'akun_wilayah'  => $akunWilayah,
            ],
            'bolehTambah'     => $this->bolehAkses('tambah'),
            'bolehUbah'       => $this->bolehAkses('ubah'),
            'bolehHapus'      => $this->bolehAkses('hapus'),
        ]);
    }

    /**
     * Menyimpan pembuatan akun perangkat baru atau pembaruan hak akses & kata sandi.
     */
    public function simpan()
    {
        $idEdit = (int) ($this->request->getPost('id') ?? 0);
        if ($idEdit > 0 && ! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Anda tidak memiliki hak akses mengubah akun perangkat.');
        }
        if ($idEdit === 0 && ! $this->bolehAkses('tambah')) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Anda tidak memiliki hak akses membuat akun perangkat baru.');
        }

        $db         = Database::connect();
        $this->pastikanTabelAkunPerangkat($db);

        $adminLogin = perangkat_login() ?? [];
        $isSuper    = (int) ($adminLogin['super_admin'] ?? 0) === 1;
        $idLogin    = (int) ($adminLogin['id'] ?? 0);

        $akunLama = null;
        if ($idEdit > 0) {
            $akunLama = $db->table('akun_perangkat')->where('id', $idEdit)->get()->getRowArray();
            if (! $akunLama) {
                return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Data akun perangkat tidak ditemukan.');
            }
            if ((int) ($akunLama['super_admin'] ?? 0) === 1 && ! $isSuper) {
                return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Anda tidak memiliki otoritas mengubah akun tersebut.');
            }
        }

        $nik         = (string) preg_replace('/\D/', '', (string) ($this->request->getPost('nik') ?? ''));
        $namaLengkap = trim((string) ($this->request->getPost('nama_lengkap') ?? ''));
        $jabatan     = trim((string) ($this->request->getPost('jabatan') ?? ''));
        $username    = strtolower(trim((string) ($this->request->getPost('username') ?? '')));
        $password    = (string) ($this->request->getPost('password') ?? '');
        $idDusun     = (int) ($this->request->getPost('id_dusun') ?? 0);
        $statusAktif = (int) ($this->request->getPost('status_aktif') ?? 1) === 1 ? 1 : 0;

        if ($nik !== '' && strlen($nik) !== 16) {
            return redirect()->back()->withInput()->with('error', 'NIK harus terdiri dari 16 digit angka atau dikosongkan.');
        }

        if ($namaLengkap === '' || $jabatan === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap dan jabatan/peran akun wajib diisi.');
        }

        if (! preg_match('/^[a-z0-9._]{4,40}$/', $username)) {
            return redirect()->back()->withInput()->with('error', 'Username harus 4–40 karakter huruf kecil, angka, titik, atau garis bawah tanpa spasi.');
        }

        $cekUsername = $db->table('akun_perangkat')
            ->where('LOWER(username)', $username)
            ->where('id !=', $idEdit)
            ->countAllResults() > 0;

        if ($cekUsername) {
            return redirect()->back()->withInput()->with('error', 'Username "' . $username . '" sudah digunakan oleh akun lain.');
        }

        if ($idEdit === 0 && strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Kata sandi awal minimal 6 karakter.');
        }

        if ($idEdit > 0 && $password !== '' && strlen($password) < 6) {
            return redirect()->back()->withInput()->with('error', 'Kata sandi baru minimal 6 karakter.');
        }

        if ($idEdit > 0 && $idEdit === $idLogin && $statusAktif === 0) {
            return redirect()->back()->withInput()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang digunakan.');
        }

        $kamusModul  = daftar_modul_otoritas();
        $hakAksesArr = $this->normalisasiHakAksesInput($this->request->getPost('hak_akses'), $kamusModul);
        $hakAksesJson = json_encode($hakAksesArr, JSON_UNESCAPED_UNICODE);

        $sekarang = date('Y-m-d H:i:s');
        $payload  = [
            'nik'          => $nik !== '' ? $nik : null,
            'nama_lengkap' => $namaLengkap,
            'username'     => $username,
            'jabatan'      => $jabatan,
            'id_dusun'     => $idDusun > 0 ? $idDusun : null,
            'hak_akses'    => $hakAksesJson,
            'status_aktif' => $statusAktif,
            'updated_at'   => $sekarang,
        ];

        if ($password !== '') {
            $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if ($idEdit > 0) {
            $db->table('akun_perangkat')->where('id', $idEdit)->update($payload);

            // Segarkan sesi apabila pengguna memperbarui akunnya sendiri
            if ($idEdit === $idLogin) {
                $namaDusunBaru = null;
                if ($idDusun > 0 && $db->tableExists('dusun')) {
                    $dsnRow = $db->table('dusun')->where('id', $idDusun)->get()->getRowArray();
                    $namaDusunBaru = $dsnRow['nama_dusun'] ?? null;
                }
                session()->set('admin_data', [
                    'id'           => $idLogin,
                    'nama_lengkap' => $namaLengkap,
                    'username'     => $username,
                    'jabatan'      => $jabatan,
                    'foto_profil'  => $akunLama['foto_profil'] ?? null,
                    'super_admin'  => (int) ($akunLama['super_admin'] ?? 0),
                    'id_dusun'     => $idDusun > 0 ? $idDusun : null,
                    'nama_dusun'   => $namaDusunBaru,
                    'hak_akses'    => $hakAksesArr,
                ]);
            }

            return redirect()->to(site_url('admin/akun-perangkat'))
                ->with('sukses', 'Akun dan hak akses untuk ' . $namaLengkap . ' berhasil diperbarui.');
        }

        $payload['super_admin'] = 0;
        $payload['created_at']  = $sekarang;
        $db->table('akun_perangkat')->insert($payload);

        return redirect()->to(site_url('admin/akun-perangkat'))
            ->with('sukses', 'Akun baru untuk ' . $namaLengkap . ' (' . $username . ') berhasil dibuat.');
    }

    /**
     * Mengaktifkan / menonaktifkan akun perangkat secara cepat dari tabel.
     */
    public function toggleStatus(int $id)
    {
        if (! $this->bolehAkses('ubah')) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Anda tidak memiliki hak akses mengubah status akun.');
        }

        $db         = Database::connect();
        $this->pastikanTabelAkunPerangkat($db);

        $adminLogin = perangkat_login() ?? [];
        $isSuper    = (int) ($adminLogin['super_admin'] ?? 0) === 1;
        $idLogin    = (int) ($adminLogin['id'] ?? 0);

        $akun = $db->table('akun_perangkat')->where('id', $id)->get()->getRowArray();
        if (! $akun || ((int) ($akun['super_admin'] ?? 0) === 1 && ! $isSuper)) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Data akun tidak ditemukan.');
        }

        if ($id === $idLogin) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai masuk.');
        }

        $statusBaru = (int) ($akun['status_aktif'] ?? 0) === 1 ? 0 : 1;
        $db->table('akun_perangkat')->where('id', $id)->update([
            'status_aktif' => $statusBaru,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(site_url('admin/akun-perangkat'))
            ->with('sukses', 'Status akun ' . $akun['nama_lengkap'] . ' diubah menjadi ' . ($statusBaru === 1 ? 'Aktif' : 'Nonaktif') . '.');
    }

    /**
     * Menghapus akun perangkat (selain super_admin dan akun yang sedang login).
     */
    public function hapus(int $id)
    {
        if (! $this->bolehAkses('hapus')) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Anda tidak memiliki hak akses menghapus akun perangkat.');
        }

        $db         = Database::connect();
        $this->pastikanTabelAkunPerangkat($db);

        $adminLogin = perangkat_login() ?? [];
        $isSuper    = (int) ($adminLogin['super_admin'] ?? 0) === 1;
        $idLogin    = (int) ($adminLogin['id'] ?? 0);

        $akun = $db->table('akun_perangkat')->where('id', $id)->get()->getRowArray();
        if (! $akun || ((int) ($akun['super_admin'] ?? 0) === 1 && ! $isSuper)) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Data akun tidak ditemukan.');
        }

        if ($id === $idLogin) {
            return redirect()->to(site_url('admin/akun-perangkat'))->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $db->table('akun_perangkat')->where('id', $id)->delete();

        return redirect()->to(site_url('admin/akun-perangkat'))
            ->with('sukses', 'Akun perangkat ' . $akun['nama_lengkap'] . ' berhasil dihapus.');
    }
}
