<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>
<?php
$kode6Awal   = (string) ($pengaturan['surat_kode_desa_awal'] ?? '110314');
$kode4Akhir  = (string) ($pengaturan['surat_kode_desa_akhir'] ?? '2020');
$digitUrut   = (string) ($pengaturan['surat_digit_urut'] ?? '3');
$urutAwal    = (string) ($pengaturan['surat_nomor_urut_awal'] ?? '1');
$ukuranKertas = (string) ($pengaturan['surat_ukuran_kertas'] ?? 'f4');
$tampilQr    = (string) ($pengaturan['surat_tampilkan_qr'] ?? '1');
$ttdDefault  = (string) ($pengaturan['surat_penanda_default'] ?? 'kades');
$catatanKaki = (string) ($pengaturan['surat_catatan_kaki'] ?? '');

$contohUrutPad = str_pad((string) max(1, (int) $urutAwal), max(2, (int) $digitUrut), '0', STR_PAD_LEFT);
?>

<div style="max-width: 780px; margin: 0 auto;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px;">
        <div>
            <h2 style="margin: 0; font-size: 1.2rem; font-weight: 700; color: #0f172a;"><?= esc($judul_halaman) ?></h2>
            <p style="margin: 4px 0 0; font-size: 0.85rem; color: #64748b;">Konfigurasi kode wilayah pada nomor surat, urutan nomor awal, ukuran kertas cetak, dan verifikasi kode QR</p>
        </div>
        <a href="<?= site_url('admin/surat') ?>" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; font-size: 0.85rem; font-weight: 600; color: #334155; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; text-decoration: none;">
            &larr; Kembali ke Arsip Surat
        </a>
    </div>

    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05); overflow: hidden;">
        <div style="padding: 14px 20px; border-bottom: 1px solid #e2e8f0; font-weight: 700; font-size: 0.92rem; color: #0f172a; background: #f8fafc;">
            Parameter Penerbitan &amp; Pencetakan Surat Resmi
        </div>

        <form method="post" action="<?= site_url('admin/surat/pengaturan/simpan') ?>" autocomplete="off" style="padding: 20px;">
            <?= csrf_field() ?>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 14px;">
                <div>
                    <label for="inputKode6Awal" style="display: block; font-size: 0.83rem; font-weight: 600; color: #1e293b; margin-bottom: 6px;">Kode Wilayah 6 Angka Awal <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="inputKode6Awal" name="surat_kode_desa_awal" value="<?= esc($kode6Awal) ?>" maxlength="6" pattern="\d{6}" inputmode="numeric" class="form-kontrol" data-no-format required autocomplete="off" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; box-sizing: border-box;">
                    <div style="margin-top: 5px; font-size: 0.78rem; color: #64748b;">6 digit awal kode wilayah (contoh: <code>110314</code>)</div>
                </div>

                <div>
                    <label for="inputKode4Akhir" style="display: block; font-size: 0.83rem; font-weight: 600; color: #1e293b; margin-bottom: 6px;">Kode Desa 4 Angka Akhir <span style="color: #dc2626;">*</span></label>
                    <input type="text" id="inputKode4Akhir" name="surat_kode_desa_akhir" value="<?= esc($kode4Akhir) ?>" maxlength="4" pattern="\d{4}" inputmode="numeric" class="form-kontrol" data-no-format required autocomplete="off" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; box-sizing: border-box;">
                    <div style="margin-top: 5px; font-size: 0.78rem; color: #64748b;">4 digit akhir kode desa/gampong (contoh: <code>2020</code>)</div>
                </div>
            </div>

            <div style="margin-bottom: 16px; padding: 10px 14px; background: #f0fdfa; border: 1px solid #ccfbf1; border-radius: 8px; font-size: 0.83rem; color: #0f766e;">
                Pratinjau Nomor Surat Otomatis:
                <code id="pratinjauNomorSurat" style="font-weight: 700; font-size: 0.9rem; margin-left: 4px;"><?= esc($contohUrutPad . '/470/' . $kode6Awal . '/' . $kode4Akhir . '/' . date('Y')) ?></code>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label for="selectDigitUrut" style="display: block; font-size: 0.83rem; font-weight: 600; color: #1e293b; margin-bottom: 6px;">Jumlah Digit Nomor Urut</label>
                    <select id="selectDigitUrut" name="surat_digit_urut" class="form-kontrol" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; box-sizing: border-box;">
                        <option value="2" <?= $digitUrut === '2' ? 'selected' : '' ?>>2 Digit (01, 02, ...)</option>
                        <option value="3" <?= $digitUrut === '3' ? 'selected' : '' ?>>3 Digit (001, 002, ...)</option>
                        <option value="4" <?= $digitUrut === '4' ? 'selected' : '' ?>>4 Digit (0001, 0002, ...)</option>
                    </select>
                </div>

                <div>
                    <label for="inputUrutAwal" style="display: block; font-size: 0.83rem; font-weight: 600; color: #1e293b; margin-bottom: 6px;">Nomor Urut Awal Tahun <?= date('Y') ?></label>
                    <input type="number" id="inputUrutAwal" name="surat_nomor_urut_awal" min="1" value="<?= esc($urutAwal) ?>" class="form-kontrol" data-no-format required autocomplete="off" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; box-sizing: border-box;">
                    <div style="margin-top: 5px; font-size: 0.78rem; color: #64748b;">Isi <strong>1</strong> untuk mulai dari awal, atau isi angka lanjutan dari buku agenda manual.</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; margin-bottom: 16px;">
                <div>
                    <label for="selectUkuranKertas" style="display: block; font-size: 0.83rem; font-weight: 600; color: #1e293b; margin-bottom: 6px;">Ukuran Kertas Cetak Bawaan</label>
                    <select id="selectUkuranKertas" name="surat_ukuran_kertas" class="form-kontrol" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; box-sizing: border-box;">
                        <option value="f4" <?= $ukuranKertas === 'f4' ? 'selected' : '' ?>>F4 / Folio (215 x 330 mm)</option>
                        <option value="a4" <?= $ukuranKertas === 'a4' ? 'selected' : '' ?>>A4 (210 x 297 mm)</option>
                    </select>
                </div>

                <div>
                    <label for="selectPenandaDefault" style="display: block; font-size: 0.83rem; font-weight: 600; color: #1e293b; margin-bottom: 6px;">Pejabat Penanda Tangan Bawaan</label>
                    <select id="selectPenandaDefault" name="surat_penanda_default" class="form-kontrol" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; box-sizing: border-box;">
                        <option value="kades" <?= $ttdDefault === 'kades' ? 'selected' : '' ?>>Kepala Desa / Keuchik</option>
                        <option value="sekdes" <?= $ttdDefault === 'sekdes' ? 'selected' : '' ?>>Sekretaris Desa / Gampong (a.n.)</option>
                    </select>
                </div>
            </div>

            <div style="margin-bottom: 16px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                <label style="display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.86rem; font-weight: 600; color: #1e293b;">
                    <input type="checkbox" name="surat_tampilkan_qr" value="1" <?= $tampilQr === '1' ? 'checked' : '' ?> style="width: 16px; height: 16px; accent-color: #0f766e;">
                    <span>Sertakan Kotak Kode QR Verifikasi Keaslian pada Lembar Cetak Surat</span>
                </label>
            </div>

            <div style="margin-bottom: 20px;">
                <label for="inputCatatanKaki" style="display: block; font-size: 0.83rem; font-weight: 600; color: #1e293b; margin-bottom: 6px;">Catatan Kaki Tambahan (Opsional)</label>
                <input type="text" id="inputCatatanKaki" name="surat_catatan_kaki" value="<?= esc($catatanKaki) ?>" class="form-kontrol" data-no-format placeholder="Contoh: Dokumen ini sah dan tercatat secara elektronik." autocomplete="off" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; box-sizing: border-box;">
            </div>

            <div style="display: flex; justify-content: flex-end; padding-top: 14px; border-top: 1px solid #e2e8f0;">
                <button type="submit" style="padding: 9px 18px; font-size: 0.88rem; font-weight: 600; color: #ffffff; background: var(--warna-utama, #0f766e); border: none; border-radius: 8px; cursor: pointer;">
                    Simpan Pengaturan Surat
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const inputKode6   = document.getElementById('inputKode6Awal');
    const inputKode4   = document.getElementById('inputKode4Akhir');
    const selectDigit  = document.getElementById('selectDigitUrut');
    const inputUrut    = document.getElementById('inputUrutAwal');
    const pratinjauEl  = document.getElementById('pratinjauNomorSurat');
    const tahunBerjalan = <?= json_encode(date('Y')) ?>;

    function perbaruiPratinjau() {
        if (!pratinjauEl) return;

        const k6    = (inputKode6 ? inputKode6.value.replace(/\D/g, '') : '') || '110314';
        const k4    = (inputKode4 ? inputKode4.value.replace(/\D/g, '') : '') || '2020';
        const digit = selectDigit ? (parseInt(selectDigit.value, 10) || 3) : 3;
        const urut  = inputUrut ? Math.max(1, parseInt(inputUrut.value, 10) || 1) : 1;
        const pad   = String(urut).padStart(digit, '0');

        pratinjauEl.textContent = pad + '/470/' + k6.padEnd(6, '0') + '/' + k4.padEnd(4, '0') + '/' + tahunBerjalan;
    }

    if (inputKode6) {
        inputKode6.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
            perbaruiPratinjau();
        });
    }
    if (inputKode4) {
        inputKode4.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 4);
            perbaruiPratinjau();
        });
    }
    if (selectDigit) {
        selectDigit.addEventListener('change', perbaruiPratinjau);
    }
    if (inputUrut) {
        inputUrut.addEventListener('input', perbaruiPratinjau);
    }
});
</script>
<?= $this->endSection() ?>
