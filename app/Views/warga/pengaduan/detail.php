<?= $this->extend('layouts/warga') ?>

<?= $this->section('konten') ?>
<?php
$sebutan = esc($sebutanDesa ?? 'Gampong');
$statusBadge = [
    'menunggu' => ['nama' => 'Menunggu Verifikasi', 'badge' => 'lencana-kuning'],
    'diproses' => ['nama' => 'Sedang Ditindaklanjuti', 'badge' => 'lencana-biru'],
    'selesai'  => ['nama' => 'Selesai Ditangani', 'badge' => 'lencana-hijau'],
    'ditolak'  => ['nama' => 'Ditolak / Tidak Valid', 'badge' => 'lencana-abu'],
];
$stKode   = (string) ($pengaduan['status'] ?? 'menunggu');
$metaSt   = $statusBadge[$stKode] ?? ['nama' => 'Menunggu Verifikasi', 'badge' => 'lencana-kuning'];
$tglLapor = ! empty($pengaduan['created_at']) ? date('d/m/Y H:i', strtotime((string) $pengaduan['created_at'])) : '-';
$tglKej   = ! empty($pengaduan['tanggal_kejadian']) ? date('d/m/Y', strtotime((string) $pengaduan['tanggal_kejadian'])) : '-';
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Dikirim pada <?= esc($tglLapor) ?> &bull; Kategori: <?= esc($pengaduan['kategori']) ?>
        </p>
    </div>
    <a href="<?= site_url('warga/pengaduan') ?>" class="tombol tombol-garis tombol-kecil">
        &larr; Kembali ke Daftar Pengaduan
    </a>
</div>

<div class="kartu" style="margin-bottom: 18px;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= esc($pengaduan['judul']) ?></div>
            <div class="kartu-sub">Lokasi: <?= esc($pengaduan['lokasi_kejadian'] ?: '-') ?> &bull; Tgl. Kejadian: <?= esc($tglKej) ?></div>
        </div>
        <span class="lencana <?= esc($metaSt['badge']) ?>"><?= esc($metaSt['nama']) ?></span>
    </div>

    <div style="font-size: 14px; line-height: 1.7; color: var(--warna-teks); white-space: pre-line;">
        <?= esc($pengaduan['isi_pengaduan']) ?>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Tanggapan Resmi Pemerintah <?= $sebutan ?></div>
            <div class="kartu-sub">Perkembangan tindak lanjut dan komunikasi penanganan laporan Anda</div>
        </div>
    </div>

    <?php if (empty($riwayat)): ?>
        <div style="padding: 16px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; color: #92400e; font-size: 13px; margin-bottom: 14px;">
            Laporan Anda telah diterima dan sedang menunggu verifikasi oleh perangkat <?= $sebutan ?>.
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 16px;">
            <?php foreach ($riwayat as $rw): ?>
                <?php
                $isPerangkat = ($rw['pengirim_tipe'] ?? '') === 'perangkat';
                $tglRw       = ! empty($rw['created_at']) ? date('d/m/Y H:i', strtotime((string) $rw['created_at'])) : '-';
                ?>
                <div style="padding: 12px 14px; border-radius: 10px; border: 1px solid <?= $isPerangkat ? '#99f6e4' : '#e2e8f0' ?>; background: <?= $isPerangkat ? '#f0fdfa' : '#f8fafc' ?>;">
                    <div class="flex-antara" style="margin-bottom: 6px;">
                        <div>
                            <strong style="font-size: 13px;"><?= esc($rw['nama_pengirim']) ?></strong>
                            <?php if (! empty($rw['jabatan_pengirim'])): ?>
                                <span class="lencana <?= $isPerangkat ? 'lencana-hijau' : 'lencana-abu' ?>" style="margin-left: 5px;">
                                    <?= esc($rw['jabatan_pengirim']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <span style="font-size: 11.5px; color: #64748b;"><?= esc($tglRw) ?></span>
                    </div>
                    <div style="font-size: 13.5px; line-height: 1.6; white-space: pre-line;"><?= esc($rw['pesan']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (! in_array($stKode, ['selesai', 'ditolak'], true)): ?>
        <form method="post" action="<?= site_url('warga/pengaduan/balas/' . (int) $pengaduan['id']) ?>" enctype="multipart/form-data" autocomplete="off">
            <?= csrf_field() ?>
            <div class="form-grup">
                <label for="textareaBalasanWarga" class="form-label">Kirim Keterangan Tambahan</label>
                <textarea id="textareaBalasanWarga" name="pesan" rows="3" class="form-kontrol" placeholder="Tulis informasi tambahan apabila diperlukan..." data-no-format required></textarea>
            </div>
            <button type="submit" class="tombol tombol-utama tombol-kecil">Kirim Pesan Tambahan</button>
        </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
