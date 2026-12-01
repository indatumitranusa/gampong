<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemeliharaan Sistem - <?= esc(pengaturan_desa('sebutan_desa') . ' ' . pengaturan_desa('nama_desa')) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body>
<div class="auth-pembungkus">
    <div class="kartu auth-kotak" style="text-align: center;">
        <h1 style="font-size: 20px; color: var(--warna-peringatan); margin-bottom: 10px;">Pemeliharaan Berkala Sistem</h1>
        <p style="color: var(--warna-redup); margin-bottom: 20px;"><?= esc(pengaturan_desa('pesan_pemeliharaan')) ?></p>
        <a href="<?= base_url('admin/login') ?>" class="tombol tombol-netral">Akses Khusus Operator</a>
    </div>
</div>
</body>
</html>
