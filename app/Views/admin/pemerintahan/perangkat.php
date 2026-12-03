<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutanDesa   = esc($konfig['sebutanDesa']);
$sebutanKadus  = esc($konfig['sebutanKadus']);
$aturan        = $konfig['aturan'];
$edit          = $perangkatEdit ?? null;

$tglLahirEdit = (! empty($edit['tanggal_lahir']) && $edit['tanggal_lahir'] !== '0000-00-00')
    ? date('d/m/Y', strtotime($edit['tanggal_lahir']))
    : '';
$tglSkEdit = (! empty($edit['tanggal_sk']) && $edit['tanggal_sk'] !== '0000-00-00')
    ? date('d/m/Y', strtotime($edit['tanggal_sk']))
    : '';

$labelKelompok = [
    'pimpinan'    => 'Pimpinan',
    'sekretariat' => 'Sekretariat',
    'kaur'        => 'Kepala Urusan (Kaur)',
    'kasi'        => 'Kepala Seksi (Kasi)',
    'kewilayahan' => 'Pelaksana Kewilayahan',
    'lembaga'     => 'Unsur Lembaga / Staf',
];

$kuotaKaurTerpenuhi = $ringkasan['kaur_aktif'] >= $aturan['min_kaur'] && $ringkasan['kaur_aktif'] <= $aturan['maks_kaur'];
$kuotaKasiTerpenuhi = $ringkasan['kasi_aktif'] >= $aturan['min_kasi'] && $ringkasan['kasi_aktif'] <= $aturan['maks_kasi'];
?>

<div class="flex-antara" style="margin-bottom: 16px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Struktur organisasi pemerintahan, penetapan SK perangkat, dan pengaturan kewenangan penanda tangan surat resmi
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/pengaturan-desa?tab=identitas') ?>" class="tombol tombol-garis tombol-kecil">
            Klasifikasi: <?= esc($aturan['nama_klasifikasi']) ?>
        </a>
        <a href="<?= site_url('admin/wilayah/kepala-wilayah') ?>" class="tombol tombol-garis tombol-kecil">
            Kelola <?= $sebutanKadus ?>
        </a>
    </div>
</div>

<div style="background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: var(--radius-sedang); padding: 12px 16px; margin-bottom: 18px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
    <div style="font-size: 13px; color: var(--warna-utama-gelap); line-height: 1.45;">
        <strong>Standar Susunan Organisasi (<?= esc($aturan['nama_klasifikasi']) ?>):</strong>
        <?= esc($aturan['keterangan']) ?>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
        <span class="lencana <?= $kuotaKaurTerpenuhi ? 'lencana-hijau' : 'lencana-kuning' ?>">
            Kaur Aktif: <?= (int) $ringkasan['kaur_aktif'] ?> / <?= (int) $aturan['maks_kaur'] ?>
        </span>
        <span class="lencana <?= $kuotaKasiTerpenuhi ? 'lencana-hijau' : 'lencana-kuning' ?>">
            Kasi Aktif: <?= (int) $ringkasan['kasi_aktif'] ?> / <?= (int) $aturan['maks_kasi'] ?>
        </span>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= (int) $ringkasan['total_aktif'] ?></div>
            <div class="kartu-stat-label">Total Unsur Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= (int) $ringkasan['kaur_aktif'] ?> &amp; <?= (int) $ringkasan['kasi_aktif'] ?></div>
            <div class="kartu-stat-label">Kaur &amp; Kasi Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10"/><path d="M7 12h6"/><path d="M7 16h8"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= (int) $ringkasan['kadus_aktif'] ?></div>
            <div class="kartu-stat-label"><?= $sebutanKadus ?> Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6z"/><path d="M9 3v15"/><path d="M15 6v15"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= (int) $ringkasan['ttd_aktif'] ?></div>
            <div class="kartu-stat-label">Penanda Tangan Surat</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </span>
        </div>
    </div>
</div>

