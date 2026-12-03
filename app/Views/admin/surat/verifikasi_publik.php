<?php
$sebutanDesa = pengaturan_desa('sebutan_desa', 'Gampong');
$namaDesa    = pengaturan_desa('nama_desa', '');
$namaKab     = pengaturan_desa('nama_kabupaten', 'Aceh Timur');

$bulanIndo = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$formatTanggalIndo = static function (?string $tgl) use ($bulanIndo): string {
    if (empty($tgl) || $tgl === '0000-00-00') {
        return '-';
    }
    $ts = strtotime($tgl);
    return date('d', $ts) . ' ' . ($bulanIndo[(int) date('n', $ts)] ?? '') . ' ' . date('Y', $ts);
};

$nikSamaran = '';
if (! empty($surat['nik']) && strlen((string) $surat['nik']) === 16) {
    $nikSamaran = substr((string) $surat['nik'], 0, 6) . '********' . substr((string) $surat['nik'], -2);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian Dokumen &mdash; <?= esc($sebutanDesa . ' ' . $namaDesa) ?></title>
    <?= $this->include('partials/_favicon') ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-4 py-md-5" style="max-width: 620px;">
        <div class="text-center mb-3">
            <div class="fw-bold text-uppercase text-dark"><?= esc('Pemerintah ' . $sebutanDesa . ' ' . $namaDesa) ?></div>
            <div class="small text-muted">Kabupaten <?= esc($namaKab) ?> &bull; Sistem Verifikasi Dokumen Digital</div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <?php if (! $surat): ?>
                    <div class="text-center py-3">
                        <div class="text-danger mb-2" style="font-size: 3rem;"><i class="bi bi-x-circle-fill"></i></div>
                        <h5 class="fw-bold text-danger">Dokumen Tidak Terdaftar</h5>
                        <p class="text-muted small mb-0">
                            Kode verifikasi tidak ditemukan pada basis data resmi <?= esc($sebutanDesa . ' ' . $namaDesa) ?>. Pastikan kode QR dipindai dari dokumen asli.
                        </p>
                    </div>
                <?php elseif (($surat['status_surat'] ?? '') === 'DIBATALKAN'): ?>
                    <div class="text-center border-bottom pb-3 mb-3">
                        <div class="text-danger mb-1" style="font-size: 2.8rem;"><i class="bi bi-exclamation-octagon-fill"></i></div>
                        <span class="badge bg-danger px-3 py-2 mb-2">DOKUMEN TELAH DIBATALKAN</span>
                        <h5 class="fw-bold mb-0"><?= esc($surat['judul_cetak'] ?? $surat['nama_surat']) ?></h5>
                    </div>
                    <p class="small text-danger text-center mb-0">
                        Surat dengan nomor <strong><?= esc($surat['nomor_surat']) ?></strong> telah dinyatakan tidak berlaku atau dibatalkan oleh pihak penerbit.
                    </p>
                <?php else: ?>
                    <div class="text-center border-bottom pb-3 mb-3">
                        <div class="text-success mb-1" style="font-size: 2.8rem;"><i class="bi bi-patch-check-fill"></i></div>
                        <span class="badge bg-success px-3 py-2 mb-2">DOKUMEN SAH & TERDAFTAR</span>
                        <h5 class="fw-bold mb-0"><?= esc($surat['judul_cetak'] ?? $surat['nama_surat']) ?></h5>
                    </div>

                    <table class="table table-sm table-borderless small mb-0">
                        <tr>
                            <td class="text-muted" style="width: 38%;">Nomor Surat</td>
                            <td class="fw-bold text-dark">: <?= esc($surat['nomor_surat']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal Diterbitkan</td>
                            <td class="text-dark">: <?= esc($formatTanggalIndo($surat['tanggal_surat'])) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Nama Pemohon</td>
                            <td class="fw-semibold text-dark">: <?= esc($surat['nama_lengkap']) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">NIK Pemohon</td>
                            <td class="font-monospace text-dark">: <?= esc($nikSamaran) ?></td>
                        </tr>
                        <?php if (! empty($surat['keperluan'])): ?>
                            <tr>
                                <td class="text-muted">Keperluan</td>
                                <td class="text-dark">: <?= esc($surat['keperluan']) ?></td>
                            </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="text-muted">Pejabat Penanda Tangan</td>
                            <td class="text-dark">: <?= esc($surat['penanda_tangan_nama'] ?? '-') ?> (<?= esc($surat['penanda_tangan_jabatan'] ?? '-') ?>)</td>
                        </tr>
                    </table>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white text-center py-2">
                <a href="<?= site_url('/') ?>" class="small text-decoration-none">
                    <i class="bi bi-house-door me-1"></i> Ke Beranda Portal <?= esc($sebutanDesa . ' ' . $namaDesa) ?>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
