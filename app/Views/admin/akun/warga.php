<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan   = esc($sebutanDesa ?? 'Gampong');
$edit      = $akunEdit ?? null;
$bolehForm = ($edit && ! empty($bolehUbah)) || (! $edit && ! empty($bolehTambah));
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Aktivasi akun mandiri warga menggunakan 16 digit NIK serta pengaturan ulang kata sandi layanan portal warga
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">
            Data Penduduk
        </a>
        <?php if (punya_akses_modul('akun_perangkat')): ?>
            <a href="<?= site_url('admin/akun-perangkat') ?>" class="tombol tombol-garis tombol-kecil">
                Akun Perangkat
            </a>
        <?php endif; ?>
    </div>
</div>

<div class="grid-4" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_akun'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Akun Warga</div>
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
            <div class="kartu-stat-label">Akun Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['pernah_login'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Pernah Masuk Portal</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['akun_nonaktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Akun Nonaktif / Diblokir</div>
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
                    <?= $edit ? 'Reset Sandi & Ubah Akun Warga: ' . esc($edit['nama_lengkap']) : 'Aktivasi Akun Portal Warga Baru' ?>
                </div>
                <div class="kartu-sub">
                    Cari data penduduk untuk menarik NIK, Nomor KK, dan nama lengkap secara otomatis
                </div>
            </div>
            <?php if ($edit): ?>
                <a href="<?= site_url('admin/akun-warga') ?>" class="tombol tombol-netral tombol-kecil">
                    Batal Ubah
                </a>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= site_url('admin/akun-warga/simpan') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

            <?php if (! $edit): ?>
                <div style="margin-bottom: 16px; padding: 12px 14px; background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: var(--radius-sedang);">
                    <label for="cariPendudukAkunWarga" class="form-label" style="color: var(--warna-utama-gelap);">
                        Cari Penduduk dari Database (Ketik NIK atau Nama Lengkap)
                    </label>
                    <div style="position: relative;">
                        <input
                            type="text"
                            id="cariPendudukAkunWarga"
                            placeholder="Ketik minimal 2 huruf nama atau angka NIK warga..."
                            class="form-kontrol"
                            data-no-format
                            autocomplete="off"
                        >
                        <div
                            id="hasilCariAkunWarga"
                            style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: var(--bayangan-sedang); max-height: 220px; overflow-y: auto; z-index: 60;"
                        ></div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid-3">
                <div class="form-grup">
                    <label for="inputNikWarga" class="form-label">NIK Warga (16 Digit) <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNikWarga"
                        name="nik"
                        value="<?= esc(old('nik', $edit['nik'] ?? '')) ?>"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit NIK"
                        class="form-kontrol"
                        data-no-format
                        <?= $edit ? 'readonly' : 'required' ?>
                        autocomplete="off"
                    >
                    <div id="statusNikWargaBox" style="display: none; font-size: 12px; margin-top: 5px; padding: 6px 10px; border-radius: 6px; line-height: 1.4;"></div>
                </div>

                <div class="form-grup">
                    <label for="inputKkWarga" class="form-label">Nomor Kartu Keluarga (KK)</label>
                    <input
                        type="text"
                        id="inputKkWarga"
                        name="nomor_kk"
                        value="<?= esc(old('nomor_kk', $edit['nomor_kk'] ?? '')) ?>"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit Nomor KK"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputNamaWarga" class="form-label">Nama Lengkap &amp; Gelar <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNamaWarga"
                        name="nama_lengkap"
                        value="<?= esc(old('nama_lengkap', $edit['nama_lengkap'] ?? '')) ?>"
                        placeholder="Nama lengkap sesuai KTP"
                        class="form-kontrol input-nama-gelar"
                        required
                        autocomplete="off"
                    >
                </div>
            </div>

            <div class="grid-3">
                <div class="form-grup">
                    <label for="inputHpWarga" class="form-label">Nomor HP / WhatsApp</label>
                    <input
                        type="text"
                        id="inputHpWarga"
                        name="no_hp"
                        value="<?= esc(old('no_hp', $edit['no_hp'] ?? '')) ?>"
                        inputmode="tel"
                        placeholder="08xxxxxxxxxx"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputPasswordWarga" class="form-label">
                        Kata Sandi Portal <?= $edit ? '(Isi untuk reset sandi)' : '<span style="color: var(--warna-bahaya);">*</span>' ?>
                    </label>
                    <div style="display: flex; gap: 6px;">
                        <input
                            type="text"
                            id="inputPasswordWarga"
                            name="password"
                            placeholder="<?= $edit ? 'Kosongkan jika tidak direset' : 'Minimal 6 karakter' ?>"
                            class="form-kontrol"
                            data-no-format
                            <?= $edit ? '' : 'required' ?>
                            autocomplete="off"
                        >
                        <button type="button" id="btnSandi6DigitNik" class="tombol tombol-garis tombol-kecil" style="white-space: nowrap; flex-shrink: 0;" title="Isi otomatis 6 digit terakhir NIK">
                            6 Digit NIK
                        </button>
                    </div>
                </div>

                <div class="form-grup">
                    <label for="selectStatusWarga" class="form-label">Status Akun Portal</label>
                    <?php $statusVal = (string) old('status_aktif', (string) ($edit['status_aktif'] ?? '1')); ?>
                    <select id="selectStatusWarga" name="status_aktif" class="form-kontrol">
                        <option value="1" <?= $statusVal === '1' ? 'selected' : '' ?>>Aktif (Bisa Masuk Portal)</option>
                        <option value="0" <?= $statusVal === '0' ? 'selected' : '' ?>>Nonaktif / Diblokir</option>
                    </select>
                </div>
            </div>

            <div class="grup-tombol" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
                <?php if ($edit): ?>
                    <a href="<?= site_url('admin/akun-warga') ?>" class="tombol tombol-netral">Batal</a>
                <?php endif; ?>
                <button type="submit" id="btnSimpanAkunWarga" class="tombol tombol-utama">
                    <?= $edit ? 'Simpan Perubahan Akun Warga' : 'Aktifkan Akun Warga' ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="kartu">
    <div class="kartu-header" style="gap: 12px; flex-wrap: wrap;">
        <div>
            <div class="kartu-judul">Daftar Akun Portal Warga <?= $sebutan ?></div>
            <div class="kartu-sub">Warga masuk ke halaman <code>/login</code> menggunakan NIK dan kata sandi yang diaktifkan</div>
        </div>

        <form method="get" action="<?= site_url('admin/akun-warga') ?>" autocomplete="off" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: flex-end;">
            <select name="status" class="form-kontrol" style="width: auto; height: 38px;">
                <option value="semua" <?= $filterStatus === 'semua' ? 'selected' : '' ?>>Semua Status</option>
                <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Status Aktif</option>
                <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
            </select>

            <input
                type="text"
                name="q"
                value="<?= esc($kataKunci) ?>"
                placeholder="Cari nama, NIK, atau No. KK..."
                class="form-kontrol"
                data-no-format
                autocomplete="off"
                style="width: auto; min-width: 210px; height: 38px;"
            >
            <button type="submit" class="tombol tombol-garis tombol-kecil" style="height: 38px; white-space: nowrap;">Filter</button>
            <?php if ($filterStatus !== 'semua' || $kataKunci !== ''): ?>
                <a href="<?= site_url('admin/akun-warga') ?>" class="tombol tombol-netral tombol-kecil" style="height: 38px; white-space: nowrap;">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th>Nama Warga &amp; Wilayah</th>
                    <th>NIK &amp; Nomor KK</th>
                    <th>Kontak HP</th>
                    <th>Login Terakhir</th>
                    <th style="width: 105px;">Status</th>
                    <?php if (! empty($bolehUbah) || ! empty($bolehHapus)): ?>
                        <th style="width: 175px; text-align: right;">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarAkun)): ?>
                    <tr>
                        <td colspan="<?= (! empty($bolehUbah) || ! empty($bolehHapus)) ? 7 : 6 ?>" style="text-align: center; padding: 28px 16px; color: var(--warna-redup);">
                            Belum ada akun portal warga yang terdaftar.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarAkun as $i => $w): ?>
                        <?php
                        $isAktif       = (int) ($w['status_aktif'] ?? 0) === 1;
                        $sedangDiubah  = $edit && (int) ($w['id'] ?? 0) === (int) ($edit['id'] ?? 0);
                        $loginTerakhir = ! empty($w['terakhir_login'])
                            ? date('d/m/Y H:i', strtotime((string) $w['terakhir_login']))
                            : 'Belum pernah';
                        ?>
                        <tr style="<?= $sedangDiubah ? 'background: var(--warna-utama-lembut);' : '' ?>">
                            <td><?= $i + 1 ?></td>
                            <td>
                                <div style="font-weight: 700; color: var(--warna-teks);"><?= esc($w['nama_lengkap']) ?></div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    <?= ! empty($w['nama_dusun']) ? 'Wilayah: ' . esc($w['nama_dusun']) : 'Penduduk ' . $sebutan ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 13px; font-weight: 600; color: var(--warna-teks);">
                                    NIK: <?= esc($w['nik']) ?>
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    KK: <?= esc($w['nomor_kk'] ?: '-') ?>
                                </div>
                            </td>
                            <td style="font-size: 13px; color: var(--warna-teks-sekunder);">
                                <?= esc($w['no_hp'] ?: '-') ?>
                            </td>
                            <td style="font-size: 12.5px; color: var(--warna-redup);">
                                <?= esc($loginTerakhir) ?>
                            </td>
                            <td>
                                <?php if (! empty($bolehUbah)): ?>
                                    <form method="post" action="<?= site_url('admin/akun-warga/toggle-status/' . (int) $w['id']) ?>" style="display: inline;">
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
                                            <a href="<?= site_url('admin/akun-warga?ubah=' . (int) $w['id']) ?>" class="tombol <?= $sedangDiubah ? 'tombol-utama' : 'tombol-garis' ?> tombol-kecil">
                                                <?= $sedangDiubah ? 'Sedang Diubah' : 'Reset / Ubah' ?>
                                            </a>
                                        <?php endif; ?>
                                        <?php if (! empty($bolehHapus)): ?>
                                            <form method="post" action="<?= site_url('admin/akun-warga/hapus/' . (int) $w['id']) ?>" style="display: inline;" onsubmit="return confirm('Hapus akun portal warga <?= esc($w['nama_lengkap'], 'js') ?>?');">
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
    function initFormAkunWarga() {
        const inputCari    = document.getElementById('cariPendudukAkunWarga');
        const boxHasil     = document.getElementById('hasilCariAkunWarga');
        const inputNik     = document.getElementById('inputNikWarga');
        const statusNikBox = document.getElementById('statusNikWargaBox');
        const inputKk      = document.getElementById('inputKkWarga');
        const inputNama    = document.getElementById('inputNamaWarga');
        const inputHp      = document.getElementById('inputHpWarga');
        const inputPass    = document.getElementById('inputPasswordWarga');
        const btn6Digit    = document.getElementById('btnSandi6DigitNik');
        const btnSimpan    = document.getElementById('btnSimpanAkunWarga');

        const urlCari = <?= json_encode(site_url('admin/akun-warga/cari-warga')) ?>;
        const isEdit  = <?= $edit ? 'true' : 'false' ?>;

        if (btn6Digit && btn6Digit.dataset.terpasang !== '1') {
            btn6Digit.dataset.terpasang = '1';
            btn6Digit.addEventListener('click', function () {
                const nikVal = inputNik ? inputNik.value.replace(/\D/g, '') : '';
                if (nikVal.length < 6) {
                    alert('Isi NIK terlebih dahulu untuk mengambil 6 digit terakhir.');
                    return;
                }
                if (inputPass) {
                    inputPass.value = nikVal.slice(-6);
                }
            });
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

        function isiBiodataWarga(w) {
            if (!w) return;
            if (inputNik && w.nik) inputNik.value = w.nik;
            if (inputKk && w.nomor_kk) inputKk.value = w.nomor_kk;
            if (inputNama && w.nama_lengkap) inputNama.value = w.nama_lengkap;
            if (inputHp && w.no_hp) inputHp.value = w.no_hp;

            if (!isEdit && w.sudah_punya_akun) {
                tampilkanStatusNik('bahaya', 'Warga dengan NIK ini sudah memiliki akun portal. Gunakan tombol Reset / Ubah pada tabel di bawah.');
                if (btnSimpan) {
                    btnSimpan.disabled = true;
                    btnSimpan.style.opacity = '0.55';
                }
            } else {
                tampilkanStatusNik('sukses', 'Biodata penduduk valid dan siap diaktifkan.');
                if (btnSimpan) {
                    btnSimpan.disabled = false;
                    btnSimpan.style.opacity = '1';
                }
            }
        }

        let timerNik = null;
        if (inputNik && !isEdit && inputNik.dataset.terpasang !== '1') {
            inputNik.dataset.terpasang = '1';
            inputNik.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 16);
                const nikVal = this.value;
                clearTimeout(timerNik);

                if (nikVal.length < 16) {
                    tampilkanStatusNik('', '');
                    if (btnSimpan) {
                        btnSimpan.disabled = false;
                        btnSimpan.style.opacity = '1';
                    }
                    return;
                }

                tampilkanStatusNik('info', 'Memeriksa NIK pada database penduduk...');
                timerNik = setTimeout(function () {
                    fetch(urlCari + '?nik=' + encodeURIComponent(nikVal), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        const list = Array.isArray(res.hasil) ? res.hasil : [];
                        if (list.length > 0) {
                            isiBiodataWarga(list[0]);
                        } else {
                            tampilkanStatusNik('info', 'NIK tidak ditemukan di data penduduk aktif.');
                        }
                    })
                    .catch(function () { tampilkanStatusNik('', ''); });
                }, 240);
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
                        kosong.textContent    = 'Data penduduk tidak ditemukan.';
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
                        btn.style.background   = w.sudah_punya_akun ? '#fef2f2' : '#ffffff';
                        btn.style.border       = 'none';
                        btn.style.borderBottom = '1px solid #f1f5f9';
                        btn.style.cursor       = 'pointer';
                        btn.style.fontFamily   = 'inherit';

                        const atas = document.createElement('div');
                        atas.style.fontWeight = '600';
                        atas.style.fontSize   = '13.5px';
                        atas.style.color      = w.sudah_punya_akun ? '#b91c1c' : '#0f172a';
                        atas.textContent      = w.nama_lengkap + (w.sudah_punya_akun ? ' [Sudah Punya Akun]' : '');

                        const infoArr = ['NIK: ' + w.nik];
                        if (w.nomor_kk) infoArr.push('KK: ' + w.nomor_kk);
                        if (w.nama_dusun) infoArr.push(w.nama_dusun);

                        const bawah = document.createElement('div');
                        bawah.style.fontSize = '12px';
                        bawah.style.color    = '#64748b';
                        bawah.textContent    = infoArr.join(' • ');

                        btn.appendChild(atas);
                        btn.appendChild(bawah);

                        btn.addEventListener('click', function () {
                            isiBiodataWarga(w);
                            inputCari.value = w.nama_lengkap + ' (' + w.nik + ')';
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
        document.addEventListener('DOMContentLoaded', initFormAkunWarga);
    } else {
        initFormAkunWarga();
    }
    document.addEventListener('pjax:complete', initFormAkunWarga);
})();
</script>
<?= $this->endSection() ?>
