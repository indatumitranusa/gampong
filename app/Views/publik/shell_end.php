<?php
$namaLengkap = (string) ($namaLengkap ?? 'Pemerintah Gampong');
$pengaturan  = (array) ($pengaturan ?? []);
?>
    <footer class="pub-footer">
        <div class="pub-container" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:1.5rem;">
            <div style="max-width:460px;">
                <div style="font-weight:800;font-size:1.05rem;color:#fff;margin-bottom:0.4rem;"><?= esc($namaLengkap) ?></div>
                <div><?= esc((string) ($pengaturan['footer_deskripsi'] ?? '')) ?></div>
            </div>
            <div>
                <div style="font-weight:700;color:#fff;margin-bottom:0.4rem;">Layanan Pengecekan Mandiri</div>
                <div><a href="<?= site_url('cek-bansos') ?>">Cek Penerima Bansos (NIK &amp; KK)</a></div>
                <div><a href="<?= site_url('cek-penduduk') ?>">Cek Identitas Penduduk (NIK &amp; KK)</a></div>
                <div><a href="<?= site_url('verifikasi-surat') ?>">Verifikasi QR &amp; Kode Surat</a></div>
            </div>
            <div>
                <div style="font-weight:700;color:#fff;margin-bottom:0.4rem;">Kontak &amp; Pelayanan</div>
                <?php if (! empty($pengaturan['kontak_alamat_publik'])): ?>
                    <div><?= esc((string) $pengaturan['kontak_alamat_publik']) ?></div>
                <?php endif; ?>
                <?php if (! empty($pengaturan['jam_pelayanan_publik'])): ?>
                    <div><?= esc((string) $pengaturan['jam_pelayanan_publik']) ?></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="pub-container" style="border-top:1px solid #1e293b;margin-top:1.5rem;padding-top:1rem;font-size:0.8rem;color:#94a3b8;">
            &copy; <?= date('Y') ?> Pemerintah <?= esc($namaLengkap) ?>. Seluruh hak cipta dilindungi.
        </div>
    </footer>
</body>
</html>
