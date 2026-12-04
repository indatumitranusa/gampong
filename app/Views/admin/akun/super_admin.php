<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$edit = $akunEdit ?? null;
?>

<div class="flex-antara" style="margin-bottom: 18px;">
    <div>
        <h2 style="font-size: 1.2rem; font-weight: 700; color: var(--warna-teks);">Pengelolaan Akun Super Administrator</h2>
        <p style="font-size: 0.85rem; color: var(--warna-redup); margin-top: 2px;">
            Kredensial pengelola tertinggi sistem dengan akses penuh seluruh modul dan infrastruktur aplikasi
        </p>
    </div>
    <div class="grup-tombol">
        <a href="<?= site_url('admin/akun-perangkat') ?>" class="tombol tombol-garis tombol-kecil">
            Akun Perangkat
        </a>
        <a href="<?= site_url('admin/profil-akun') ?>" class="tombol tombol-garis tombol-kecil">
            Profil Saya
        </a>
    </div>
</div>

<div class="grid-3" style="margin-bottom: 18px;">
    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['total_akun'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Total Akun Super Admin</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['akun_aktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Super Admin Aktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg>
            </span>
        </div>
    </div>

    <div class="kartu-stat">
        <div>
            <div class="kartu-stat-nilai"><?= number_format((int) ($ringkasan['akun_nonaktif'] ?? 0), 0, ',', '.') ?></div>
            <div class="kartu-stat-label">Super Admin Nonaktif</div>
        </div>
        <div class="kartu-stat-ikon">
            <span class="ikon-wadah">
                <svg class="ikon" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15 9l-6 6"/><path d="M9 9l6 6"/></svg>
            </span>
        </div>
    </div>
</div>

<div class="kartu" style="margin-bottom: 20px;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">
                <?= $edit ? 'Ubah Kredensial Super Admin: ' . esc($edit['nama_lengkap']) : 'Tambah Akun Super Administrator' ?>
            </div>
            <div class="kartu-sub">
                Akun Super Admin memiliki otoritas penuh tanpa batasan wilayah dusun maupun matriks modul
            </div>
        </div>
        <?php if ($edit): ?>
            <a href="<?= site_url('admin/super-admin') ?>" class="tombol tombol-netral tombol-kecil">
                Batal Ubah
            </a>
        <?php endif; ?>
    </div>

    <form method="post" action="<?= site_url('admin/super-admin/simpan') ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">

        <div class="grid-3">
            <div class="form-grup">
                <label for="saNamaLengkap" class="form-label">Nama Lengkap &amp; Gelar <span style="color: var(--warna-bahaya);">*</span></label>
                <input
                    type="text"
                    id="saNamaLengkap"
                    name="nama_lengkap"
                    value="<?= esc(old('nama_lengkap', $edit['nama_lengkap'] ?? '')) ?>"
                    placeholder="Nama pengelola sistem"
                    class="form-kontrol input-nama-gelar"
                    required
                    autocomplete="off"
                >
            </div>

            <div class="form-grup">
                <label for="saJabatan" class="form-label">Label Peran / Jabatan</label>
                <input
                    type="text"
                    id="saJabatan"
                    name="jabatan"
                    value="<?= esc(old('jabatan', $edit['jabatan'] ?? 'Super Administrator')) ?>"
                    placeholder="Contoh: Super Administrator, Admin Sistem"
                    class="form-kontrol"
                    autocomplete="off"
                >
            </div>

            <div class="form-grup">
                <label for="saNik" class="form-label">NIK (16 Digit, Opsional)</label>
                <input
                    type="text"
                    id="saNik"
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

        <div class="grid-3">
            <div class="form-grup">
                <label for="saUsername" class="form-label">Username Login <span style="color: var(--warna-bahaya);">*</span></label>
                <input
                    type="text"
                    id="saUsername"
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
                <label for="saPassword" class="form-label">
                    Kata Sandi <?= $edit ? '(Kosongkan jika tetap)' : '<span style="color: var(--warna-bahaya);">*</span>' ?>
                </label>
                <input
                    type="password"
                    id="saPassword"
                    name="password"
                    placeholder="<?= $edit ? 'Isi jika ingin mengganti sandi' : 'Minimal 6 karakter' ?>"
                    class="form-kontrol"
                    data-no-format
                    <?= $edit ? '' : 'required' ?>
                    autocomplete="new-password"
                >
            </div>

            <div class="form-grup">
                <label for="saStatus" class="form-label">Status Akun</label>
                <?php $statusVal = (string) old('status_aktif', (string) ($edit['status_aktif'] ?? '1')); ?>
                <select id="saStatus" name="status_aktif" class="form-kontrol">
                    <option value="1" <?= $statusVal === '1' ? 'selected' : '' ?>>Aktif (Bisa Masuk)</option>
                    <option value="0" <?= $statusVal === '0' ? 'selected' : '' ?>>Nonaktif (Diblokir)</option>
                </select>
            </div>
        </div>

        <div class="grup-tombol" style="justify-content: flex-end; padding-top: 10px; border-top: 1px solid var(--warna-batas);">
            <?php if ($edit): ?>
                <a href="<?= site_url('admin/super-admin') ?>" class="tombol tombol-netral">Batal</a>
            <?php endif; ?>
            <button type="submit" class="tombol tombol-utama">
                <?= $edit ? 'Simpan Perubahan Super Admin' : 'Tambah Akun Super Admin' ?>
            </button>
        </div>
    </form>
</div>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul">Daftar Akun Super Administrator</div>
            <div class="kartu-sub">Akun-akun berikut disembunyikan dari daftar akun perangkat operator biasa</div>
        </div>
    </div>

    <div class="tabel-pembungkus">
        <table class="tabel">
            <thead>
                <tr>
                    <th style="width: 44px;">No</th>
                    <th>Nama Pemegang &amp; Peran</th>
                    <th>Username</th>
                    <th>Login Terakhir</th>
                    <th style="width: 105px;">Status</th>
                    <th style="width: 165px; text-align: right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarAkun)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 28px 16px; color: var(--warna-redup);">
                            Belum ada akun Super Administrator terdaftar.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarAkun as $i => $ak): ?>
                        <?php
                        $isAktif       = (int) ($ak['status_aktif'] ?? 0) === 1;
                        $isDiriSendiri = (int) ($ak['id'] ?? 0) === (int) ($idLoginSekarang ?? 0);
                        $sedangDiubah  = $edit && (int) ($ak['id'] ?? 0) === (int) ($edit['id'] ?? 0);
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
                                    <?= esc($ak['jabatan'] ?: 'Super Administrator') ?>
                                    <?= ! empty($ak['nik']) ? ' &bull; NIK: ' . esc($ak['nik']) : '' ?>
                                </div>
                            </td>
                            <td>
                                <span style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 600; font-size: 13px; color: var(--warna-teks);">
                                    <?= esc($ak['username']) ?>
                                </span>
                            </td>
                            <td style="font-size: 12.5px; color: var(--warna-redup);">
                                <?= esc($loginTerakhir) ?>
                            </td>
                            <td>
                                <?php if (! $isDiriSendiri): ?>
                                    <form method="post" action="<?= site_url('admin/super-admin/toggle-status/' . (int) $ak['id']) ?>" style="display: inline;">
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
                            <td style="text-align: right; white-space: nowrap;">
                                <div class="grup-tombol" style="justify-content: flex-end;">
                                    <a href="<?= site_url('admin/super-admin?ubah=' . (int) $ak['id']) ?>" class="tombol <?= $sedangDiubah ? 'tombol-utama' : 'tombol-garis' ?> tombol-kecil">
                                        <?= $sedangDiubah ? 'Sedang Diubah' : 'Ubah' ?>
                                    </a>
                                    <?php if (! $isDiriSendiri): ?>
                                        <form method="post" action="<?= site_url('admin/super-admin/hapus/' . (int) $ak['id']) ?>" style="display: inline;" onsubmit="return confirm('Hapus akun Super Admin <?= esc($ak['nama_lengkap'], 'js') ?>?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="tombol tombol-bahaya tombol-kecil">
                                                Hapus
                                            </button>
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
</div>

<script>
(function () {
    function initSuperAdmin() {
        const inputNik      = document.getElementById('saNik');
        const inputUsername = document.getElementById('saUsername');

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
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSuperAdmin);
    } else {
        initSuperAdmin();
    }
    document.addEventListener('pjax:complete', initSuperAdmin);
})();
</script>
<?= $this->endSection() ?>
