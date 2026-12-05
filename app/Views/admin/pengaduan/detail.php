<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan   = esc($sebutanDesa ?? 'Gampong');
$statusMap = is_array($statusList ?? null) ? $statusList : [];
$stKode    = (string) ($pengaduan['status'] ?? 'menunggu');
$infoSt    = $statusMap[$stKode] ?? ['nama' => 'Menunggu Verifikasi', 'badge' => 'lencana-kuning'];

$tglLapor    = ! empty($pengaduan['created_at']) ? date('d/m/Y H:i', strtotime((string) $pengaduan['created_at'])) : '-';
$tglKejadian = ! empty($pengaduan['tanggal_kejadian']) ? date('d/m/Y', strtotime((string) $pengaduan['tanggal_kejadian'])) : '-';

$fileBukti   = basename(trim((string) ($pengaduan['lampiran_bukti'] ?? '')));
$adaBukti    = $fileBukti !== '' && is_file(FCPATH . 'uploads/pengaduan/' . $fileBukti);
$eksBukti    = strtolower(pathinfo($fileBukti, PATHINFO_EXTENSION));
$isGambarBukti = in_array($eksBukti, ['jpg', 'jpeg', 'png', 'webp'], true);
?>

<style>
    .pengaduan-detail-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 365px;
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 1080px) {
        .pengaduan-detail-grid {
            grid-template-columns: 1fr;
        }
    }
    .riwayat-item {
        padding: 12px 14px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
    }
    .riwayat-item.perangkat {
        background: #f0fdfa;
        border-color: #99f6e4;
    }
    .upload-bukti-box {
        border: 1.5px dashed #cbd5e1;
        border-radius: 10px;
        padding: 12px;
        background: #f8fafc;
        text-align: center;
    }
</style>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);">
            <?= esc($judul_halaman) ?>
        </h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Diterima pada <?= esc($tglLapor) ?> &bull; Kategori: <?= esc($pengaduan['kategori']) ?>
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/pengaduan') ?>" class="tombol tombol-garis tombol-kecil">
            &larr; Kembali ke Daftar Pengaduan
        </a>
    </div>
</div>

