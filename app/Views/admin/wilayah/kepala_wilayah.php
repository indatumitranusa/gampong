<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan = esc($sebutanKadus ?? 'Kepala Dusun');
$edit    = $pejabatEdit ?? null;

$tglLahirEdit = (! empty($edit['tanggal_lahir']) && $edit['tanggal_lahir'] !== '0000-00-00')
    ? date('d/m/Y', strtotime($edit['tanggal_lahir']))
    : '';
$tglSkEdit = (! empty($edit['tanggal_sk']) && $edit['tanggal_sk'] !== '0000-00-00')
    ? date('d/m/Y', strtotime($edit['tanggal_sk']))
    : '';

$cariAwalEdit = '';
if ($edit) {
    $cariAwalEdit = trim((string) ($edit['nama_lengkap'] ?? ''));
    if (! empty($edit['nik'])) {
        $cariAwalEdit .= ' (' . $edit['nik'] . ')';
    }
}

$totalDusun      = count($daftarDusun ?? []);
$totalDusunAktif = 0;
$dusunTerisiMap  = [];

foreach ($daftarDusun ?? [] as $dsnItem) {
    if ((int) ($dsnItem['aktif'] ?? 1) === 1) {
        $totalDusunAktif++;
        if (trim((string) ($dsnItem['nama_kepala_dusun'] ?? '')) !== '') {
            $dusunTerisiMap[(int) $dsnItem['id']] = true;
        }
    }
}

foreach ($daftarPejabat ?? [] as $pItem) {
    if ((int) ($pItem['aktif'] ?? 0) === 1 && ! empty($pItem['id_dusun'])) {
        $dusunTerisiMap[(int) $pItem['id_dusun']] = true;
    }
}