<?php if (! empty($bolehKelola)): ?>
    <div class="kartu" style="margin-bottom: 20px;">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">
                    <?= $edit ? 'Ubah Data Perangkat: ' . esc($edit['nama_jabatan']) : 'Tetapkan / Tambah Perangkat & Unsur ' . $sebutanDesa ?>
                </div>
                <div class="kartu-sub">
                    Daftar pilihan jabatan Kasi dan Kaur menyesuaikan otomatis dengan klasifikasi <strong><?= esc($aturan['nama_klasifikasi']) ?></strong>
                </div>
            </div>
            <?php if ($edit): ?>
                <a href="<?= site_url('admin/perangkat') ?>" class="tombol tombol-netral tombol-kecil">
                    Batal Ubah
                </a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= site_url('admin/perangkat/simpan') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

            <div class="grid-3">
                <div class="form-grup">
                    <label for="selectKodeJabatan" class="form-label">Jabatan Struktur Organisasi <span style="color: var(--warna-bahaya);">*</span></label>
                    <?php $kodeTerpilih = (string) old('kode_jabatan', $edit['kode_jabatan'] ?? ''); ?>
                    <select id="selectKodeJabatan" name="kode_jabatan" class="form-kontrol" required>
                        <option value="">-- Pilih Jabatan --</option>
                        <optgroup label="Pimpinan &amp; Sekretariat">
                            <option value="keuchik" data-label="<?= esc($konfig['sebutanKades']) ?>" data-urutan="1" data-ttd="1" <?= $kodeTerpilih === 'keuchik' ? 'selected' : '' ?>>
                                <?= esc($konfig['sebutanKades']) ?>
                            </option>
                            <option value="sekdes" data-label="<?= esc($konfig['sebutanSekdes']) ?>" data-urutan="2" data-ttd="1" <?= $kodeTerpilih === 'sekdes' ? 'selected' : '' ?>>
                                <?= esc($konfig['sebutanSekdes']) ?>
                            </option>
                        </optgroup>

                        <optgroup label="Kepala Urusan (Kaur - Maks. <?= (int) $aturan['maks_kaur'] ?> Aktif)">
                            <?php foreach ($konfig['opsiKaur'] as $kode => $item): ?>
                                <option value="<?= esc($kode) ?>" data-label="<?= esc($item['label']) ?>" data-urutan="<?= (int) $item['urutan'] ?>" data-ttd="0" <?= $kodeTerpilih === $kode ? 'selected' : '' ?>>
                                    <?= esc($item['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>

                        <optgroup label="Kepala Seksi (Kasi - Maks. <?= (int) $aturan['maks_kasi'] ?> Aktif)">
                            <?php foreach ($konfig['opsiKasi'] as $kode => $item): ?>
                                <option value="<?= esc($kode) ?>" data-label="<?= esc($item['label']) ?>" data-urutan="<?= (int) $item['urutan'] ?>" data-ttd="0" <?= $kodeTerpilih === $kode ? 'selected' : '' ?>>
                                    <?= esc($item['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>

                        <optgroup label="Unsur Lembaga &amp; Staf <?= $sebutanDesa ?>">
                            <?php foreach ($konfig['opsiLembaga'] as $kode => $item): ?>
                                <option value="<?= esc($kode) ?>" data-label="<?= esc($item['label']) ?>" data-urutan="<?= (int) $item['urutan'] ?>" data-ttd="0" <?= $kodeTerpilih === $kode ? 'selected' : '' ?>>
                                    <?= esc($item['label']) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="inputNamaJabatan" class="form-label">Nama / Sebutan Jabatan Resmi</label>
                    <input
                        type="text"
                        id="inputNamaJabatan"
                        name="nama_jabatan"
                        value="<?= esc(old('nama_jabatan', $edit['nama_jabatan'] ?? '')) ?>"
                        placeholder="Otomatis terisi sesuai pilihan jabatan"
                        class="form-kontrol"
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="selectBisaTtd" class="form-label">Kewenangan Penanda Tangan Surat</label>
                    <?php $ttdVal = (string) old('bisa_ttd_surat', (string) ($edit['bisa_ttd_surat'] ?? '0')); ?>
                    <select id="selectBisaTtd" name="bisa_ttd_surat" class="form-kontrol">
                        <option value="1" <?= $ttdVal === '1' ? 'selected' : '' ?>>Ya, Muncul di Pilihan TTD Surat</option>
                        <option value="0" <?= $ttdVal === '0' ? 'selected' : '' ?>>Tidak (Hanya Struktur &amp; Laporan)</option>
                    </select>
                </div>
            </div>

            <div style="margin: 6px 0 16px; padding: 12px 14px; background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: var(--radius-sedang);">
                <label for="cariWargaPerangkat" class="form-label" style="color: var(--warna-utama-gelap);">
                    Isi Otomatis dari Database Penduduk (Ketik NIK atau Nama Lengkap)
                </label>
                <div style="position: relative;">
                    <input
                        type="text"
                        id="cariWargaPerangkat"
                        placeholder="Ketik minimal 2 huruf nama atau angka NIK warga..."
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                    <div
                        id="hasilCariPerangkat"
                        style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: var(--bayangan-sedang); max-height: 220px; overflow-y: auto; z-index: 60;"
                    ></div>
                </div>
            </div>

            <div class="grid-3">
                <div class="form-grup">
                    <label for="inputNikPerangkat" class="form-label">NIK (16 Digit) <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNikPerangkat"
                        name="nik"
                        value="<?= esc(old('nik', $edit['nik'] ?? '')) ?>"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="Ketik 16 digit NIK"
                        class="form-kontrol"
                        data-no-format
                        required
                        autocomplete="off"
                    >
                    <div id="statusNikPerangkat" style="display: none; font-size: 12px; margin-top: 5px; padding: 6px 10px; border-radius: 6px; line-height: 1.4;"></div>
                </div>

                <div class="form-grup">
                    <label for="inputNamaPerangkat" class="form-label">Nama Lengkap &amp; Gelar <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNamaPerangkat"
                        name="nama_lengkap"
                        value="<?= esc(old('nama_lengkap', $edit['nama_lengkap'] ?? '')) ?>"
                        placeholder="Nama lengkap beserta gelar resmi"
                        class="form-kontrol input-nama-gelar"
                        required
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputNipNiap" class="form-label">NIP / NIAP (Opsional)</label>
                    <input
                        type="text"
                        id="inputNipNiap"
                        name="nip_niap"
                        value="<?= esc(old('nip_niap', $edit['nip_niap'] ?? '')) ?>"
                        placeholder="Nomor Induk Perangkat / Pegawai"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>
            </div>

            <div class="grid-4">
                <div class="form-grup">
                    <label for="inputTempatLahir" class="form-label">Tempat Lahir</label>
                    <input
                        type="text"
                        id="inputTempatLahir"
                        name="tempat_lahir"
                        value="<?= esc(old('tempat_lahir', $edit['tempat_lahir'] ?? '')) ?>"
                        placeholder="Contoh: Idi"
                        class="form-kontrol"
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputTanggalLahir" class="form-label">Tanggal Lahir (dd/mm/yyyy)</label>
                    <input
                        type="text"
                        id="inputTanggalLahir"
                        name="tanggal_lahir"
                        value="<?= esc(old('tanggal_lahir', $tglLahirEdit)) ?>"
                        maxlength="10"
                        placeholder="dd/mm/yyyy"
                        class="form-kontrol input-tanggal-slash"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="selectJkPerangkat" class="form-label">Jenis Kelamin</label>
                    <?php $jkVal = (string) old('jenis_kelamin', $edit['jenis_kelamin'] ?? ''); ?>
                    <select id="selectJkPerangkat" name="jenis_kelamin" class="form-kontrol">
                        <option value="">-- Pilih --</option>
                        <option value="L" <?= $jkVal === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= $jkVal === 'P' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="selectPendidikan" class="form-label">Pendidikan Terakhir</label>
                    <?php
                    $pendVal  = (string) old('pendidikan_terakhir', $edit['pendidikan_terakhir'] ?? '');
                    $opsiPend = [
                        'Tidak / Belum Sekolah',
                        'Belum Tamat SD / Sederajat',
                        'SD / Sederajat',
                        'SMP / Sederajat',
                        'SMA / SMK / MA',
                        'D-I / D-II / D-III',
                        'D-IV / S-1',
                        'S-2',
                        'S-3',
                        'Dayah / Pesantren',
                    ];
                    if ($pendVal !== '' && ! in_array($pendVal, $opsiPend, true)) {
                        $opsiPend[] = $pendVal;
                    }
                    ?>
                    <select id="selectPendidikan" name="pendidikan_terakhir" class="form-kontrol">
                        <option value="">-- Pilih Pendidikan --</option>
                        <?php foreach ($opsiPend as $pd): ?>
                            <option value="<?= esc($pd) ?>" <?= $pendVal === $pd ? 'selected' : '' ?>><?= esc($pd) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-4">
                <div class="form-grup">
                    <label for="inputNomorSk" class="form-label">Nomor SK Pengangkatan</label>
                    <input
                        type="text"
                        id="inputNomorSk"
                        name="nomor_sk"
                        value="<?= esc(old('nomor_sk', $edit['nomor_sk'] ?? '')) ?>"
                        placeholder="Contoh: 141/05/SK/2026"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputTanggalSk" class="form-label">Tanggal SK (dd/mm/yyyy)</label>
                    <input
                        type="text"
                        id="inputTanggalSk"
                        name="tanggal_sk"
                        value="<?= esc(old('tanggal_sk', $tglSkEdit)) ?>"
                        maxlength="10"
                        placeholder="dd/mm/yyyy"
                        class="form-kontrol input-tanggal-slash"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputMasaJabatan" class="form-label">Masa Jabatan &amp; No. HP</label>
                    <div style="display: flex; gap: 8px;">
                        <input
                            type="text"
                            id="inputMasaJabatan"
                            name="masa_jabatan"
                            value="<?= esc(old('masa_jabatan', $edit['masa_jabatan'] ?? '')) ?>"
                            placeholder="2024 - 2030"
                            class="form-kontrol"
                            data-no-format
                            autocomplete="off"
                            style="width: 48%;"
                        >
                        <input
                            type="text"
                            id="inputHpPerangkat"
                            name="no_hp"
                            value="<?= esc(old('no_hp', $edit['no_hp'] ?? '')) ?>"
                            inputmode="tel"
                            placeholder="No. HP / WA"
                            class="form-kontrol"
                            data-no-format
                            autocomplete="off"
                            style="width: 52%;"
                        >
                    </div>
                </div>

                <div class="form-grup">
                    <label for="selectStatusAktif" class="form-label">Status &amp; Urutan Tampil</label>
                    <div style="display: flex; gap: 8px;">
                        <?php $aktifVal = (string) old('aktif', (string) ($edit['aktif'] ?? '1')); ?>
                        <select id="selectStatusAktif" name="aktif" class="form-kontrol" style="width: 68%;">
                            <option value="1" <?= $aktifVal === '1' ? 'selected' : '' ?>>Aktif Menjabat</option>
                            <option value="0" <?= $aktifVal === '0' ? 'selected' : '' ?>>Nonaktif / Purna</option>
                        </select>
                        <input
                            type="number"
                            id="inputUrutan"
                            name="urutan"
                            value="<?= (int) old('urutan', (string) ($edit['urutan'] ?? 10)) ?>"
                            min="1"
                            max="99"
                            title="Urutan tampil di struktur & daftar tanda tangan"
                            class="form-kontrol"
                            data-no-format
                            style="width: 32%; text-align: center;"
                        >
                    </div>
                </div>
            </div>

            <div class="grup-tombol" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
                <button type="submit" id="btnSimpanPerangkat" class="tombol tombol-utama">
                    <?= $edit ? 'Simpan Perubahan Perangkat' : 'Simpan Data Perangkat' ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar Struktur Pemerintahan &amp; Lembaga <?= $sebutanDesa ?></div>
            <div class="kartu-sub">Pejabat dengan status Penanda Tangan Aktif otomatis tersedia pada menu pembuatan surat</div>
        </div>

        <form method="get" action="<?= site_url('admin/perangkat') ?>" autocomplete="off" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
            <select name="kelompok" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="">Semua Unsur</option>
                <?php foreach ($labelKelompok as $kKey => $kLabel): ?>
                    <option value="<?= esc($kKey) ?>" <?= $filterKelompok === $kKey ? 'selected' : '' ?>><?= esc($kLabel) ?></option>
                <?php endforeach; ?>
            </select>

            <select name="status" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Status Aktif</option>
                <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
            </select>

            <input
                type="text"
                name="q"
                value="<?= esc($kataKunci) ?>"
                placeholder="Cari nama, jabatan, NIK..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; min-width: 190px; height: 38px;"
            >
            <button type="submit" class="tombol tombol-garis tombol-kecil" style="height: 38px; white-space: nowrap;">Filter</button>
            <?php if ($filterKelompok !== '' || $filterStatus !== 'aktif' || $kataKunci !== ''): ?>
                <a href="<?= site_url('admin/perangkat') ?>" class="tombol tombol-netral tombol-kecil" style="height: 38px; white-space: nowrap;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th>Jabatan &amp; Unsur</th>
                    <th>Nama Pejabat &amp; Identitas</th>
                    <th>SK &amp; Masa Jabatan</th>
                    <th style="width: 145px;">TTD Surat</th>
                    <th style="width: 100px;">Status</th>
                    <?php if (! empty($bolehKelola)): ?>
                        <th style="width: 165px; text-align: right;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarPerangkat)): ?>
                    <tr>
                        <td colspan="<?= ! empty($bolehKelola) ? 7 : 6 ?>" style="text-align: center; padding: 28px 16px; color: var(--warna-redup);">
                            Belum ada data perangkat yang sesuai dengan filter.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarPerangkat as $i => $row): ?>
                        <?php
                        $isAktif   = (int) ($row['aktif'] ?? 0) === 1;
                        $isTtd     = (int) ($row['bisa_ttd_surat'] ?? 0) === 1;
                        $isKadus   = ($row['kode_jabatan'] ?? '') === 'kepala_dusun';
                        $tglSkDisp = (! empty($row['tanggal_sk']) && $row['tanggal_sk'] !== '0000-00-00')
                            ? date('d/m/Y', strtotime($row['tanggal_sk']))
                            : '-';
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks);"><?= esc($row['nama_jabatan']) ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= esc($labelKelompok[$row['kelompok']] ?? ucfirst((string) $row['kelompok'])) ?>
                                    <?= ! empty($row['nama_dusun']) ? ' &bull; ' . esc($row['nama_dusun']) : '' ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--warna-teks);"><?= esc($row['nama_lengkap']) ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    <?php if (! empty($row['nik'])): ?>
                                        NIK: <?= esc($row['nik']) ?>
                                    <?php endif; ?>
                                    <?php if (! empty($row['nip_niap'])): ?>
                                        <?= ! empty($row['nik']) ? ' &bull; ' : '' ?>NIP/NIAP: <?= esc($row['nip_niap']) ?>
                                    <?php endif; ?>
                                    <?php if (! empty($row['no_hp'])): ?>
                                        <?= (! empty($row['nik']) || ! empty($row['nip_niap'])) ? ' &bull; ' : '' ?>HP: <?= esc($row['no_hp']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 13px; color: var(--warna-teks-sekunder);">
                                    SK: <strong><?= esc($row['nomor_sk'] ?: '-') ?></strong> (<?= esc($tglSkDisp) ?>)
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    Periode: <?= esc($row['masa_jabatan'] ?: '-') ?>
                                    <?= ! empty($row['pendidikan_terakhir']) ? ' &bull; ' . esc($row['pendidikan_terakhir']) : '' ?>
                                </div>
                            </td>
                            <td>
                                <?php if (! empty($bolehKelola)): ?>
                                    <form method="post" action="<?= site_url('admin/perangkat/toggle-ttd/' . (int) $row['id']) ?>" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="lencana <?= $isTtd ? 'lencana-hijau' : 'lencana-abu' ?>" style="border: none; cursor: pointer;" title="Klik untuk mengubah hak penanda tangan surat">
                                            <?= $isTtd ? 'Ya (Penanda Tangan)' : 'Tidak' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="lencana <?= $isTtd ? 'lencana-hijau' : 'lencana-abu' ?>">
                                        <?= $isTtd ? 'Ya' : 'Tidak' ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($isAktif): ?>
                                    <span class="lencana lencana-hijau">Aktif</span>
                                <?php else: ?>
                                    <span class="lencana lencana-abu">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <?php if (! empty($bolehKelola)): ?>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="grup-tombol" style="justify-content: flex-end;">
                                        <?php if ($isKadus): ?>
                                            <a href="<?= site_url('admin/wilayah/kepala-wilayah') ?>" class="tombol tombol-garis tombol-kecil" title="Dikelola sinkron melalui Kepala Wilayah">
                                                Kelola di Wilayah
                                            </a>
                                        <?php else: ?>
                                            <a href="<?= site_url('admin/perangkat?ubah=' . (int) $row['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                                Ubah
                                            </a>
                                            <form method="post" action="<?= site_url('admin/perangkat/hapus/' . (int) $row['id']) ?>" style="display: inline;" onsubmit="return confirm('Hapus data perangkat <?= esc($row['nama_lengkap'], 'js') ?>?');">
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
    function initFormPerangkat() {
        const selectJabatan    = document.getElementById('selectKodeJabatan');
        const inputJabatan     = document.getElementById('inputNamaJabatan');
        const selectTtd        = document.getElementById('selectBisaTtd');
        const inputUrutan      = document.getElementById('inputUrutan');
        const inputCari        = document.getElementById('cariWargaPerangkat');
        const boxHasil         = document.getElementById('hasilCariPerangkat');
        const inputNik         = document.getElementById('inputNikPerangkat');
        const statusNikBox     = document.getElementById('statusNikPerangkat');
        const inputNama        = document.getElementById('inputNamaPerangkat');
        const inputTempatLahir = document.getElementById('inputTempatLahir');
        const inputTglLahir    = document.getElementById('inputTanggalLahir');
        const selectJk         = document.getElementById('selectJkPerangkat');
        const selectPendidikan = document.getElementById('selectPendidikan');
        const inputHp          = document.getElementById('inputHpPerangkat');
        const selectStatus     = document.getElementById('selectStatusAktif');
        const btnSimpan        = document.getElementById('btnSimpanPerangkat');

        const urlCari   = <?= json_encode(site_url('admin/perangkat/cari-penduduk')) ?>;
        const excludeId = <?= (int) ($edit['id'] ?? 0) ?>;

        if (!inputCari || inputCari.dataset.terpasang === '1') {
            return;
        }
        inputCari.dataset.terpasang = '1';

        let infoDuplikatAktif = null;

        function perbaruiKunciSubmit() {
            if (!btnSimpan) return;
            const statusAktif = selectStatus ? selectStatus.value === '1' : true;
            const terblokir   = Boolean(infoDuplikatAktif && statusAktif);
            btnSimpan.disabled      = terblokir;
            btnSimpan.style.opacity = terblokir ? '0.55' : '1';
            btnSimpan.style.cursor  = terblokir ? 'not-allowed' : 'pointer';
        }

        function tampilkanStatusNik(tipe, pesan) {
            if (!statusNikBox) return;
            if (!pesan) {
                statusNikBox.style.display = 'none';
                statusNikBox.textContent   = '';
                return;
            }
            statusNikBox.style.display = 'block';
            statusNikBox.textContent   = pesan;
            if (tipe === 'bahaya') {
                statusNikBox.style.background = '#fef2f2';
                statusNikBox.style.color      = '#b91c1c';
                statusNikBox.style.border     = '1px solid #fecaca';
            } else if (tipe === 'sukses') {
                statusNikBox.style.background = '#f0fdf4';
                statusNikBox.style.color      = '#15803d';
                statusNikBox.style.border     = '1px solid #bbf7d0';
            } else {
                statusNikBox.style.background = '#f8fafc';
                statusNikBox.style.color      = '#475569';
                statusNikBox.style.border     = '1px solid #e2e8f0';
            }
        }

        function setPendidikanTerpilih(nilaiPendidikan) {
            if (!selectPendidikan) return;
            const pendVal = (nilaiPendidikan || '').trim();
            if (pendVal === '') {
                selectPendidikan.value = '';
            } else {
                let opsiCocok = Array.from(selectPendidikan.options).find(function (opt) {
                    return opt.value.toLowerCase() === pendVal.toLowerCase()
                        || opt.textContent.trim().toLowerCase() === pendVal.toLowerCase();
                });
                if (!opsiCocok) {
                    opsiCocok = document.createElement('option');
                    opsiCocok.value = pendVal;
                    opsiCocok.textContent = pendVal;
                    selectPendidikan.appendChild(opsiCocok);
                }
                selectPendidikan.value = opsiCocok.value;
            }
            selectPendidikan.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function muatSemuaDataPenduduk(w) {
            if (!w) return;
            if (inputNik && w.nik) inputNik.value = w.nik;
            if (inputNama && w.nama_lengkap) inputNama.value = w.nama_lengkap;
            if (inputTempatLahir) inputTempatLahir.value = w.tempat_lahir || '';
            if (inputTglLahir) inputTglLahir.value = w.tanggal_lahir || '';
            if (selectJk) selectJk.value = w.jenis_kelamin || '';
            setPendidikanTerpilih(w.pendidikan_terakhir || '');
            if (inputHp && w.no_hp) inputHp.value = w.no_hp;

            infoDuplikatAktif = w.jabatan_aktif || null;
            if (infoDuplikatAktif) {
                tampilkanStatusNik(
                    'bahaya',
                    'NIK ini sudah menjabat aktif sebagai ' + infoDuplikatAktif.nama_jabatan + ' (' + infoDuplikatAktif.nama_lengkap + '). Satu NIK tidak boleh merangkap 2 jabatan.'
                );
            } else {
                tampilkanStatusNik('sukses', 'Seluruh biodata penduduk (termasuk pendidikan terakhir) berhasil dimuat ke formulir.');
            }
            perbaruiKunciSubmit();
        }

        if (selectJabatan) {
            selectJabatan.addEventListener('change', function () {
                const opsi = this.options[this.selectedIndex];
                if (!opsi || !opsi.value) return;

                const labelDefault  = opsi.getAttribute('data-label') || '';
                const urutanDefault = opsi.getAttribute('data-urutan') || '10';
                const ttdDefault    = opsi.getAttribute('data-ttd') || '0';

                if (inputJabatan && labelDefault !== '') inputJabatan.value = labelDefault;
                if (inputUrutan) inputUrutan.value = urutanDefault;
                if (selectTtd) selectTtd.value = ttdDefault;
            });
        }

        if (selectStatus) {
            selectStatus.addEventListener('change', perbaruiKunciSubmit);
        }

        let timerNik = null;
        function cekDanTarikNik() {
            if (!inputNik) return;
            inputNik.value = inputNik.value.replace(/\D/g, '').slice(0, 16);
            const nikVal = inputNik.value;
            clearTimeout(timerNik);

            if (nikVal.length < 16) {
                infoDuplikatAktif = null;
                tampilkanStatusNik('', '');
                perbaruiKunciSubmit();
                return;
            }

            tampilkanStatusNik('info', 'Memeriksa NIK dan memuat biodata penduduk...');
            timerNik = setTimeout(function () {
                fetch(urlCari + '?nik=' + encodeURIComponent(nikVal) + '&exclude_id=' + excludeId, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    const list = Array.isArray(res.hasil) ? res.hasil : [];
                    if (list.length > 0) {
                        muatSemuaDataPenduduk(list[0]);
                        if (inputCari) {
                            inputCari.value = list[0].nama_lengkap + ' (' + list[0].nik + ')';
                        }
                    } else {
                        infoDuplikatAktif = res.duplikat || null;
                        if (infoDuplikatAktif) {
                            tampilkanStatusNik(
                                'bahaya',
                                'NIK ini sudah menjabat aktif sebagai ' + infoDuplikatAktif.nama_jabatan + ' (' + infoDuplikatAktif.nama_lengkap + '). Satu NIK tidak boleh merangkap 2 jabatan.'
                            );
                        } else {
                            tampilkanStatusNik('info', 'NIK belum terdaftar di database penduduk, silakan lengkapi biodata secara manual.');
                        }
                        perbaruiKunciSubmit();
                    }
                })
                .catch(function () {
                    tampilkanStatusNik('', '');
                });
            }, 220);
        }

        if (inputNik) {
            inputNik.addEventListener('input', cekDanTarikNik);
            inputNik.addEventListener('change', cekDanTarikNik);
            inputNik.addEventListener('paste', function () {
                setTimeout(cekDanTarikNik, 20);
            });

            if (inputNik.value.replace(/\D/g, '').length === 16 && selectPendidikan && selectPendidikan.value === '') {
                cekDanTarikNik();
            }
        }

        document.querySelectorAll('.input-tanggal-slash').forEach(function (inp) {
            inp.addEventListener('input', function () {
                let angka = this.value.replace(/\D/g, '').slice(0, 8);
                if (angka.length >= 5) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2, 4) + '/' + angka.slice(4);
                } else if (angka.length >= 3) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2);
                } else {
                    this.value = angka;
                }
            });
        });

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
                fetch(urlCari + '?q=' + encodeURIComponent(q) + '&exclude_id=' + excludeId, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    const list = Array.isArray(res.hasil) ? res.hasil : [];
                    boxHasil.innerHTML = '';

                    if (list.length === 0) {
                        const kosong = document.createElement('div');
                        kosong.style.padding   = '10px 12px';
                        kosong.style.fontSize  = '13px';
                        kosong.style.color     = '#64748b';
                        kosong.textContent     = 'Data penduduk tidak ditemukan.';
                        boxHasil.appendChild(kosong);
                        boxHasil.style.display = 'block';
                        return;
                    }

                    list.forEach(function (w) {
                        const btn = document.createElement('button');
                        btn.type               = 'button';
                        btn.style.display      = 'block';
                        btn.style.width        = '100%';
                        btn.style.textAlign    = 'left';
                        btn.style.padding      = '9px 12px';
                        btn.style.background   = w.jabatan_aktif ? '#fef2f2' : '#ffffff';
                        btn.style.border       = 'none';
                        btn.style.borderBottom = '1px solid #f1f5f9';
                        btn.style.cursor       = 'pointer';
                        btn.style.fontFamily   = 'inherit';

                        const atas = document.createElement('div');
                        atas.style.fontWeight = '600';
                        atas.style.fontSize   = '13.5px';
                        atas.style.color      = w.jabatan_aktif ? '#b91c1c' : '#0f172a';
                        atas.textContent      = w.nama_lengkap + (w.jabatan_aktif ? ' [Sudah Menjabat: ' + w.jabatan_aktif.nama_jabatan + ']' : '');

                        const detailBagian = ['NIK: ' + w.nik];
                        if (w.tempat_lahir || w.tanggal_lahir) {
                            detailBagian.push([w.tempat_lahir, w.tanggal_lahir].filter(Boolean).join(', '));
                        }
                        if (w.pendidikan_terakhir) {
                            detailBagian.push(w.pendidikan_terakhir);
                        }
                        if (w.nama_dusun) {
                            detailBagian.push(w.nama_dusun);
                        }

                        const bawah = document.createElement('div');
                        bawah.style.fontSize = '12px';
                        bawah.style.color    = '#64748b';
                        bawah.textContent    = detailBagian.join(' • ');

                        btn.appendChild(atas);
                        btn.appendChild(bawah);

                        btn.addEventListener('click', function () {
                            muatSemuaDataPenduduk(w);
                            inputCari.value = w.nama_lengkap + ' (' + w.nik + ')';
                            tutupHasil();
                        });

                        boxHasil.appendChild(btn);
                    });

                    boxHasil.style.display = 'block';
                })
                .catch(tutupHasil);
            }, 260);
        });

        document.addEventListener('click', function (e) {
            if (boxHasil && !boxHasil.contains(e.target) && e.target !== inputCari) {
                tutupHasil();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFormPerangkat);
    } else {
        initFormPerangkat();
    }
    document.addEventListener('pjax:complete', initFormPerangkat);
})();
</script>
<?= $this->endSection() ?>
