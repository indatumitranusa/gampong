<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$isUbah = ($mode ?? 'tambah') === 'ubah';
$action = $isUbah
    ? site_url('admin/wilayah/perbarui/' . (int) ($dusun['id'] ?? 0))
    : site_url('admin/wilayah/simpan');
?>

<div style="max-width: 780px; margin: 0 auto;">
    <div class="flex-antara" style="margin-bottom: 18px;">
        <div>
            <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);"><?= esc($judul_halaman) ?></h2>
            <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
                Lengkapi identitas wilayah dusun dan tetapkan pejabat kepala dusun dari data kependudukan
            </p>
        </div>
        <a href="<?= site_url('admin/wilayah') ?>" class="tombol tombol-garis tombol-kecil">
            &larr; Kembali ke Daftar Wilayah
        </a>
    </div>

    <div class="kartu">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">Identitas Wilayah &amp; Kepala Dusun</div>
                <div class="kartu-sub">Kolom bertanda bintang merah wajib diisi</div>
            </div>
        </div>

        <form method="post" action="<?= $action ?>" autocomplete="off">
            <?= csrf_field() ?>

            <div class="grid-2">
                <div class="form-grup">
                    <label for="inputKodeDusun" class="form-label">Kode Dusun</label>
                    <input
                        type="text"
                        id="inputKodeDusun"
                        name="kode_dusun"
                        value="<?= esc(old('kode_dusun', $dusun['kode_dusun'] ?? '')) ?>"
                        maxlength="20"
                        placeholder="Contoh: DSN-01"
                        class="form-kontrol input-kapital"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputNamaDusun" class="form-label">Nama Dusun <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="inputNamaDusun"
                        name="nama_dusun"
                        value="<?= esc(old('nama_dusun', $dusun['nama_dusun'] ?? '')) ?>"
                        maxlength="120"
                        placeholder="Contoh: Dusun Cot Meurak"
                        class="form-kontrol"
                        required
                        autocomplete="off"
                    >
                </div>
            </div>

            <div class="grid-2">
                <div class="form-grup">
                    <label for="inputCakupan" class="form-label">Cakupan Lorong / RT / RW</label>
                    <input
                        type="text"
                        id="inputCakupan"
                        name="cakupan_wilayah"
                        value="<?= esc(old('cakupan_wilayah', $dusun['cakupan_wilayah'] ?? '')) ?>"
                        maxlength="255"
                        placeholder="Contoh: Lorong Masjid, Lorong Meunasah"
                        class="form-kontrol"
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="selectStatusDusun" class="form-label">Status Wilayah</label>
                    <?php $statusVal = (string) old('aktif', (string) ($dusun['aktif'] ?? '1')); ?>
                    <select id="selectStatusDusun" name="aktif" class="form-kontrol">
                        <option value="1" <?= $statusVal === '1' ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= $statusVal === '0' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>

            <div style="margin: 18px 0; padding: 14px; background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: var(--radius-sedang);">
                <label for="inputCariKadus" class="form-label" style="color: var(--warna-utama-gelap);">
                    Cari Kepala Dusun dari Database Penduduk (Ketik NIK atau Nama)
                </label>
                <div style="position: relative;">
                    <input
                        type="text"
                        id="inputCariKadus"
                        placeholder="Ketik minimal 2 huruf nama atau angka NIK warga..."
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                    <div
                        id="hasilCariKadus"
                        style="display: none; position: absolute; left: 0; right: 0; top: calc(100% + 4px); background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: var(--bayangan-sedang); max-height: 220px; overflow-y: auto; z-index: 60;"
                    ></div>
                </div>
                <div style="margin-top: 6px; font-size: 12px; color: var(--warna-utama);">
                    Pilih warga dari daftar hasil pencarian untuk mengisi NIK dan nama lengkap bergelar secara otomatis.
                </div>
            </div>

            <div class="grid-3">
                <div class="form-grup">
                    <label for="inputNikKadus" class="form-label">NIK Kepala Dusun</label>
                    <input
                        type="text"
                        id="inputNikKadus"
                        name="nik_kepala_dusun"
                        value="<?= esc(old('nik_kepala_dusun', $dusun['nik_kepala_dusun'] ?? '')) ?>"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit NIK"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputNamaKadus" class="form-label">Nama Lengkap Kepala Dusun</label>
                    <input
                        type="text"
                        id="inputNamaKadus"
                        name="nama_kepala_dusun"
                        value="<?= esc(old('nama_kepala_dusun', $dusun['nama_kepala_dusun'] ?? '')) ?>"
                        maxlength="150"
                        placeholder="Nama lengkap beserta gelar"
                        class="form-kontrol input-nama-gelar"
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="inputHpKadus" class="form-label">Nomor HP / WhatsApp</label>
                    <input
                        type="text"
                        id="inputHpKadus"
                        name="no_hp_kepala_dusun"
                        value="<?= esc(old('no_hp_kepala_dusun', $dusun['no_hp_kepala_dusun'] ?? '')) ?>"
                        maxlength="25"
                        inputmode="tel"
                        placeholder="08xxxxxxxxxx"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>
            </div>

            <div class="form-grup">
                <label for="inputBatasWilayah" class="form-label">Batas-Batas Wilayah (Opsional)</label>
                <textarea
                    id="inputBatasWilayah"
                    name="batas_wilayah"
                    rows="2"
                    placeholder="Contoh: Utara berbatasan dengan Gampong..., Selatan berbatasan dengan Dusun..."
                    class="form-kontrol"
                    autocomplete="off"
                ><?= esc(old('batas_wilayah', $dusun['batas_wilayah'] ?? '')) ?></textarea>
            </div>

            <div class="form-grup">
                <label for="inputKeteranganDusun" class="form-label">Keterangan Tambahan (Opsional)</label>
                <textarea
                    id="inputKeteranganDusun"
                    name="keterangan"
                    rows="2"
                    placeholder="Catatan geografis atau administratif dusun"
                    class="form-kontrol"
                    autocomplete="off"
                ><?= esc(old('keterangan', $dusun['keterangan'] ?? '')) ?></textarea>
            </div>

            <div class="flex-antara" style="padding-top: 14px; border-top: 1px solid var(--warna-batas); justify-content: flex-end;">
                <a href="<?= site_url('admin/wilayah') ?>" class="tombol tombol-garis">Batal</a>
                <button type="submit" class="tombol tombol-utama">
                    <?= $isUbah ? 'Simpan Perubahan Wilayah' : 'Simpan Wilayah Dusun' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    function initFormWilayah() {
        const inputCari  = document.getElementById('inputCariKadus');
        const boxHasil   = document.getElementById('hasilCariKadus');
        const inputNik   = document.getElementById('inputNikKadus');
        const inputNama  = document.getElementById('inputNamaKadus');
        const inputHp    = document.getElementById('inputHpKadus');
        const urlCari    = <?= json_encode(site_url('admin/wilayah/cari-warga')) ?>;

        if (!inputCari || !boxHasil || inputCari.dataset.terpasang === '1') {
            return;
        }
        inputCari.dataset.terpasang = '1';

        if (inputNik) {
            inputNik.addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 16);
            });
        }

        let timerCari = null;

        function sembunyikanHasil() {
            boxHasil.style.display = 'none';
            boxHasil.innerHTML = '';
        }

        inputCari.addEventListener('input', function () {
            const kata = this.value.trim();
            clearTimeout(timerCari);

            if (kata.length < 2) {
                sembunyikanHasil();
                return;
            }

            timerCari = setTimeout(function () {
                fetch(urlCari + '?q=' + encodeURIComponent(kata), {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    const daftar = Array.isArray(data.hasil) ? data.hasil : [];
                    boxHasil.innerHTML = '';

                    if (daftar.length === 0) {
                        const kosong = document.createElement('div');
                        kosong.style.padding = '10px 12px';
                        kosong.style.fontSize = '13px';
                        kosong.style.color = '#64748b';
                        kosong.textContent = 'Data penduduk tidak ditemukan.';
                        boxHasil.appendChild(kosong);
                        boxHasil.style.display = 'block';
                        return;
                    }

                    daftar.forEach(function (warga) {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.style.display = 'block';
                        item.style.width = '100%';
                        item.style.textAlign = 'left';
                        item.style.padding = '9px 12px';
                        item.style.background = '#ffffff';
                        item.style.border = 'none';
                        item.style.borderBottom = '1px solid #f1f5f9';
                        item.style.cursor = 'pointer';
                        item.style.fontFamily = 'inherit';

                        const barisNama = document.createElement('div');
                        barisNama.style.fontWeight = '600';
                        barisNama.style.fontSize = '13.5px';
                        barisNama.style.color = '#0f172a';
                        barisNama.textContent = warga.nama_lengkap;

                        const barisInfo = document.createElement('div');
                        barisInfo.style.fontSize = '12px';
                        barisInfo.style.color = '#64748b';
                        barisInfo.textContent = 'NIK: ' + warga.nik + (warga.nama_dusun ? ' • ' + warga.nama_dusun : '');

                        item.appendChild(barisNama);
                        item.appendChild(barisInfo);

                        item.addEventListener('mouseenter', function () {
                            this.style.background = '#ecfdf5';
                        });
                        item.addEventListener('mouseleave', function () {
                            this.style.background = '#ffffff';
                        });

                        item.addEventListener('click', function () {
                            if (inputNik) inputNik.value = warga.nik || '';
                            if (inputNama) inputNama.value = warga.nama_lengkap || '';
                            if (inputHp && warga.no_hp) inputHp.value = warga.no_hp;
                            inputCari.value = warga.nama_lengkap + ' (' + warga.nik + ')';
                            sembunyikanHasil();
                        });

                        boxHasil.appendChild(item);
                    });

                    boxHasil.style.display = 'block';
                })
                .catch(function () {
                    sembunyikanHasil();
                });
            }, 260);
        });

        document.addEventListener('click', function (e) {
            if (!boxHasil.contains(e.target) && e.target !== inputCari) {
                sembunyikanHasil();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFormWilayah);
    } else {
        initFormWilayah();
    }
})();
</script>
<?= $this->endSection() ?>
