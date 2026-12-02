<?php
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
$namaDesa    = pengaturan_desa('nama_desa', '');
$versiCss    = is_file(FCPATH . 'assets/css/app.css') ? filemtime(FCPATH . 'assets/css/app.css') : '1';
$versiJs     = is_file(FCPATH . 'assets/js/app.js') ? filemtime(FCPATH . 'assets/js/app.js') : '1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?= $this->include('partials/_favicon') ?>
    <title>Administrasi Pemerintahan - <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . $versiCss) ?>">
</head>
<body>
<div class="auth-pembungkus">
    <div class="kartu auth-kotak">
        <div class="auth-lambang"><?= esc(strtoupper(substr($namaDesa ?: 'DS', 0, 2))) ?></div>
        <div class="auth-header">
            <h1>Sistem Administrasi <?= esc($sebutanDesa) ?></h1>
            <p>
                Pemerintah <?= esc($sebutanDesa . ' ' . $namaDesa) ?>,
                Kab. <?= esc(pengaturan_desa('nama_kabupaten', '')) ?>
            </p>
        </div>

        <?php if (session()->getFlashdata('error')) : ?>
            <div class="pemberitahuan pemberitahuan-error">
                <div class="pemberitahuan-isi">
                    <span data-ikon="peringatan" class="ikon-kecil"></span>
                    <span><?= esc(session()->getFlashdata('error')) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('sukses')) : ?>
            <div class="pemberitahuan pemberitahuan-sukses">
                <div class="pemberitahuan-isi">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span><?= esc(session()->getFlashdata('sukses')) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?= site_url('admin/login') ?>" method="post" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-grup">
                <label class="form-label" for="username">Username Perangkat</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-kontrol input-bebas"
                    data-no-format
                    autocapitalize="none"
                    autocorrect="off"
                    spellcheck="false"
                    placeholder="Masukkan username perangkat"
                    value="<?= esc(old('username')) ?>"
                    required
                    autofocus
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="password">Kata Sandi</label>
                <div class="input-sandi-grup">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-kontrol input-bebas"
                        data-no-format
                        autocapitalize="none"
                        autocorrect="off"
                        spellcheck="false"
                        placeholder="Masukkan kata sandi"
                        required
                    >
                    <button type="button" class="tombol-lihat-sandi" data-toggle-sandi="password" aria-label="Tampilkan Kata Sandi">
                        <span data-ikon="mata" class="ikon-kecil"></span>
                    </button>
                </div>
            </div>

            <button type="submit" class="tombol tombol-utama tombol-penuh" style="margin-top: 6px;">
                <span data-ikon="perisai" class="ikon-kecil"></span>
                <span>Masuk ke Ruang Kerja</span>
            </button>
        </form>

        <div class="auth-nav-bawah">
            <a href="<?= site_url('/') ?>" class="info-item-baris" style="color: var(--warna-redup);">
                <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                <span>Portal Publik</span>
            </a>
            <a href="<?= site_url('login') ?>" class="info-item-baris" style="font-weight: 600;">
                <span>Portal Warga</span>
                <span data-ikon="panah-kanan" class="ikon-kecil"></span>
            </a>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/js/app.js?v=' . $versiJs) ?>"></script>
</body>
</html>
