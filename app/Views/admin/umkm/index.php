<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$querySaatIni = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
$urlCetak     = site_url('admin/umkm/cetak') . ($querySaatIni !== '' ? '?' . $querySaatIni : '');
$urlExcel     = site_url('admin/umkm/ekspor-excel') . ($querySaatIni !== '' ? '?' . $querySaatIni : '');
$bisaKelola   = $bisaKelola ?? true;
?>

<!-- Ringkasan Statistik UMKM -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 16px;">
    <div class="kartu" style="padding: 14px 16px; border-left: 4px solid #0f766e;">
        <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: #64748b;">Total UMKM Terdata</div>
        <div style="font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 4px;"><?= number_format($statistik['total'] ?? 0, 0, ',', '.') ?></div>
        <div style="font-size: 12px; color: #475569; margin-top: 2px;">Unit usaha warga gampong</div>
    </div>

    <div class="kartu" style="padding: 14px 16px; border-left: 4px solid #0284c7;">
        <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: #64748b;">UMKM Aktif Beroperasi</div>
        <div style="font-size: 24px; font-weight: 800; color: #0369a1; margin-top: 4px;"><?= number_format($statistik['aktif'] ?? 0, 0, ',', '.') ?></div>
        <div style="font-size: 12px; color: #475569; margin-top: 2px;">Usaha aktif berjalan</div>
    </div>

    <div class="kartu" style="padding: 14px 16px; border-left: 4px solid #16a34a;">
        <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: #64748b;">Tampil di Portal Publik</div>
        <div style="font-size: 24px; font-weight: 800; color: #15803d; margin-top: 4px;"><?= number_format($statistik['publik'] ?? 0, 0, ',', '.') ?></div>
        <div style="font-size: 12px; color: #475569; margin-top: 2px;">Dipromosikan di halaman depan</div>
    </div>

    <div class="kartu" style="padding: 14px 16px; border-left: 4px solid #d97706;">
        <div style="font-size: 11.5px; font-weight: 700; text-transform: uppercase; color: #64748b;">Memiliki Legalitas / Izin</div>
        <div style="font-size: 24px; font-weight: 800; color: #b45309; margin-top: 4px;"><?= number_format($statistik['berizin'] ?? 0, 0, ',', '.') ?></div>
        <div style="font-size: 12px; color: #475569; margin-top: 2px;">NIB / P-IRT / Sertifikat Halal</div>
    </div>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Direktori UMKM &amp; Ekonomi Produktif Gampong</div>
            <div class="kartu-sub">Pendataan pelaku usaha warga, produk unggulan, legalitas, dan etalase publik</div>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= esc($urlCetak) ?>" target="_blank" data-no-pjax class="tombol tombol-netral tombol-kecil">
                <span data-ikon="cetak" class="ikon-kecil"></span>
                <span>Cetak Laporan</span>
            </a>
            <a href="<?= esc($urlExcel) ?>" data-no-pjax class="tombol tombol-garis tombol-kecil">
                <span data-ikon="unduh" class="ikon-kecil"></span>
                <span>Ekspor Excel</span>
            </a>
            <?php if ($bisaKelola) : ?>
                <a href="<?= site_url('admin/umkm/tambah') ?>" class="tombol tombol-utama tombol-kecil">
                    <span data-ikon="tambah" class="ikon-kecil"></span>
                    <span>Tambah UMKM</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Form Filter -->
    <form method="get" action="<?= site_url('admin/umkm') ?>" style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: 10px; padding: 12px; margin-bottom: 16px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 10px; align-items: end;">
            <div class="form-grup" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 11.5px;">Cari Usaha / Pemilik / Produk</label>
                <input type="text" name="q" class="form-kontrol" data-no-format placeholder="Kata kunci..." value="<?= esc($filter['q'] ?? '') ?>">
            </div>

            <div class="form-grup" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 11.5px;">Kategori Usaha</label>
                <select name="kategori" class="form-kontrol">
                    <option value="">-- Semua Kategori --</option>
                    <?php foreach ($daftarKategori as $kat) : ?>
                        <option value="<?= esc($kat) ?>" <?= ($filter['kategori'] ?? '') === $kat ? 'selected' : '' ?>><?= esc($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if (empty($terkunciDusun)) : ?>
                <div class="form-grup" style="margin-bottom: 0;">
                    <label class="form-label" style="font-size: 11.5px;">Wilayah Dusun</label>
                    <select name="dusun" class="form-kontrol">
                        <option value="">-- Semua Dusun --</option>
                        <?php foreach ($daftarDusun as $dsn) : ?>
                            <option value="<?= (int) $dsn['id'] ?>" <?= (string) ($filter['dusun'] ?? '') === (string) $dsn['id'] ? 'selected' : '' ?>>
                                Dusun <?= esc($dsn['nama_dusun']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="form-grup" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 11.5px;">Status Usaha</label>
                <select name="status" class="form-kontrol">
                    <option value="">-- Semua Status --</option>
                    <option value="aktif" <?= ($filter['status'] ?? '') === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= ($filter['status'] ?? '') === 'nonaktif' ? 'selected' : '' ?>>Nonaktif / Tutup</option>
                </select>
            </div>

            <div class="form-grup" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 11.5px;">Etalase Publik</label>
                <select name="publik" class="form-kontrol">
                    <option value="">-- Semua --</option>
                    <option value="1" <?= ($filter['publik'] ?? '') === '1' ? 'selected' : '' ?>>Tayang Publik</option>
                    <option value="0" <?= ($filter['publik'] ?? '') === '0' ? 'selected' : '' ?>>Tersembunyi</option>
                </select>
            </div>

            <div class="form-grup" style="margin-bottom: 0;">
                <label class="form-label" style="font-size: 11.5px;">Baris</label>
                <select name="per_page" class="form-kontrol">
                    <?php foreach ([10, 25, 50, 100] as $jml) : ?>
                        <option value="<?= $jml ?>" <?= (int) $perPage === $jml ? 'selected' : '' ?>><?= $jml ?> / hal</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display: flex; gap: 6px;">
                <button type="submit" class="tombol tombol-utama tombol-kecil" style="flex: 1;">Filter</button>
                <a href="<?= site_url('admin/umkm') ?>" class="tombol tombol-netral tombol-kecil">Reset</a>
            </div>
        </div>
    </form>

    <!-- Tabel Data UMKM -->
    <div style="overflow-x: auto;">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px; text-align: center;">No</th>
                    <th style="width: 68px;">Foto</th>
                    <th>Nama Usaha &amp; Produk</th>
                    <th>Pemilik &amp; Kontak</th>
                    <th>Dusun</th>
                    <th>Izin &amp; Harga</th>
                    <th>Status &amp; Publikasi</th>
                    <th style="width: 190px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarUmkm)) : ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 28px; color: #64748b;">
                            Belum ada data UMKM yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                <?php else : ?>
                    <?php $no = (($halamanAktif - 1) * $perPage) + 1; ?>
                    <?php foreach ($daftarUmkm as $u) : ?>
                        <?php
                        $adaFoto = ! empty($u['foto_usaha']) && is_file(FCPATH . 'uploads/umkm/' . basename($u['foto_usaha']));
                        $urlFoto = $adaFoto ? base_url('uploads/umkm/' . basename($u['foto_usaha'])) : '';

                        $hpBersih = preg_replace('/[^0-9]/', '', (string) ($u['no_hp'] ?? ''));
                        if (str_starts_with($hpBersih, '0')) {
                            $hpWa = '62' . substr($hpBersih, 1);
                        } elseif (str_starts_with($hpBersih, '8')) {
                            $hpWa = '62' . $hpBersih;
                        } else {
                            $hpWa = $hpBersih;
                        }

                        $payloadDetail = [
                            'nama_usaha'     => (string) ($u['nama_usaha'] ?? '-'),
                            'kategori_usaha' => (string) ($u['kategori_usaha'] ?? '-'),
                            'nama_pemilik'   => (string) ($u['nama_pemilik'] ?? '-'),
                            'nik_pemilik'    => (string) ($u['nik_pemilik'] ?? '-'),
                            'no_hp'          => (string) ($u['no_hp'] ?? '-'),
                            'wa_url'         => strlen($hpWa) >= 10 ? ('https://wa.me/' . $hpWa) : '',
                            'nama_dusun'     => ! empty($u['nama_dusun']) ? ('Dusun ' . $u['nama_dusun']) : '-',
                            'alamat_usaha'   => (string) ($u['alamat_usaha'] ?? '-'),
                            'produk_utama'   => (string) ($u['produk_utama'] ?? '-'),
                            'kisaran_harga'  => (string) ($u['kisaran_harga'] ?? '-'),
                            'izin_usaha'     => (string) ($u['izin_usaha'] ?: 'Belum Ada'),
                            'deskripsi'      => (string) ($u['deskripsi'] ?? '-'),
                            'status'         => strtoupper((string) ($u['status'] ?? 'AKTIF')),
                            'tampil_publik'  => ! empty($u['tampil_publik']) ? 'Ya (Tayang di Portal Publik)' : 'Tidak (Disembunyikan)',
                            'foto_url'       => $urlFoto,
                            'created_at'     => ! empty($u['created_at']) ? date('d/m/Y H:i', strtotime((string) $u['created_at'])) : '-',
                        ];
                        ?>
                        <tr>
                            <td style="text-align: center;"><?= $no++ ?></td>
                            <td>
                                <?php if ($adaFoto) : ?>
                                    <img
                                        src="<?= esc($urlFoto) ?>"
                                        alt="<?= esc($u['nama_usaha']) ?>"
                                        style="width: 52px; height: 52px; object-fit: cover; border-radius: 8px; border: 1px solid #cbd5e1;"
                                    >
                                <?php else : ?>
                                    <div style="width: 52px; height: 52px; border-radius: 8px; background: #f1f5f9; border: 1px dashed #cbd5e1; display: flex; align-items: center; justify-content: center; font-size: 10px; color: #64748b; text-align: center;">
                                        Tanpa Foto
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: #0f172a; font-size: 13.5px;"><?= esc($u['nama_usaha']) ?></div>
                                <div style="display: inline-block; font-size: 11px; font-weight: 600; color: #0f766e; background: #f0fdfa; border: 1px solid #99f6e4; padding: 1px 7px; border-radius: 999px; margin-top: 3px;">
                                    <?= esc($u['kategori_usaha']) ?>
                                </div>
                                <?php if (! empty($u['produk_utama'])) : ?>
                                    <div style="font-size: 12px; color: #475569; margin-top: 4px;">Produk: <?= esc($u['produk_utama']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: #1e293b;"><?= esc($u['nama_pemilik']) ?></div>
                                <?php if (! empty($u['nik_pemilik'])) : ?>
                                    <div style="font-size: 11.5px; color: #64748b;">NIK: <?= esc($u['nik_pemilik']) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($u['no_hp'])) : ?>
                                    <div style="font-size: 11.5px; color: #0369a1; margin-top: 2px;">
                                        HP/WA: <?= esc($u['no_hp']) ?>
                                        <?php if ($payloadDetail['wa_url'] !== '') : ?>
                                            <a href="<?= esc($payloadDetail['wa_url']) ?>" target="_blank" rel="noopener" style="margin-left: 4px; font-weight: 700; color: #15803d; text-decoration: underline;">Chat</a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?= ! empty($u['nama_dusun']) ? 'Dusun ' . esc($u['nama_dusun']) : '-' ?></td>
                            <td>
                                <div style="font-size: 12px; font-weight: 600; color: #334155;">
                                    Izin: <?= esc($u['izin_usaha'] ?: 'Belum Ada') ?>
                                </div>
                                <?php if (! empty($u['kisaran_harga'])) : ?>
                                    <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;"><?= esc($u['kisaran_harga']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; align-items: flex-start; gap: 4px;">
                                    <?php if ($bisaKelola) : ?>
                                        <form method="post" action="<?= site_url('admin/umkm/toggle-status/' . (int) $u['id']) ?>" style="margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="redirect_query" value="<?= esc($querySaatIni) ?>">
                                            <?php if (($u['status'] ?? '') === 'aktif') : ?>
                                                <button type="submit" title="Klik untuk ubah ke Nonaktif" style="border: none; cursor: pointer; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #dcfce7; color: #166534;">
                                                    Aktif
                                                </button>
                                            <?php else : ?>
                                                <button type="submit" title="Klik untuk aktifkan kembali" style="border: none; cursor: pointer; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: #fee2e2; color: #991b1b;">
                                                    Nonaktif
                                                </button>
                                            <?php endif; ?>
                                        </form>

                                        <form method="post" action="<?= site_url('admin/umkm/toggle-publik/' . (int) $u['id']) ?>" style="margin: 0;">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="redirect_query" value="<?= esc($querySaatIni) ?>">
                                            <?php if (! empty($u['tampil_publik'])) : ?>
                                                <button type="submit" title="Klik untuk sembunyikan dari portal publik" style="border: 1px solid #99f6e4; cursor: pointer; padding: 1px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 600; background: #f0fdfa; color: #0f766e;">
                                                    Tayang Publik
                                                </button>
                                            <?php else : ?>
                                                <button type="submit" title="Klik untuk tampilkan di portal publik" style="border: 1px solid #cbd5e1; cursor: pointer; padding: 1px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 600; background: #f8fafc; color: #64748b;">
                                                    Tersembunyi
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else : ?>
                                        <span style="display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700; background: <?= ($u['status'] ?? '') === 'aktif' ? '#dcfce7; color: #166534' : '#fee2e2; color: #991b1b' ?>;">
                                            <?= ($u['status'] ?? '') === 'aktif' ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 5px; justify-content: flex-end; flex-wrap: wrap;">
                                    <button
                                        type="button"
                                        class="tombol tombol-netral tombol-kecil btn-detail-umkm"
                                        data-detail="<?= esc(json_encode($payloadDetail, JSON_UNESCAPED_UNICODE)) ?>"
                                    >
                                        Detail
                                    </button>
                                    <?php if ($bisaKelola) : ?>
                                        <a href="<?= site_url('admin/umkm/ubah/' . (int) $u['id']) ?>" class="tombol tombol-garis tombol-kecil">Ubah</a>
                                        <form
                                            method="post"
                                            action="<?= site_url('admin/umkm/hapus/' . (int) $u['id']) ?>"
                                            data-judul="Hapus Data UMKM"
                                            data-konfirmasi="Apakah Anda yakin ingin menghapus data UMKM <?= esc($u['nama_usaha']) ?>?"
                                            data-bahaya
                                            style="display: inline;"
                                        >
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginasi -->
    <?php if ($totalHalaman > 1) : ?>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--warna-batas);">
            <div style="font-size: 12.5px; color: #64748b;">
                Menampilkan halaman <strong><?= $halamanAktif ?></strong> dari <strong><?= $totalHalaman ?></strong> (Total <?= $totalData ?> UMKM)
            </div>
            <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                <?php for ($p = 1; $p <= $totalHalaman; $p++) : ?>
                    <?php
                    $queryParams = array_merge($_GET, ['page' => $p]);
                    $urlPage     = site_url('admin/umkm') . '?' . http_build_query($queryParams);
                    ?>
                    <a href="<?= esc($urlPage) ?>" class="tombol tombol-kecil <?= $p === $halamanAktif ? 'tombol-utama' : 'tombol-netral' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Detail UMKM -->
<div id="modalDetailUmkm" style="display: none; position: fixed; inset: 0; z-index: 999; background: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 14px; width: 100%; max-width: 620px; max-height: 92vh; overflow-y: auto; box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28);">
        <div style="padding: 15px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div id="detJudulUsaha" style="font-weight: 700; font-size: 16px; color: #0f172a;">Detail UMKM</div>
                <div id="detKategoriUsaha" style="font-size: 12px; font-weight: 600; color: #0f766e; margin-top: 2px;">-</div>
            </div>
            <button type="button" id="btnTutupModalDetailUmkm" style="background: none; border: none; font-size: 22px; line-height: 1; cursor: pointer; color: #64748b;">&times;</button>
        </div>

        <div style="padding: 18px 20px;">
            <div id="detFotoWrap" style="display: none; margin-bottom: 14px; text-align: center; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px;">
                <img id="detFotoImg" src="" alt="Foto UMKM" style="max-height: 220px; max-width: 100%; border-radius: 8px; object-fit: contain;">
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; font-size: 13px; margin-bottom: 14px;">
                <div style="background: #f8fafc; padding: 10px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Pemilik Usaha</div>
                    <div id="detPemilik" style="font-weight: 700; color: #0f172a; margin-top: 2px;">-</div>
                    <div id="detNik" style="font-size: 12px; color: #475569; margin-top: 2px;">NIK: -</div>
                </div>

                <div style="background: #f8fafc; padding: 10px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Kontak &amp; Wilayah</div>
                    <div id="detHp" style="font-weight: 600; color: #0f172a; margin-top: 2px;">HP/WA: -</div>
                    <div id="detDusun" style="font-size: 12px; color: #475569; margin-top: 2px;">-</div>
                </div>

                <div style="background: #f8fafc; padding: 10px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Legalitas &amp; Harga</div>
                    <div id="detIzin" style="font-weight: 600; color: #0f172a; margin-top: 2px;">Izin: -</div>
                    <div id="detHarga" style="font-size: 12px; color: #475569; margin-top: 2px;">Harga: -</div>
                </div>

                <div style="background: #f8fafc; padding: 10px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                    <div style="font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase;">Status &amp; Publikasi</div>
                    <div id="detStatus" style="font-weight: 700; color: #0f766e; margin-top: 2px;">-</div>
                    <div id="detPublik" style="font-size: 12px; color: #475569; margin-top: 2px;">-</div>
                </div>
            </div>

            <div style="font-size: 13px; margin-bottom: 10px;">
                <div style="font-weight: 700; color: #334155;">Produk / Layanan Utama:</div>
                <div id="detProduk" style="color: #475569; margin-top: 2px;">-</div>
            </div>

            <div style="font-size: 13px; margin-bottom: 10px;">
                <div style="font-weight: 700; color: #334155;">Alamat Lokasi Usaha:</div>
                <div id="detAlamat" style="color: #475569; margin-top: 2px;">-</div>
            </div>

            <div style="font-size: 13px;">
                <div style="font-weight: 700; color: #334155;">Deskripsi Usaha:</div>
                <div id="detDeskripsi" style="color: #475569; margin-top: 2px; white-space: pre-line;">-</div>
            </div>
        </div>

        <div style="padding: 12px 20px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; gap: 8px;">
            <a id="detBtnWa" href="#" target="_blank" rel="noopener" class="tombol tombol-utama tombol-kecil" style="display: none; background: #16a34a;">
                Hubungi via WhatsApp
            </a>
            <button type="button" id="btnBatalModalDetailUmkm" class="tombol tombol-netral tombol-kecil" style="margin-left: auto;">Tutup</button>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('modalDetailUmkm');
    if (!modal) return;

    document.querySelectorAll('.btn-detail-umkm').forEach(function (btn) {
        btn.addEventListener('click', function () {
            let d = {};
            try { d = JSON.parse(this.dataset.detail || '{}'); } catch (e) {}

            document.getElementById('detJudulUsaha').textContent    = d.nama_usaha || '-';
            document.getElementById('detKategoriUsaha').textContent = d.kategori_usaha || '-';
            document.getElementById('detPemilik').textContent       = d.nama_pemilik || '-';
            document.getElementById('detNik').textContent           = 'NIK: ' + (d.nik_pemilik || '-');
            document.getElementById('detHp').textContent            = 'HP/WA: ' + (d.no_hp || '-');
            document.getElementById('detDusun').textContent         = d.nama_dusun || '-';
            document.getElementById('detIzin').textContent          = 'Izin: ' + (d.izin_usaha || 'Belum Ada');
            document.getElementById('detHarga').textContent         = 'Harga: ' + (d.kisaran_harga || '-');
            document.getElementById('detStatus').textContent        = 'Status: ' + (d.status || '-');
            document.getElementById('detPublik').textContent        = 'Publikasi: ' + (d.tampil_publik || '-');
            document.getElementById('detProduk').textContent        = d.produk_utama || '-';
            document.getElementById('detAlamat').textContent        = d.alamat_usaha || '-';
            document.getElementById('detDeskripsi').textContent     = d.deskripsi || '-';

            const fotoWrap = document.getElementById('detFotoWrap');
            const fotoImg  = document.getElementById('detFotoImg');
            if (d.foto_url) {
                fotoImg.src = d.foto_url;
                fotoWrap.style.display = 'block';
            } else {
                fotoImg.src = '';
                fotoWrap.style.display = 'none';
            }

            const btnWa = document.getElementById('detBtnWa');
            if (d.wa_url) {
                btnWa.href = d.wa_url;
                btnWa.style.display = 'inline-flex';
            } else {
                btnWa.style.display = 'none';
            }

            modal.style.display = 'flex';
        });
    });

    function tutupModal() {
        modal.style.display = 'none';
    }

    document.getElementById('btnTutupModalDetailUmkm')?.addEventListener('click', tutupModal);
    document.getElementById('btnBatalModalDetailUmkm')?.addEventListener('click', tutupModal);
    modal.addEventListener('click', function (e) {
        if (e.target === modal) tutupModal();
    });
})();
</script>

<?= $this->endSection() ?>
