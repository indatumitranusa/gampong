<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan = esc($sebutanKadus ?? 'Kepala Dusun');
$edit    = $pejabatEdit ?? null;
$tglSkEdit = (! empty($edit['tanggal_sk']) && $edit['tanggal_sk'] !== '0000-00-00')
    ? date('d/m/Y', strtotime($edit['tanggal_sk']))
    : '';
?>

<div class="flex-antara" style="margin-bottom: 16px;">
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
        <a href="<?= site_url('admin/wilayah/kepala-wilayah') ?>" class="tombol tombol-utama tombol-kecil">
            <?= $sebutan ?>
        </a>
    </div>
</div>

<?php if (! empty($bolehKelola)): ?>
    <div class="kartu" style="margin-bottom: 20px;">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">
                    <?= $edit ? 'Ubah Data ' . $sebutan : 'Tetapkan / Perbarui ' . $sebutan ?>
                </div>
                <div class="kartu-sub">
                    Memilih status <strong>Aktif</strong> akan otomatis menetapkan pejabat bersangkutan sebagai pimpinan dusun dan menonaktifkan pejabat lama di dusun tersebut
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
                    Cari Biodata Pejabat dari Database Penduduk (NIK atau Nama)
                </label>
                <div style="position: relative;">
                    <input
                        type="text"
                        id="cariWargaPejabat"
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
                    <label for="inputNikPejabat" class="form-label">NIK <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNikPejabat"
                        name="nik"
                        value="<?= esc(old('nik', $edit['nik'] ?? '')) ?>"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit NIK"
                        class="form-kontrol"
                        data-no-format
                        required
                        autocomplete="off"
                    >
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
                    <label for="inputHpPejabat" class="form-label">Nomor HP / WhatsApp</label>
                    <input
                        type="text"
                        id="inputHpPejabat"
                        name="no_hp"
                        value="<?= esc(old('no_hp', $edit['no_hp'] ?? '')) ?>"
                        inputmode="tel"
                        placeholder="08xxxxxxxxxx"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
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
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputMasaJabatan" class="form-label">Periode / Masa Jabatan</label>
                    <input
                        type="text"
                        id="inputMasaJabatan"
                        name="masa_jabatan"
                        value="<?= esc(old('masa_jabatan', $edit['masa_jabatan'] ?? '')) ?>"
                        placeholder="Contoh: 2024 - 2030"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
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
                <button type="submit" class="tombol tombol-utama">
                    <?= $edit ? 'Simpan Perubahan Jabatan' : 'Simpan & Tetapkan ' . $sebutan ?>
                </button>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Daftar &amp; Riwayat <?= $sebutan ?></div>
            <div class="kartu-sub">Data pejabat berstatus aktif otomatis tersinkron ke data dusun dan Struktur Perangkat Gampong</div>
        </div>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 48px;">No</th>
                    <th>Wilayah Dusun &amp; Jabatan</th>
                    <th>Nama Pejabat &amp; NIK</th>
                    <th>SK &amp; Masa Jabatan</th>
                    <th style="width: 120px;">Status</th>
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
                        $isAktif = (int) ($p['aktif'] ?? 0) === 1;
                        $tglSk   = (! empty($p['tanggal_sk']) && $p['tanggal_sk'] !== '0000-00-00')
                            ? date('d/m/Y', strtotime($p['tanggal_sk']))
                            : '-';
                        ?>
                        <tr>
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
                                    NIK: <?= esc($p['nik'] ?: '-') ?>
                                    <?= ! empty($p['no_hp']) ? ' &bull; HP: ' . esc($p['no_hp']) : '' ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 13px; color: var(--warna-teks-sekunder);">
                                    SK: <strong><?= esc($p['nomor_sk'] ?: '-') ?></strong> (<?= esc($tglSk) ?>)
                                </div>
                                <div style="font-size: 12px; color: var(--warna-redup); margin-top: 2px;">
                                    Periode: <?= esc($p['masa_jabatan'] ?: '-') ?>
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
                                        <a href="<?= site_url('admin/wilayah/kepala-wilayah?ubah=' . (int) $p['id']) ?>" class="tombol tombol-garis tombol-kecil">
                                            Ubah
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
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    function initFormKepalaWilayah() {
        const selectDusun  = document.getElementById('selectDusunKadus');
        const inputJabatan = document.getElementById('inputJabatanKadus');
        const inputCari    = document.getElementById('cariWargaPejabat');
        const boxHasil     = document.getElementById('hasilCariPejabat');
        const inputNik     = document.getElementById('inputNikPejabat');
        const inputNama    = document.getElementById('inputNamaPejabat');
        const inputHp      = document.getElementById('inputHpPejabat');
        const inputTglSk   = document.getElementById('inputTanggalSk');
        const sebutanKadus = <?= json_encode($sebutanKadus ?? 'Kepala Dusun') ?>;
        const urlCari      = <?= json_encode(site_url('admin/wilayah/cari-warga')) ?>;

        if (!inputCari || inputCari.dataset.terpasang === '1') {
            return;
        }
        inputCari.dataset.terpasang = '1';

        if (selectDusun && inputJabatan) {
            selectDusun.addEventListener('change', function () {
                const opsi = this.options[this.selectedIndex];
                const namaDusun = opsi ? (opsi.getAttribute('data-nama-dusun') || '') : '';
                if (namaDusun !== '') {
                    inputJabatan.value = sebutanKadus + ' ' + namaDusun;
                }
            });
        }

        if (inputNik) {
            inputNik.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 16);
            });
        }

        if (inputTglSk) {
            inputTglSk.addEventListener('input', function () {
                let angka = this.value.replace(/\D/g, '').slice(0, 8);
                if (angka.length >= 5) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2, 4) + '/' + angka.slice(4);
                } else if (angka.length >= 3) {
                    this.value = angka.slice(0, 2) + '/' + angka.slice(2);
                } else {
                    this.value = angka;
                }
            });
        }

        let timer = null;
        function tutupHasil() {
            if (boxHasil) {
                boxHasil.style.display = 'none';
                boxHasil.innerHTML = '';
            }
        }

        inputCari.addEventListener('input', function () {
            const q = this.value.trim();
            clearTimeout(timer);
            if (q.length < 2) {
                tutupHasil();
                return;
            }

            timer = setTimeout(function () {
                fetch(urlCari + '?q=' + encodeURIComponent(q), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    const list = Array.isArray(res.hasil) ? res.hasil : [];
                    boxHasil.innerHTML = '';

                    if (list.length === 0) {
                        const kosong = document.createElement('div');
                        kosong.style.padding = '10px 12px';
                        kosong.style.fontSize = '13px';
                        kosong.style.color = '#64748b';
                        kosong.textContent = 'Data penduduk tidak ditemukan.';
                        boxHasil.appendChild(kosong);
                        boxHasil.style.display = 'block';
                        return;
                    }

                    list.forEach(function (w) {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.style.display = 'block';
                        btn.style.width = '100%';
                        btn.style.textAlign = 'left';
                        btn.style.padding = '9px 12px';
                        btn.style.background = '#ffffff';
                        btn.style.border = 'none';
                        btn.style.borderBottom = '1px solid #f1f5f9';
                        btn.style.cursor = 'pointer';
                        btn.style.fontFamily = 'inherit';

                        const atas = document.createElement('div');
                        atas.style.fontWeight = '600';
                        atas.style.fontSize = '13.5px';
                        atas.style.color = '#0f172a';
                        atas.textContent = w.nama_lengkap;

                        const bawah = document.createElement('div');
                        bawah.style.fontSize = '12px';
                        bawah.style.color = '#64748b';
                        bawah.textContent = 'NIK: ' + w.nik + (w.nama_dusun ? ' • ' + w.nama_dusun : '');

                        btn.appendChild(atas);
                        btn.appendChild(bawah);

                        btn.addEventListener('click', function () {
                            if (inputNik) inputNik.value = w.nik || '';
                            if (inputNama) inputNama.value = w.nama_lengkap || '';
                            if (inputHp && w.no_hp) inputHp.value = w.no_hp;
                            if (selectDusun && w.id_dusun && selectDusun.value === '') {
                                selectDusun.value = String(w.id_dusun);
                                selectDusun.dispatchEvent(new Event('change'));
                            }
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
})();
</script>
<?= $this->endSection() ?>
