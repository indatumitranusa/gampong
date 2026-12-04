<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan = esc($sebutanDesa ?? 'Gampong');
$kades   = esc($sebutanKades ?? 'Keuchik');
?>

<style>
    .buku-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
        gap: 16px;
    }
    .buku-kartu {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 14px;
        transition: border-color 0.16s ease, box-shadow 0.16s ease;
    }
    .buku-kartu:hover {
        border-color: var(--warna-utama, #0f766e);
        box-shadow: 0 8px 20px -8px rgba(15, 23, 42, 0.12);
    }
    .buku-kartu-atas {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }
    .buku-kode-badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        background: #f0fdfa;
        color: #0f766e;
        border: 1px solid #ccfbf1;
    }
    .buku-jumlah-angka {
        font-size: 1.25rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
        text-align: right;
    }
    .buku-jumlah-label {
        font-size: 0.72rem;
        color: #64748b;
        margin-top: 2px;
        text-align: right;
    }
    .buku-judul {
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
        margin: 8px 0 4px;
    }
    .buku-deskripsi {
        font-size: 0.81rem;
        color: #475569;
        line-height: 1.45;
    }
    .buku-sync-info {
        margin-top: 8px;
        padding: 5px 9px;
        border-radius: 7px;
        background: #eff6ff;
        border: 1px solid #dbeafe;
        color: #1d4ed8;
        font-size: 0.74rem;
        font-weight: 600;
    }
    .buku-kartu-kaki {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-top: 10px;
        border-top: 1px solid #f1f5f9;
    }
</style>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.22rem; font-weight: 700; color: var(--warna-teks);">
            Buku Administrasi Pemerintahan <?= $sebutan ?>
        </h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Standar Permendagri No. 47 Tahun 2016 &bull; Tersinkronisasi otomatis dengan Pelayanan Surat &amp; Data Perangkat
        </p>
    </div>

    <div class="grup-tombol">
        <form method="post" action="<?= site_url('admin/buku-administrasi/sinkron') ?>" style="display: inline;">
            <?= csrf_field() ?>
            <button type="submit" class="tombol tombol-utama tombol-kecil">
                Sinkronkan Otomatis Sekarang
            </button>
        </form>
    </div>
</div>

<!-- Banner Status Sinkronisasi Otomatis -->
<div class="kartu" style="margin-bottom: 20px; background: linear-gradient(135deg, #f0fdfa 0%, #ffffff 100%); border-color: #99f6e4;">
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap;">
        <div>
            <div style="font-weight: 700; font-size: 0.92rem; color: #0f766e;">
                Integrasi Otomatis Pelayanan Surat &amp; Pemerintahan Aktif
            </div>
            <div style="font-size: 0.82rem; color: #334155; margin-top: 3px;">
                Setiap surat keluar yang diterbitkan di modul <strong>Pelayanan Surat</strong> otomatis tercatat ke <strong>Buku Agenda Surat Keluar (Model A.7)</strong> dan <strong>Buku Ekspedisi (Model A.8)</strong>.
            </div>
        </div>
        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <span class="lencana lencana-hijau"><?= (int) ($infoSyncSurat['surat_tersinkron'] ?? 0) ?> Surat Keluar Tersinkron</span>
            <span class="lencana lencana-hijau"><?= (int) ($jumlahAparat ?? 0) ?> Aparat Tersinkron</span>
        </div>
    </div>
</div>

<!-- Bagian A: 9 Buku Administrasi Umum -->
<div style="margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between;">
    <div style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">
        A. Buku Administrasi Umum (9 Register Resmi)
    </div>
    <span class="lencana lencana-abu">Model A.1 – A.9</span>
</div>

<div class="buku-grid" style="margin-bottom: 26px;">
    <?php foreach ($daftarBuku as $slug => $item): ?>
        <div class="buku-kartu">
            <div>
                <div class="buku-kartu-atas">
                    <span class="buku-kode-badge"><?= esc($item['kode']) ?></span>
                    <div>
                        <div class="buku-jumlah-angka"><?= number_format((int) $item['total_data'], 0, ',', '.') ?></div>
                        <div class="buku-jumlah-label">
                            <?php if ($slug === 'agenda'): ?>
                                <?= (int) ($item['total_masuk'] ?? 0) ?> Masuk / <?= (int) ($item['total_keluar'] ?? 0) ?> Keluar
                            <?php else: ?>
                                Total Entri
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="buku-judul"><?= esc($item['judul']) ?></div>
                <div class="buku-deskripsi"><?= esc($item['deskripsi']) ?></div>

                <?php if (! empty($item['auto_sync'])): ?>
                    <div class="buku-sync-info"><?= esc($item['sumber']) ?></div>
                <?php endif; ?>
            </div>

            <div class="buku-kartu-kaki">
                <a href="<?= site_url('admin/buku-administrasi/buku/' . $slug) ?>" class="tombol tombol-utama tombol-kecil">
                    Buka Buku
                </a>
                <div style="display: flex; gap: 6px;">
                    <a href="<?= site_url('admin/buku-administrasi/cetak/' . $slug) ?>" target="_blank" class="tombol tombol-garis tombol-kecil" title="Cetak Format Resmi">
                        Cetak
                    </a>
                    <a href="<?= site_url('admin/buku-administrasi/ekspor-excel/' . $slug) ?>" class="tombol tombol-netral tombol-kecil" title="Unduh Excel">
                        Excel
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Bagian B: Buku Administrasi Penduduk (Terintegrasi Modul Kependudukan) -->
<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">B. Buku Administrasi Penduduk (Model B.1 – B.5)</div>
            <div class="kartu-sub">Terintegrasi langsung dengan database Kependudukan, Kartu Keluarga, dan Mutasi Penduduk</div>
        </div>
        <span class="lencana lencana-hijau">Terhubung Real-Time</span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
        <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px;">
            <div style="font-size: 0.74rem; font-weight: 700; color: #0f766e;">Model B.1 &amp; B.5</div>
            <div style="font-weight: 700; font-size: 0.92rem; margin: 3px 0;">Buku Induk Penduduk &amp; KTP/KK</div>
            <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 10px;">
                <?= number_format((int) ($statPenduduk['penduduk_aktif'] ?? 0), 0, ',', '.') ?> Penduduk &bull; <?= number_format((int) ($statPenduduk['keluarga_kk'] ?? 0), 0, ',', '.') ?> KK
            </div>
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">Buka Data Penduduk</a>
        </div>

        <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px;">
            <div style="font-size: 0.74rem; font-weight: 700; color: #0f766e;">Model B.2 &amp; B.3</div>
            <div style="font-weight: 700; font-size: 0.92rem; margin: 3px 0;">Buku Mutasi &amp; Rekapitulasi Penduduk</div>
            <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 10px;">
                <?= number_format((int) ($statPenduduk['mutasi'] ?? 0), 0, ',', '.') ?> Catatan Mutasi Kelahiran, Kematian, Pindah, Datang
            </div>
            <a href="<?= site_url('admin/kependudukan/mutasi') ?>" class="tombol tombol-garis tombol-kecil">Buka Mutasi Penduduk</a>
        </div>

        <div style="border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px;">
            <div style="font-size: 0.74rem; font-weight: 700; color: #0f766e;">Model B.4</div>
            <div style="font-weight: 700; font-size: 0.92rem; margin: 3px 0;">Buku Kartu Keluarga &amp; Penduduk Sementara</div>
            <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 10px;">
                Rekapitulasi susunan anggota keluarga berdasarkan wilayah dusun
            </div>
            <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis tombol-kecil">Buka Data Keluarga</a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
