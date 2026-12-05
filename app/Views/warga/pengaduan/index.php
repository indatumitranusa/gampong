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
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);">Pengaduan &amp; Aspirasi Warga</h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Sampaikan laporan kerusakan infrastruktur, keluhan pelayanan, atau usulan pembangunan langsung ke Pemerintah <?= $sebutan ?>
        </p>
    </div>
</div>

<div class="grid-2" style="align-items: start; gap: 18px;">
    <!-- FORM KIRIM PENGADUAN BARU -->
    <div class="kartu">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">Tulis Laporan / Aspirasi Baru</div>
                <div class="kartu-sub">Lengkapi rincian kejadian agar segera diverifikasi oleh perangkat <?= $sebutan ?></div>
            </div>
        </div>

        <form id="formKirimPengaduanWarga" method="post" action="<?= site_url('warga/pengaduan/simpan') ?>" enctype="multipart/form-data" autocomplete="off">
            <?= csrf_field() ?>

            <div class="grid-2">
                <div class="form-grup">
                    <label for="selectKategoriWarga" class="form-label">Kategori Laporan <span style="color: var(--warna-bahaya);">*</span></label>
                    <select id="selectKategoriWarga" name="kategori" class="form-kontrol" required>
                        <?php foreach (($kategoriList ?? []) as $kat): ?>
                            <option value="<?= esc($kat) ?>" <?= old('kategori') === $kat ? 'selected' : '' ?>><?= esc($kat) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="inputTanggalKejadian" class="form-label">Tanggal Kejadian (dd/mm/yyyy)</label>
                    <input
                        type="text"
                        id="inputTanggalKejadian"
                        name="tanggal_kejadian"
                        value="<?= esc(old('tanggal_kejadian', date('d/m/Y'))) ?>"
                        placeholder="dd/mm/yyyy"
                        maxlength="10"
                        inputmode="numeric"
                        class="form-kontrol"
                        data-no-format
                    >
                </div>
            </div>

            <div class="form-grup">
                <label for="inputJudulLaporanWarga" class="form-label">Judul Laporan / Keluhan <span style="color: var(--warna-bahaya);">*</span></label>
                <input
                    type="text"
                    id="inputJudulLaporanWarga"
                    name="judul"
                    value="<?= esc(old('judul', '')) ?>"
                    placeholder="Contoh: Saluran drainase tersumbat di Dusun..."
                    class="form-kontrol"
                    data-no-format
                    required
                >
            </div>

            <div class="grid-2">
                <div class="form-grup">
                    <label for="inputLokasiKejadian" class="form-label">Lokasi / Dusun Kejadian</label>
                    <input
                        type="text"
                        id="inputLokasiKejadian"
                        name="lokasi_kejadian"
                        value="<?= esc(old('lokasi_kejadian', $wargaLogin['dusun'] ?? '')) ?>"
                        placeholder="Nama dusun atau patokan lokasi"
                        class="form-kontrol"
                        data-no-format
                    >
                </div>

                <div class="form-grup">
                    <label for="inputHpPelapor" class="form-label">Nomor HP / WhatsApp Aktif</label>
                    <input
                        type="text"
                        id="inputHpPelapor"
                        name="no_hp_pelapor"
                        value="<?= esc(old('no_hp_pelapor', $wargaLogin['no_hp'] ?? '')) ?>"
                        placeholder="08..."
                        class="form-kontrol"
                        data-no-format
                    >
                </div>
            </div>

            <div class="form-grup">
                <label for="textareaIsiPengaduan" class="form-label">Uraian Lengkap Pengaduan / Aspirasi <span style="color: var(--warna-bahaya);">*</span></label>
                <textarea
                    id="textareaIsiPengaduan"
                    name="isi_pengaduan"
                    rows="4"
                    placeholder="Jelaskan kronologi, kondisi di lapangan, atau usulan penyelesaian yang diharapkan..."
                    class="form-kontrol"
                    data-no-format
                    required
                ><?= esc(old('isi_pengaduan', '')) ?></textarea>
            </div>

            <div class="form-grup">
                <label class="form-label">Foto Bukti Lapangan / Dokumen (Opsional)</label>
                <div style="border: 1.5px dashed #cbd5e1; border-radius: 10px; padding: 12px; background: #f8fafc; text-align: center;">
                    <input type="file" id="inputBuktiWarga" name="lampiran_bukti" accept=".jpg,.jpeg,.png,.webp,.pdf" style="display: none;">
                    <div id="namaBuktiWarga" style="font-size: 12px; font-weight: 600; color: #0f766e; margin-bottom: 6px; display: none;"></div>
                    <button type="button" id="btnPilihBuktiWarga" class="tombol tombol-garis tombol-kecil">
                        Pilih Foto / Dokumen Bukti
                    </button>
                    <div style="font-size: 11px; color: var(--warna-redup); margin-top: 5px;">
                        Format JPG, PNG, WEBP, atau PDF (Maks. 15 MB, otomatis dikompres)
                    </div>
                </div>
            </div>

            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--warna-teks-sekunder); margin-bottom: 14px; cursor: pointer;">
                <input type="checkbox" name="anonim" value="1">
                <span>Sembunyikan nama saya pada daftar aspirasi publik</span>
            </label>

            <button type="submit" class="tombol tombol-utama" style="width: 100%; justify-content: center;">
                Kirim Laporan Pengaduan
            </button>
        </form>
    </div>

    <!-- RIWAYAT PENGADUAN WARGA -->
    <div class="kartu">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">Riwayat Laporan Saya</div>
                <div class="kartu-sub">Pantau perkembangan verifikasi dan jawaban resmi pemerintah <?= $sebutan ?></div>
            </div>
        </div>

        <?php if (empty($daftarPengaduan)): ?>
            <div style="text-align: center; padding: 32px 16px; color: var(--warna-redup); font-size: 13.5px;">
                Anda belum pernah mengirimkan laporan pengaduan atau aspirasi.
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <?php foreach ($daftarPengaduan as $item): ?>
                    <?php
                    $st   = (string) ($item['status'] ?? 'menunggu');
                    $meta = $statusBadge[$st] ?? ['nama' => 'Menunggu Verifikasi', 'badge' => 'lencana-kuning'];
                    $tgl  = ! empty($item['created_at']) ? date('d/m/Y', strtotime((string) $item['created_at'])) : '-';
                    ?>
                    <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; background: #ffffff;">
                        <div class="flex-antara" style="margin-bottom: 6px;">
                            <span style="font-size: 12px; font-weight: 700; color: var(--warna-utama-gelap);">
                                #<?= esc($item['nomor_tiket']) ?> &bull; <?= esc($tgl) ?>
                            </span>
                            <span class="lencana <?= esc($meta['badge']) ?>"><?= esc($meta['nama']) ?></span>
                        </div>
                        <div style="font-weight: 700; font-size: 14.5px; color: var(--warna-teks); margin-bottom: 4px;">
                            <?= esc($item['judul']) ?>
                        </div>
                        <div style="font-size: 12.5px; color: var(--warna-redup); margin-bottom: 10px;">
                            <?= esc(mb_strimwidth((string) $item['isi_pengaduan'], 0, 120, '...', 'UTF-8')) ?>
                        </div>
                        <div class="flex-antara">
                            <span style="font-size: 11.5px; color: #64748b;"><?= esc($item['kategori']) ?></span>
                            <a href="<?= site_url('warga/pengaduan/detail/' . (int) $item['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                Lihat Detail &amp; Jawaban &rarr;
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    function initFormPengaduanWarga() {
        const form = document.getElementById('formKirimPengaduanWarga');
        if (!form || form.dataset.terpasang === '1') return;
        form.dataset.terpasang = '1';

        const inpTgl = document.getElementById('inputTanggalKejadian');
        if (inpTgl) {
            inpTgl.addEventListener('input', function () {
                let angka = this.value.replace(/\D/g, '').slice(0, 8);
                if (angka.length >= 5) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2, 4) + '/' + angka.slice(4);
                } else if (angka.length >= 3) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2);
                } else {
                    this.value = angka;
                }
            });
        }

        const btnPilih = document.getElementById('btnPilihBuktiWarga');
        const inpFile  = document.getElementById('inputBuktiWarga');
        const infoNama = document.getElementById('namaBuktiWarga');
        if (btnPilih && inpFile) {
            btnPilih.addEventListener('click', function () { inpFile.click(); });
            inpFile.addEventListener('change', function () {
                if (this.files && this.files[0] && infoNama) {
                    infoNama.textContent = 'Terpilih: ' + this.files[0].name;
                    infoNama.style.display = 'block';
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFormPengaduanWarga);
    } else {
        initFormPengaduanWarga();
    }
    document.addEventListener('pjax:complete', initFormPengaduanWarga);
})();
</script>
<?= $this->endSection() ?>
