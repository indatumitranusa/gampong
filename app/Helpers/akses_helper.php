<?php

if (! function_exists('perangkat_login')) {
    function perangkat_login(): ?array
    {
        if (! session()->get('admin_logged_in')) {
            return null;
        }

        $data = session()->get('admin_data');
        return is_array($data) ? $data : null;
    }
}

if (! function_exists('warga_login')) {
    function warga_login(): ?array
    {
        if (! session()->get('warga_logged_in')) {
            return null;
        }

        $data = session()->get('warga_data');
        return is_array($data) ? $data : null;
    }
}

if (! function_exists('filter_dusun_aktif')) {
    function filter_dusun_aktif(): ?int
    {
        $admin = perangkat_login();
        if (! $admin) {
            return null;
        }

        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return null;
        }

        return ! empty($admin['id_dusun']) ? (int) $admin['id_dusun'] : null;
    }
}

if (! function_exists('daftar_modul_otoritas')) {
    /**
     * Kamus tunggal seluruh modul dan aksi granular yang dapat dikonfigurasi
     * pada setiap akun perangkat desa.
     */
    function daftar_modul_otoritas(): array
    {
        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');

        return [
            'penduduk' => [
                'grup' => 'Kependudukan',
                'nama' => 'Data Penduduk',
                'aksi' => [
                    'lihat'  => 'Lihat Data',
                    'tambah' => 'Tambah Penduduk',
                    'ubah'   => 'Ubah Data',
                    'hapus'  => 'Arsipkan / Hapus',
                ],
            ],
            'keluarga' => [
                'grup' => 'Kependudukan',
                'nama' => 'Data Keluarga (KK)',
                'aksi' => [
                    'lihat'  => 'Lihat KK',
                    'tambah' => 'Tambah KK',
                    'ubah'   => 'Ubah KK',
                    'hapus'  => 'Hapus KK',
                ],
            ],
            'mutasi' => [
                'grup' => 'Kependudukan',
                'nama' => 'Mutasi Penduduk',
                'aksi' => [
                    'lihat'    => 'Lihat Riwayat',
                    'tambah'   => 'Catat Mutasi',
                    'pulihkan' => 'Pulihkan Data',
                ],
            ],
            'surat' => [
                'grup' => 'Pelayanan & Program',
                'nama' => 'Pelayanan Surat',
                'aksi' => [
                    'lihat'      => 'Lihat Daftar Surat',
                    'buat'       => 'Buat & Cetak Surat',
                    'template'   => 'Kelola Template Surat',
                    'pengaturan' => 'Pengaturan Surat & Kop',
                ],
            ],
            'buku_administrasi' => [
                'grup' => 'Pelayanan & Program',
                'nama' => 'Buku Administrasi ' . $sebutanDesa,
                'aksi' => [
                    'lihat'  => 'Lihat Buku Administrasi',
                    'tambah' => 'Tambah Catatan Buku',
                    'ubah'   => 'Ubah Catatan Buku',
                    'hapus'  => 'Hapus Catatan Buku',
                ],
            ],
            'bansos' => [
                'grup' => 'Pelayanan & Program',
                'nama' => 'Bantuan Sosial (Bansos)',
                'aksi' => [
                    'lihat'   => 'Lihat Data Bansos',
                    'program' => 'Kelola Program Bansos',
                    'warga'   => 'Kelola Bansos Warga',
                    'hapus'   => 'Hapus Penerima',
                ],
            ],
            'umkm' => [
                'grup' => 'Pelayanan & Program',
                'nama' => 'UMKM ' . $sebutanDesa,
                'aksi' => [
                    'lihat'  => 'Lihat UMKM',
                    'tambah' => 'Tambah UMKM',
                    'ubah'   => 'Ubah UMKM',
                    'hapus'  => 'Hapus UMKM',
                ],
            ],
            'berita' => [
    'grup'  => 'Pelayanan & Program',
    'label' => 'Berita',
    'aksi'  => [
        'lihat'  => 'Lihat',
        'tambah' => 'Tambah',
        'ubah'   => 'Ubah',
        'hapus'  => 'Hapus',
        'kelola' => 'Kelola',
    ],
],
'ppid' => [
    'grup'  => 'Pelayanan & Program',
    'label' => 'PPID (Informasi Publik)',
    'aksi'  => [
        'lihat'  => 'Lihat',
        'tambah' => 'Tambah',
        'ubah'   => 'Ubah',
        'hapus'  => 'Hapus',
        'kelola' => 'Kelola',
    ],
],
            'pengaduan' => [
                'grup' => 'Pelayanan & Program',
                'nama' => 'Pengaduan Warga',
                'aksi' => [
                    'lihat'    => 'Lihat Aduan',
                    'tanggapi' => 'Tanggapi & Selesaikan',
                    'hapus'    => 'Hapus Aduan',
                ],
            ],
            'event' => [
                'grup' => 'Pelayanan & Program',
                'nama' => 'Event & Banner Publik',
                'aksi' => [
                    'lihat'  => 'Lihat Event',
                    'tambah' => 'Tambah Event',
                    'ubah'   => 'Ubah Event',
                    'hapus'  => 'Hapus Event',
                ],
            ],
            'pengaturan_desa' => [
                'grup' => 'Pemerintahan & Akun',
                'nama' => 'Pengaturan ' . $sebutanDesa,
                'aksi' => [
                    'lihat' => 'Lihat Profil Wilayah',
                    'ubah'  => 'Ubah Identitas & Logo',
                ],
            ],
            'pengaturan_wilayah' => [
                'grup' => 'Pemerintahan & Akun',
                'nama' => 'Pengaturan Wilayah',
                'aksi' => [
                    'lihat'  => 'Lihat Data Wilayah',
                    'tambah' => 'Tambah Wilayah / Dusun',
                    'ubah'   => 'Ubah Data Wilayah',
                    'hapus'  => 'Hapus Data Wilayah',
                ],
            ],
            'perangkat_desa' => [
                'grup' => 'Pemerintahan & Akun',
                'nama' => 'Perangkat ' . $sebutanDesa,
                'aksi' => [
                    'lihat'  => 'Lihat Perangkat',
                    'tambah' => 'Tambah Perangkat',
                    'ubah'   => 'Ubah Perangkat',
                    'hapus'  => 'Hapus Perangkat',
                ],
            ],
            'pengaturan_notifikasi' => [
                'grup' => 'Pemerintahan & Akun',
                'nama' => 'Pengaturan Notifikasi',
                'aksi' => [
                    'lihat' => 'Lihat Konfigurasi',
                    'ubah'  => 'Ubah Konfigurasi',
                ],
            ],
            'akun_perangkat' => [
                'grup' => 'Pemerintahan & Akun',
                'nama' => 'Akun Perangkat ' . $sebutanDesa,
                'aksi' => [
                    'lihat'  => 'Lihat Akun',
                    'tambah' => 'Buat Akun Baru',
                    'ubah'   => 'Ubah Akun & Hak Akses',
                    'hapus'  => 'Nonaktifkan / Hapus',
                ],
            ],
            'akun_warga' => [
                'grup' => 'Pemerintahan & Akun',
                'nama' => 'Akun Warga',
                'aksi' => [
                    'lihat'  => 'Lihat Akun Warga',
                    'tambah' => 'Aktivasi Akun Warga',
                    'ubah'   => 'Reset Sandi / Ubah',
                    'hapus'  => 'Nonaktifkan / Hapus',
                ],
            ],
            'pengaturan_sistem' => [
                'grup' => 'Sistem & Infrastruktur',
                'nama' => 'Pengaturan Sistem',
                'aksi' => [
                    'lihat' => 'Lihat Status Sistem',
                    'ubah'  => 'Atur Mode Pemeliharaan',
                ],
            ],
            'pengaturan_publik' => [
                'grup' => 'Sistem & Infrastruktur',
                'nama' => 'Pengaturan Portal Publik',
                'aksi' => [
                    'lihat' => 'Lihat Konten Publik',
                    'ubah'  => 'Ubah Konten Publik',
                ],
            ],
            'log_sistem' => [
                'grup' => 'Sistem & Infrastruktur',
                'nama' => 'Log Sistem',
                'aksi' => [
                    'lihat' => 'Lihat Catatan Log',
                    'hapus' => 'Bersihkan Log',
                ],
            ],
            'server' => [
                'grup' => 'Sistem & Infrastruktur',
                'nama' => 'Informasi Server',
                'aksi' => [
                    'lihat' => 'Lihat Status Server',
                ],
            ],
        ];
    }
}

