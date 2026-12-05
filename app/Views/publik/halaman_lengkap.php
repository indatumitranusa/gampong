<?= $this->include('publik/partials/shell_start') ?>

<?php
$tipeHalaman = (string) ($tipeHalaman ?? 'kontak');
$items       = (array) ($items ?? []);
$pengaturan  = (array) ($pengaturan ?? []);
?>

<div class="pub-hero-sub">
    <div class="pub-container">
        <h1><?= esc((string) ($judul_halaman ?? 'Informasi Publik')) ?></h1>
        <p>Informasi resmi keterbukaan publik dan pelayanan masyarakat Pemerintah <?= esc($namaLengkap ?? '') ?>.</p>
    </div>
</div>

<div class="pub-container">
    <?php if ($tipeHalaman === 'kontak'): ?>
        <div class="pub-grid-2">
            <div class="pub-card">
                <h2 style="margin-top:0;font-size:1.15rem;">Informasi Kontak &amp; Jam Pelayanan</h2>
                <p><strong>Alamat Kantor:</strong><br><?= esc((string) ($pengaturan['kontak_alamat_publik'] ?: 'Kantor Pemerintah ' . ($namaLengkap ?? ''))) ?></p>
                <p><strong>Jam Pelayanan:</strong><br><?= esc((string) ($pengaturan['jam_pelayanan_publik'] ?? 'Senin – Jumat: 08.00 – 16.00 WIB')) ?></p>
                <p><strong>Telepon / WhatsApp:</strong><br>
                    <?= esc((string) ($pengaturan['kontak_telepon_publik'] ?: '-')) ?>
                    <?php if (! empty($pengaturan['kontak_whatsapp_publik'])): ?>
                        &bull; <a href="https://wa.me/<?= esc(preg_replace('/\D+/', '', (string) $pengaturan['kontak_whatsapp_publik'])) ?>" target="_blank" rel="noopener" style="color:#0f766e;font-weight:700;">Chat WhatsApp ↗</a>
                    <?php endif; ?>
                </p>
                <p><strong>Email Resmi:</strong><br><?= esc((string) ($pengaturan['kontak_email_publik'] ?: '-')) ?></p>
                <div style="margin-top:1rem;">
                    <a href="<?= site_url('pengaduan') ?>" class="pub-btn pub-btn-primary">Kirim Pengaduan / Aspirasi</a>
                </div>
            </div>

            <div class="pub-card">
                <h2 style="margin-top:0;font-size:1.15rem;">Peta Lokasi Kantor</h2>
                <?php if (! empty($pengaturan['peta_embed_url'])): ?>
                    <iframe src="<?= esc((string) $pengaturan['peta_embed_url']) ?>"
                            width="100%"
                            height="320"
                            style="border:0;border-radius:12px;"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"></iframe>
                <?php else: ?>
                    <div style="background:#f8fafc;border:1px dashed #cbd5e1;border-radius:12px;padding:2.5rem 1rem;text-align:center;color:#64748b;">
                        Peta lokasi belum disematkan. Admin dapat menambahkan URL Google Maps Embed melalui menu <strong>Pengaturan Portal Publik</strong>.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif (! empty($items)): ?>
        <div class="pub-grid-2">
            <?php foreach ($items as $row): ?>
                <?php
                $judulItem = (string) ($row['nama_lembaga'] ?? $row['judul'] ?? $row['nama_surat'] ?? $row['uraian'] ?? $row['nama'] ?? 'Informasi Publik');
                $ketItem   = (string) ($row['keterangan'] ?? $row['deskripsi'] ?? $row['syarat'] ?? $row['lokasi'] ?? '');
                $subItem   = (string) ($row['ketua'] ?? $row['tanggal'] ?? $row['tahun'] ?? $row['kode_surat'] ?? '');
                ?>
                <div class="pub-card" style="margin-bottom:0;">
                    <?php if ($subItem !== ''): ?>
                        <div style="font-size:0.78rem;font-weight:700;color:#0f766e;margin-bottom:0.25rem;"><?= esc($subItem) ?></div>
                    <?php endif; ?>
                    <h3 style="margin:0 0 0.45rem;font-size:1.08rem;"><?= esc($judulItem) ?></h3>
                    <?php if ($ketItem !== ''): ?>
                        <div style="font-size:0.88rem;color:#475569;"><?= nl2br(esc($ketItem)) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php else: ?>
        <div class="pub-card" style="text-align:center;padding:2.5rem 1.25rem;">
            <h2 style="margin:0 0 0.4rem;font-size:1.15rem;"><?= esc((string) ($judul_halaman ?? 'Informasi Publik')) ?></h2>
            <p style="color:#64748b;max-width:560px;margin:0 auto 1.25rem;">
                Data pada bagian ini sedang diperbarui oleh perangkat administrasi <?= esc($namaLengkap ?? '') ?>. Anda tetap dapat mengakses layanan pengecekan mandiri di bawah ini.
            </p>
            <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:0.65rem;">
                <a href="<?= site_url('cek-bansos') ?>" class="pub-btn pub-btn-primary">Cek Bansos</a>
                <a href="<?= site_url('cek-penduduk') ?>" class="pub-btn pub-btn-outline">Cek Identitas Penduduk</a>
                <a href="<?= site_url('verifikasi-surat') ?>" class="pub-btn pub-btn-outline">Verifikasi QR Surat</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?= $this->include('publik/partials/shell_end') ?>
