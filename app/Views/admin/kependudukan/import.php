<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= esc($judul_halaman) ?></div>
            <div class="kartu-sub">Unggah berkas Excel (.xlsx) sesuai template standar Dukcapil. Sistem otomatis memeriksa 16 digit NIK, Nomor KK, dan mencegah duplikat sebelum disimpan.</div>
        </div>
        <div class="grup-tombol">
            <a href="<?= site_url('admin/kependudukan/penduduk/import/template') ?>" class="tombol tombol-utama tombol-kecil">
                <span data-ikon="surat" class="ikon-kecil"></span>
                <span>Unduh Template Excel (.xlsx)</span>
            </a>
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">
                <span data-ikon="panah-kiri" class="ikon-kecil"></span>
                <span>Kembali ke Daftar</span>
            </a>
        </div>
    </div>

    <!-- Panduan & Form Unggah Berkas -->
    <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); padding: 16px; margin-bottom: 18px;">
        <div style="font-weight: 700; font-size: 13.5px; margin-bottom: 8px; color: var(--warna-teks);">
            Ketentuan Standar Import Kependudukan:
        </div>
        <ul style="margin: 0 0 14px 18px; padding: 0; font-size: 13px; color: var(--warna-teks-sekunder); line-height: 1.6;">
            <li>Gunakan <strong>Template_Import_Penduduk_Dukcapil.xlsx</strong> (berisi lembar isian dan lembar referensi standar Dukcapil).</li>
            <li><strong>NIK</strong> dan <strong>Nomor KK</strong> wajib tepat <strong>16 digit angka</strong>. Format kolom sudah dikunci sebagai teks agar tidak berubah menjadi angka eksponensial.</li>
            <li>Penulisan <strong>Nama Lengkap</strong>, <strong>Nama Ayah</strong>, <strong>Nama Ibu</strong>, <strong>Tempat Lahir</strong>, dan <strong>Alamat</strong> otomatis dirapikan menjadi huruf besar-kecil beserta gelar akademik/adat.</li>
            <li>Baris yang terdeteksi <strong>Duplikat NIK</strong> atau <strong>Error Validasi</strong> akan ditampilkan pada tabel pratinjau dan <strong>otomatis dilewati</strong> saat proses simpan.</li>
        </ul>

        <form action="<?= site_url('admin/kependudukan/penduduk/import/pratinjau') ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end;">
                <div style="flex: 1; min-width: 260px;">
                    <label class="form-label" for="file_excel">Pilih Berkas Excel (.xlsx) atau CSV</label>
                    <input type="file" id="file_excel" name="file_excel" class="form-kontrol" accept=".xlsx,.csv" required>
                </div>
                <div>
                    <button type="submit" class="tombol tombol-utama">
                        <span data-ikon="centang" class="ikon-kecil"></span>
                        <span>Periksa &amp; Pratinjau Data</span>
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

        <!-- Ringkasan Kategori Hasil Pengecekan -->
        <div class="grid-4" style="margin-bottom: 18px;">
            <div class="kartu-stat">
                <div>
                    <div class="kartu-stat-nilai"><?= number_format($r['total_dibaca'], 0, ',', '.') ?></div>
                    <div class="kartu-stat-label">Total Baris Dibaca</div>
                </div>
                <div class="kartu-stat-ikon"><span data-ikon="penduduk"></span></div>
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
                    <div class="kartu-stat-label">Duplikat NIK (Dilewati)</div>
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

        <!-- Tombol Eksekusi Simpan Hanya Data Valid -->
        <?php if ($r['valid'] > 0) : ?>
            <form
                action="<?= site_url('admin/kependudukan/penduduk/import/simpan') ?>"
                method="post"
                data-judul="Konfirmasi Simpan Import Penduduk"
                data-konfirmasi="Sebanyak <?= $r['valid'] ?> data penduduk valid akan disimpan ke database, sedangkan <?= $r['duplikat'] + $r['error_validasi'] ?> baris duplikat/error otomatis dilewati. Lanjutkan?"
                style="margin-bottom: 16px;"
            >
                <?= csrf_field() ?>
                <input type="hidden" name="token_import" value="<?= esc($hasilPratinjau['token']) ?>">
                <button type="submit" class="tombol tombol-utama">
                    <span data-ikon="centang" class="ikon-kecil"></span>
                    <span>Simpan <?= number_format($r['valid'], 0, ',', '.') ?> Data Valid Sekarang (Lewati <?= number_format($r['duplikat'] + $r['error_validasi'], 0, ',', '.') ?> Error/Duplikat)</span>
                </button>
            </form>
        <?php else : ?>
            <div class="pemberitahuan pemberitahuan-error" style="margin-bottom: 16px;">
                <div class="pemberitahuan-isi">
                    <span data-ikon="peringatan" class="ikon-kecil"></span>
                    <span>Tidak ada baris data yang valid untuk disimpan. Periksa keterangan kesalahan di bawah ini dan perbaiki berkas Excel Anda.</span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Tabel Rincian Validasi Per Baris -->
        <div class="tabel-pembungkus">
            <table class="tabel" style="font-size: 12.5px;">
                <thead>
                    <tr>
                        <th>Baris</th>
                        <th>Status</th>
                        <th>Kategori</th>
                        <th>NIK &amp; Nomor KK</th>
                        <th>Nama Lengkap</th>
                        <th>L/P</th>
                        <th>Pekerjaan &amp; Dusun</th>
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
                            <td>
                                <div>NIK: <strong><?= esc($b['nik']) ?></strong></div>
                                <div style="font-size: 11.5px; color: var(--warna-redup);">KK: <?= esc($b['nomor_kk']) ?></div>
                            </td>
                            <td><strong><?= esc($b['nama']) ?></strong></td>
                            <td><?= esc($b['jk']) ?></td>
                            <td>
                                <div><?= esc($b['pekerjaan']) ?></div>
                                <div style="font-size: 11.5px; color: var(--warna-redup);"><?= esc($b['dusun']) ?></div>
                            </td>
                            <td><?= esc($b['keterangan']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
