<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$sebutan       = esc($sebutanDesa ?? 'Gampong');
$isSuper       = ! empty($isSuperAdmin);
$wilayahLabel  = ! empty($akun['nama_dusun']) ? 'Wilayah ' . esc($akun['nama_dusun']) : 'Seluruh Wilayah ' . $sebutan;
$loginTerakhir = ! empty($akun['terakhir_login'])
    ? date('d/m/Y H:i', strtotime((string) $akun['terakhir_login']))
    : 'Sesi pertama';

$namaProfil = trim((string) ($akun['nama_lengkap'] ?? 'Perangkat'));
$bagianNama = preg_split('/\s+/', $namaProfil) ?: ['PR'];
$inisial    = strtoupper(
    substr($bagianNama[0] ?? 'P', 0, 1)
    . (isset($bagianNama[1]) ? substr($bagianNama[1], 0, 1) : substr($bagianNama[0] ?? 'R', 1, 1))
);

$namaFileFoto    = basename(trim((string) ($akun['foto_profil'] ?? '')));
$adaFoto         = $namaFileFoto !== '' && is_file(FCPATH . 'uploads/profil/' . $namaFileFoto);
$urlFoto         = $adaFoto ? site_url('admin/profil-akun/foto/' . $namaFileFoto) : '';
$urlFotoCadangan = $adaFoto ? base_url('uploads/profil/' . $namaFileFoto) : '';
?>

