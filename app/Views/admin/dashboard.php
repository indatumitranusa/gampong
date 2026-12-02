<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$admin         = perangkat_login();
$sebutanDesa   = pengaturan_desa('sebutan_desa', 'Desa');
$terkunciDusun = filter_dusun_aktif();
$db            = \Config\Database::connect();

// Hitung statistik riil secara aman (menghormati batasan wilayah dusun bila aktif)
$jumlahPendudukAktif = 0;
$jumlahKartuKeluarga = 0;
$jumlahSurat         = (int) ($total_surat ?? 0);
$jumlahPengaduan     = (int) ($total_pengaduan ?? 0);

if ($db->tableExists('penduduk')) {
    $qPenduduk = $db->table('penduduk')->where('UPPER(status_dasar)', 'HIDUP');
    if ($terkunciDusun) {
        $qPenduduk->where('id_dusun', (int) $terkunciDusun);
    }
    $jumlahPendudukAktif = $qPenduduk->countAllResults();

    $qKk = $db->table('penduduk')
        ->select('COUNT(DISTINCT nomor_kk) AS total_kk')
        ->where('UPPER(status_dasar)', 'HIDUP')
        ->where('nomor_kk !=', '');
    if ($terkunciDusun) {
        $qKk->where('id_dusun', (int) $terkunciDusun);
    }
    $rowKk               = $qKk->get()->getRowArray();
    $jumlahKartuKeluarga = (int) ($rowKk['total_kk'] ?? 0);
}

if (! isset($total_surat) && $db->tableExists('permohonan_surat')) {
    $qSurat = $db->table('permohonan_surat');
    if ($terkunciDusun && $db->fieldExists('id_dusun', 'permohonan_surat')) {
        $qSurat->where('id_dusun', (int) $terkunciDusun);
    }
    $jumlahSurat = $qSurat->countAllResults();
}

if (! isset($total_pengaduan) && $db->tableExists('pengaduan')) {
    $qAduan = $db->table('pengaduan');
    if ($terkunciDusun && $db->fieldExists('id_dusun', 'pengaduan')) {
        $qAduan->where('id_dusun', (int) $terkunciDusun);
    }
    $jumlahPengaduan = $qAduan->countAllResults();
}

// Sinkronisasi kamus otoritas dengan seluruh menu terbaru di sidebar
$kamusRaw       = function_exists('daftar_modul_otoritas') ? daftar_modul_otoritas() : [];
$kamusOtoritas  = [];

foreach ($kamusRaw as $kode => $info) {
    $kamusOtoritas[$kode] = $info;

    // Sisipkan Buku Administrasi Desa tepat di bawah Pelayanan Surat
    if ($kode === 'surat' && ! isset($kamusRaw['buku_administrasi'])) {
        $kamusOtoritas['buku_administrasi'] = [
            'grup' => 'Pelayanan & Program',
            'nama' => 'Buku Administrasi ' . $sebutanDesa,
            'aksi' => [
                'lihat'  => 'Lihat',
                'tambah' => 'Tambah',
                'ubah'   => 'Ubah',
                'hapus'  => 'Hapus',
            ],
        ];
    }

    // Sisipkan Pengaturan Wilayah tepat di bawah Pengaturan Desa
    if ($kode === 'pengaturan_desa' && ! isset($kamusRaw['pengaturan_wilayah'])) {
        $kamusOtoritas['pengaturan_wilayah'] = [
            'grup' => 'Pemerintahan & Akun',
            'nama' => 'Pengaturan Wilayah',
            'aksi' => [
                'lihat'  => 'Lihat',
                'tambah' => 'Tambah',
                'ubah'   => 'Ubah',
                'hapus'  => 'Hapus',
            ],
        ];
    }
}

// Jaga-jaga bila kunci induk belum ada di kamus lama
if (! isset($kamusOtoritas['buku_administrasi'])) {
    $kamusOtoritas['buku_administrasi'] = [
        'grup' => 'Pelayanan & Program',
        'nama' => 'Buku Administrasi ' . $sebutanDesa,
        'aksi' => [
            'lihat'  => 'Lihat',
            'tambah' => 'Tambah',
            'ubah'   => 'Ubah',
            'hapus'  => 'Hapus',
        ],
    ];
}

if (! isset($kamusOtoritas['pengaturan_wilayah'])) {
    $kamusOtoritas['pengaturan_wilayah'] = [
        'grup' => 'Pemerintahan & Akun',
        'nama' => 'Pengaturan Wilayah',
        'aksi' => [
            'lihat'  => 'Lihat',
            'tambah' => 'Tambah',
            'ubah'   => 'Ubah',
            'hapus'  => 'Hapus',
        ],
    ];
}
?>

<div class="kartu" style="margin-bottom: 20px;">
    <div class="flex-antara">
        <div>
            <h2 style="font-size: 18px; margin-bottom: 4px;">Selamat Datang, <?= esc($admin['nama_lengkap']) ?></h2>
            <p style="color: var(--warna-redup);">
                Jabatan: <strong><?= esc($admin['jabatan']) ?></strong> &bull;
                Cakupan Wewenang Data:
                <span class="lencana lencana-hijau">
                    <?= $terkunciDusun ? esc($admin['nama_dusun']) : 'Seluruh Wilayah ' . esc($sebutanDesa) ?>
                </span>
            </p>
        </div>
        <a href="<?= site_url('/') ?>" target="_blank" class="tombol tombol-garis tombol-kecil">
            <span data-ikon="globe" class="ikon-kecil"></span>
            <span>Buka Halaman Depan</span>
        </a>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 20px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($jumlahPendudukAktif, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Penduduk Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="penduduk" class="ikon-besar"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($jumlahKartuKeluarga, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Kartu Keluarga</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="keluarga" class="ikon-besar"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($jumlahSurat, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Permohonan Surat</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="surat" class="ikon-besar"></span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($jumlahPengaduan, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Pengaduan Masuk</div>
        </div>
        <div class="kartu-stat-ikon">
            <span data-ikon="pengaduan" class="ikon-besar"></span>
        </div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Matriks Otoritas Modul &amp; Aksi Akun Anda</div>
            <div class="kartu-sub">Sinkron dengan menu navigasi dan konfigurasi hak akses pada modul Akun Perangkat</div>
        </div>
        <?php if ((int) ($admin['super_admin'] ?? 0) === 1) : ?>
            <span class="lencana lencana-hijau">Akses Penuh Super Admin</span>
        <?php endif; ?>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Kategori</th>
                    <th>Modul Sistem</th>
                    <th>Hak Aksi yang Diizinkan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kamusOtoritas as $kodeModul => $infoModul) : ?>
                    <tr>
                        <td style="color: var(--warna-redup); font-size: 12.5px; white-space: nowrap;">
                            <?= esc($infoModul['grup']) ?>
                        </td>
                        <td><strong><?= esc($infoModul['nama']) ?></strong></td>
                        <td>
                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                <?php foreach ($infoModul['aksi'] as $kodeAksi => $labelAksi) : ?>
                                    <?php $diizinkan = punya_akses($kodeModul, $kodeAksi); ?>
                                    <span class="lencana <?= $diizinkan ? 'lencana-hijau' : 'lencana-abu' ?>">
                                        <?= esc($labelAksi) ?>: <?= $diizinkan ? 'Ya' : 'Tidak' ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
