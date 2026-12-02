<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= esc($judul_halaman) ?></div>
            <div class="kartu-sub">Unggah berkas Excel (.xlsx) sesuai template Kartu Keluarga. Sistem otomatis memeriksa 16 digit Nomor KK, NIK Kepala Keluarga, dan mencegah duplikat sebelum disimpan.</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/kependudukan/kk/import/template') ?>" class="tombol tombol-utama tombol-kecil">
                <span data-ikon="surat" class="ikon-kecil"></span>
                <span>Unduh Template Excel KK (.xlsx)</span>
            </a>
            <a href="<?= site_url('admin/kependudukan/kk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                <span>Kembali ke Daftar KK</span>
            </a>
        </div>
    </div>

    <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 18px;">
        <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 8px; color: var(--warna-teks);">
            Ketentuan Standar Import Kartu Keluarga:
        </div>
        <ul style="margin: 0 0 14px 18px; padding: 0; font-size: 13px; color: var(--warna-teks-sekunder); line-height: 1.6;">
            <li>Gunakan <strong>Template_Import_Kartu_Keluarga.xlsx</strong> (berisi lembar isian utama dan lembar referensi wilayah dusun serta status KK).</li>
            <li><strong>Nomor KK</strong> wajib tepat <strong>16 digit angka</strong>. Jika <strong>NIK Kepala Keluarga</strong> diisi, wajib tepat <strong>16 digit angka</strong>.</li>
            <li>Penulisan <strong>Nama Kepala Keluarga</strong> dan <strong>Alamat</strong> otomatis dirapikan sesuai format huruf besar-kecil beserta gelar.</li>
            <li>Baris yang terdeteksi <strong>Duplikat Nomor KK</strong> atau <strong>Error Validasi</strong> akan ditampilkan pada tabel pratinjau dan <strong>otomatis dilewati</strong> saat disimpan.</li>
        </ul>

        <form action="<?= site_url('admin/kependudukan/kk/import/pratinjau') ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end;">
                <div style="flex: 1; min-width: 260px;">
                    <label class="form-label" for="file_excel_kk">Pilih Berkas Excel (.xlsx) atau CSV</label>
                    <input type="file" id="file_excel_kk" name="file_excel" class="form-kontrol" accept=".xlsx,.csv" required>
                </div>
                <div>
                    <button type="submit" class="tombol tombol-utama">
                        <span data-ikon="centang" class="ikon-kecil"></span>
                        <span>Periksa &amp; Pratinjau Data KK</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <?php if (! empty($hasilPratinjau)) : ?>
        <?php $r = $hasilPratinjau['ringkasan']; ?>

        <div style="font-weight: 700; font-size: 14px; margin-bottom: 10px; color: var(--warna-teks);">
            Hasil Pemeriksaan Berkas: <span style="color: var(--warna-utama);"><?= esc($hasilPratinjau['namaFile']) ?></span>
        </div>

        <div class="grid-4" style="margin-bottom: 18px;">
            <div class="kartu-stat">
                <div>
                    <div class="kartu-stat-nilai"><?= number_format($r['total_dibaca'], 0, ',', '.') ?></div>
                    <div class="kartu-stat-label">Total Baris Dibaca</div>
                </div>
                <div class="kartu-stat-ikon"><span data-ikon="keluarga"></span></div>
            </div>

            <div class="kartu-stat">
                <div>
                    <div class="kartu-stat-nilai" style="color: var(--warna-utama);"><?= number_format($r['valid'], 0, ',', '.') ?></div>
                    <div class="kartu-stat-label">Siap Diimpor (Valid)</div>
                </div>
                <div class="kartu-stat-ikon"><span data-ikon="centang"></span></div>
            </div>

            <div class="kartu-stat">
                <div>
                    <div class="kartu-stat-nilai" style="color: #b45309;"><?= number_format($r['duplikat'], 0, ',', '.') ?></div>
                    <div class="kartu-stat-label">Duplikat Nomor KK (Dilewati)</div>
                </div>
                <div class="kartu-stat-ikon"><span data-ikon="peringatan"></span></div>
            </div>

            <div class="kartu-stat">
                <div>
                    <div class="kartu-stat-nilai" style="color: var(--warna-bahaya);"><?= number_format($r['error_validasi'], 0, ',', '.') ?></div>
                    <div class="kartu-stat-label">Error Validasi (Dilewati)</div>
                </div>
                <div class="kartu-stat-ikon"><span data-ikon="tutup"></span></div>
            </div>
        </div>

        <?php if ($r['valid'] > 0) : ?>
            <form
                action="<?= site_url('admin/kependudukan/kk/import/simpan') ?>"
                method="post"
                data-judul="Konfirmasi Simpan Import Kartu Keluarga"
                data-konfirmasi="Sebanyak <?= $r['valid'] ?> data Kartu Keluarga valid akan disimpan, sedangkan <?= $r['duplikat'] + $r['error_validasi'] ?> baris duplikat/error otomatis dilewati. Lanjutkan?"
                style="margin-bottom: 16px;"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="token_import" value="<?= esc($hasilPratinjau['token']) ?>">
                <button type="submit" class="tombol tombol-utama">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Simpan <?= number_format($r['valid'], 0, ',', '.') ?> Data KK Valid Sekarang (Lewati <?= number_format($r['duplikat'] + $r['error_validasi'], 0, ',', '.') ?> Error/Duplikat)</span>
                </button>
            </form>
        <?php else : ?>
            <div class="pemberitahuan pemberitahuan-error" style="margin-bottom: 16px;">
                <div class="pemberitahuan-isi">
                    <span data-ikon="peringatan" class="ikon-kecil"></span>
                    <span>Tidak ada baris data Kartu Keluarga yang valid untuk disimpan. Periksa keterangan kesalahan di bawah ini.</span>
                </div>
            </div>
        <?php endif; ?>

        <div class="tabel-pembungkus">
            <table class="tabel" style="font-size: 12.5px;">
                <thead>
                    <tr>
                        <th>Baris</th>
                        <th>Status</th>
                        <th>Kategori</th>
                        <th>Nomor KK</th>
                        <th>Kepala Keluarga</th>
                        <th>Dusun &amp; Alamat</th>
                        <th>Status KK</th>
                        <th>Keterangan Pemeriksaan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hasilPratinjau['baris'] as $b) : ?>
                        <?php
                        $isValid    = $b['status'] === 'VALID';
                        $isDuplikat = str_starts_with($b['kategori'], 'Duplikat');
                        $kelasBadge = $isValid ? 'lencana-hijau' : ($isDuplikat ? 'lencana-kuning' : 'lencana-merah');
                        ?>
                        <tr style="<?= $isValid ? '' : 'background: #fffbeb;' ?>">
                            <td><strong>#<?= (int) $b['baris'] ?></strong></td>
                            <td>
                                <span class="lencana <?= $kelasBadge ?>">
                                    <?= $isValid ? 'SIAP IMPOR' : 'DILEWATI' ?>
                                </span>
                            </td>
                            <td><strong><?= esc($b['kategori']) ?></strong></td>
                            <td><strong><?= esc($b['nomor_kk']) ?></strong></td>
                            <td>
                                <div><strong><?= esc($b['kepala_nama']) ?></strong></div>
                                <?php if ($b['kepala_nik'] !== '') : ?>
                                    <div style="font-size: 11.5px; color: var(--warna-redup);">NIK: <?= esc($b['kepala_nik']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div><?= esc($b['dusun']) ?></div>
                                <div style="font-size: 11.5px; color: var(--warna-redup);"><?= esc($b['alamat']) ?></div>
                            </td>
                            <td><?= esc($b['status_kk']) ?></td>
                            <td><?= esc($b['keterangan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