<style>
    .profil-upload-box {
        display: flex;
        align-items: center;
        gap: 18px;
        flex-wrap: wrap;
        padding: 14px;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 12px;
    }
    .profil-avatar-preview {
        width: 88px;
        height: 88px;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #cbd5e1;
        background: var(--warna-utama, #0f766e);
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .profil-upload-aksi {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .profil-upload-btn-pilih {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        margin: 0;
    }

    /* Modal Crop Foto Profil (Dipasang langsung di body agar selalu di lapisan teratas) */
    .crop-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.68);
        backdrop-filter: blur(2px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 12px;
        z-index: 99995;
    }
    .crop-modal-backdrop.terbuka {
        display: flex;
    }
    .crop-modal-kartu {
        width: 100%;
        max-width: 410px;
        max-height: 92vh;
        display: flex;
        flex-direction: column;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.4);
        overflow: hidden;
    }
    .crop-modal-kepala {
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }
    .crop-modal-judul {
        font-size: 0.95rem;
        font-weight: 700;
        color: #0f172a;
    }
    .crop-modal-tutup {
        background: transparent;
        border: none;
        font-size: 1.35rem;
        line-height: 1;
        color: #64748b;
        cursor: pointer;
        padding: 2px 6px;
        border-radius: 6px;
    }
    .crop-modal-tutup:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .crop-modal-badan {
        overflow-y: auto;
        padding: 12px 18px 14px;
    }
    .crop-kanvas-wadah {
        position: relative;
        width: 240px;
        height: 240px;
        margin: 0 auto 10px;
        border-radius: 12px;
        overflow: hidden;
        background: #0f172a;
        border: 2px solid #cbd5e1;
        cursor: grab;
        touch-action: none;
        user-select: none;
    }
    .crop-kanvas-wadah:active {
        cursor: grabbing;
    }
    .crop-kontrol-bar {
        display: flex;
        flex-direction: column;
        gap: 9px;
    }
    .crop-zoom-baris {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12.5px;
        color: #475569;
    }
    .crop-zoom-baris input[type="range"] {
        flex: 1;
        accent-color: var(--warna-utama, #0f766e);
        cursor: pointer;
    }
    .crop-modal-kaki {
        padding: 11px 16px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
</style>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);">Pengaturan Akun Saya</h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Kelola foto profil, identitas tampilan, username masuk, kata sandi, serta tinjau hak akses modul akun Anda
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/dashboard') ?>" class="tombol tombol-garis tombol-kecil">
            Kembali ke Dashboard
        </a>
    </div>
</div>

<!-- Kartu Foto Profil (Gaya Unggah Pengaturan Desa + Crop & Kompresi Otomatis) -->
<div class="kartu" style="margin-bottom: 20px;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Foto Profil Pengguna</div>
            <div class="kartu-sub">Potong rasio 1:1 dan kompres otomatis ke 512&times;512 px; foto lama otomatis diganti saat unggah baru</div>
        </div>
        <?php if ($adaFoto): ?>
            <form method="post" action="<?= site_url('admin/profil-akun/hapus-foto') ?>" style="display: inline;" data-konfirmasi="Hapus foto profil saat ini dan kembali menggunakan inisial nama?" data-konfirmasi-judul="Hapus Foto Profil" data-konfirmasi-jenis="bahaya" data-konfirmasi-tombol="Ya, Hapus Foto">
                <?= csrf_field() ?>
                <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                    Hapus Foto
                </button>
            </form>
        <?php endif; ?>
    </div>

    <form id="formUploadFotoProfil" method="post" action="<?= site_url('admin/profil-akun/simpan-foto') ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="foto_cropped" id="inputFotoCropped" value="">
        <input
            type="file"
            id="inputFileFotoProfil"
            name="foto_profil"
            accept="image/jpeg,image/png,image/webp"
            style="display: none;"
            data-no-format
        >

        <div class="profil-upload-box">
            <div id="wadahPratinjauAvatar" class="profil-avatar-preview">
                <?php if ($adaFoto): ?>
                    <img
                        id="imgPratinjauFoto"
                        src="<?= esc($urlFoto) ?>"
                        onerror="if (this.dataset.fb !== '1') { this.dataset.fb = '1'; this.src = '<?= esc($urlFotoCadangan, 'js') ?>'; }"
                        alt="Foto Profil"
                        style="width: 100%; height: 100%; object-fit: cover; display: block;"
                    >
                <?php else: ?>
                    <span id="teksInisialAvatar"><?= esc($inisial) ?></span>
                    <img id="imgPratinjauFoto" src="" alt="Foto Profil" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                <?php endif; ?>
            </div>

            <div style="flex: 1; min-width: 240px;">
                <div style="font-weight: 600; font-size: 13.5px; color: var(--warna-teks); margin-bottom: 4px;">
                    <?= $adaFoto ? 'Foto Profil Terpasang' : 'Belum Ada Foto Profil' ?>
                </div>
                <div id="infoKompresiFoto" style="font-size: 12.5px; color: var(--warna-redup); line-height: 1.45; margin-bottom: 10px;">
                    Format JPG, PNG, atau WebP (maks. 10 MB). Pilih foto untuk menyesuaikan potongan sebelum disimpan.
                </div>

                <div class="profil-upload-aksi">
                    <label for="inputFileFotoProfil" class="tombol tombol-garis tombol-kecil profil-upload-btn-pilih">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <span><?= $adaFoto ? 'Ganti Foto' : 'Pilih Foto' ?></span>
                    </label>

                    <button type="button" id="btnBukaCropUlang" class="tombol tombol-netral tombol-kecil" style="display: none;">
                        Potong Ulang
                    </button>

                    <button type="submit" id="btnSimpanFotoProfil" class="tombol tombol-utama tombol-kecil" style="display: none;">
                        Simpan Foto Profil
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Modal Interaktif Crop Foto 1:1 -->
<div id="modalCropFoto" class="crop-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="judulModalCrop">
    <div class="crop-modal-kartu">
        <div class="crop-modal-kepala">
            <div id="judulModalCrop" class="crop-modal-judul">Potong &amp; Sesuaikan Foto Profil</div>
            <button type="button" id="btnTutupModalCrop" class="crop-modal-tutup" aria-label="Tutup">&times;</button>
        </div>

        <div class="crop-modal-badan">
            <div class="crop-kanvas-wadah" id="wadahKanvasCrop">
                <canvas id="kanvasCropInteraktif" width="240" height="240"></canvas>
            </div>

            <div class="crop-kontrol-bar">
                <div style="text-align: center; font-size: 11.5px; color: #64748b;">
                    Geser gambar untuk memusatkan posisi, lalu atur zoom
                </div>

                <div class="crop-zoom-baris">
                    <span>Zoom</span>
                    <input type="range" id="sliderZoomCrop" min="1" max="3" step="0.02" value="1">
                    <span id="labelZoomCrop" style="min-width: 38px; text-align: right; font-weight: 600;">1.0x</span>
                </div>

                <div style="display: flex; justify-content: center; gap: 8px;">
                    <button type="button" id="btnPutarKiriCrop" class="tombol tombol-garis tombol-kecil">Putar -90&deg;</button>
                    <button type="button" id="btnPutarKananCrop" class="tombol tombol-garis tombol-kecil">Putar +90&deg;</button>
                    <button type="button" id="btnResetPosisiCrop" class="tombol tombol-netral tombol-kecil">Reset</button>
                </div>
            </div>
        </div>

        <div class="crop-modal-kaki">
            <button type="button" id="btnBatalCrop" class="tombol tombol-netral tombol-kecil">Batal</button>
            <button type="button" id="btnTerapkanCrop" class="tombol tombol-utama tombol-kecil">Terapkan Potongan</button>
        </div>
    </div>
</div>

<div class="grid-2" style="margin-bottom: 20px; align-items: start;">
    <!-- Kartu 1: Informasi Profil & Username -->
    <div class="kartu">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">Identitas &amp; Username Masuk</div>
                <div class="kartu-sub">Perubahan nama atau username akan langsung diterapkan pada sesi aktif</div>
            </div>
            <span class="lencana <?= $isSuper ? 'lencana-hijau' : 'lencana-abu' ?>">
                <?= $isSuper ? 'Super Admin' : 'Perangkat' ?>
            </span>
        </div>

        <div style="padding: 11px 13px; margin-bottom: 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12.5px; color: var(--warna-teks-sekunder); display: grid; gap: 4px;">
            <div><strong>Jabatan / Peran:</strong> <?= esc($akun['jabatan'] ?? '-') ?></div>
            <div><strong>Cakupan Wilayah:</strong> <?= $wilayahLabel ?></div>
            <div><strong>Login Terakhir:</strong> <?= esc($loginTerakhir) ?></div>
        </div>

        <form method="post" action="<?= site_url('admin/profil-akun/simpan-profil') ?>" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-grup">
                <label for="profilNamaLengkap" class="form-label">Nama Lengkap &amp; Gelar <span style="color: var(--warna-bahaya);">*</span></label>
                <input
                    type="text"
                    id="profilNamaLengkap"
                    name="nama_lengkap"
                    value="<?= esc(old('nama_lengkap', $akun['nama_lengkap'] ?? '')) ?>"
                    class="form-kontrol input-nama-gelar"
                    required
                    autocomplete="off"
                >
            </div>

            <div class="grid-2">
                <div class="form-grup">
                    <label for="profilNik" class="form-label">NIK (16 Digit, Opsional)</label>
                    <input
                        type="text"
                        id="profilNik"
                        name="nik"
                        value="<?= esc(old('nik', $akun['nik'] ?? '')) ?>"
                        maxlength="16"
                        inputmode="numeric"
                        placeholder="16 digit NIK"
                        class="form-kontrol"
                        data-no-format
                        autocomplete="off"
                    >
                </div>

                <div class="form-grup">
                    <label for="profilUsername" class="form-label">Username Login <span style="color: var(--warna-bahaya);">*</span></label>
                    <input
                        type="text"
                        id="profilUsername"
                        name="username"
                        value="<?= esc(old('username', $akun['username'] ?? '')) ?>"
                        maxlength="40"
                        class="form-kontrol"
                        data-no-format
                        required
                        autocomplete="off"
                    >
                </div>
            </div>

            <div class="grup-tombol" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
                <button type="submit" class="tombol tombol-utama">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>

    <!-- Kartu 2: Ganti Kata Sandi -->
    <div class="kartu">
        <div class="kartu-header">
            <div>
                <div class="kartu-judul">Keamanan &amp; Kata Sandi</div>
                <div class="kartu-sub">Gunakan kombinasi huruf dan angka minimal 6 karakter</div>
            </div>
        </div>

        <form method="post" action="<?= site_url('admin/profil-akun/simpan-sandi') ?>" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-grup">
                <label for="sandiLamaInput" class="form-label">Kata Sandi Saat Ini <span style="color: var(--warna-bahaya);">*</span></label>
                <div style="display: flex; gap: 6px;">
                    <input
                        type="password"
                        id="sandiLamaInput"
                        name="password_lama"
                        placeholder="Masukkan kata sandi lama"
                        class="form-kontrol"
                        data-no-format
                        required
                        autocomplete="current-password"
                    >
                    <button type="button" class="tombol tombol-garis tombol-kecil btn-intip-sandi" data-target="sandiLamaInput" style="flex-shrink: 0;">Lihat</button>
                </div>
            </div>

            <div class="form-grup">
                <label for="sandiBaruInput" class="form-label">Kata Sandi Baru <span style="color: var(--warna-bahaya);">*</span></label>
                <div style="display: flex; gap: 6px;">
                    <input
                        type="password"
                        id="sandiBaruInput"
                        name="password_baru"
                        placeholder="Minimal 6 karakter"
                        class="form-kontrol"
                        data-no-format
                        required
                        autocomplete="new-password"
                    >
                    <button type="button" class="tombol tombol-garis tombol-kecil btn-intip-sandi" data-target="sandiBaruInput" style="flex-shrink: 0;">Lihat</button>
                </div>
            </div>

            <div class="form-grup">
                <label for="konfirmasiSandiInput" class="form-label">Ulangi Kata Sandi Baru <span style="color: var(--warna-bahaya);">*</span></label>
                <div style="display: flex; gap: 6px;">
                    <input
                        type="password"
                        id="konfirmasiSandiInput"
                        name="konfirmasi_password"
                        placeholder="Ketik ulang kata sandi baru"
                        class="form-kontrol"
                        data-no-format
                        required
                        autocomplete="new-password"
                    >
                    <button type="button" class="tombol tombol-garis tombol-kecil btn-intip-sandi" data-target="konfirmasiSandiInput" style="flex-shrink: 0;">Lihat</button>
                </div>
            </div>

            <div class="grup-tombol" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
                <button type="submit" class="tombol tombol-utama" data-konfirmasi="Simpan kata sandi baru untuk akun Anda?" data-konfirmasi-judul="Konfirmasi Ganti Sandi" data-konfirmasi-tombol="Ya, Perbarui Sandi">
                    Perbarui Kata Sandi
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Kartu 3: Ringkasan Hak Akses Modul Akun -->
<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Ringkasan Hak Akses Modul Akun</div>
            <div class="kartu-sub">Daftar modul dan tindakan yang diizinkan untuk akun Anda saat ini</div>
        </div>
    </div>

    <?php if ($isSuper): ?>
        <div style="padding: 14px; background: var(--warna-utama-lembut); border: 1px solid #bbf7d0; border-radius: 8px; color: var(--warna-utama-gelap); font-size: 13.5px; font-weight: 600;">
            Akun Anda berstatus Super Administrator dengan otoritas penuh ke seluruh modul operasional, pengaturan pemerintahan, dan infrastruktur sistem.
        </div>
    <?php elseif (empty($ringkasanAkses)): ?>
        <div style="padding: 18px; text-align: center; color: var(--warna-redup); font-size: 13.5px;">
            Belum ada hak akses modul khusus yang ditetapkan pada akun ini. Hubungi Administrator <?= $sebutan ?> apabila memerlukan akses modul.
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px;">
            <?php foreach ($ringkasanAkses as $item): ?>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 11px 13px; background: #ffffff;">
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--warna-redup); letter-spacing: 0.03em;">
                        <?= esc($item['grup']) ?>
                    </div>
                    <div style="font-size: 13.5px; font-weight: 700; color: var(--warna-teks); margin: 2px 0 8px;">
                        <?= esc($item['nama']) ?>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 5px;">
                        <?php foreach ($item['aksi'] as $aksiLabel): ?>
                            <span class="lencana lencana-hijau"><?= esc($aksiLabel) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    const UKURAN_KANVAS_PREVIEW = 240;

    function formatUkuranByte(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function perkiraanByteBase64(dataUrl) {
        const idx = dataUrl.indexOf(',');
        if (idx === -1) return 0;
        const b64 = dataUrl.slice(idx + 1);
        return Math.round((b64.length * 3) / 4);
    }

    function initProfilAkun() {
        const inputNik      = document.getElementById('profilNik');
        const inputUsername = document.getElementById('profilUsername');
        const formUpload    = document.getElementById('formUploadFotoProfil');
        const inputFoto     = document.getElementById('inputFileFotoProfil');
        const inputCropped  = document.getElementById('inputFotoCropped');
        const imgPratinjau  = document.getElementById('imgPratinjauFoto');
        const teksInisial   = document.getElementById('teksInisialAvatar');
        const infoKompresi  = document.getElementById('infoKompresiFoto');
        const btnCropUlang  = document.getElementById('btnBukaCropUlang');
        const btnSimpanFoto = document.getElementById('btnSimpanFotoProfil');

        // Hapus sisa modal lama di document.body jika berpindah via PJAX
        document.querySelectorAll('body > #modalCropFoto').forEach(function (elLama) {
            elLama.remove();
        });

        const modalCrop       = document.getElementById('modalCropFoto');
        const btnTutupModal   = document.getElementById('btnTutupModalCrop');
        const btnBatalCrop    = document.getElementById('btnBatalCrop');
        const btnTerapkanCrop = document.getElementById('btnTerapkanCrop');
        const btnPutarKiri    = document.getElementById('btnPutarKiriCrop');
        const btnPutarKanan   = document.getElementById('btnPutarKananCrop');
        const btnResetCrop    = document.getElementById('btnResetPosisiCrop');
        const sliderZoom      = document.getElementById('sliderZoomCrop');
        const labelZoom       = document.getElementById('labelZoomCrop');
        const kanvasCrop      = document.getElementById('kanvasCropInteraktif');

        // Pindahkan modal langsung ke document.body agar tidak terhalang z-index sidebar/topbar
        if (modalCrop && modalCrop.parentElement !== document.body) {
            document.body.appendChild(modalCrop);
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

        document.querySelectorAll('.btn-intip-sandi').forEach(function (btn) {
            if (btn.dataset.terpasang === '1') return;
            btn.dataset.terpasang = '1';
            btn.addEventListener('click', function () {
                const targetId = this.getAttribute('data-target');
                const field    = targetId ? document.getElementById(targetId) : null;
                if (!field) return;
                const tampil   = field.type === 'password';
                field.type     = tampil ? 'text' : 'password';
                this.textContent = tampil ? 'Sembunyi' : 'Lihat';
            });
        });

        // State Cropper Kanvas
        let gambarSumber   = null;
        let ukuranFileAsli = 0;
        let zoomLevel      = 1;
        let rotasiDerajat  = 0;
        let geserX         = 0;
        let geserY         = 0;
        let sedangDrag     = false;
        let titikAwalX     = 0;
        let titikAwalY     = 0;

        function dimensiSetelahRotasi() {
            if (!gambarSumber) return { w: 1, h: 1 };
            const tegak = (Math.abs(rotasiDerajat) % 180) === 90;
            return {
                w: tegak ? gambarSumber.naturalHeight : gambarSumber.naturalWidth,
                h: tegak ? gambarSumber.naturalWidth : gambarSumber.naturalHeight
            };
        }

        function batasiGeseran(ukuranKanvas) {
            if (!gambarSumber) return;
            const dim    = dimensiSetelahRotasi();
            const skala  = Math.max(ukuranKanvas / dim.w, ukuranKanvas / dim.h) * zoomLevel;
            const batasX = Math.max(0, (dim.w * skala - ukuranKanvas) / 2);
            const batasY = Math.max(0, (dim.h * skala - ukuranKanvas) / 2);
            geserX = Math.max(-batasX, Math.min(batasX, geserX));
            geserY = Math.max(-batasY, Math.min(batasY, geserY));
        }

        function gambarKeKanvas(targetCanvas, ukuranOutput, denganOverlay) {
            if (!gambarSumber || !targetCanvas) return;
            const ctx         = targetCanvas.getContext('2d');
            const dim         = dimensiSetelahRotasi();
            const skala       = Math.max(ukuranOutput / dim.w, ukuranOutput / dim.h) * zoomLevel;
            const rasioKanvas = ukuranOutput / UKURAN_KANVAS_PREVIEW;

            ctx.clearRect(0, 0, ukuranOutput, ukuranOutput);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, ukuranOutput, ukuranOutput);

            ctx.save();
            ctx.translate((ukuranOutput / 2) + (geserX * rasioKanvas), (ukuranOutput / 2) + (geserY * rasioKanvas));
            ctx.rotate((rotasiDerajat * Math.PI) / 180);
            ctx.scale(skala, skala);
            ctx.drawImage(
                gambarSumber,
                -gambarSumber.naturalWidth / 2,
                -gambarSumber.naturalHeight / 2
            );
            ctx.restore();

            if (denganOverlay) {
                const sepertiga = ukuranOutput / 3;
                ctx.save();
                ctx.strokeStyle = 'rgba(255, 255, 255, 0.38)';
                ctx.lineWidth   = 1;
                ctx.beginPath();
                ctx.moveTo(sepertiga, 0); ctx.lineTo(sepertiga, ukuranOutput);
                ctx.moveTo(sepertiga * 2, 0); ctx.lineTo(sepertiga * 2, ukuranOutput);
                ctx.moveTo(0, sepertiga); ctx.lineTo(ukuranOutput, sepertiga);
                ctx.moveTo(0, sepertiga * 2); ctx.lineTo(ukuranOutput, sepertiga * 2);
                ctx.stroke();

                ctx.strokeStyle = 'rgba(20, 184, 166, 0.95)';
                ctx.lineWidth   = 2;
                ctx.strokeRect(1, 1, ukuranOutput - 2, ukuranOutput - 2);
                ctx.restore();
            }
        }

        function renderKanvasInteraktif() {
            batasiGeseran(UKURAN_KANVAS_PREVIEW);
            gambarKeKanvas(kanvasCrop, UKURAN_KANVAS_PREVIEW, true);
            if (labelZoom) {
                labelZoom.textContent = zoomLevel.toFixed(1) + 'x';
            }
        }

        function bukaModalCrop() {
            if (!modalCrop || !gambarSumber) return;
            modalCrop.classList.add('terbuka');
            renderKanvasInteraktif();
        }

        function tutupModalCrop() {
            if (modalCrop) modalCrop.classList.remove('terbuka');
        }

        function resetTransformCrop() {
            zoomLevel     = 1;
            rotasiDerajat = 0;
            geserX        = 0;
            geserY        = 0;
            if (sliderZoom) sliderZoom.value = '1';
            renderKanvasInteraktif();
        }

        function hasilkanDataUrlCropped() {
            if (!gambarSumber) return '';
            const kanvasHasil  = document.createElement('canvas');
            kanvasHasil.width  = 512;
            kanvasHasil.height = 512;
            gambarKeKanvas(kanvasHasil, 512, false);
            return kanvasHasil.toDataURL('image/jpeg', 0.85);
        }

        function terapkanHasilPotongan() {
            const dataUrlJpeg = hasilkanDataUrlCropped();
            if (!dataUrlJpeg || !dataUrlJpeg.startsWith('data:image/')) {
                return false;
            }

            const ukuranHasil = perkiraanByteBase64(dataUrlJpeg);

            if (inputCropped) {
                inputCropped.value = dataUrlJpeg;
            }

            if (imgPratinjau) {
                imgPratinjau.removeAttribute('onerror');
                imgPratinjau.src = dataUrlJpeg;
                imgPratinjau.style.display = 'block';
            }
            if (teksInisial) {
                teksInisial.style.display = 'none';
            }

            if (infoKompresi) {
                infoKompresi.style.color = '#15803d';
                infoKompresi.textContent = 'Hasil potongan siap disimpan — 512×512 px (' + formatUkuranByte(ukuranFileAsli) + ' → ' + formatUkuranByte(ukuranHasil) + '). Klik Simpan Foto Profil.';
            }

            if (btnCropUlang) btnCropUlang.style.display = 'inline-flex';
            if (btnSimpanFoto) {
                btnSimpanFoto.style.display = 'inline-flex';
                btnSimpanFoto.disabled = false;
            }

            return true;
        }

        if (kanvasCrop) {
            kanvasCrop.addEventListener('pointerdown', function (e) {
                sedangDrag = true;
                titikAwalX = e.clientX - geserX;
                titikAwalY = e.clientY - geserY;
                try { kanvasCrop.setPointerCapture(e.pointerId); } catch (err) {}
            });

            kanvasCrop.addEventListener('pointermove', function (e) {
                if (!sedangDrag) return;
                geserX = e.clientX - titikAwalX;
                geserY = e.clientY - titikAwalY;
                renderKanvasInteraktif();
            });

            kanvasCrop.addEventListener('pointerup', function (e) {
                sedangDrag = false;
                try { kanvasCrop.releasePointerCapture(e.pointerId); } catch (err) {}
            });

            kanvasCrop.addEventListener('wheel', function (e) {
                e.preventDefault();
                const delta = e.deltaY < 0 ? 0.1 : -0.1;
                zoomLevel = Math.max(1, Math.min(3, +(zoomLevel + delta).toFixed(2)));
                if (sliderZoom) sliderZoom.value = String(zoomLevel);
                renderKanvasInteraktif();
            }, { passive: false });
        }

        if (sliderZoom) {
            sliderZoom.addEventListener('input', function () {
                zoomLevel = parseFloat(this.value) || 1;
                renderKanvasInteraktif();
            });
        }

        if (btnPutarKiri) {
            btnPutarKiri.addEventListener('click', function () {
                rotasiDerajat = (rotasiDerajat - 90) % 360;
                geserX = 0; geserY = 0;
                renderKanvasInteraktif();
            });
        }

        if (btnPutarKanan) {
            btnPutarKanan.addEventListener('click', function () {
                rotasiDerajat = (rotasiDerajat + 90) % 360;
                geserX = 0; geserY = 0;
                renderKanvasInteraktif();
            });
        }

        if (btnResetCrop) {
            btnResetCrop.addEventListener('click', resetTransformCrop);
        }

        if (btnTutupModal) {
            btnTutupModal.addEventListener('click', tutupModalCrop);
        }

        if (btnBatalCrop) {
            btnBatalCrop.addEventListener('click', tutupModalCrop);
        }

        if (btnCropUlang) {
            btnCropUlang.addEventListener('click', bukaModalCrop);
        }

        if (btnTerapkanCrop) {
            btnTerapkanCrop.addEventListener('click', function () {
                if (terapkanHasilPotongan()) {
                    tutupModalCrop();
                }
            });
        }

        if (inputFoto) {
            inputFoto.addEventListener('change', function () {
                const fileDipilih = this.files && this.files[0] ? this.files[0] : null;
                if (!fileDipilih) return;

                if (fileDipilih.size > 10 * 1024 * 1024) {
                    if (infoKompresi) {
                        infoKompresi.style.color = '#b91c1c';
                        infoKompresi.textContent = 'Ukuran file terlalu besar (maksimal 10 MB).';
                    }
                    this.value = '';
                    return;
                }

                ukuranFileAsli = fileDipilih.size;

                // Baca via FileReader agar data URL permanen dan aman dipakai berulang di kanvas
                const pembaca = new FileReader();
                pembaca.onload = function (ev) {
                    const imgBaru = new Image();
                    imgBaru.onload = function () {
                        gambarSumber = imgBaru;
                        resetTransformCrop();
                        // Otomatis siapkan potongan awal agar tombol simpan langsung siap bahkan sebelum modal ditutup
                        terapkanHasilPotongan();
                        bukaModalCrop();
                    };
                    imgBaru.onerror = function () {
                        if (infoKompresi) {
                            infoKompresi.style.color = '#b91c1c';
                            infoKompresi.textContent = 'File gambar tidak dapat dibaca. Pilih file JPG atau PNG yang valid.';
                        }
                    };
                    imgBaru.src = ev.target.result;
                };
                pembaca.readAsDataURL(fileDipilih);
            });
        }

        if (formUpload) {
            formUpload.addEventListener('submit', function () {
                // Jika hasil crop belum terisi namun gambar sumber sudah dipilih, potong otomatis saat submit
                if (inputCropped && inputCropped.value === '' && gambarSumber) {
                    terapkanHasilPotongan();
                }
                // Kosongkan input file mentah hanya jika payload Base64 terkompresi sudah terisi agar unggahan super ringan
                if (inputCropped && inputCropped.value !== '' && inputFoto) {
                    inputFoto.value = '';
                }
                if (btnSimpanFoto) {
                    btnSimpanFoto.disabled = true;
                    btnSimpanFoto.textContent = 'Menyimpan...';
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initProfilAkun);
    } else {
        initProfilAkun();
    }
})();
</script>
<?= $this->endSection() ?>
