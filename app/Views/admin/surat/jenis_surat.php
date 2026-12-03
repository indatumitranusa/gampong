<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<style>
    .surat-jenis-wrap {
        max-width: 1120px;
        margin: 0 auto;
    }
    .surat-jenis-header {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        margin-bottom: 18px;
    }
    .surat-jenis-judul {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 700;
        color: #0f172a;
    }
    .surat-jenis-subjudul {
        margin: 4px 0 0;
        font-size: 0.85rem;
        color: #64748b;
    }
    .surat-jenis-aksi-atas {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .btn-panel-utama {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 15px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #ffffff;
        background: var(--warna-utama, #0f766e);
        border: 1px solid var(--warna-utama, #0f766e);
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: opacity 0.15s ease, transform 0.1s ease;
    }
    .btn-panel-utama:hover {
        opacity: 0.92;
    }
    .btn-panel-sekunder {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 8px 14px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #334155;
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        cursor: pointer;
        text-decoration: none;
        transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .btn-panel-sekunder:hover {
        background: #f8fafc;
        border-color: #94a3b8;
    }
    .surat-kartu {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .surat-kartu-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 13px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        font-size: 0.9rem;
        font-weight: 700;
        color: #0f172a;
    }
    .surat-tabel-wrap {
        width: 100%;
        overflow-x: auto;
    }
    .surat-tabel {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.86rem;
    }
    .surat-tabel thead th {
        padding: 11px 16px;
        text-align: left;
        font-size: 0.76rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        color: #475569;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .surat-tabel tbody td {
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #1e293b;
    }
    .surat-tabel tbody tr:last-child td {
        border-bottom: none;
    }
    .surat-tabel tbody tr:hover {
        background: #f8fafc;
    }
    .badge-kode-surat {
        display: inline-block;
        padding: 3px 9px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.78rem;
        font-weight: 700;
        color: #0f766e;
        background: #f0fdfa;
        border: 1px solid #ccfbf1;
        border-radius: 6px;
    }
    .badge-status-aktif {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        font-size: 0.75rem;
        font-weight: 600;
        color: #15803d;
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 999px;
    }
    .badge-status-nonaktif {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        font-size: 0.75rem;
        font-weight: 600;
        color: #475569;
        background: #f1f5f9;
        border: 1px solid #cbd5e1;
        border-radius: 999px;
    }
    .btn-aksi-tabel {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 5px 10px;
        font-size: 0.78rem;
        font-weight: 600;
        border-radius: 7px;
        cursor: pointer;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        transition: all 0.15s ease;
    }
    .btn-aksi-tabel.ubah {
        color: #b45309;
        background: #fffbeb;
        border-color: #fde68a;
    }
    .btn-aksi-tabel.ubah:hover {
        background: #fef3c7;
        border-color: #fcd34d;
    }
    .btn-aksi-tabel.toggle:hover {
        background: #f1f5f9;
        border-color: #94a3b8;
    }

    /* Modal Kustom Panel */
    .panel-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(2px);
        z-index: 1400;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .panel-modal-overlay.terbuka {
        display: flex;
    }
    .panel-modal-kotak {
        width: 100%;
        max-width: 700px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 20px 28px -8px rgba(15, 23, 42, 0.22);
        overflow: hidden;
        animation: modalMuncul 0.16s ease-out;
    }
    @keyframes modalMuncul {
        from { opacity: 0; transform: translateY(-8px) scale(0.99); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    .panel-modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 14px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .panel-modal-judul {
        margin: 0;
        font-size: 0.98rem;
        font-weight: 700;
        color: #0f172a;
    }
    .panel-modal-tutup {
        width: 30px;
        height: 30px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        border-radius: 7px;
        color: #64748b;
        font-size: 1.15rem;
        line-height: 1;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .panel-modal-tutup:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    .panel-modal-body {
        padding: 18px 20px;
        max-height: calc(100vh - 175px);
        overflow-y: auto;
    }
    .panel-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 8px;
        padding: 12px 20px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }
    .surat-grid-3 {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
        gap: 12px;
        margin-bottom: 12px;
    }
    .surat-field {
        margin-bottom: 12px;
    }
    .surat-label {
        display: block;
        font-size: 0.82rem;
        font-weight: 600;
        color: #1e293b;
        margin-bottom: 5px;
    }
    .surat-input {
        width: 100%;
        padding: 8px 11px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.88rem;
        color: #0f172a;
        background: #ffffff;
        box-sizing: border-box;
    }
    .surat-input:focus {
        outline: none;
        border-color: var(--warna-utama, #0f766e);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.12);
    }
</style>

<div class="surat-jenis-wrap">
    <div class="surat-jenis-header">
        <div>
            <h2 class="surat-jenis-judul"><?= esc($judul_halaman) ?></h2>
            <p class="surat-jenis-subjudul">Atur kode klasifikasi nomor, judul cetak, dan redaksi pembuka maupun penutup setiap jenis surat</p>
        </div>
        <div class="surat-jenis-aksi-atas">
            <?php if ($bolehUbah): ?>
                <button type="button" class="btn-panel-utama" onclick="bukaModalJenis(null)">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                    <span>Tambah Jenis Surat</span>
                </button>
            <?php endif; ?>
            <a href="<?= site_url('admin/surat') ?>" class="btn-panel-sekunder">
                <span>&larr; Kembali ke Pelayanan Surat</span>
            </a>
        </div>
    </div>

    <div class="surat-kartu">
        <div class="surat-kartu-header">
            <span>Daftar Jenis &amp; Templat Layanan Surat</span>
            <span style="font-size: 0.78rem; font-weight: 600; color: #64748b;">Total: <?= count($daftarJenis) ?> Templat</span>
        </div>
        <div class="surat-tabel-wrap">
            <table class="surat-tabel">
                <thead>
                    <tr>
                        <th style="width: 95px;">Kode</th>
                        <th style="width: 110px;">Klasifikasi</th>
                        <th>Nama Layanan &amp; Judul Cetak</th>
                        <th>Deskripsi Singkat</th>
                        <th style="width: 110px;">Status</th>
                        <?php if ($bolehUbah): ?>
                            <th style="text-align: right; width: 170px;">Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarJenis)): ?>
                        <tr>
                            <td colspan="<?= $bolehUbah ? 6 : 5 ?>" style="text-align: center; padding: 28px 16px; color: #64748b;">
                                Belum ada templat jenis surat yang terdaftar.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarJenis as $j): ?>
                            <tr>
                                <td>
                                    <span class="badge-kode-surat"><?= esc($j['kode_surat']) ?></span>
                                </td>
                                <td style="font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-weight: 700; color: #334155;">
                                    <?= esc($j['klasifikasi_nomor']) ?>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #0f172a;"><?= esc($j['nama_surat']) ?></div>
                                    <div style="font-size: 0.78rem; color: #64748b; margin-top: 2px;">Judul Cetak: <?= esc($j['judul_cetak']) ?></div>
                                </td>
                                <td style="color: #64748b; max-width: 340px;">
                                    <?= esc($j['deskripsi'] ?: '-') ?>
                                </td>
                                <td>
                                    <?php if ((int) $j['aktif'] === 1): ?>
                                        <span class="badge-status-aktif">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge-status-nonaktif">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($bolehUbah): ?>
                                    <td style="text-align: right; white-space: nowrap;">
                                        <div style="display: inline-flex; align-items: center; gap: 6px;">
                                            <button type="button" class="btn-aksi-tabel ubah" onclick='bukaModalJenis(<?= json_encode($j, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)' title="Ubah Templat">
                                                <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                                <span>Ubah</span>
                                            </button>
                                            <form method="post" action="<?= site_url('admin/surat/jenis/toggle/' . $j['id']) ?>" style="display: inline; margin: 0;">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn-aksi-tabel toggle" title="<?= (int) $j['aktif'] === 1 ? 'Nonaktifkan Layanan' : 'Aktifkan Layanan' ?>">
                                                    <?= (int) $j['aktif'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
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
</div>

<!-- Modal Tambah / Ubah Jenis Surat -->
<div class="panel-modal-overlay" id="modalJenisSurat" role="dialog" aria-modal="true" aria-labelledby="judulModalJenis" onclick="if (event.target === this) tutupModalJenis();">
    <div class="panel-modal-kotak">
        <form method="post" action="<?= site_url('admin/surat/jenis/simpan') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="jenisId" value="0">

            <div class="panel-modal-header">
                <h3 class="panel-modal-judul" id="judulModalJenis">Tambah Jenis Layanan Surat</h3>
                <button type="button" class="panel-modal-tutup" onclick="tutupModalJenis()" aria-label="Tutup">&times;</button>
            </div>

            <div class="panel-modal-body">
                <div class="surat-grid-3">
                    <div>
                        <label class="surat-label" for="jenisKode">Kode Singkat <span style="color: #dc2626;">*</span></label>
                        <input type="text" name="kode_surat" id="jenisKode" class="form-kontrol surat-input input-kapital" data-kapital placeholder="Contoh: SKD" required autocomplete="off">
                    </div>
                    <div>
                        <label class="surat-label" for="jenisKlasifikasi">Klasifikasi Nomor <span style="color: #dc2626;">*</span></label>
                        <input type="text" name="klasifikasi_nomor" id="jenisKlasifikasi" class="form-kontrol surat-input" data-no-format placeholder="Contoh: 470" required autocomplete="off">
                    </div>
                    <div>
                        <label class="surat-label" for="jenisNama">Nama Layanan <span style="color: #dc2626;">*</span></label>
                        <input type="text" name="nama_surat" id="jenisNama" class="form-kontrol surat-input" placeholder="Contoh: Surat Keterangan Domisili" required autocomplete="off">
                    </div>
                </div>

                <div class="surat-field">
                    <label class="surat-label" for="jenisJudul">Judul Cetak Surat (Huruf Kapital) <span style="color: #dc2626;">*</span></label>
                    <input type="text" name="judul_cetak" id="jenisJudul" class="form-kontrol surat-input input-kapital" data-kapital placeholder="Contoh: SURAT KETERANGAN DOMISILI" required autocomplete="off">
                </div>

                <div class="surat-field">
                    <label class="surat-label" for="jenisDeskripsi">Deskripsi Kegunaan Surat</label>
                    <input type="text" name="deskripsi" id="jenisDeskripsi" class="form-kontrol surat-input" data-no-format placeholder="Keterangan singkat kegunaan layanan surat ini" autocomplete="off">
                </div>

                <div class="surat-field">
                    <label class="surat-label" for="jenisPembuka">Paragraf Pembuka <span style="color: #dc2626;">*</span></label>
                    <textarea name="paragraf_pembuka" id="jenisPembuka" rows="2" class="form-kontrol surat-input" data-no-format required></textarea>
                </div>

                <div class="surat-field" style="margin-bottom: 0;">
                    <label class="surat-label" for="jenisPenutup">Paragraf Penutup <span style="color: #dc2626;">*</span></label>
                    <textarea name="paragraf_penutup" id="jenisPenutup" rows="3" class="form-kontrol surat-input" data-no-format required></textarea>
                </div>
            </div>

            <div class="panel-modal-footer">
                <button type="button" class="btn-panel-sekunder" onclick="tutupModalJenis()">Batal</button>
                <button type="submit" class="btn-panel-utama">Simpan Templat Surat</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    'use strict';

    window.bukaModalJenis = function (data) {
        const modal = document.getElementById('modalJenisSurat');
        if (!modal) return;

        document.getElementById('judulModalJenis').textContent = data ? 'Ubah Templat Jenis Surat' : 'Tambah Jenis Layanan Surat';
        document.getElementById('jenisId').value = data ? data.id : 0;
        document.getElementById('jenisKode').value = data ? (data.kode_surat || '').toUpperCase() : '';
        document.getElementById('jenisKlasifikasi').value = data ? (data.klasifikasi_nomor || '470') : '470';
        document.getElementById('jenisNama').value = data ? (data.nama_surat || '') : '';
        document.getElementById('jenisJudul').value = data ? (data.judul_cetak || '').toUpperCase() : '';
        document.getElementById('jenisDeskripsi').value = data ? (data.deskripsi || '') : '';
        document.getElementById('jenisPembuka').value = data ? (data.paragraf_pembuka || '') : 'Yang bertanda tangan di bawah ini menerangkan dengan sebenarnya bahwa:';
        document.getElementById('jenisPenutup').value = data ? (data.paragraf_penutup || '') : 'Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.';

        modal.classList.add('terbuka');
        setTimeout(function () {
            const inputKode = document.getElementById('jenisKode');
            if (inputKode) inputKode.focus();
        }, 40);
    };

    window.tutupModalJenis = function () {
        const modal = document.getElementById('modalJenisSurat');
        if (modal) {
            modal.classList.remove('terbuka');
        }
    };

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            window.tutupModalJenis();
        }
    });
})();
</script>
<?= $this->endSection() ?>