if (! function_exists('punya_akses')) {
    function punya_akses(string $modul, string $aksi = 'lihat'): bool
    {
        $admin = perangkat_login();
        if (! $admin) {
            return false;
        }

        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }

        $hakAkses = $admin['hak_akses'] ?? [];
        return ! empty($hakAkses[$modul][$aksi]);
    }
}

if (! function_exists('punya_akses_modul')) {
    /**
     * Memeriksa apakah akun memiliki minimal satu hak akses pada modul terkait
     * untuk menentukan tampil atau tidaknya menu induk di bilah samping.
     */
    function punya_akses_modul(string $modul): bool
    {
        $admin = perangkat_login();
        if (! $admin) {
            return false;
        }

        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }

        $aksesModul = $admin['hak_akses'][$modul] ?? [];
        if (! is_array($aksesModul)) {
            return false;
        }

        foreach ($aksesModul as $diizinkan) {
            if (! empty($diizinkan)) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('wajib_akses')) {
    /**
     * Pengaman di dalam Controller agar pengguna tidak bisa menembus rute
     * lewat URL langsung apabila tidak memiliki izin aksi tersebut.
     */
    function wajib_akses(string $modul, string $aksi = 'lihat')
    {
        if (! punya_akses($modul, $aksi)) {
            return redirect()->to('/admin/dashboard')
                ->with('error', 'Anda tidak memiliki otoritas untuk mengakses fitur tersebut.');
        }

        return null;
    }
}