$jumlahTerisi  = count($dusunTerisiMap);
$jumlahKosong  = max(0, $totalDusunAktif - $jumlahTerisi);
$totalRiwayat  = count($daftarPejabat ?? []);
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Penetapan pejabat <?= $sebutan ?>, nomor SK pengangkatan, dan masa jabatan yang terhubung otomatis dengan Struktur Perangkat Gampong
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/wilayah') ?>" class="tombol tombol-garis tombol-kecil">
            Data Wilayah &amp; Dusun
        </a>
        <a href="<?= site_url('admin/perangkat') ?>" class="tombol tombol-garis tombol-kecil">
            Struktur Perangkat
        </a>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($totalDusun, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Wilayah Dusun</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6z"/><path d="M9 3v15"/><path d="M15 6v15"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($jumlahTerisi, 0, ',', '.') ?></div>
            <div class="kartu-stat-label"><?= $sebutan ?> Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($jumlahKosong, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Dusun Belum Terisi</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format($totalRiwayat, 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Riwayat SK</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10"/><path d="M7 12h6"/><path d="M7 16h8"/></svg>
            </span>
        </div>
    </div>
</div>

<?php if (! empty($bolehKelola)): ?>
    <div id="kartuFormKepalaWilayah" class="kartu" style="margin-bottom: 20px;">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">
                    <?= $edit ? 'Ubah Data ' . $sebutan . ': ' . esc($edit['nama_lengkap']) : 'Tetapkan / Perbarui ' . $sebutan ?>
                </div>
                <div class="kartu-sub">
                    Memilih status <strong>Aktif Menjabat</strong> akan otomatis menetapkan pejabat bersangkutan sebagai pimpinan dusun dan menonaktifkan pejabat lama di dusun tersebut
                </div>
            </div>
            <?php if ($edit): ?>
                <a href="<?= site_url('admin/wilayah/kepala-wilayah') ?>" class="tombol tombol-netral tombol-kecil">
                    Batal Ubah
                </a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= site_url('admin/wilayah/kepala-wilayah/simpan') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

            <div class="grid-2">
                <div class="form-grup">
                    <label for="selectDusunKadus" class="form-label">Wilayah Dusun <span style="color: var(--warna-bahaya);">*</span></label>
                    <select id="selectDusunKadus" name="id_dusun" class="form-kontrol" required>
                        <option value="">-- Pilih Wilayah Dusun --</option>
                        <?php $dusunTerpilih = (int) old('id_dusun', (string) ($edit['id_dusun'] ?? 0)); ?>
                        <?php foreach ($daftarDusun as $dsn): ?>
                            <option
                                value="<?= (int) $dsn['id'] ?>"
                                data-nama-dusun="<?= esc($dsn['nama_dusun']) ?>"
                                <?= $dusunTerpilih === (int) $dsn['id'] ? 'selected' : '' ?>
                            >
                                <?= esc(($dsn['kode_dusun'] ? $dsn['kode_dusun'] . ' - ' : '') . $dsn['nama_dusun']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="inputJabatanKadus" class="form-label">Sebutan Jabatan Lengkap</label>
                    <input
                        type="text"
                        id="inputJabatanKadus"
                        name="jabatan"
                        value="<?= esc(old('jabatan', $edit['jabatan'] ?? '')) ?>"
                        placeholder="Otomatis terisi, contoh: <?= $sebutan ?> Cot Meurak"
                        class="form-kontrol"
                        autocomplete="off"
                    >
                </div>
            </div>

            <div style="margin: 6px 0 16px; padding: 12px 14px; background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: var(--radius-sedang);">
                <label for="cariWargaPejabat" class="form-label" style="color: var(--warna-utama-gelap);">
                    Isi Otomatis dari Database Penduduk (Ketik NIK atau Nama Lengkap)
                </label>
                <div style="position: relative;">
                    <input
                        type="text"
                        id="cariWargaPejabat"
                        value="<?= esc($cariAwalEdit) ?>"
                        placeholder="Ketik minimal 2 huruf nama atau angka NIK warga..."
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                    <div
                        id="hasilCariPejabat"
                        style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: var(--bayangan-sedang); max-height: 220px; overflow-y: auto; z-index: 60;"
                    ></div>
                </div>
            </div>

            <div class="grid-3">
                <div class="form-grup">
                    <label for="inputNikPejabat" class="form-label">NIK (16 Digit) <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNikPejabat"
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
                    <div id="statusNikPejabat" style="display: none; font-size: 12px; margin-top: 5px; padding: 6px 10px; border-radius: 6px; line-height: 1.4;"></div>
                </div>

                <div class="form-grup">
                    <label for="inputNamaPejabat" class="form-label">Nama Lengkap &amp; Gelar <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNamaPejabat"
                        name="nama_lengkap"
                        value="<?= esc(old('nama_lengkap', $edit['nama_lengkap'] ?? '')) ?>"
                        placeholder="Nama lengkap sesuai KTP beserta gelar"
                        class="form-kontrol input-nama-gelar"
                        required
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputNipPejabat" class="form-label">NIP / NIAP (Opsional)</label>
                    <input
                        type="text"
                        id="inputNipPejabat"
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
                    <label for="inputTempatLahirPejabat" class="form-label">Tempat Lahir</label>
                    <input
                        type="text"
                        id="inputTempatLahirPejabat"
                        name="tempat_lahir"
                        value="<?= esc(old('tempat_lahir', $edit['tempat_lahir'] ?? '')) ?>"
                        placeholder="Otomatis dari data penduduk"
                        class="form-kontrol"
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputTanggalLahirPejabat" class="form-label">Tanggal Lahir (dd/mm/yyyy)</label>
                    <input
                        type="text"
                        id="inputTanggalLahirPejabat"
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
                    <label for="selectJkPejabat" class="form-label">Jenis Kelamin</label>
                    <?php $jkVal = (string) old('jenis_kelamin', $edit['jenis_kelamin'] ?? ''); ?>
                    <select id="selectJkPejabat" name="jenis_kelamin" class="form-kontrol">
                        <option value="">-- Pilih --</option>
                        <option value="L" <?= $jkVal === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="P" <?= $jkVal === 'P' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-grup">
                    <label for="selectPendidikanPejabat" class="form-label">Pendidikan Terakhir</label>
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
                    <select id="selectPendidikanPejabat" name="pendidikan_terakhir" class="form-kontrol">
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
                        placeholder="Contoh: 141/12/SK/2026"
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
                            id="inputHpPejabat"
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
                    <label for="selectStatusPejabat" class="form-label">Status Jabatan</label>
                    <?php $statusPejabat = (string) old('aktif', (string) ($edit['aktif'] ?? '1')); ?>
                    <select id="selectStatusPejabat" name="aktif" class="form-kontrol">
                        <option value="1" <?= $statusPejabat === '1' ? 'selected' : '' ?>>Aktif Menjabat</option>
                        <option value="0" <?= $statusPejabat === '0' ? 'selected' : '' ?>>Nonaktif / Purna Tugas</option>
                    </select>
                </div>
            </div>

            <div class="grup-tombol" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
                <?php if ($edit): ?>
                    <a href="<?= site_url('admin/wilayah/kepala-wilayah') ?>" class="tombol tombol-netral">
                        Batal
                    </a>
                <?php endif; ?>
                <button type="submit" id="btnSimpanPejabat" class="tombol tombol-utama">
                    <?= $edit ? 'Simpan Perubahan Jabatan' : 'Simpan & Tetapkan ' . $sebutan ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar &amp; Riwayat <?= $sebutan ?></div>
            <div class="kartu-sub">Data pejabat berstatus aktif otomatis tersinkron ke data dusun dan Struktur Perangkat Gampong</div>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
            <select id="filterStatusKadus" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua">Semua Status</option>
                <option value="1">Status Aktif</option>
                <option value="0">Nonaktif</option>
            </select>

            <input
                type="text"
                id="filterCariKadus"
                placeholder="Cari dusun, nama, NIK, SK..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; min-width: 210px; height: 38px;"
            >
        </div>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel" id="tabelRiwayatKadus">
            <thead>
                <tr>
                    <th style="width: 48px;">No</th>
                    <th>Wilayah Dusun &amp; Jabatan</th>
                    <th>Nama Pejabat &amp; Identitas</th>
                    <th>SK &amp; Masa Jabatan</th>
                    <th style="width: 110px;">Status</th>
                    <?php if (! empty($bolehKelola)): ?>
                        <th style="width: 155px; text-align: right;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarPejabat)): ?>
                    <tr>
                        <td colspan="<?= ! empty($bolehKelola) ? 6 : 5 ?>" style="text-align: center; padding: 28px 16px; color: var(--warna-redup);">
                            Belum ada data <?= $sebutan ?> yang ditetapkan.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarPejabat as $i => $p): ?>
                        <?php
                        $isAktif      = (int) ($p['aktif'] ?? 0) === 1;
                        $sedangDiubah = $edit && (int) ($p['id'] ?? 0) === (int) ($edit['id'] ?? 0);
                        $tglSk        = (! empty($p['tanggal_sk']) && $p['tanggal_sk'] !== '0000-00-00')
                            ? date('d/m/Y', strtotime($p['tanggal_sk']))
                            : '-';
                        $kataFilter   = mb_strtolower(trim(
                            ($p['jabatan'] ?? '') . ' ' .
                            ($p['nama_dusun'] ?? '') . ' ' .
                            ($p['nama_lengkap'] ?? '') . ' ' .
                            ($p['nik'] ?? '') . ' ' .
                            ($p['nomor_sk'] ?? '')
                        ), 'UTF-8');
                        ?>
                        <tr
                            data-baris-kadus="1"
                            data-status="<?= $isAktif ? '1' : '0' ?>"
                            data-kata="<?= esc($kataFilter) ?>"
                            style="<?= $sedangDiubah ? 'background: var(--warna-utama-lembut);' : '' ?>"
                        >
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks);"><?= esc($p['jabatan']) ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    Wilayah: <?= esc($p['nama_dusun'] ?: '-') ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--warna-teks);"><?= esc($p['nama_lengkap']) ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    <?php if (! empty($p['nik'])): ?>
                                        NIK: <?= esc($p['nik']) ?>
                                    <?php endif; ?>
                                    <?php if (! empty($p['nip_niap'])): ?>
                                        <?= ! empty($p['nik']) ? ' &bull; ' : '' ?>NIP/NIAP: <?= esc($p['nip_niap']) ?>
                                    <?php endif; ?>
                                    <?php if (! empty($p['no_hp'])): ?>
                                        <?= (! empty($p['nik']) || ! empty($p['nip_niap'])) ? ' &bull; ' : '' ?>HP: <?= esc($p['no_hp']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 13px; color: var(--warna-teks-sekunder);">
                                    SK: <strong><?= esc($p['nomor_sk'] ?: '-') ?></strong> (<?= esc($tglSk) ?>)
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    Periode: <?= esc($p['masa_jabatan'] ?: '-') ?>
                                    <?= ! empty($p['pendidikan_terakhir']) ? ' &bull; ' . esc($p['pendidikan_terakhir']) : '' ?>
                                </div>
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
                                        <a href="<?= site_url('admin/wilayah/kepala-wilayah?ubah=' . (int) $p['id']) ?>" class="tombol <?= $sedangDiubah ? 'tombol-utama' : 'tombol-garis' ?> tombol-kecil">
                                            <?= $sedangDiubah ? 'Sedang Diubah' : 'Ubah' ?>
                                        </a>
                                        <form method="post" action="<?= site_url('admin/wilayah/kepala-wilayah/hapus/' . (int) $p['id']) ?>" style="display: inline;" onsubmit="return confirm('Hapus riwayat jabatan <?= esc($p['nama_lengkap'], 'js') ?>?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="barisKosongFilterKadus" style="display: none;">
                        <td colspan="<?= ! empty($bolehKelola) ? 6 : 5 ?>" style="text-align: center; padding: 24px 16px; color: var(--warna-redup);">
                            Tidak ada data <?= $sebutan ?> yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    function initFormKepalaWilayah() {
        const selectDusun      = document.getElementById('selectDusunKadus');
        const inputJabatan     = document.getElementById('inputJabatanKadus');
        const inputCari        = document.getElementById('cariWargaPejabat');
        const boxHasil         = document.getElementById('hasilCariPejabat');
        const inputNik         = document.getElementById('inputNikPejabat');
        const statusNikBox     = document.getElementById('statusNikPejabat');
        const inputNama        = document.getElementById('inputNamaPejabat');
        const inputHp          = document.getElementById('inputHpPejabat');
        const inputTempatLahir = document.getElementById('inputTempatLahirPejabat');
        const inputTglLahir    = document.getElementById('inputTanggalLahirPejabat');
        const selectJk         = document.getElementById('selectJkPejabat');
        const selectPendidikan = document.getElementById('selectPendidikanPejabat');
        const selectStatus     = document.getElementById('selectStatusPejabat');
        const btnSimpan        = document.getElementById('btnSimpanPejabat');

        const sebutanKadus   = <?= json_encode($sebutanKadus ?? 'Kepala Dusun') ?>;
        const urlCari        = <?= json_encode(site_url('admin/wilayah/cari-warga')) ?>;
        const excludeId      = <?= (int) ($edit['id'] ?? 0) ?>;
        const excludeDusunId = <?= (int) (($edit['id'] ?? 0) > 0 ? ($edit['id_dusun'] ?? 0) : 0) ?>;

        // Filter tabel riwayat
        const filterStatus = document.getElementById('filterStatusKadus');
        const filterCari   = document.getElementById('filterCariKadus');
        const barisKosong  = document.getElementById('barisKosongFilterKadus');

        function terapkanFilterTabel() {
            const statusDipilih = filterStatus ? filterStatus.value : 'semua';
            const kataDipilih   = filterCari ? filterCari.value.trim().toLowerCase() : '';
            const semuaBaris    = document.querySelectorAll('#tabelRiwayatKadus tbody tr[data-baris-kadus="1"]');
            let tampilCount     = 0;

            semuaBaris.forEach(function (tr) {
                const st   = tr.getAttribute('data-status') || '';
                const kata = tr.getAttribute('data-kata') || '';
                const cocokStatus = statusDipilih === 'semua' || st === statusDipilih;
                const cocokKata   = kataDipilih === '' || kata.indexOf(kataDipilih) !== -1;

                if (cocokStatus && cocokKata) {
                    tr.style.display = '';
                    tampilCount++;
                } else {
                    tr.style.display = 'none';
                }
            });

            if (barisKosong && semuaBaris.length > 0) {
                barisKosong.style.display = tampilCount === 0 ? '' : 'none';
            }
        }

        if (filterStatus && filterStatus.dataset.terpasang !== '1') {
            filterStatus.dataset.terpasang = '1';
            filterStatus.addEventListener('change', terapkanFilterTabel);
        }
        if (filterCari && filterCari.dataset.terpasang !== '1') {
            filterCari.dataset.terpasang = '1';
            filterCari.addEventListener('input', terapkanFilterTabel);
        }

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
            if (inputHp && w.no_hp) inputHp.value = w.no_hp;
            if (inputTempatLahir) inputTempatLahir.value = w.tempat_lahir || '';
            if (inputTglLahir) inputTglLahir.value = w.tanggal_lahir || '';
            if (selectJk) selectJk.value = w.jenis_kelamin || '';
            setPendidikanTerpilih(w.pendidikan_terakhir || '');

            if (selectDusun && w.id_dusun && selectDusun.value === '') {
                selectDusun.value = String(w.id_dusun);
                selectDusun.dispatchEvent(new Event('change'));
            }

            infoDuplikatAktif = w.jabatan_aktif || null;
            if (infoDuplikatAktif) {
                tampilkanStatusNik(
                    'bahaya',
                    'NIK ini sudah menjabat aktif sebagai ' + infoDuplikatAktif.nama_jabatan + ' (' + infoDuplikatAktif.nama_lengkap + '). Satu NIK tidak boleh merangkap 2 jabatan.'
                );
            } else {
                tampilkanStatusNik('sukses', 'Seluruh biodata penduduk berhasil dimuat ke formulir.');
            }
            perbaruiKunciSubmit();
        }

        if (selectDusun && inputJabatan) {
            selectDusun.addEventListener('change', function () {
                const opsi = this.options[this.selectedIndex];
                const namaDusun = opsi ? (opsi.getAttribute('data-nama-dusun') || '') : '';
                if (namaDusun !== '') {
                    inputJabatan.value = sebutanKadus + ' ' + namaDusun;
                }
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
                fetch(urlCari + '?nik=' + encodeURIComponent(nikVal) + '&exclude_id=' + excludeId + '&exclude_dusun_id=' + excludeDusunId, {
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
                fetch(urlCari + '?q=' + encodeURIComponent(q) + '&exclude_id=' + excludeId + '&exclude_dusun_id=' + excludeDusunId, {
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
        document.addEventListener('DOMContentLoaded', initFormKepalaWilayah);
    } else {
        initFormKepalaWilayah();
    }
    document.addEventListener('pjax:complete', initFormKepalaWilayah);
})();
</script>
<?= $this->endSection() ?>
