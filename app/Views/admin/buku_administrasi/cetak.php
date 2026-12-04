<?php
$slug        = $meta['slug'];
$isExcel     = ! empty($modeExcel);
$sebutan     = strtoupper(trim((string) ($sebutanDesa ?? 'GAMPONG')));
$namaWilayah = strtoupper(trim((string) ($namaDesa ?? '')));
$kec         = strtoupper(trim((string) ($kecamatan ?? '')));
$kab         = strtoupper(trim((string) ($kabupaten ?? '')));
$judulBuku   = strtoupper((string) $meta['judul']);
if ($slug === 'agenda') {
    $judulBuku = $tabAgenda === 'masuk' ? 'BUKU AGENDA SURAT MASUK' : 'BUKU AGENDA SURAT KELUAR';
}

// Susun jabatan Kepala Desa / Keuchik lengkap: KEUCHIK [SEBUTAN DESA] [NAMA DESA]
$labelKades = trim((string) ($sebutanKades ?? 'Keuchik'));
if ($sebutan !== '' && stripos($labelKades, $sebutan) === false) {
    $labelKades .= ' ' . $sebutan;
}
$labelKades = strtoupper(trim($labelKades . ' ' . $namaWilayah));

// Ambil sebutan jabatan sekretaris dari modul Pengaturan Desa
$rawSekdes = trim((string) ($sebutanSekdes ?? ''));
if ($rawSekdes === '' && function_exists('pengaturan_desa')) {
    $rawSekdes = trim((string) (
        pengaturan_desa('sebutan_sekretaris_desa', '')
        ?: pengaturan_desa('sebutan_sekdes', '')
        ?: pengaturan_desa('sebutan_jabatan_sekretaris', '')
    ));
}
if ($rawSekdes === '') {
    $rawSekdes = 'Sekretaris ' . $sebutan;
} elseif (strcasecmp($rawSekdes, 'Sekretaris') === 0 && $sebutan !== '') {
    $rawSekdes .= ' ' . $sebutan;
}
$labelSekdes = strtoupper($rawSekdes);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <?= $this->include('partials/_favicon') ?>
    <title><?= esc($meta['judul']) ?></title>
    <style>
        @page { size: A4 landscape; margin: 14mm 12mm; }
        body { font-family: "Times New Roman", Times, serif; font-size: 10pt; color: #000; margin: 0; padding: 14px; }
        .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 12px; }
        .kop-pemkab { font-size: 11pt; font-weight: bold; }
        .kop-desa { font-size: 13pt; font-weight: bold; }
        .judul-dokumen { text-align: center; margin: 10px 0 14px; }
        .judul-dokumen h2 { margin: 0; font-size: 11.5pt; text-decoration: underline; }
        .judul-dokumen div { font-size: 9.5pt; margin-top: 2px; }
        table.reg { width: 100%; border-collapse: collapse; font-size: 9pt; }
        table.reg th, table.reg td { border: 1px solid #000; padding: 5px 6px; vertical-align: top; }
        table.reg th { background: #f1f5f9; text-align: center; font-weight: bold; }
        .ttd-wrap { width: 100%; margin-top: 24px; display: table; }
        .ttd-kolom { display: table-cell; width: 50%; text-align: center; vertical-align: top; }
        .no-print { margin-bottom: 12px; text-align: right; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<?php if (! $isExcel): ?>
    <div class="no-print">
        <button onclick="window.print()" style="padding: 7px 14px; font-weight: bold; cursor: pointer;">Cetak Dokumen (A4 Landscape)</button>
    </div>
<?php endif; ?>

<?= $this->include('admin/kependudukan/_kop_surat') ?>

<div class="judul-dokumen">
    <h2><?= esc($judulBuku) ?></h2>
    <div>Lampiran Permendagri No. 47 Tahun 2016 (<?= esc($meta['kode']) ?>) <?= $tahunFilter !== '' ? '— Tahun ' . esc($tahunFilter) : '' ?></div>
</div>

<table class="reg">
    <thead>
        <?php if ($slug === 'peraturan-desa'): ?>
            <tr>
                <th>No</th><th>Jenis Peraturan</th><th>Nomor &amp; Tgl Ditetapkan</th><th>Tentang</th>
                <th>Uraian Singkat</th><th>Tgl Kesepakatan</th><th>No &amp; Tgl Dilaporkan</th>
                <th>No &amp; Tgl Diundangkan</th><th>Keterangan</th>
            </tr>
        <?php elseif ($slug === 'keputusan-kades'): ?>
            <tr>
                <th>No</th><th>Nomor &amp; Tgl Keputusan</th><th>Tentang</th><th>Uraian Singkat</th>
                <th>Nomor &amp; Tgl Dilaporkan</th><th>Keterangan</th>
            </tr>
        <?php elseif ($slug === 'inventaris-desa'): ?>
            <tr>
                <th>No</th><th>Jenis Barang / Bangunan</th><th>Dibeli Sendiri</th><th>Bantuan Pemerintah</th>
                <th>Bantuan Provinsi</th><th>Bantuan Kab/Kota</th><th>Sumbangan</th>
                <th>Awal Baik</th><th>Awal Rusak</th><th>Hapus Rusak/Jual/Sumbang</th>
                <th>Akhir Baik</th><th>Akhir Rusak</th><th>Keterangan</th>
            </tr>
        <?php elseif ($slug === 'aparat-desa'): ?>
            <tr>
                <th>No</th><th>Nama Lengkap</th><th>NIAP</th><th>NIP</th><th>L/P</th>
                <th>Tempat, Tgl Lahir</th><th>Agama</th><th>Pangkat/Gol</th><th>Jabatan</th>
                <th>Pendidikan</th><th>No &amp; Tgl Pengangkatan</th><th>No &amp; Tgl Pemberhentian</th><th>Ket</th>
            </tr>
        <?php elseif ($slug === 'tanah-kas-desa'): ?>
            <tr>
                <th>No</th><th>Asal Tanah Kas</th><th>No. Sertifikat / Persil</th><th>Luas (m&sup2;)</th>
                <th>Kelas</th><th>Perolehan &amp; Tanggal</th><th>Jenis TKD</th><th>Patok Batas</th>
                <th>Papan Nama</th><th>Lokasi</th><th>Peruntukan</th><th>Mutasi &amp; Ket</th>
            </tr>
        <?php elseif ($slug === 'tanah-di-desa'): ?>
            <tr>
                <th>No</th><th>Nama Perorangan / Badan Hukum</th><th>Luas (m&sup2;)</th><th>Status Hak</th>
                <th>Penggunaan Tanah</th><th>Nomor Sertifikat / Lokasi</th><th>Mutasi</th><th>Keterangan</th>
            </tr>
        <?php elseif ($slug === 'agenda'): ?>
            <tr>
                <th>No</th><th>Tanggal <?= $tabAgenda === 'masuk' ? 'Penerimaan' : 'Pengiriman' ?></th>
                <th>Nomor Surat</th><th>Tanggal Surat</th>
                <th><?= $tabAgenda === 'masuk' ? 'Pengirim' : 'Ditujukan Kepada' ?></th>
                <th>Isi Singkat</th><th>Keterangan</th>
            </tr>
        <?php elseif ($slug === 'ekspedisi'): ?>
            <tr>
                <th>No</th><th>Tanggal Pengiriman</th><th>Tanggal &amp; Nomor Surat</th>
                <th>Isi Singkat Surat yang Dikirim</th><th>Ditujukan Kepada</th>
                <th>Tanggal &amp; Nama Penerima</th><th>Keterangan</th>
            </tr>
        <?php elseif ($slug === 'lembaran-desa'): ?>
            <tr>
                <th>No</th><th>Jenis</th><th>Nomor &amp; Tgl Diundangkan</th><th>Tentang</th>
                <th>Nomor &amp; Tgl Ditetapkan</th><th>Keterangan</th>
            </tr>
        <?php endif; ?>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr><td colspan="13" style="text-align: center;">Nihil / Belum ada catatan.</td></tr>
        <?php else: ?>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td style="text-align: center;"><?= $i + 1 ?></td>
                    <?php if ($slug === 'peraturan-desa'): ?>
                        <td><?= esc($r['jenis_peraturan']) ?></td>
                        <td><?= esc($r['nomor_ditetapkan'] . ' / ' . $r['tanggal_ditetapkan']) ?></td>
                        <td><?= esc($r['tentang']) ?></td>
                        <td><?= esc($r['uraian_singkat']) ?></td>
                        <td><?= esc($r['tanggal_kesepakatan']) ?></td>
                        <td><?= esc(trim(($r['nomor_dilaporkan'] ?? '') . ' ' . ($r['tanggal_dilaporkan'] ?? ''))) ?></td>
                        <td><?= esc(trim(($r['nomor_diundangkan'] ?? '') . ' ' . ($r['tanggal_diundangkan'] ?? ''))) ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php elseif ($slug === 'keputusan-kades'): ?>
                        <td><?= esc($r['nomor_keputusan'] . ' / ' . $r['tanggal_keputusan']) ?></td>
                        <td><?= esc($r['tentang']) ?></td>
                        <td><?= esc($r['uraian_singkat']) ?></td>
                        <td><?= esc(trim(($r['nomor_dilaporkan'] ?? '') . ' ' . ($r['tanggal_dilaporkan'] ?? ''))) ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php elseif ($slug === 'inventaris-desa'): ?>
                        <td><?= esc($r['jenis_barang']) ?></td>
                        <td style="text-align: center;"><?= (int)$r['asal_dibeli_sendiri'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['asal_bantuan_pemerintah'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['asal_bantuan_provinsi'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['asal_bantuan_kabkota'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['asal_sumbangan'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['awal_baik'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['awal_rusak'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['hapus_rusak'] + (int)$r['hapus_dijual'] + (int)$r['hapus_disumbangkan'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['akhir_baik'] ?></td>
                        <td style="text-align: center;"><?= (int)$r['akhir_rusak'] ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php elseif ($slug === 'aparat-desa'): ?>
                        <td><?= esc($r['nama_lengkap']) ?></td>
                        <td><?= esc($r['niap']) ?></td>
                        <td><?= esc($r['nip']) ?></td>
                        <td><?= esc($r['jenis_kelamin']) ?></td>
                        <td><?= esc(trim(($r['tempat_lahir'] ?? '') . ', ' . ($r['tanggal_lahir'] ?? ''))) ?></td>
                        <td><?= esc($r['agama']) ?></td>
                        <td><?= esc($r['pangkat_golongan']) ?></td>
                        <td><?= esc($r['jabatan']) ?></td>
                        <td><?= esc($r['pendidikan_terakhir']) ?></td>
                        <td><?= esc(trim(($r['nomor_pengangkatan'] ?? '') . ' ' . ($r['tanggal_pengangkatan'] ?? ''))) ?></td>
                        <td><?= esc(trim(($r['nomor_pemberhentian'] ?? '') . ' ' . ($r['tanggal_pemberhentian'] ?? ''))) ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php elseif ($slug === 'tanah-kas-desa'): ?>
                        <td><?= esc($r['asal_tanah']) ?></td>
                        <td><?= esc($r['nomor_sertifikat']) ?></td>
                        <td style="text-align: right;"><?= number_format((float)$r['luas_m2'], 2, ',', '.') ?></td>
                        <td><?= esc($r['kelas_tanah']) ?></td>
                        <td><?= esc($r['perolehan_sumber'] . ' ' . $r['tanggal_perolehan']) ?></td>
                        <td><?= esc($r['jenis_tkd']) ?></td>
                        <td><?= esc($r['patok_batas']) ?></td>
                        <td><?= esc($r['papan_nama']) ?></td>
                        <td><?= esc($r['lokasi']) ?></td>
                        <td><?= esc($r['peruntukan']) ?></td>
                        <td><?= esc(trim(($r['mutasi'] ?? '') . ' ' . ($r['keterangan'] ?? ''))) ?></td>
                    <?php elseif ($slug === 'tanah-di-desa'): ?>
                        <td><?= esc($r['nama_pemilik']) ?></td>
                        <td style="text-align: right;"><?= number_format((float)$r['luas_m2'], 2, ',', '.') ?></td>
                        <td><?= esc($r['status_hak']) ?></td>
                        <td><?= esc($r['penggunaan_tanah']) ?></td>
                        <td><?= esc(trim(($r['nomor_persil_sertifikat'] ?? '') . ' - ' . ($r['lokasi'] ?? ''))) ?></td>
                        <td><?= esc($r['mutasi_tanah']) ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php elseif ($slug === 'agenda'): ?>
                        <td><?= esc($r['tanggal_agenda']) ?></td>
                        <td><?= esc($r['nomor_surat']) ?></td>
                        <td><?= esc($r['tanggal_surat']) ?></td>
                        <td><?= esc($r['pengirim_tujuan']) ?></td>
                        <td><?= esc($r['isi_singkat']) ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php elseif ($slug === 'ekspedisi'): ?>
                        <td><?= esc($r['tanggal_pengiriman']) ?></td>
                        <td><?= esc($r['tanggal_surat'] . ' / ' . $r['nomor_surat']) ?></td>
                        <td><?= esc($r['isi_singkat']) ?></td>
                        <td><?= esc($r['ditujukan_kepada']) ?></td>
                        <td><?= esc(trim(($r['tanggal_diterima'] ?? '') . ' - ' . ($r['nama_penerima'] ?? ''))) ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php elseif ($slug === 'lembaran-desa'): ?>
                        <td><?= esc($r['jenis_lembaran']) ?></td>
                        <td><?= esc($r['nomor_diundangkan'] . ' / ' . $r['tanggal_diundangkan']) ?></td>
                        <td><?= esc($r['tentang']) ?></td>
                        <td><?= esc($r['nomor_ditetapkan'] . ' / ' . $r['tanggal_ditetapkan']) ?></td>
                        <td><?= esc($r['keterangan']) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<div class="ttd-wrap">
    <div class="ttd-kolom">
        <div>Mengetahui,</div>
        <div><strong><?= esc($labelKades) ?></strong></div>
        <div style="height: 58px;"></div>
        <div><strong><u><?= esc($namaKades) ?></u></strong></div>
    </div>
    <div class="ttd-kolom">
        <div><?= esc(ucwords(strtolower($namaWilayah))) ?>, <?= date('d/m/Y') ?></div>
        <div><strong><?= esc($labelSekdes) ?></strong></div>
        <div style="height: 58px;"></div>
        <div><strong><u><?= esc($namaSekdes) ?></u></strong></div>
    </div>
</div>
</body>
</html>
