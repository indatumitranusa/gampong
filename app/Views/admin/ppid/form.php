<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan         = esc($sebutanDesa ?? 'Gampong');
$namaDesaTampil  = esc($namaDesa ?? 'Bantayan Barat');
$isEdit          = ! empty($ppid);
$klasifikasiMap  = is_array($klasifikasiList ?? null) ? $klasifikasiList : [];
$actionUrl       = $isEdit
    ? site_url('admin/ppid/perbarui/' . (int) $ppid['id'])
    : site_url('admin/ppid/simpan');

$namaFileSaatIni = $isEdit ? basename(trim((string) ($ppid['nama_file'] ?? ''))) : '';
$adaFileSaatIni  = $namaFileSaatIni !== '' && is_file(FCPATH . 'uploads/ppid/' . $namaFileSaatIni);

$aturanLamaPrefill = $aturanLama ?? null;
$modeAwal          = $modeDefault ?? 'timpa';

// Format tanggal standar dd/mm/yyyy
$tglDbAwal = (string) ($ppid['tanggal_penetapan'] ?? date('Y-m-d'));
$tglFormatIndoAwal = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglDbAwal)
    ? date('d/m/Y', strtotime($tglDbAwal))
    : date('d/m/Y');

// Format baku Waktu & Tempat Pembuatan: Sebutan Desa Nama Desa, Tahun Pembuatan
$tahunDefault       = (int) old('tahun_dokumen', (string) ($ppid['tahun_dokumen'] ?? date('Y')));
$lokasiDefault      = trim($sebutan . ' ' . $namaDesaTampil);
$waktuTempatDefault = $lokasiDefault . ', ' . $tahunDefault;
?>