<div class="pengaduan-detail-grid">
    <!-- KOLOM KIRI: Rincian Laporan & Riwayat Tindak Lanjut -->
    <div style="display: flex; flex-direction: column; gap: 18px;">
        <div class="kartu">
            <div class="kartu-header">
                <div>
                    <div class="kartu-judul"><?= esc($pengaduan['judul']) ?></div>
                    <div class="kartu-sub">Nomor Tiket: #<?= esc($pengaduan['nomor_tiket']) ?></div>
                </div>
                <span class="lencana <?= esc($infoSt['badge']) ?>"><?= esc($infoSt['nama']) ?></span>
            </div>

            <div class="grid-3" style="margin-bottom: 14px; padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 13px;">
                <div>
                    <div style="font-size: 11.5px; color: var(--warna-redup);">Nama Pelapor</div>
                    <div style="font-weight: 700; color: var(--warna-teks);">
                        <?= esc($pengaduan['nama_pelapor']) ?>
                        <?= (int) ($pengaduan['anonim'] ?? 0) === 1 ? '(Rahasiakan di Publik)' : '' ?>
                    </div>
                    <?php if (! empty($pengaduan['nik_pelapor'])): ?>
                        <div style="font-size: 11.5px; color: #475569;">NIK: <?= esc($pengaduan['nik_pelapor']) ?></div>
                    <?php endif; ?>
                </div>
                <div>
                    <div style="font-size: 11.5px; color: var(--warna-redup);">Dusun &amp; Kontak</div>
                    <div style="font-weight: 600; color: var(--warna-teks);"><?= esc($pengaduan['dusun'] ?: '-') ?></div>
                    <div style="font-size: 11.5px; color: #0f766e;">HP/WA: <?= esc($pengaduan['no_hp_pelapor'] ?: '-') ?></div>
                </div>
                <div>
                    <div style="font-size: 11.5px; color: var(--warna-redup);">Lokasi &amp; Tanggal Kejadian</div>
                    <div style="font-weight: 600; color: var(--warna-teks);"><?= esc($pengaduan['lokasi_kejadian'] ?: '-') ?></div>
                    <div style="font-size: 11.5px; color: #475569;">Tgl. Kejadian: <?= esc($tglKejadian) ?></div>
                </div>
            </div>

            <div style="font-size: 14px; line-height: 1.7; color: var(--warna-teks); white-space: pre-line;">
                <?= esc($pengaduan['isi_pengaduan']) ?>
            </div>

            <?php if ($adaBukti): ?>
                <div style="margin-top: 16px; padding-top: 14px; border-top: 1px solid #e2e8f0;">
                    <div style="font-size: 12.5px; font-weight: 700; color: var(--warna-teks); margin-bottom: 8px;">
                        Lampiran Bukti dari Pelapor:
                    </div>
                    <?php if ($isGambarBukti): ?>
                        <img
                            src="<?= base_url('uploads/pengaduan/' . $fileBukti) ?>"
                            alt="Bukti Pengaduan"
                            style="max-width: 100%; max-height: 380px; border-radius: 10px; border: 1px solid #cbd5e1; display: block; margin-bottom: 10px;"
                        >
                    <?php endif; ?>
                    <a href="<?= site_url('admin/pengaduan/unduh-bukti/' . (int) $pengaduan['id']) ?>" class="tombol tombol-garis tombol-kecil">
                        Unduh Lampiran Bukti (<?= esc(strtoupper($eksBukti)) ?>)
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <!-- REKAM JEJAK TANGGAPAN & BALASAN -->
        <div class="kartu">
            <div class="kartu-header">
                <div>
                    <div class="kartu-judul">Riwayat Tindak Lanjut &amp; Komunikasi</div>
                    <div class="kartu-sub">Catatan respons resmi perangkat <?= $sebutan ?> dan tanggapan lanjutan dari warga</div>
                </div>
            </div>

            <?php if (empty($riwayat)): ?>
                <div style="text-align: center; padding: 20px; color: var(--warna-redup); font-size: 13px;">
                    Belum ada catatan tanggapan resmi untuk laporan ini.
                </div>
            <?php else: ?>
                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <?php foreach ($riwayat as $rw): ?>
                        <?php
                        $isPerangkat = ($rw['pengirim_tipe'] ?? '') === 'perangkat';
                        $tglRw       = ! empty($rw['created_at']) ? date('d/m/Y H:i', strtotime((string) $rw['created_at'])) : '-';
                        $fileRw      = basename(trim((string) ($rw['lampiran_file'] ?? '')));
                        $adaFileRw   = $fileRw !== '' && is_file(FCPATH . 'uploads/pengaduan/' . $fileRw);
                        ?>
                        <div class="riwayat-item <?= $isPerangkat ? 'perangkat' : '' ?>">
                            <div class="flex-antara" style="margin-bottom: 6px;">
                                <div>
                                    <strong style="font-size: 13px; color: #0f172a;"><?= esc($rw['nama_pengirim']) ?></strong>
                                    <?php if (! empty($rw['jabatan_pengirim'])): ?>
                                        <span class="lencana <?= $isPerangkat ? 'lencana-hijau' : 'lencana-abu' ?>" style="margin-left: 5px;">
                                            <?= esc($rw['jabatan_pengirim']) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span style="font-size: 11.5px; color: #64748b;"><?= esc($tglRw) ?></span>
                            </div>

                            <div style="font-size: 13.5px; line-height: 1.6; color: #1e293b; white-space: pre-line;">
                                <?= esc($rw['pesan']) ?>
                            </div>

                            <?php if ($adaFileRw): ?>
                                <div style="margin-top: 8px;">
                                    <a href="<?= site_url('admin/pengaduan/unduh-lampiran-riwayat/' . (int) $rw['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                        Unduh Bukti Tindak Lanjut
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- KOLOM KANAN: Formulir Tindak Lanjut Perangkat -->
    <div style="display: flex; flex-direction: column; gap: 18px;">
        <?php if (! empty($bolehTanggapi)): ?>
            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Tindak Lanjut &amp; Jawaban Resmi</div>
                        <div class="kartu-sub">Perbarui status penanganan dan kirim jawaban ke warga</div>
                    </div>
                </div>

                <form id="formTanggapiPengaduan" method="post" action="<?= site_url('admin/pengaduan/tanggapi/' . (int) $pengaduan['id']) ?>" enctype="multipart/form-data" autocomplete="off">
                    <?= csrf_field() ?>

                    <div class="form-grup">
                        <label for="selectStatusPengaduan" class="form-label">Status Penanganan <span style="color: var(--warna-bahaya);">*</span></label>
                        <select id="selectStatusPengaduan" name="status" class="form-kontrol">
                            <?php foreach ($statusMap as $kodeSt => $metaSt): ?>
                                <option value="<?= esc($kodeSt) ?>" <?= $stKode === $kodeSt ? 'selected' : '' ?>>
                                    <?= esc($metaSt['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="selectPrioritasPengaduan" class="form-label">Tingkat Prioritas</label>
                        <?php $prioVal = (string) ($pengaduan['prioritas'] ?? 'normal'); ?>
                        <select id="selectPrioritasPengaduan" name="prioritas" class="form-kontrol">
                            <option value="rendah" <?= $prioVal === 'rendah' ? 'selected' : '' ?>>Rendah</option>
                            <option value="normal" <?= $prioVal === 'normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="tinggi" <?= $prioVal === 'tinggi' ? 'selected' : '' ?>>Tinggi / Mendesak</option>
                            <option value="darurat" <?= $prioVal === 'darurat' ? 'selected' : '' ?>>Darurat</option>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="inputDisposisiKe" class="form-label">Disposisi / Unit Pelaksana</label>
                        <input
                            type="text"
                            id="inputDisposisiKe"
                            name="disposisi_ke"
                            value="<?= esc(old('disposisi_ke', $pengaduan['disposisi_ke'] ?? '')) ?>"
                            placeholder="Contoh: Kasi Pemerintahan / Kaur Pembangunan"
                            class="form-kontrol"
                        >
                    </div>

                    <div class="form-grup">
                        <label for="textareaTanggapanResmi" class="form-label">Jawaban / Catatan Tindak Lanjut <span style="color: var(--warna-bahaya);">*</span></label>
                        <textarea
                            id="textareaTanggapanResmi"
                            name="tanggapan_resmi"
                            rows="4"
                            placeholder="Tulis hasil verifikasi lapangan, jadwal penanganan, atau jawaban resmi pemerintah gampong..."
                            class="form-kontrol"
                            data-no-format
                            required
                        ><?= esc(old('tanggapan_resmi', '')) ?></textarea>
                    </div>

                    <div class="form-grup">
                        <label class="form-label">Foto / Berita Acara Tindak Lanjut (Opsional)</label>
                        <div class="upload-bukti-box">
                            <input type="file" id="inputLampiranAdmin" name="lampiran_tindak_lanjut" accept=".jpg,.jpeg,.png,.webp,.pdf" style="display: none;">
                            <div id="namaFileLampiranAdmin" style="font-size: 12px; font-weight: 600; color: #0f766e; margin-bottom: 8px; display: none;"></div>
                            <button type="button" id="btnPilihLampiranAdmin" class="tombol tombol-garis tombol-kecil">
                                Pilih Foto / Dokumen Bukti
                            </button>
                            <div style="font-size: 11px; color: var(--warna-redup); margin-top: 6px;">
                                JPG, PNG, WEBP, atau PDF (Otomatis dikompres)
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="tombol tombol-utama" style="width: 100%; justify-content: center;">
                        Simpan &amp; Kirim Tanggapan Resmi
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    function initDetailPengaduanAdmin() {
        const form = document.getElementById('formTanggapiPengaduan');
        if (!form || form.dataset.terpasang === '1') return;
        form.dataset.terpasang = '1';

        const btnPilih = document.getElementById('btnPilihLampiranAdmin');
        const inpFile  = document.getElementById('inputLampiranAdmin');
        const infoNama = document.getElementById('namaFileLampiranAdmin');

        if (btnPilih && inpFile) {
            btnPilih.addEventListener('click', function () {
                inpFile.click();
            });
            inpFile.addEventListener('change', function () {
                if (this.files && this.files[0] && infoNama) {
                    infoNama.textContent = 'Terpilih: ' + this.files[0].name;
                    infoNama.style.display = 'block';
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDetailPengaduanAdmin);
    } else {
        initDetailPengaduanAdmin();
    }
    document.addEventListener('pjax:complete', initDetailPengaduanAdmin);
})();
</script>
<?= $this->endSection() ?>
