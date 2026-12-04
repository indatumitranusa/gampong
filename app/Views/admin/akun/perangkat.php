<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan   = esc($sebutanDesa ?? 'Gampong');
$edit      = $akunEdit ?? null;
$hakEdit   = is_array($edit['hak_akses_arr'] ?? null) ? $edit['hak_akses_arr'] : [];
$bolehForm = ($edit && ! empty($bolehUbah)) || (! $edit && ! empty($bolehTambah));

// Pastikan modul Berita & PPID selalu tersedia pada grup Pelayanan & Program tanpa merusak kamus modul yang ada
$grupModulTampil = is_array($grupModul ?? null) ? $grupModul : [];
if (! isset($grupModulTampil['Pelayanan & Program']) || ! is_array($grupModulTampil['Pelayanan & Program'])) {
    $grupModulTampil['Pelayanan & Program'] = [];
}
if (! isset($grupModulTampil['Pelayanan & Program']['berita'])) {
    $grupModulTampil['Pelayanan & Program']['berita'] = [
        'nama' => 'Berita',
        'aksi' => [
            'lihat'  => 'Lihat',
            'tambah' => 'Tambah',
            'ubah'   => 'Ubah',
            'hapus'  => 'Hapus',
            'kelola' => 'Kelola',
        ],
    ];
}
if (! isset($grupModulTampil['Pelayanan & Program']['ppid'])) {
    $grupModulTampil['Pelayanan & Program']['ppid'] = [
        'nama' => 'PPID (Informasi Publik)',
        'aksi' => [
            'lihat'  => 'Lihat',
            'tambah' => 'Tambah',
            'ubah'   => 'Ubah',
            'hapus'  => 'Hapus',
            'kelola' => 'Kelola',
        ],
    ];
}
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Pengelolaan akun login panel administrasi serta pembatasan hak akses granular per modul dan wilayah dusun
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/perangkat') ?>" class="tombol tombol-garis tombol-kecil">
            Struktur Perangkat
        </a>
        <?php if (punya_akses_modul('akun_warga')): ?>
            <a href="<?= site_url('admin/akun-warga') ?>" class="tombol tombol-garis tombol-kecil">
                Kelola Akun Warga
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_akun'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Akun Perangkat</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['akun_aktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Akun Status Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['akun_wilayah'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Terikat Wilayah Dusun</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6z"/><path d="M9 3v15"/><path d="M15 6v15"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['akun_nonaktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Akun Nonaktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6"/><path d="M9 9l6 6"/></svg>
            </span>
        </div>
    </div>
</div>

<?php if ($bolehForm): ?>
    <div class="kartu" style="margin-bottom: 20px;">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">
                    <?= $edit ? 'Ubah Akun & Hak Akses: ' . esc($edit['nama_lengkap']) : 'Buat Akun Perangkat / Lembaga Baru' ?>
                </div>
                <div class="kartu-sub">
                    Gunakan pencarian otomatis dari Struktur Perangkat atau atur paket hak akses sesuai tugas pengguna
                </div>
            </div>
            <?php if ($edit): ?>
                <a href="<?= site_url('admin/akun-perangkat') ?>" class="tombol tombol-netral tombol-kecil">
                    Batal Ubah
                </a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= site_url('admin/akun-perangkat/simpan') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

            <div style="margin-bottom: 16px; padding: 12px 14px; background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: var(--radius-sedang);">
                <label for="cariSumberAkun" class="form-label" style="color: var(--warna-utama-gelap);">
                    Tarik Otomatis dari Struktur Perangkat / Penduduk (Ketik Nama, Jabatan, atau NIK)
                </label>
                <div style="position: relative;">
                    <input
                        type="text"
                        id="cariSumberAkun"
                        placeholder="Ketik minimal 2 huruf nama atau angka NIK..."
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                    <div
                        id="hasilCariSumberAkun"
                        style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: var(--bayangan-sedang); max-height: 230px; overflow-y: auto; z-index: 60;"
                    ></div>
                </div>
            </div>

            <div class="grid-3">
                <div class="form-grup">
                    <label for="inputNamaAkun" class="form-label">Nama Lengkap &amp; Gelar <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNamaAkun"
                        name="nama_lengkap"
                        value="<?= esc(old('nama_lengkap', $edit['nama_lengkap'] ?? '')) ?>"
                        placeholder="Nama lengkap pemegang akun"
                        class="form-kontrol input-nama-gelar"
                        required
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputJabatanAkun" class="form-label">Jabatan / Peran <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputJabatanAkun"
                        name="jabatan"
                        value="<?= esc(old('jabatan', $edit['jabatan'] ?? '')) ?>"
                        placeholder="Contoh: Sekretaris Gampong, Kader Posyandu, TPG"
                        class="form-kontrol"
                        required
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputNikAkun" class="form-label">NIK Pemegang Akun (Opsional)</label>
                    <input
                        type="text"
                        id="inputNikAkun"
                        name="nik"
                        value="<?= esc(old('nik', $edit['nik'] ?? '')) ?>"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit NIK"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>
            </div>

            <div class="grid-4">
                <div class="form-grup">
                    <label for="inputUsernameAkun" class="form-label">Username Login <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputUsernameAkun"
                        name="username"
                        value="<?= esc(old('username', $edit['username'] ?? '')) ?>"
                        maxlength="40"
                        placeholder="huruf.kecil / angka"
                        class="form-kontrol"
                        data-no-format
                        required
                        autocomplete="new-username"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputPasswordAkun" class="form-label">
                        Kata Sandi <?= $edit ? '(Kosongkan jika tetap)' : '<span style="color: var(--warna-bahaya);">*</span>' ?>
                    </label>
                    <input
                        type="password"
                        id="inputPasswordAkun"
                        name="password"
                        placeholder="<?= $edit ? 'Isi jika ingin mengganti sandi' : 'Minimal 6 karakter' ?>"
                        class="form-kontrol"
                        data-no-format
                        <?= $edit ? '' : 'required' ?>
                        autocomplete="new-password"
                    >
                </div>

                <div class="form-grup">
                    <label for="selectDusunAkun" class="form-label">Batasan Wilayah Dusun</label>
                    <?php $dusunVal = (int) old('id_dusun', (string) ($edit['id_dusun'] ?? 0)); ?>
                    <select id="selectDusunAkun" name="id_dusun" class="form-kontrol">
                        <option value="0">Semua Wilayah <?= $sebutan ?> (Tingkat Gampong)</option>
                        <?php foreach (($daftarDusun ?? []) as $dsn): ?>
                            <option value="<?= (int) $dsn['id'] ?>" <?= $dusunVal === (int) $dsn['id'] ? 'selected' : '' ?>>
                                Khusus <?= esc($dsn['nama_dusun']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="selectStatusAkun" class="form-label">Status Akun</label>
                    <?php $statusVal = (string) old('status_aktif', (string) ($edit['status_aktif'] ?? '1')); ?>
                    <select id="selectStatusAkun" name="status_aktif" class="form-kontrol">
                        <option value="1" <?= $statusVal === '1' ? 'selected' : '' ?>>Aktif (Bisa Masuk)</option>
                        <option value="0" <?= $statusVal === '0' ? 'selected' : '' ?>>Nonaktif (Diblokir)</option>
                    </select>
                </div>
            </div>

            <div style="margin-top: 8px; margin-bottom: 16px; border: 1px solid var(--warna-batas); border-radius: var(--radius-sedang); overflow: hidden;">
                <div style="padding: 12px 14px; background: #f8fafc; border-bottom: 1px solid var(--warna-batas); display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
                    <div>
                        <div style="font-weight: 700; font-size: 13.5px; color: var(--warna-teks);">Konfigurasi Matriks Hak Akses Modul</div>
                        <div style="font-size: 12px; color: var(--warna-redup);">Pilih paket jabatan cepat atau centang izin aksi per modul secara spesifik</div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                        <select id="selectPresetOtoritas" class="form-kontrol" style="width: auto; height: 34px; font-size: 12.5px;">
                            <option value="">-- Terapkan Paket Jabatan --</option>
                            <?php foreach (($presetOtoritas ?? []) as $kodePreset => $infoPreset): ?>
                                <option value="<?= esc((string) $kodePreset) ?>"><?= esc((string) ($infoPreset['label'] ?? $kodePreset)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" id="btnCentangSemuaAkses" class="tombol tombol-garis tombol-kecil">Pilih Semua</button>
                        <button type="button" id="btnKosongkanAkses" class="tombol tombol-netral tombol-kecil">Kosongkan</button>
                    </div>
                </div>

                <div style="padding: 14px; display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 14px;">
                    <?php foreach ($grupModulTampil as $namaGrup => $daftarModul): ?>
                        <?php if (! is_array($daftarModul) || empty($daftarModul)) continue; ?>
                        <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #ffffff;">
                            <div style="font-weight: 700; font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.03em; color: var(--warna-utama-gelap); padding-bottom: 8px; margin-bottom: 10px; border-bottom: 1px solid #f1f5f9;">
                                <?= esc((string) $namaGrup) ?>
                            </div>

                            <?php foreach ($daftarModul as $kodeModul => $meta): ?>
                                <?php
                                $namaModulTampil = is_array($meta)
                                    ? ($meta['nama'] ?? ($meta['label'] ?? ucwords(str_replace('_', ' ', (string) $kodeModul))))
                                    : ucwords(str_replace('_', ' ', (string) $kodeModul));
                                $daftarAksiModul = is_array($meta['aksi'] ?? null) ? $meta['aksi'] : [];
                                ?>
                                <div style="margin-bottom: 11px; padding-bottom: 9px; border-bottom: 1px dashed #f1f5f9;">
                                    <div style="font-weight: 600; font-size: 13px; color: var(--warna-teks); margin-bottom: 5px;">
                                        <?= esc((string) $namaModulTampil) ?>
                                    </div>
                                    <div style="display: flex; flex-wrap: wrap; gap: 6px 12px;">
                                        <?php foreach ($daftarAksiModul as $kodeAksi => $labelAksi): ?>
                                            <?php
                                            $oldAkses = old('hak_akses');
                                            $tercentang = is_array($oldAkses)
                                                ? ! empty($oldAkses[$kodeModul][$kodeAksi])
                                                : ! empty($hakEdit[$kodeModul][$kodeAksi]);
                                            ?>
                                            <label style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: var(--warna-teks-sekunder); cursor: pointer; user-select: none;">
                                                <input
                                                    type="checkbox"
                                                    class="cb-hak-akses"
                                                    data-modul="<?= esc((string) $kodeModul) ?>"
                                                    data-aksi="<?= esc((string) $kodeAksi) ?>"
                                                    name="hak_akses[<?= esc((string) $kodeModul) ?>][<?= esc((string) $kodeAksi) ?>]"
                                                    value="1"
                                                    <?= $tercentang ? 'checked' : '' ?>
                                                >
                                                <span><?= esc((string) $labelAksi) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grup-tombol" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
                <?php if ($edit): ?>
                    <a href="<?= site_url('admin/akun-perangkat') ?>" class="tombol tombol-netral">Batal</a>
                <?php endif; ?>
                <button type="submit" class="tombol tombol-utama">
                    <?= $edit ? 'Simpan Perubahan Akun' : 'Buat Akun Perangkat' ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar Akun Pengguna Administrasi</div>
            <div class="kartu-sub">Setiap akun hanya dapat mengakses menu dan wilayah sesuai izin yang ditetapkan</div>
        </div>

        <form method="get" action="<?= site_url('admin/akun-perangkat') ?>" autocomplete="off" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
            <select name="status" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Status Aktif</option>
                <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>

            <input
                type="text"
                name="q"
                value="<?= esc($kataKunci) ?>"
                placeholder="Cari nama, username, jabatan..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; min-width: 200px; height: 38px;"
            >
            <button type="submit" class="tombol tombol-garis tombol-kecil" style="height: 38px; white-space: nowrap;">Filter</button>
            <?php if ($filterStatus !== 'semua' || $kataKunci !== ''): ?>
                <a href="<?= site_url('admin/akun-perangkat') ?>" class="tombol tombol-netral tombol-kecil" style="height: 38px; white-space: nowrap;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th>Nama Pemegang &amp; Jabatan</th>
                    <th>Username &amp; Cakupan</th>
                    <th>Ringkasan Otoritas</th>
                    <th>Login Terakhir</th>
                    <th style="width: 105px;">Status</th>
                    <?php if (! empty($bolehUbah) || ! empty($bolehHapus)): ?>
                        <th style="width: 155px; text-align: right;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarAkun)): ?>
                    <tr>
                        <td colspan="<?= (! empty($bolehUbah) || ! empty($bolehHapus)) ? 7 : 6 ?>" style="text-align: center; padding: 28px 16px; color: var(--warna-redup);">
                            Belum ada akun perangkat yang sesuai dengan filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarAkun as $i => $ak): ?>
                        <?php
                        $isAktif       = (int) ($ak['status_aktif'] ?? 0) === 1;
                        $isAkunSuper   = (int) ($ak['super_admin'] ?? 0) === 1;
                        $isDiriSendiri = (int) ($ak['id'] ?? 0) === (int) ($idLoginSekarang ?? 0);
                        $sedangDiubah  = $edit && (int) ($ak['id'] ?? 0) === (int) ($edit['id'] ?? 0);

                        $aksesRow    = json_decode((string) ($ak['hak_akses'] ?? ''), true);
                        $jumlahModul = 0;
                        $jumlahIzin  = 0;
                        if (is_array($aksesRow)) {
                            foreach ($aksesRow as $aksiMap) {
                                if (is_array($aksiMap) && ! empty(array_filter($aksiMap))) {
                                    $jumlahModul++;
                                    $jumlahIzin += count(array_filter($aksiMap));
                                }
                            }
                        }

                        $loginTerakhir = ! empty($ak['terakhir_login'])
                            ? date('d/m/Y H:i', strtotime((string) $ak['terakhir_login']))
                            : 'Belum pernah';
                        ?>
                        <tr style="<?= $sedangDiubah ? 'background: var(--warna-utama-lembut);' : '' ?>">
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks);">
                                    <?= esc($ak['nama_lengkap']) ?>
                                    <?php if ($isDiriSendiri): ?>
                                        <span class="lencana lencana-hijau" style="margin-left: 4px;">Akun Anda</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= esc($ak['jabatan']) ?>
                                    <?= ! empty($ak['nik']) ? ' &bull; NIK: ' . esc($ak['nik']) : '' ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 600; font-size: 13px; color: var(--warna-teks);">
                                    <?= esc($ak['username']) ?>
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= ! empty($ak['nama_dusun']) ? 'Wilayah: ' . esc($ak['nama_dusun']) : 'Seluruh ' . $sebutan ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($isAkunSuper): ?>
                                    <span class="lencana lencana-hijau">Akses Penuh Sistem</span>
                                <?php else: ?>
                                    <div style="font-size: 13px; font-weight: 600; color: var(--warna-teks-sekunder);">
                                        <?= $jumlahModul ?> Modul &bull; <?= $jumlahIzin ?> Izin Aksi
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="font-size: 12.5px; color: var(--warna-redup);">
                                <?= esc($loginTerakhir) ?>
                            </td>
                            <td>
                                <?php if (! empty($bolehUbah) && ! $isDiriSendiri && ! $isAkunSuper): ?>
                                    <form method="post" action="<?= site_url('admin/akun-perangkat/toggle-status/' . (int) $ak['id']) ?>" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="lencana <?= $isAktif ? 'lencana-hijau' : 'lencana-abu' ?>" style="border: none; cursor: pointer;" title="Klik untuk ubah status aktif">
                                            <?= $isAktif ? 'Aktif' : 'Nonaktif' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="lencana <?= $isAktif ? 'lencana-hijau' : 'lencana-abu' ?>">
                                        <?= $isAktif ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <?php if (! empty($bolehUbah) || ! empty($bolehHapus)): ?>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="grup-tombol" style="justify-content: flex-end;">
                                        <?php if (! empty($bolehUbah)): ?>
                                            <a href="<?= site_url('admin/akun-perangkat?ubah=' . (int) $ak['id']) ?>" class="tombol <?= $sedangDiubah ? 'tombol-utama' : 'tombol-garis' ?> tombol-kecil">
                                                <?= $sedangDiubah ? 'Sedang Diubah' : 'Ubah' ?>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (! empty($bolehHapus) && ! $isDiriSendiri && ! $isAkunSuper): ?>
                                            <form
                                                method="post"
                                                action="<?= site_url('admin/akun-perangkat/hapus/' . (int) $ak['id']) ?>"
                                                style="display: inline;"
                                                data-judul="Hapus Akun Perangkat"
                                                data-konfirmasi="Hapus akun <?= esc($ak['nama_lengkap']) ?> (<?= esc($ak['username']) ?>)?"
                                                data-bahaya
                                            >
                                                <?= csrf_field() ?>
                                                <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    function initFormAkunPerangkat() {
        const inputCari     = document.getElementById('cariSumberAkun');
        const boxHasil      = document.getElementById('hasilCariSumberAkun');
        const inputNama     = document.getElementById('inputNamaAkun');
        const inputJabatan  = document.getElementById('inputJabatanAkun');
        const inputNik      = document.getElementById('inputNikAkun');
        const inputUsername = document.getElementById('inputUsernameAkun');
        const selectDusun   = document.getElementById('selectDusunAkun');
        const selectPreset  = document.getElementById('selectPresetOtoritas');
        const btnSemua      = document.getElementById('btnCentangSemuaAkses');
        const btnKosong     = document.getElementById('btnKosongkanAkses');

        const urlCari        = <?= json_encode(site_url('admin/akun-perangkat/cari-sumber')) ?>;
        const presetData     = <?= json_encode($presetOtoritas ?? []) ?>;
        const semuaCheckbox  = document.querySelectorAll('.cb-hak-akses');

        function terapkanPreset(kodePreset) {
            if (!kodePreset || !presetData[kodePreset]) return;
            const petaAkses = presetData[kodePreset].akses || {};
            semuaCheckbox.forEach(function (cb) {
                const mod  = cb.getAttribute('data-modul') || '';
                const aksi = cb.getAttribute('data-aksi') || '';
                cb.checked = Boolean(petaAkses[mod] && petaAkses[mod][aksi]);
            });
        }

        if (selectPreset && selectPreset.dataset.terpasang !== '1') {
            selectPreset.dataset.terpasang = '1';
            selectPreset.addEventListener('change', function () {
                terapkanPreset(this.value);
            });
        }

        if (btnSemua && btnSemua.dataset.terpasang !== '1') {
            btnSemua.dataset.terpasang = '1';
            btnSemua.addEventListener('click', function () {
                semuaCheckbox.forEach(function (cb) { cb.checked = true; });
            });
        }

        if (btnKosong && btnKosong.dataset.terpasang !== '1') {
            btnKosong.dataset.terpasang = '1';
            btnKosong.addEventListener('click', function () {
                semuaCheckbox.forEach(function (cb) { cb.checked = false; });
                if (selectPreset) selectPreset.value = '';
            });
        }

        if (inputNik && inputNik.dataset.terpasang !== '1') {
            inputNik.dataset.terpasang = '1';
            inputNik.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 16);
            });
        }

        if (inputUsername && inputUsername.dataset.terpasang !== '1') {
            inputUsername.dataset.terpasang = '1';
            inputUsername.addEventListener('input', function () {
                this.value = this.value.toLowerCase().replace(/[^a-z0-9._]/g, '').slice(0, 40);
            });
        }

        if (!inputCari || inputCari.dataset.terpasang === '1') {
            return;
        }
        inputCari.dataset.terpasang = '1';

        let timerCari = null;
        function tutupHasil() {
            if (boxHasil) {
                boxHasil.style.display = 'none';
                boxHasil.innerHTML     = '';
            }
        }

        inputCari.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(timerCari);
            if (q.length < 2) {
                tutupHasil();
                return;
            }

            timerCari = setTimeout(function () {
                fetch(urlCari + '?q=' + encodeURIComponent(q), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    const list = Array.isArray(res.hasil) ? res.hasil : [];
                    boxHasil.innerHTML = '';

                    if (list.length === 0) {
                        const kosong = document.createElement('div');
                        kosong.style.padding  = '10px 12px';
                        kosong.style.fontSize = '13px';
                        kosong.style.color    = '#64748b';
                        kosong.textContent    = 'Data perangkat / penduduk tidak ditemukan.';
                        boxHasil.appendChild(kosong);
                        boxHasil.style.display = 'block';
                        return;
                    }

                    list.forEach(function (item) {
                        const btn = document.createElement('button');
                        btn.type               = 'button';
                        btn.style.display      = 'block';
                        btn.style.width        = '100%';
                        btn.style.textAlign    = 'left';
                        btn.style.padding      = '9px 12px';
                        btn.style.background   = '#ffffff';
                        btn.style.border       = 'none';
                        btn.style.borderBottom = '1px solid #f1f5f9';
                        btn.style.cursor       = 'pointer';
                        btn.style.fontFamily   = 'inherit';

                        const atas = document.createElement('div');
                        atas.style.fontWeight = '600';
                        atas.style.fontSize   = '13.5px';
                        atas.style.color      = '#0f172a';
                        atas.textContent      = item.nama_lengkap + (item.jabatan ? ' — ' + item.jabatan : '');

                        const infoArr = [item.sumber];
                        if (item.nik) infoArr.push('NIK: ' + item.nik);
                        if (item.nama_dusun) infoArr.push(item.nama_dusun);

                        const bawah = document.createElement('div');
                        bawah.style.fontSize = '12px';
                        bawah.style.color    = '#64748b';
                        bawah.textContent    = infoArr.join(' • ');

                        btn.appendChild(atas);
                        btn.appendChild(bawah);

                        btn.addEventListener('click', function () {
                            if (inputNama && item.nama_lengkap) inputNama.value = item.nama_lengkap;
                            if (inputJabatan && item.jabatan) inputJabatan.value = item.jabatan;
                            if (inputNik && item.nik) inputNik.value = item.nik;
                            if (inputUsername && item.saran_username && inputUsername.value === '') {
                                inputUsername.value = item.saran_username;
                            }
                            if (selectDusun) {
                                selectDusun.value = String(item.id_dusun || 0);
                            }
                            if (selectPreset && item.saran_preset) {
                                selectPreset.value = item.saran_preset;
                                terapkanPreset(item.saran_preset);
                            }
                            inputCari.value = item.nama_lengkap + (item.nik ? ' (' + item.nik + ')' : '');
                            tutupHasil();
                        });

                        boxHasil.appendChild(btn);
                    });

                    boxHasil.style.display = 'block';
                })
                .catch(tutupHasil);
            }, 250);
        });

        document.addEventListener('click', function (e) {
            if (boxHasil && !boxHasil.contains(e.target) && e.target !== inputCari) {
                tutupHasil();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFormAkunPerangkat);
    } else {
        initFormAkunPerangkat();
    }
    document.addEventListener('pjax:complete', initFormAkunPerangkat);
})();
</script>
<?= $this->endSection() ?>