<style>
    .ppid-layout-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 350px;
        gap: 18px;
        align-items: start;
    }
    @media (max-width: 1080px) {
        .ppid-layout-grid {
            grid-template-columns: 1fr;
        }
    }
    .upload-file-box {
        border: 1.5px dashed #cbd5e1;
        border-radius: 10px;
        padding: 16px 14px;
        background: #f8fafc;
        text-align: center;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .upload-file-box:hover,
    .upload-file-box.drag-aktif {
        border-color: #0f766e;
        background: #f0fdfa;
    }
    .mode-opsi-kartu {
        display: block;
        border: 1.5px solid #cbd5e1;
        border-radius: 10px;
        padding: 12px 14px;
        background: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .mode-opsi-kartu.terpilih {
        border-color: #0f766e;
        background: #f0fdfa;
    }
    .mode-opsi-kartu.terpilih-peringatan {
        border-color: #d97706;
        background: #fffbeb;
    }
    .input-tanggal-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .input-tanggal-wrap input[type="text"] {
        padding-right: 38px;
    }
    .btn-kalender-standar {
        position: absolute;
        right: 8px;
        top: 50%;
        transform: translateY(-50%);
        width: 26px;
        height: 26px;
        border: none;
        background: transparent;
        color: #475569;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
    }
    .btn-kalender-standar:hover {
        background: #e2e8f0;
        color: #0f766e;
    }
</style>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);">
            <?= esc($judul_halaman) ?>
        </h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Formulir standar Daftar Informasi Publik sesuai UU No. 14 Tahun 2008 &amp; PerKI No. 1 Tahun 2018 dengan kompresi berkas otomatis
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/ppid') ?>" class="tombol tombol-garis tombol-kecil">
            &larr; Kembali ke Daftar PPID
        </a>
    </div>
</div>

<form id="formPpidUtama" method="post" action="<?= $actionUrl ?>" enctype="multipart/form-data" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" id="inputUkuranBerkasAsli" name="ukuran_berkas_asli" value="0">

    <div class="ppid-layout-grid">
        <!-- KOLOM KIRI: Metadata Regulasi & Mode Pembaruan Aturan -->
        <div style="display: flex; flex-direction: column; gap: 18px;">

            <?php if ($isEdit): ?>
                <div class="kartu">
                    <div class="kartu-header">
                        <div>
                            <div class="kartu-judul">Jenis Pembaruan Dokumen / Peraturan</div>
                            <div class="kartu-sub">Tentukan apakah perubahan ini sekadar mengoreksi berkas yang sama atau menerbitkan peraturan baru pengganti aturan lama</div>
                        </div>
                    </div>

                    <?php $modeVal = (string) old('mode_pembaruan', $modeAwal); ?>
                    <div class="grid-2">
                        <label id="labelModeTimpa" class="mode-opsi-kartu <?= $modeVal === 'timpa' ? 'terpilih' : '' ?>">
                            <div style="display: flex; align-items: flex-start; gap: 9px;">
                                <input type="radio" name="mode_pembaruan" value="timpa" <?= $modeVal === 'timpa' ? 'checked' : '' ?> style="margin-top: 3px;">
                                <div>
                                    <div style="font-weight: 700; font-size: 13.5px; color: #0f172a;">
                                        Perbaiki / Timpa Berkas Saat Ini
                                    </div>
                                    <div style="font-size: 12px; color: #475569; margin-top: 3px; line-height: 1.45;">
                                        Mengubah data atau mengunggah ulang berkas yang sama. <strong>Berkas fisik lama otomatis ditimpa dan dihapus.</strong>
                                    </div>
                                </div>
                            </div>
                        </label>

                        <label id="labelModeAturanBaru" class="mode-opsi-kartu <?= $modeVal === 'aturan_baru' ? 'terpilih-peringatan' : '' ?>">
                            <div style="display: flex; align-items: flex-start; gap: 9px;">
                                <input type="radio" name="mode_pembaruan" value="aturan_baru" <?= $modeVal === 'aturan_baru' ? 'checked' : '' ?> style="margin-top: 3px;">
                                <div>
                                    <div style="font-weight: 700; font-size: 13.5px; color: #92400e;">
                                        Ganti Aturan Lama dengan Aturan Baru
                                    </div>
                                    <div style="font-size: 12px; color: #78350f; margin-top: 3px; line-height: 1.45;">
                                        Menerbitkan peraturan baru yang berlaku. <strong>Aturan lama otomatis berstatus "Aturan Diganti dengan Aturan Baru" dan berkas lama tetap disimpan sebagai rekam jejak.</strong>
                                    </div>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div id="panelCatatanAturanBaru" style="margin-top: 12px; <?= $modeVal === 'aturan_baru' ? '' : 'display: none;' ?>">
                        <div class="form-grup" style="margin-bottom: 0;">
                            <label for="inputCatatanPerubahan" class="form-label">Catatan Perubahan / Dasar Penggantian Aturan</label>
                            <input
                                type="text"
                                id="inputCatatanPerubahan"
                                name="catatan_perubahan"
                                value="<?= esc(old('catatan_perubahan', '')) ?>"
                                placeholder="Contoh: Mencabut dan menggantikan Qanun Tahun 2025 karena penyesuaian pagu anggaran..."
                                class="form-kontrol"
                                data-no-format
                            >
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- IDENTITAS DOKUMEN & KLASIFIKASI UU KIP / PERKI 1/2018 -->
            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Identitas Dokumen &amp; Klasifikasi Informasi Publik</div>
                        <div class="kartu-sub">Lengkapi atribut wajib Daftar Informasi Publik sesuai standar Komisi Informasi</div>
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-grup">
                        <label for="inputNomorDokumen" class="form-label">Nomor Dokumen / Regulasi <span style="color: var(--warna-bahaya);">*</span></label>
                        <input
                            type="text"
                            id="inputNomorDokumen"
                            name="nomor_dokumen"
                            value="<?= esc(old('nomor_dokumen', $ppid['nomor_dokumen'] ?? '')) ?>"
                            placeholder="Contoh: Qanun No. 04 Tahun 2026"
                            class="form-kontrol"
                            data-no-format
                            required
                        >
                    </div>

                    <div class="form-grup">
                        <label for="selectJenisDokumen" class="form-label">Jenis Dokumen / Peraturan <span style="color: var(--warna-bahaya);">*</span></label>
                        <?php $jenisVal = (string) old('jenis_dokumen', $ppid['jenis_dokumen'] ?? ($aturanLamaPrefill['jenis_dokumen'] ?? 'Qanun / Peraturan Gampong')); ?>
                        <select id="selectJenisDokumen" name="jenis_dokumen" class="form-kontrol">
                            <?php foreach (($jenisDokumenList ?? []) as $jns): ?>
                                <option value="<?= esc($jns) ?>" <?= $jenisVal === $jns ? 'selected' : '' ?>><?= esc($jns) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grup">
                        <label for="inputTahunDokumen" class="form-label">Tahun Terbit / Anggaran <span style="color: var(--warna-bahaya);">*</span></label>
                        <input
                            type="number"
                            id="inputTahunDokumen"
                            name="tahun_dokumen"
                            value="<?= esc((string) $tahunDefault) ?>"
                            min="1945"
                            max="2100"
                            class="form-kontrol"
                            required
                        >
                    </div>
                </div>

                <div class="form-grup">
                    <label for="inputJudulPpid" class="form-label">Judul Informasi / Tentang Peraturan <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputJudulPpid"
                        name="judul"
                        value="<?= esc(old('judul', $ppid['judul'] ?? ($aturanLamaPrefill['judul'] ?? ''))) ?>"
                        placeholder="Contoh: Anggaran Pendapatan dan Belanja Gampong Tahun Anggaran 2026"
                        class="form-kontrol"
                        data-no-format
                        required
                    >
                </div>

                <div class="grid-2">
                    <div class="form-grup">
                        <label for="selectKlasifikasiPpid" class="form-label">Klasifikasi Informasi UU No. 14/2008 <span style="color: var(--warna-bahaya);">*</span></label>
                        <?php $klasVal = (string) old('klasifikasi', $ppid['klasifikasi'] ?? ($aturanLamaPrefill['klasifikasi'] ?? 'setiap_saat')); ?>
                        <select id="selectKlasifikasiPpid" name="klasifikasi" class="form-kontrol">
                            <?php foreach ($klasifikasiMap as $kodeKlas => $metaKlas): ?>
                                <option value="<?= esc($kodeKlas) ?>" <?= $klasVal === $kodeKlas ? 'selected' : '' ?>>
                                    <?= esc($metaKlas['nama']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="infoDeskripsiKlasifikasi" style="font-size: 11.5px; color: var(--warna-utama-gelap); margin-top: 5px; line-height: 1.4;">
                            <?= esc($klasifikasiMap[$klasVal]['deskripsi'] ?? '') ?>
                        </div>
                    </div>

                    <div class="form-grup">
                        <label for="inputTanggalPenetapan" class="form-label">Tanggal Penetapan / Pengundangan</label>
                        <div class="input-tanggal-wrap">
                            <input
                                type="text"
                                id="inputTanggalPenetapan"
                                name="tanggal_penetapan"
                                value="<?= esc((string) old('tanggal_penetapan', $tglFormatIndoAwal)) ?>"
                                placeholder="dd/mm/yyyy"
                                maxlength="10"
                                inputmode="numeric"
                                class="form-kontrol input-tanggal-standar"
                                data-no-format
                            >
                            <input
                                type="date"
                                id="pickerTanggalPenetapan"
                                value="<?= esc(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglDbAwal) ? $tglDbAwal : date('Y-m-d')) ?>"
                                tabindex="-1"
                                aria-hidden="true"
                                style="position: absolute; opacity: 0; width: 1px; height: 1px; right: 12px; pointer-events: none;"
                            >
                            <button type="button" id="btnBukaKalenderPenetapan" class="btn-kalender-standar" title="Pilih tanggal dari kalender">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                    <line x1="16" y1="2" x2="16" y2="6"></line>
                                    <line x1="8" y1="2" x2="8" y2="6"></line>
                                    <line x1="3" y1="10" x2="21" y2="10"></line>
                                </svg>
                            </button>
                        </div>
                        <div style="font-size: 11px; color: var(--warna-redup); margin-top: 4px;">
                            Standar format: <strong>dd/mm/yyyy</strong> &bull; Contoh: <?= date('d/m/Y') ?>
                        </div>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="inputRingkasanPpid" class="form-label">Ringkasan Isi Informasi / Pokok-Pokok Pengaturan</label>
                    <textarea
                        id="inputRingkasanPpid"
                        name="ringkasan"
                        rows="3"
                        placeholder="Jelaskan secara singkat substansi isi informasi, nomor lembaran gampong, atau dasar hukum pengecualian..."
                        class="form-kontrol"
                        data-no-format
                    ><?= esc(old('ringkasan', $ppid['ringkasan'] ?? '')) ?></textarea>
                </div>

                <div class="grid-2">
                    <div class="form-grup">
                        <label for="inputPejabatPenguasa" class="form-label">Pejabat / Unit yang Menguasai Informasi <span style="color: var(--warna-bahaya);">*</span></label>
                        <input
                            type="text"
                            id="inputPejabatPenguasa"
                            name="pejabat_penguasa"
                            value="<?= esc(old('pejabat_penguasa', $ppid['pejabat_penguasa'] ?? ($aturanLamaPrefill['pejabat_penguasa'] ?? 'Sekretaris ' . $sebutan . ' / PPID Pelaksana'))) ?>"
                            placeholder="Contoh: Sekretaris Gampong / Kaur Keuangan"
                            class="form-kontrol"
                            required
                        >
                    </div>

                    <div class="form-grup">
                        <label for="inputPenanggungJawab" class="form-label">Penanggung Jawab Pembuatan / Penerbitan</label>
                        <input
                            type="text"
                            id="inputPenanggungJawab"
                            name="penanggung_jawab"
                            value="<?= esc(old('penanggung_jawab', $ppid['penanggung_jawab'] ?? ($aturanLamaPrefill['penanggung_jawab'] ?? 'Keuchik ' . $sebutan))) ?>"
                            placeholder="Contoh: Keuchik / Tim Penyusun RKPG"
                            class="form-kontrol"
                        >
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="inputWaktuTempat" class="form-label">Waktu &amp; Tempat Pembuatan</label>
                        <input
                            type="text"
                            id="inputWaktuTempat"
                            name="waktu_tempat_pembuatan"
                            value="<?= esc(old('waktu_tempat_pembuatan', $ppid['waktu_tempat_pembuatan'] ?? $waktuTempatDefault)) ?>"
                            placeholder="<?= esc($waktuTempatDefault) ?>"
                            class="form-kontrol"
                            data-lokasi-default="<?= esc($lokasiDefault) ?>"
                            data-no-format
                        >
                    </div>

                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="selectBentukInfo" class="form-label">Bentuk Informasi Tersedia</label>
                        <?php $bentukVal = (string) old('bentuk_informasi', $ppid['bentuk_informasi'] ?? 'Softcopy & Hardcopy'); ?>
                        <select id="selectBentukInfo" name="bentuk_informasi" class="form-kontrol">
                            <option value="Softcopy & Hardcopy" <?= $bentukVal === 'Softcopy & Hardcopy' ? 'selected' : '' ?>>Softcopy &amp; Hardcopy</option>
                            <option value="Softcopy (Digital)" <?= $bentukVal === 'Softcopy (Digital)' ? 'selected' : '' ?>>Softcopy Digital</option>
                            <option value="Hardcopy (Cetak Kantor)" <?= $bentukVal === 'Hardcopy (Cetak Kantor)' ? 'selected' : '' ?>>Hardcopy Cetak Kantor</option>
                        </select>
                    </div>

                    <div class="form-grup" style="margin-bottom: 0;">
                        <label for="selectRetensiArsip" class="form-label">Jangka Waktu Penyimpanan</label>
                        <?php $retensiVal = (string) old('jangka_waktu_retensi', $ppid['jangka_waktu_retensi'] ?? 'Permanen'); ?>
                        <select id="selectRetensiArsip" name="jangka_waktu_retensi" class="form-kontrol">
                            <option value="Permanen" <?= $retensiVal === 'Permanen' ? 'selected' : '' ?>>Permanen / Arsip Statis</option>
                            <option value="Selama Berlaku" <?= $retensiVal === 'Selama Berlaku' ? 'selected' : '' ?>>Selama Berlaku</option>
                            <option value="10 Tahun" <?= $retensiVal === '10 Tahun' ? 'selected' : '' ?>>10 Tahun</option>
                            <option value="5 Tahun" <?= $retensiVal === '5 Tahun' ? 'selected' : '' ?>>5 Tahun</option>
                        </select>
                    </div>
                </div>
            </div>

            <?php if (! empty($riwayatAturan) && count($riwayatAturan) > 1): ?>
                <div class="kartu">
                    <div class="kartu-header">
                        <div>
                            <div class="kartu-judul">Rekam Jejak Riwayat Perubahan Aturan</div>
                            <div class="kartu-sub">Seluruh versi aturan terdahulu tetap terdokumentasi dan dapat diunduh sebagai bukti jejak hukum</div>
                        </div>
                    </div>

                    <div class="tabel-pembungkus">
                        <table class="tabel">
                            <thead>
                                <tr>
                                    <th style="width: 55px;">Versi</th>
                                    <th>Nomor, Tanggal &amp; Judul Peraturan</th>
                                    <th style="width: 175px;">Status Keberlakuan</th>
                                    <th style="width: 110px; text-align: right;">Berkas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayatAturan as $idx => $rw): ?>
                                    <?php
                                    $isItemIni  = $isEdit && (int) ($rw['id'] ?? 0) === (int) ($ppid['id'] ?? 0);
                                    $stRw       = (string) ($rw['status_aturan'] ?? 'berlaku');
                                    $adaFileRw  = ! empty($rw['nama_file']) && is_file(FCPATH . 'uploads/ppid/' . basename((string) $rw['nama_file']));
                                    $tglRw      = ! empty($rw['tanggal_penetapan']) ? date('d/m/Y', strtotime((string) $rw['tanggal_penetapan'])) : '-';
                                    ?>
                                    <tr style="<?= $isItemIni ? 'background: var(--warna-utama-lembut);' : '' ?>">
                                        <td><strong>V<?= $idx + 1 ?></strong></td>
                                        <td>
                                            <div style="font-weight: 700; color: var(--warna-teks);">
                                                <?= esc($rw['nomor_dokumen']) ?> &bull; Tgl. <?= esc($tglRw) ?>
                                                <?php if ($isItemIni): ?>
                                                    <span class="lencana lencana-hijau" style="margin-left: 4px;">Sedang Dibuka</span>
                                                <?php endif; ?>
                                            </div>
                                            <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                                <?= esc($rw['judul']) ?>
                                            </div>
                                            <?php if (! empty($rw['catatan_perubahan'])): ?>
                                                <div style="font-size: 11.5px; color: #92400e; margin-top: 2px;">
                                                    Catatan: <?= esc($rw['catatan_perubahan']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($stRw === 'berlaku'): ?>
                                                <span class="lencana lencana-hijau">Berlaku</span>
                                            <?php elseif ($stRw === 'diganti'): ?>
                                                <span class="lencana" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                                    Aturan Diganti dengan Aturan Baru
                                                </span>
                                            <?php else: ?>
                                                <span class="lencana lencana-abu">Dicabut</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right;">
                                            <?php if ($adaFileRw): ?>
                                                <a href="<?= site_url('admin/ppid/unduh/' . (int) $rw['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                                    Unduh
                                                </a>
                                            <?php else: ?>
                                                <span style="font-size: 11.5px; color: var(--warna-redup);">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- KOLOM KANAN: Upload Berkas Auto-Kompres & Status Publikasi -->
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Berkas Dokumen Digital</div>
                        <div class="kartu-sub">Otomatis dikompres agar ringan diunduh warga</div>
                    </div>
                </div>

                <?php if ($adaFileSaatIni): ?>
                    <div style="padding: 10px 12px; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 8px; margin-bottom: 12px;">
                        <div style="font-size: 11.5px; font-weight: 700; color: #0f766e;">BERKAS SAAT INI TERSIMPAN:</div>
                        <div style="font-size: 12.5px; font-weight: 600; color: #0f172a; margin-top: 2px; word-break: break-all;">
                            <?= esc($ppid['nama_file_asli'] ?: $namaFileSaatIni) ?>
                        </div>
                        <div style="margin-top: 6px; display: flex; align-items: center; justify-content: space-between;">
                            <span style="font-size: 11.5px; color: #475569;">
                                <?= number_format(((int) ($ppid['ukuran_file'] ?? 0)) / 1024, 1, ',', '.') ?> KB
                            </span>
                            <a href="<?= site_url('admin/ppid/unduh/' . (int) $ppid['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                Unduh Berkas
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="upload-file-box" id="kotakDropBerkasPpid">
                    <input
                        type="file"
                        id="inputBerkasPpid"
                        name="berkas_dokumen"
                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp"
                        style="display: none;"
                    >

                    <div id="infoBerkasTerpilih" style="display: none; margin-bottom: 10px; padding: 10px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; text-align: left;">
                        <div id="namaBerkasTerpilih" style="font-weight: 700; font-size: 12.5px; color: #0f172a; word-break: break-all;"></div>
                        <div id="ukuranBerkasTerpilih" style="font-size: 11.5px; color: #0f766e; margin-top: 3px; font-weight: 600;"></div>
                    </div>

                    <button type="button" id="btnPilihBerkasPpid" class="tombol tombol-utama tombol-kecil">
                        <?= $adaFileSaatIni ? 'Pilih Berkas Pengganti' : 'Pilih Berkas Dokumen' ?>
                    </button>

                    <div style="font-size: 11.5px; color: var(--warna-redup); margin-top: 8px; line-height: 1.45;">
                        Format: PDF, DOCX, XLSX, PPTX, JPG, PNG, WEBP<br>
                        Maks. 25 MB &bull; Otomatis terkompres ringan
                    </div>
                </div>
            </div>

            <div class="kartu">
                <div class="kartu-header">
                    <div>
                        <div class="kartu-judul">Status Keberlakuan &amp; Publikasi</div>
                        <div class="kartu-sub">Pengaturan status hukum dan tayangan portal</div>
                    </div>
                </div>

                <?php if (! $isEdit): ?>
                    <div class="form-grup">
                        <label for="selectMenggantikanId" class="form-label">Menggantikan Aturan Lama</label>
                        <?php $idGantiVal = (int) old('menggantikan_id', (string) ($aturanLamaPrefill['id'] ?? 0)); ?>
                        <select id="selectMenggantikanId" name="menggantikan_id" class="form-kontrol">
                            <option value="0">-- Tidak Menggantikan Aturan Sebelumnya --</option>
                            <?php foreach (($daftarAturanAktif ?? []) as $atr): ?>
                                <option value="<?= (int) $atr['id'] ?>" <?= $idGantiVal === (int) $atr['id'] ? 'selected' : '' ?>>
                                    <?= esc($atr['nomor_dokumen']) ?> — <?= esc(mb_strimwidth((string) $atr['judul'], 0, 48, '...', 'UTF-8')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div style="font-size: 11.5px; color: #b45309; margin-top: 4px; line-height: 1.4;">
                            Jika dipilih, status aturan lama otomatis berubah menjadi <strong>Aturan Diganti dengan Aturan Baru</strong> dan berkas lamanya tetap tersimpan.
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-grup" id="grupStatusAturanManual">
                    <label for="selectStatusAturan" class="form-label">Status Keberlakuan Aturan</label>
                    <?php $stAturanVal = (string) old('status_aturan', $ppid['status_aturan'] ?? 'berlaku'); ?>
                    <select id="selectStatusAturan" name="status_aturan" class="form-kontrol">
                        <option value="berlaku" <?= $stAturanVal === 'berlaku' ? 'selected' : '' ?>>Berlaku</option>
                        <option value="diganti" <?= $stAturanVal === 'diganti' ? 'selected' : '' ?>>Aturan Diganti dengan Aturan Baru</option>
                        <option value="dicabut" <?= $stAturanVal === 'dicabut' ? 'selected' : '' ?>>Dicabut / Tidak Berlaku</option>
                    </select>
                </div>

                <div style="padding: 10px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 14px;">
                    <?php $cekPublik = (int) old('tampil_publik', (string) ($ppid['tampil_publik'] ?? 1)) === 1; ?>
                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 600; color: var(--warna-teks); cursor: pointer;">
                        <input type="checkbox" name="tampil_publik" value="1" <?= $cekPublik ? 'checked' : '' ?>>
                        <span>Tampilkan di Portal Publik PPID</span>
                    </label>
                </div>

                <div class="grup-tombol" style="display: flex; flex-direction: column; gap: 8px;">
                    <button type="submit" id="btnSimpanPpid" class="tombol tombol-utama" style="width: 100%; justify-content: center;">
                        <?= $isEdit ? 'Simpan Pembaruan PPID' : 'Simpan Dokumen PPID' ?>
                    </button>
                    <a href="<?= site_url('admin/ppid') ?>" class="tombol tombol-netral" style="width: 100%; justify-content: center;">
                        Batal
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    function initModulFormPpid() {
        const formPpid = document.getElementById('formPpidUtama');
        if (!formPpid || formPpid.dataset.terpasang === '1') {
            return;
        }
        formPpid.dataset.terpasang = '1';

        const klasifikasiDeskripsi = <?= json_encode(array_map(static fn($item) => $item['deskripsi'], $klasifikasiMap)) ?>;
        const selectKlasifikasi    = document.getElementById('selectKlasifikasiPpid');
        const infoDeskripsi        = document.getElementById('infoDeskripsiKlasifikasi');

        if (selectKlasifikasi && infoDeskripsi) {
            selectKlasifikasi.addEventListener('change', function () {
                infoDeskripsi.textContent = klasifikasiDeskripsi[this.value] || '';
            });
        }

        // Standar Format Tanggal dd/mm/yyyy
        const inputTglPenetapan  = document.getElementById('inputTanggalPenetapan');
        const pickerTglPenetapan = document.getElementById('pickerTanggalPenetapan');
        const btnKalender        = document.getElementById('btnBukaKalenderPenetapan');

        function validasiTanggalIndo(str) {
            const m = String(str || '').trim().match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
            if (!m) return false;
            const d = parseInt(m[1], 10);
            const mo = parseInt(m[2], 10);
            const y = parseInt(m[3], 10);
            if (y < 1945 || y > 2100 || mo < 1 || mo > 12 || d < 1 || d > 31) return false;
            const dt = new Date(y, mo - 1, d);
            return dt.getFullYear() === y && (dt.getMonth() + 1) === mo && dt.getDate() === d;
        }

        if (inputTglPenetapan) {
            inputTglPenetapan.addEventListener('input', function () {
                let angka = this.value.replace(/\D/g, '').slice(0, 8);
                if (angka.length >= 5) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2, 4) + '/' + angka.slice(4);
                } else if (angka.length >= 3) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2);
                } else {
                    this.value = angka;
                }

                if (pickerTglPenetapan && validasiTanggalIndo(this.value)) {
                    const bagian = this.value.split('/');
                    pickerTglPenetapan.value = bagian[2] + '-' + bagian[1] + '-' + bagian[0];
                }
            });
        }

        if (btnKalender && pickerTglPenetapan && inputTglPenetapan) {
            btnKalender.addEventListener('click', function () {
                if (typeof pickerTglPenetapan.showPicker === 'function') {
                    pickerTglPenetapan.showPicker();
                } else {
                    pickerTglPenetapan.focus();
                    pickerTglPenetapan.click();
                }
            });

            pickerTglPenetapan.addEventListener('change', function () {
                const m = String(this.value || '').match(/^(\d{4})-(\d{2})-(\d{2})$/);
                if (m) {
                    inputTglPenetapan.value = m[3] + '/' + m[2] + '/' + m[1];
                }
            });
        }

        // Sinkronisasi otomatis tahun pada Waktu & Tempat Pembuatan (Sebutan Desa Nama Desa, Tahun Pembuatan)
        const inputTahunDokumen = document.getElementById('inputTahunDokumen');
        const inputWaktuTempat  = document.getElementById('inputWaktuTempat');

        if (inputTahunDokumen && inputWaktuTempat) {
            const lokasiDefault = inputWaktuTempat.getAttribute('data-lokasi-default') || '';
            inputTahunDokumen.addEventListener('input', function () {
                const thn = String(this.value || '').trim();
                if (/^\d{4}$/.test(thn) && lokasiDefault !== '') {
                    const nilaiSekarang = inputWaktuTempat.value.trim();
                    if (nilaiSekarang === '' || nilaiSekarang.startsWith(lokasiDefault + ',')) {
                        inputWaktuTempat.value = lokasiDefault + ', ' + thn;
                    }
                }
            });
        }

        formPpid.addEventListener('submit', function (e) {
            if (inputTglPenetapan && inputTglPenetapan.value.trim() !== '' && !validasiTanggalIndo(inputTglPenetapan.value)) {
                e.preventDefault();
                if (typeof window.tampilkanToast === 'function') {
                    window.tampilkanToast('Tanggal penetapan tidak valid. Gunakan format standar dd/mm/yyyy.', 'peringatan');
                }
                inputTglPenetapan.focus();
            }
        });

        // Toggle kartu mode pembaruan saat edit
        const radioModeList   = document.querySelectorAll('input[name="mode_pembaruan"]');
        const labelTimpa      = document.getElementById('labelModeTimpa');
        const labelAturanBaru = document.getElementById('labelModeAturanBaru');
        const panelCatatan    = document.getElementById('panelCatatanAturanBaru');
        const btnSimpanPpid   = document.getElementById('btnSimpanPpid');

        function perbaruiTampilanMode() {
            const terpilih = document.querySelector('input[name="mode_pembaruan"]:checked');
            if (!terpilih) return;

            const isAturanBaru = terpilih.value === 'aturan_baru';
            if (labelTimpa) {
                labelTimpa.classList.toggle('terpilih', !isAturanBaru);
            }
            if (labelAturanBaru) {
                labelAturanBaru.classList.toggle('terpilih-peringatan', isAturanBaru);
            }
            if (panelCatatan) {
                panelCatatan.style.display = isAturanBaru ? 'block' : 'none';
            }
            if (btnSimpanPpid) {
                btnSimpanPpid.textContent = isAturanBaru
                    ? 'Terbitkan Aturan Baru & Arsipkan Aturan Lama'
                    : 'Simpan Pembaruan & Timpa Berkas';
            }
        }

        radioModeList.forEach(function (radio) {
            radio.addEventListener('change', perbaruiTampilanMode);
        });
        perbaruiTampilanMode();

        // Upload standar + Auto-Kompres gambar di sisi klien sebelum dikirim
        const btnPilihBerkas  = document.getElementById('btnPilihBerkasPpid');
        const inputBerkas     = document.getElementById('inputBerkasPpid');
        const kotakDrop       = document.getElementById('kotakDropBerkasPpid');
        const infoBerkas      = document.getElementById('infoBerkasTerpilih');
        const namaBerkasEl    = document.getElementById('namaBerkasTerpilih');
        const ukuranBerkasEl  = document.getElementById('ukuranBerkasTerpilih');
        const inputUkuranAsli = document.getElementById('inputUkuranBerkasAsli');

        function formatByte(bytes) {
            if (!bytes || bytes <= 0) return '0 B';
            const unit = ['B', 'KB', 'MB', 'GB'];
            const idx = Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), unit.length - 1);
            return (bytes / Math.pow(1024, idx)).toFixed(idx > 0 ? 1 : 0).replace('.', ',') + ' ' + unit[idx];
        }

        async function kompresGambarKlienJikaPerlu(file) {
            if (!file || !file.type || !file.type.startsWith('image/')) {
                return file;
            }
            return new Promise(function (resolve) {
                const reader = new FileReader();
                reader.onload = function (ev) {
                    const img = new Image();
                    img.onload = function () {
                        const maxLebar = 1600;
                        let targetW = img.naturalWidth;
                        let targetH = img.naturalHeight;

                        if (targetW > maxLebar) {
                            targetH = Math.round((targetH / targetW) * maxLebar);
                            targetW = maxLebar;
                        }

                        const canvas = document.createElement('canvas');
                        canvas.width = targetW;
                        canvas.height = targetH;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, targetW, targetH);

                        const mimeOutput = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                        canvas.toBlob(function (blob) {
                            if (blob && blob.size > 0 && blob.size < file.size) {
                                const fileKompres = new File([blob], file.name, {
                                    type: mimeOutput,
                                    lastModified: Date.now()
                                });
                                resolve(fileKompres);
                            } else {
                                resolve(file);
                            }
                        }, mimeOutput, 0.80);
                    };
                    img.onerror = function () { resolve(file); };
                    img.src = ev.target.result;
                };
                reader.onerror = function () { resolve(file); };
                reader.readAsDataURL(file);
            });
        }

        async function tanganiBerkasDipilih(fileMentah) {
            if (!fileMentah) return;
            const ukuranAwal = fileMentah.size;
            if (inputUkuranAsli) {
                inputUkuranAsli.value = String(ukuranAwal);
            }

            if (namaBerkasEl && ukuranBerkasEl && infoBerkas) {
                namaBerkasEl.textContent = fileMentah.name;
                ukuranBerkasEl.textContent = 'Mengoptimalkan & mengompres berkas...';
                infoBerkas.style.display = 'block';
            }

            const fileHasil = await kompresGambarKlienJikaPerlu(fileMentah);

            if (fileHasil !== fileMentah && typeof DataTransfer !== 'undefined') {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(fileHasil);
                    inputBerkas.files = dt.files;
                } catch (e) {}
            }

            const ukuranAkhir = fileHasil.size;
            if (ukuranBerkasEl) {
                if (ukuranAkhir < ukuranAwal) {
                    const hemat = Math.round(((ukuranAwal - ukuranAkhir) / ukuranAwal) * 100);
                    ukuranBerkasEl.textContent = 'Ukuran: ' + formatByte(ukuranAkhir) + ' • Terkompres dari ' + formatByte(ukuranAwal) + ', hemat ' + hemat + '%';
                } else {
                    ukuranBerkasEl.textContent = 'Ukuran: ' + formatByte(ukuranAkhir) + ' • Akan dioptimalkan otomatis di server';
                }
            }
        }

        if (btnPilihBerkas && inputBerkas) {
            btnPilihBerkas.addEventListener('click', function () {
                inputBerkas.click();
            });
            inputBerkas.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    tanganiBerkasDipilih(this.files[0]);
                }
            });
        }

        if (kotakDrop && inputBerkas) {
            ['dragenter', 'dragover'].forEach(function (evName) {
                kotakDrop.addEventListener(evName, function (e) {
                    e.preventDefault();
                    kotakDrop.classList.add('drag-aktif');
                });
            });
            ['dragleave', 'drop'].forEach(function (evName) {
                kotakDrop.addEventListener(evName, function (e) {
                    e.preventDefault();
                    kotakDrop.classList.remove('drag-aktif');
                });
            });
            kotakDrop.addEventListener('drop', function (e) {
                const files = e.dataTransfer && e.dataTransfer.files;
                if (files && files[0]) {
                    try {
                        const dt = new DataTransfer();
                        dt.items.add(files[0]);
                        inputBerkas.files = dt.files;
                    } catch (err) {}
                    tanganiBerkasDipilih(files[0]);
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initModulFormPpid);
    } else {
        initModulFormPpid();
    }
    document.addEventListener('pjax:complete', initModulFormPpid);
})();
</script>
<?= $this->endSection() ?>
