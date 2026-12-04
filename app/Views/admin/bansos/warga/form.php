<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$isUbah    = ($mode ?? 'tambah') === 'ubah';
$actionUrl = $isUbah
    ? site_url('admin/bansos/warga/perbarui/' . (int) ($penerima['id'] ?? 0))
    : site_url('admin/bansos/warga/simpan');

$idProgDefault = (int) ($idProgramDefault ?? 0);
$valProg       = (int) old('id_program', $penerima['id_program'] ?? $idProgDefault);
$urlKembali    = $valProg > 0
    ? site_url('admin/bansos/warga?id_program=' . $valProg)
    : site_url('admin/bansos/warga');

$petaKonfigProgram = [];
foreach ($daftarProgram as $prog) {
    $pid                     = (int) $prog['id'];
    $petaKonfigProgram[$pid] = [
        'nominal'        => (float) ($prog['nominal_bantuan'] ?? 0),
        'periode_salur'  => (string) ($prog['periode_salur'] ?? 'Triwulan (3 Bulan)'),
        'sasaran_target' => strtoupper(trim((string) ($prog['sasaran_target'] ?? 'KK'))),
        'konfig'         => \App\Models\BansosPenerimaModel::getKonfigurasiPeriodeProgram($prog['periode_salur'] ?? 'Triwulan (3 Bulan)'),
    ];
}

$oldPeriodeKe      = old('periode_ke');
$oldTanggalSalur   = old('tanggal_salur');
$petaTanggalAwal   = [];
$periodeTerpilihAwal = [];

if (is_array($oldPeriodeKe)) {
    $periodeTerpilihAwal = array_map('intval', $oldPeriodeKe);
    if (is_array($oldTanggalSalur)) {
        foreach ($oldTanggalSalur as $k => $v) {
            $petaTanggalAwal[(int) $k] = (string) $v;
        }
    }
} else {
    foreach (($riwayatTerpilih ?? []) as $rw) {
        $ke = (int) ($rw['periode_ke'] ?? 0);
        if ($ke > 0) {
            $periodeTerpilihAwal[] = $ke;
            $tglDb                 = trim((string) ($rw['tanggal_salur'] ?? ''));
            $petaTanggalAwal[$ke]  = ($tglDb !== '' && $tglDb !== '0000-00-00')
                ? date('d/m/Y', strtotime($tglDb))
                : date('d/m/Y');
        }
    }
}

$tglPenetapanRaw = (string) old('tanggal_penetapan', $penerima['tanggal_penetapan'] ?? date('Y-m-d'));
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglPenetapanRaw)) {
    $tglPenetapanDisp = date('d/m/Y', strtotime($tglPenetapanRaw));
} else {
    $tglPenetapanDisp = $tglPenetapanRaw !== '' ? $tglPenetapanRaw : date('d/m/Y');
}
?>

<div class="kartu" style="max-width: 860px; margin: 0 auto;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= $isUbah ? 'Ubah Data Penerima & Penyaluran Bansos' : 'Tambah Penerima Bansos Warga' ?></div>
            <div class="kartu-sub">Tanggal penyaluran dapat diisi berbeda untuk setiap periode dalam format <strong>dd/mm/yyyy</strong></div>
        </div>
        <a href="<?= esc($urlKembali) ?>" class="tombol tombol-netral tombol-kecil">
            &larr; Kembali
        </a>
    </div>

    <form method="post" action="<?= $actionUrl ?>" id="formBansosWarga">
        <?= csrf_field() ?>

        <?php if (! $isUbah) : ?>
            <div class="form-grup" style="margin-bottom: 14px; position: relative;">
                <label class="form-label" for="inputCariPendudukBansos">Cari Penduduk (Ketik NIK, No. KK, atau Nama) *</label>
                <input
                    type="text"
                    id="inputCariPendudukBansos"
                    class="form-kontrol"
                    data-no-format
                    autocomplete="off"
                    placeholder="Minimal 2 huruf atau angka NIK..."
                >
                <input type="hidden" name="id_penduduk" id="fieldIdPendudukBansos" value="<?= esc(old('id_penduduk', '')) ?>" required>

                <div
                    id="hasilCariPendudukBansos"
                    style="display: none; position: absolute; left: 0; right: 0; top: 100%; z-index: 50; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 10px; box-shadow: 0 12px 24px -6px rgba(15, 23, 42, 0.16); max-height: 260px; overflow-y: auto; margin-top: 4px;"
                ></div>
            </div>

            <div
                id="kartuPreviewPendudukBansos"
                style="display: none; background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px;"
            >
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px;">
                    <div>
                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: #0f766e;">Penduduk Terpilih</div>
                        <div id="prevNamaPenduduk" style="font-size: 15px; font-weight: 700; color: #0f172a; margin-top: 2px;">-</div>
                        <div id="prevDetailPenduduk" style="font-size: 12.5px; color: #334155; margin-top: 2px;">-</div>
                    </div>
                    <button type="button" id="btnGantiPendudukBansos" class="tombol tombol-garis tombol-kecil">Ganti</button>
                </div>
            </div>
        <?php else : ?>
            <input type="hidden" id="fieldIdPendudukBansos" value="<?= (int) ($penerima['id_penduduk'] ?? 0) ?>">
            <div style="background: #f8fafc; border: 1px solid var(--warna-batas); border-radius: 10px; padding: 12px 14px; margin-bottom: 16px;">
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--warna-redup);">Identitas Penerima Manfaat</div>
                <div style="font-size: 15px; font-weight: 700; color: var(--warna-teks); margin-top: 2px;">
                    <?= esc($penerima['nama_lengkap'] ?? '-') ?>
                </div>
                <div style="font-size: 12.5px; color: var(--warna-teks-sekunder); margin-top: 2px;">
                    NIK: <strong><?= esc($penerima['nik'] ?? '-') ?></strong> &bull;
                    No. KK: <strong><?= esc($penerima['nomor_kk'] ?? '-') ?></strong> &bull;
                    Dusun <?= esc($penerima['nama_dusun'] ?? '-') ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Notifikasi Peringatan Penerima Ganda (NIK / Satu KK) -->
        <div
            id="boxNotifDuplikatBansos"
            role="alert"
            style="display: none; background: #fef2f2; border: 1.5px solid #ef4444; color: #991b1b; border-radius: 10px; padding: 12px 14px; margin-bottom: 16px;"
        >
            <div style="display: flex; align-items: flex-start; gap: 10px;">
                <span data-ikon="peringatan" style="color: #dc2626; flex-shrink: 0; margin-top: 2px;"></span>
                <div>
                    <div id="judulNotifDuplikatBansos" style="font-weight: 700; font-size: 13.5px; color: #7f1d1d;">
                        Tidak Boleh Double Penerima pada Program Bansos Ini
                    </div>
                    <div id="pesanNotifDuplikatBansos" style="font-size: 12.5px; line-height: 1.45; margin-top: 3px;"></div>
                </div>
            </div>
        </div>

        <div class="grid-2" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="id_program">Program Bantuan Sosial *</label>
                <select id="id_program" name="id_program" class="form-kontrol" required>
                    <option value="">-- Pilih Program Bansos --</option>
                    <?php foreach ($daftarProgram as $prog) : ?>
                        <?php
                        $pidOpt    = (int) $prog['id'];
                        $infoOpt   = $petaKonfigProgram[$pidOpt];
                        $konfigOpt = $infoOpt['konfig'];
                        $labelSas  = $infoOpt['sasaran_target'] === 'KK' ? 'Per KK' : 'Individu';
                        ?>
                        <option
                            value="<?= $pidOpt ?>"
                            data-nominal="<?= (float) $infoOpt['nominal'] ?>"
                            data-sasaran="<?= esc($infoOpt['sasaran_target']) ?>"
                            data-konfig="<?= esc(json_encode($konfigOpt, JSON_UNESCAPED_UNICODE)) ?>"
                            <?= $valProg === $pidOpt ? 'selected' : '' ?>
                        >
                            <?= esc($prog['nama_program']) ?> (<?= esc($prog['tahun_anggaran']) ?> &bull; <?= esc($konfigOpt['nama_jenis']) ?> &bull; <?= esc($labelSas) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div id="infoKonfigProgramForm" style="font-size: 11.5px; color: #0f766e; font-weight: 600; margin-top: 5px; display: none;"></div>
            </div>

            <div class="form-grup">
                <label class="form-label" for="status_penerima">Status Kepesertaan *</label>
                <?php $valStatus = old('status_penerima', $penerima['status_penerima'] ?? 'aktif'); ?>
                <select id="status_penerima" name="status_penerima" class="form-kontrol" required>
                    <option value="aktif" <?= $valStatus === 'aktif' ? 'selected' : '' ?>>Aktif Menerima</option>
                    <option value="usulan" <?= $valStatus === 'usulan' ? 'selected' : '' ?>>Usulan Baru (Menunggu Verifikasi)</option>
                    <option value="graduasi" <?= $valStatus === 'graduasi' ? 'selected' : '' ?>>Graduasi / Selesai</option>
                    <option value="ditolak" <?= $valStatus === 'ditolak' ? 'selected' : '' ?>>Tidak Layak / Ditolak</option>
                </select>
            </div>
        </div>

        <!-- Panel Checklist Dinamis + Tanggal Berbeda Per Periode (dd/mm/yyyy) -->
        <div
            id="panelChecklistFormBansos"
            style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px; margin-bottom: 16px;"
        >
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px; margin-bottom: 12px;">
                <div>
                    <div id="judulChecklistForm" style="font-weight: 700; font-size: 13.5px; color: #0f172a;">
                        Checklist Penyaluran
                    </div>
                    <div id="infoSisaChecklistForm" style="font-size: 12.5px; font-weight: 600; color: #0f766e; margin-top: 2px;">
                        Belum ada periode dicentang
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <div id="akumulasiChecklistForm" style="font-size: 12.5px; font-weight: 700; color: #0f766e; background: #f0fdfa; border: 1px solid #99f6e4; padding: 5px 10px; border-radius: 8px;">
                        Total Tersalur: Rp 0
                    </div>
                    <button type="button" id="btnFormCentangSemua" class="tombol tombol-garis tombol-kecil" style="min-height: 28px; padding: 2px 8px; font-size: 11.5px;">Centang Semua</button>
                    <button type="button" id="btnFormKosongkan" class="tombol tombol-netral tombol-kecil" style="min-height: 28px; padding: 2px 8px; font-size: 11.5px;">Reset</button>
                </div>
            </div>

            <div
                id="gridChecklistForm"
                style="display: grid; grid-template-columns: repeat(auto-fill, minmax(195px, 1fr)); gap: 10px;"
            ></div>
        </div>

        <div class="grid-3" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="tahun_penerima">Tahun Penerimaan *</label>
                <input
                    type="number"
                    id="tahun_penerima"
                    name="tahun_penerima"
                    class="form-kontrol"
                    min="2020"
                    max="2099"
                    required
                    value="<?= esc(old('tahun_penerima', $penerima['tahun_penerima'] ?? date('Y'))) ?>"
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="tanggal_penetapan">Tanggal Penetapan (dd/mm/yyyy)</label>
                <div style="display: flex; align-items: center; gap: 4px;">
                    <input
                        type="text"
                        id="tanggal_penetapan"
                        name="tanggal_penetapan"
                        class="form-kontrol input-tgl-ddmmyyyy"
                        data-no-format
                        maxlength="10"
                        placeholder="dd/mm/yyyy"
                        value="<?= esc($tglPenetapanDisp) ?>"
                    >
                    <input type="date" id="pickerPenetapanHidden" style="position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0;">
                    <button type="button" id="btnPickerPenetapan" class="tombol tombol-netral tombol-kecil" title="Pilih dari Kalender" style="padding: 0 8px;">&#128197;</button>
                </div>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nomor_rekening_kks">Nomor Rekening / Kartu KKS</label>
                <input
                    type="text"
                    id="nomor_rekening_kks"
                    name="nomor_rekening_kks"
                    class="form-kontrol"
                    data-no-format
                    placeholder="Opsional (No. KKS / Rekening)"
                    value="<?= esc(old('nomor_rekening_kks', $penerima['nomor_rekening_kks'] ?? '')) ?>"
                >
            </div>
        </div>

        <div class="form-grup" style="margin-bottom: 18px;">
            <label class="form-label" for="keterangan">Keterangan Tambahan</label>
            <input
                type="text"
                id="keterangan"
                name="keterangan"
                class="form-kontrol"
                placeholder="Catatan hasil musyawarah desa / verifikasi lapangan"
                value="<?= esc(old('keterangan', $penerima['keterangan'] ?? '')) ?>"
            >
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 12px; border-top: 1px solid var(--warna-batas);">
            <a href="<?= esc($urlKembali) ?>" class="tombol tombol-netral tombol-kecil">Batal</a>
            <button type="submit" id="btnSubmitBansosWarga" class="tombol tombol-utama tombol-kecil">
                <span data-ikon="centang" class="ikon-kecil"></span>
                <span><?= $isUbah ? 'Simpan Perubahan' : 'Simpan Penerima' ?></span>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    const petaKonfigProgram = <?= json_encode($petaKonfigProgram, JSON_UNESCAPED_UNICODE) ?>;
    const petaTanggalAwal   = <?= json_encode($petaTanggalAwal, JSON_UNESCAPED_UNICODE) ?>;
    const kecualiIdEdit     = <?= $isUbah ? (int) ($penerima['id'] ?? 0) : 0 ?>;
    let terpilihAwal        = <?= json_encode($periodeTerpilihAwal) ?>;

    function tanggalHariIniId() {
        const d  = new Date();
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const yy = d.getFullYear();
        return dd + '/' + mm + '/' + yy;
    }

    function isoKeDmy(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
        const p = iso.split('-');
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function dmyKeIso(dmy) {
        if (!dmy) return '';
        const m = dmy.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (!m) return '';
        return m[3] + '-' + m[2].padStart(2, '0') + '-' + m[1].padStart(2, '0');
    }

    function pasangMaskTanggal(inputText) {
        inputText.addEventListener('input', function () {
            let v = this.value.replace(/\D/g, '').slice(0, 8);
            if (v.length >= 5) {
                this.value = v.slice(0, 2) + '/' + v.slice(2, 4) + '/' + v.slice(4);
            } else if (v.length >= 3) {
                this.value = v.slice(0, 2) + '/' + v.slice(2);
            } else {
                this.value = v;
            }
        });
    }

    function inisialisasiFormBansos() {
        const selectProgram      = document.getElementById('id_program');
        const inputTahun         = document.getElementById('tahun_penerima');
        const fieldId            = document.getElementById('fieldIdPendudukBansos');
        const boxNotifDuplikat   = document.getElementById('boxNotifDuplikatBansos');
        const judulNotifDuplikat = document.getElementById('judulNotifDuplikatBansos');
        const pesanNotifDuplikat = document.getElementById('pesanNotifDuplikatBansos');
        const btnSubmit          = document.getElementById('btnSubmitBansosWarga');
        const formBansos         = document.getElementById('formBansosWarga');

        const infoKonfigSub      = document.getElementById('infoKonfigProgramForm');
        const panelChecklist     = document.getElementById('panelChecklistFormBansos');
        const judulChecklist     = document.getElementById('judulChecklistForm');
        const infoSisaChecklist  = document.getElementById('infoSisaChecklistForm');
        const akumulasiChecklist = document.getElementById('akumulasiChecklistForm');
        const gridChecklist      = document.getElementById('gridChecklistForm');
        const btnCentangSemua    = document.getElementById('btnFormCentangSemua');
        const btnKosongkan       = document.getElementById('btnFormKosongkan');

        const inputPenetapan     = document.getElementById('tanggal_penetapan');
        const pickerPenetapan    = document.getElementById('pickerPenetapanHidden');
        const btnPickerPenetapan = document.getElementById('btnPickerPenetapan');

        if (inputPenetapan) {
            pasangMaskTanggal(inputPenetapan);
            if (btnPickerPenetapan && pickerPenetapan) {
                btnPickerPenetapan.addEventListener('click', function () {
                    const iso = dmyKeIso(inputPenetapan.value);
                    if (iso) pickerPenetapan.value = iso;
                    if (typeof pickerPenetapan.showPicker === 'function') {
                        pickerPenetapan.showPicker();
                    } else {
                        pickerPenetapan.click();
                    }
                });
                pickerPenetapan.addEventListener('change', function () {
                    if (this.value) inputPenetapan.value = isoKeDmy(this.value);
                });
            }
        }

        if (!selectProgram || !panelChecklist || !gridChecklist) return;

        let dataProgramAktif  = null;
        let adaKonflikGanda   = false;
        let pesanKonflikGanda = '';
        let cekAbortCtrl      = null;

        function setStatusDuplikat(isDuplikat, tipe, pesan, tampilkanToastNotif) {
            adaKonflikGanda   = !!isDuplikat;
            pesanKonflikGanda = pesan || '';

            if (adaKonflikGanda) {
                if (judulNotifDuplikat) {
                    judulNotifDuplikat.textContent = tipe === 'KK'
                        ? 'Tidak Boleh Double Penerima dalam Satu Kartu Keluarga (KK)'
                        : 'NIK Sudah Terdaftar pada Program Bansos Ini';
                }
                if (pesanNotifDuplikat) pesanNotifDuplikat.textContent = pesanKonflikGanda;
                if (boxNotifDuplikat) boxNotifDuplikat.style.display = 'block';
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.style.opacity = '0.55';
                    btnSubmit.style.cursor = 'not-allowed';
                }
                if (tampilkanToastNotif && typeof window.tampilkanToast === 'function') {
                    window.tampilkanToast(pesanKonflikGanda, 'bahaya');
                }
            } else {
                if (boxNotifDuplikat) boxNotifDuplikat.style.display = 'none';
                if (btnSubmit) {
                    btnSubmit.disabled = false;
                    btnSubmit.style.opacity = '';
                    btnSubmit.style.cursor = '';
                }
            }
        }

        function periksaDuplikatPenerima(tampilkanToastNotif) {
            const idProg = parseInt(selectProgram.value || '0', 10);
            const idPend = parseInt((fieldId && fieldId.value) || '0', 10);
            const tahun  = parseInt((inputTahun && inputTahun.value) || '<?= date('Y') ?>', 10);

            if (idProg <= 0 || idPend <= 0) {
                setStatusDuplikat(false, '', '', false);
                return;
            }

            if (cekAbortCtrl) cekAbortCtrl.abort();
            cekAbortCtrl = new AbortController();

            const params = new URLSearchParams({
                id_program: String(idProg),
                id_penduduk: String(idPend),
                tahun_penerima: String(tahun),
                kecuali_id: String(kecualiIdEdit)
            });

            fetch('<?= site_url('admin/bansos/warga/cek-duplikat') ?>?' + params.toString(), {
                signal: cekAbortCtrl.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res && res.duplikat) {
                    setStatusDuplikat(true, res.tipe || '', res.pesan || 'Penerima ganda terdeteksi.', tampilkanToastNotif);
                } else {
                    setStatusDuplikat(false, '', '', false);
                }
            })
            .catch(function (err) {
                if (err.name !== 'AbortError') setStatusDuplikat(false, '', '', false);
            });
        }

        function formatRupiah(angka) {
            return 'Rp ' + Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        }

        function ambilInfoProgramDariSelect() {
            const val = String(selectProgram.value || '').trim();
            if (!val) return null;

            const optTerpilih = selectProgram.options[selectProgram.selectedIndex];
            if (optTerpilih && optTerpilih.dataset && optTerpilih.dataset.konfig) {
                try {
                    const konfigParsed  = JSON.parse(optTerpilih.dataset.konfig);
                    const nominalParsed = parseFloat(optTerpilih.dataset.nominal || '0') || 0;
                    const sasaranParsed = optTerpilih.dataset.sasaran || 'KK';
                    if (konfigParsed && Array.isArray(konfigParsed.items)) {
                        return {
                            nominal: nominalParsed,
                            sasaran_target: sasaranParsed,
                            konfig: konfigParsed
                        };
                    }
                } catch (e) {}
            }

            return petaKonfigProgram[val] || petaKonfigProgram[parseInt(val, 10)] || null;
        }

        function perbaruiHitunganChecklistForm() {
            if (!dataProgramAktif || !gridChecklist) return;

            const semuaBox     = gridChecklist.querySelectorAll('input[type="checkbox"]');
            const terpilihBox  = gridChecklist.querySelectorAll('input[type="checkbox"]:checked');
            const jumlahSudah  = terpilihBox.length;
            const konfig       = dataProgramAktif.konfig;
            const totalTarget  = parseInt(konfig.total_target, 10) || semuaBox.length;
            const sisa         = Math.max(0, totalTarget - jumlahSudah);
            const satuan       = konfig.satuan || 'Tahap';
            const nominalUnit  = parseFloat(dataProgramAktif.nominal) || 0;
            const totalTersalur = jumlahSudah * nominalUnit;
            const totalTargetRp = totalTarget * nominalUnit;

            semuaBox.forEach(function (cb) {
                const kartu  = cb.closest('.kartu-periode-item');
                const tglInp = kartu ? kartu.querySelector('.input-tgl-periode') : null;
                const btnCal = kartu ? kartu.querySelector('.btn-cal-periode') : null;

                if (cb.checked) {
                    if (kartu) {
                        kartu.style.background = '#f0fdfa';
                        kartu.style.borderColor = '#0f766e';
                    }
                    if (tglInp) {
                        tglInp.disabled = false;
                        tglInp.style.background = '#ffffff';
                        if (!tglInp.value.trim()) {
                            tglInp.value = tanggalHariIniId();
                        }
                    }
                    if (btnCal) btnCal.disabled = false;
                } else {
                    if (kartu) {
                        kartu.style.background = '#ffffff';
                        kartu.style.borderColor = '#cbd5e1';
                    }
                    if (tglInp) {
                        tglInp.disabled = true;
                        tglInp.style.background = '#f1f5f9';
                    }
                    if (btnCal) btnCal.disabled = true;
                }
            });

            if (jumlahSudah === 0) {
                infoSisaChecklist.textContent = 'Belum Salur (0/' + totalTarget + ' ' + satuan + ' · Target Setahun: ' + formatRupiah(totalTargetRp) + ')';
                infoSisaChecklist.style.color = '#d97706';
            } else if (jumlahSudah >= totalTarget) {
                infoSisaChecklist.textContent = 'Tersalur Semua (' + jumlahSudah + '/' + totalTarget + ' ' + satuan + ' · Lunas 100%)';
                infoSisaChecklist.style.color = '#0f766e';
            } else {
                infoSisaChecklist.textContent = 'Sudah Salur ' + jumlahSudah + '/' + totalTarget + ' ' + satuan + ' (Sisa ' + sisa + ' ' + satuan + ' · ' + formatRupiah(sisa * nominalUnit) + ')';
                infoSisaChecklist.style.color = '#0369a1';
            }

            akumulasiChecklist.textContent = jumlahSudah + ' × ' + formatRupiah(nominalUnit) + ' = ' + formatRupiah(totalTersalur);
        }

        function renderChecklistProgram(daftarTerpilih) {
            const infoProg = ambilInfoProgramDariSelect();
            if (!infoProg || !infoProg.konfig) {
                panelChecklist.style.display = 'none';
                if (infoKonfigSub) {
                    infoKonfigSub.style.display = 'none';
                    infoKonfigSub.textContent = '';
                }
                gridChecklist.innerHTML = '';
                dataProgramAktif = null;
                return;
            }

            dataProgramAktif = infoProg;
            const konfig      = infoProg.konfig;
            const totalTarget = parseInt(konfig.total_target, 10) || 1;
            const totalSetahun = totalTarget * (parseFloat(infoProg.nominal) || 0);
            const teksSasaran = infoProg.sasaran_target === 'KK'
                ? 'Sasaran: Per Keluarga (1 KK Maks. 1 Penerima)'
                : 'Sasaran: Per Individu / Jiwa';

            if (infoKonfigSub) {
                infoKonfigSub.style.display = 'block';
                infoKonfigSub.textContent = 'Jadwal: ' + konfig.nama_jenis + ' (' + totalTarget + ' ' + konfig.satuan + ' = ' + formatRupiah(totalSetahun) + '/tahun) · ' + teksSasaran;
            }

            judulChecklist.textContent = 'Checklist Penyaluran ' + konfig.nama_jenis + ' (' + formatRupiah(infoProg.nominal) + ' / ' + konfig.satuan + ')';
            gridChecklist.innerHTML = '';

            (konfig.items || []).forEach(function (item) {
                const ke        = parseInt(item.ke, 10);
                const isChecked = daftarTerpilih.includes(ke);
                const tglAwal   = petaTanggalAwal[ke] || (isChecked ? tanggalHariIniId() : '');

                const kartu = document.createElement('div');
                kartu.className = 'kartu-periode-item';
                kartu.style.cssText = 'padding: 9px 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; background: #ffffff; transition: all 0.15s ease;';

                const labelBaris = document.createElement('label');
                labelBaris.style.cssText = 'display: flex; align-items: flex-start; gap: 8px; cursor: pointer; user-select: none;';

                const cb = document.createElement('input');
                cb.type    = 'checkbox';
                cb.name    = 'periode_ke[]';
                cb.value   = String(ke);
                cb.checked = isChecked;
                cb.style.marginTop = '3px';
                cb.addEventListener('change', perbaruiHitunganChecklistForm);

                const wrap = document.createElement('div');
                const jdl  = document.createElement('div');
                jdl.style.cssText = 'font-size: 12.5px; font-weight: 700; color: #0f172a;';
                jdl.textContent = item.label_pendek || item.label;

                const ket = document.createElement('div');
                ket.style.cssText = 'font-size: 11px; color: #64748b; margin-top: 1px;';
                ket.textContent = (item.keterangan || '') + ' · ' + formatRupiah(infoProg.nominal);

                wrap.appendChild(jdl);
                wrap.appendChild(ket);
                labelBaris.appendChild(cb);
                labelBaris.appendChild(wrap);

                // Baris Input Tanggal Penyaluran Individual per Periode (dd/mm/yyyy)
                const boxTgl = document.createElement('div');
                boxTgl.style.cssText = 'margin-top: 7px; padding-top: 6px; border-top: 1px dashed #cbd5e1; display: flex; align-items: center; gap: 4px;';

                const inpTgl = document.createElement('input');
                inpTgl.type        = 'text';
                inpTgl.name        = 'tanggal_salur[' + ke + ']';
                inpTgl.className   = 'form-kontrol input-tgl-periode';
                inpTgl.setAttribute('data-no-format', '');
                inpTgl.maxLength   = 10;
                inpTgl.placeholder = 'dd/mm/yyyy';
                inpTgl.value       = tglAwal;
                inpTgl.disabled    = !isChecked;
                inpTgl.style.cssText = 'height: 28px; min-height: 28px; font-size: 11.5px; padding: 2px 7px; background: ' + (isChecked ? '#ffffff' : '#f1f5f9') + ';';
                pasangMaskTanggal(inpTgl);

                const pickerHidden = document.createElement('input');
                pickerHidden.type  = 'date';
                pickerHidden.style.cssText = 'position: absolute; opacity: 0; pointer-events: none; width: 0; height: 0;';
                pickerHidden.addEventListener('change', function () {
                    if (this.value) inpTgl.value = isoKeDmy(this.value);
                });

                const btnCal = document.createElement('button');
                btnCal.type      = 'button';
                btnCal.className = 'tombol tombol-netral btn-cal-periode';
                btnCal.title     = 'Pilih Tanggal (dd/mm/yyyy)';
                btnCal.innerHTML = '&#128197;';
                btnCal.disabled  = !isChecked;
                btnCal.style.cssText = 'height: 28px; min-height: 28px; padding: 0 6px; font-size: 11px;';
                btnCal.addEventListener('click', function () {
                    const iso = dmyKeIso(inpTgl.value);
                    if (iso) pickerHidden.value = iso;
                    if (typeof pickerHidden.showPicker === 'function') {
                        pickerHidden.showPicker();
                    } else {
                        pickerHidden.click();
                    }
                });

                boxTgl.appendChild(inpTgl);
                boxTgl.appendChild(pickerHidden);
                boxTgl.appendChild(btnCal);

                kartu.appendChild(labelBaris);
                kartu.appendChild(boxTgl);
                gridChecklist.appendChild(kartu);
            });

            panelChecklist.style.display = 'block';
            perbaruiHitunganChecklistForm();
        }

        if (selectProgram.value) {
            renderChecklistProgram(terpilihAwal);
            periksaDuplikatPenerima(false);
        }

        selectProgram.addEventListener('change', function () {
            terpilihAwal = [];
            renderChecklistProgram([]);
            periksaDuplikatPenerima(true);
        });

        if (inputTahun) {
            inputTahun.addEventListener('change', function () {
                periksaDuplikatPenerima(true);
            });
        }

        if (btnCentangSemua) {
            btnCentangSemua.addEventListener('click', function () {
                gridChecklist.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = true; });
                perbaruiHitunganChecklistForm();
            });
        }

        if (btnKosongkan) {
            btnKosongkan.addEventListener('click', function () {
                gridChecklist.querySelectorAll('input[type="checkbox"]').forEach(function (cb) { cb.checked = false; });
                perbaruiHitunganChecklistForm();
            });
        }

        <?php if (! $isUbah) : ?>
        const inputCari    = document.getElementById('inputCariPendudukBansos');
        const boxHasil     = document.getElementById('hasilCariPendudukBansos');
        const kartuPreview = document.getElementById('kartuPreviewPendudukBansos');
        const prevNama     = document.getElementById('prevNamaPenduduk');
        const prevDetail   = document.getElementById('prevDetailPenduduk');
        const btnGanti     = document.getElementById('btnGantiPendudukBansos');

        if (inputCari && boxHasil && fieldId) {
            let timer = null;

            function pilihPenduduk(item) {
                fieldId.value = item.id;
                prevNama.textContent = item.nama_lengkap;
                prevDetail.textContent = 'NIK: ' + (item.nik || '-') + ' • No. KK: ' + (item.nomor_kk || '-') + ' • Dusun ' + (item.nama_dusun || '-');
                kartuPreview.style.display = 'block';
                inputCari.parentElement.style.display = 'none';
                boxHasil.style.display = 'none';
                periksaDuplikatPenerima(true);
            }

            if (btnGanti) {
                btnGanti.addEventListener('click', function () {
                    fieldId.value = '';
                    kartuPreview.style.display = 'none';
                    inputCari.parentElement.style.display = 'block';
                    inputCari.value = '';
                    setStatusDuplikat(false, '', '', false);
                    inputCari.focus();
                });
            }

            inputCari.addEventListener('input', function () {
                const q = this.value.trim();
                clearTimeout(timer);

                if (q.length < 2) {
                    boxHasil.style.display = 'none';
                    boxHasil.innerHTML = '';
                    return;
                }

                timer = setTimeout(function () {
                    fetch('<?= site_url('admin/bansos/warga/cari-penduduk') ?>?q=' + encodeURIComponent(q), {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    })
                    .then(function (r) { return r.json(); })
                    .then(function (list) {
                        boxHasil.innerHTML = '';
                        if (!Array.isArray(list) || list.length === 0) {
                            boxHasil.innerHTML = '<div style="padding: 12px 14px; font-size: 13px; color: #64748b;">Data penduduk tidak ditemukan.</div>';
                            boxHasil.style.display = 'block';
                            return;
                        }

                        list.forEach(function (item) {
                            const row = document.createElement('div');
                            row.style.cssText = 'padding: 10px 14px; border-bottom: 1px solid #f1f5f9; cursor: pointer;';
                            row.innerHTML =
                                '<div style="font-weight: 700; font-size: 13.5px; color: #0f172a;"></div>' +
                                '<div style="font-size: 12px; color: #64748b; margin-top: 2px;"></div>';
                            row.children[0].textContent = item.nama_lengkap;
                            row.children[1].textContent = 'NIK: ' + (item.nik || '-') + ' | KK: ' + (item.nomor_kk || '-') + ' | Dusun ' + (item.nama_dusun || '-');

                            row.addEventListener('mouseenter', function () { row.style.background = '#f8fafc'; });
                            row.addEventListener('mouseleave', function () { row.style.background = '#ffffff'; });
                            row.addEventListener('click', function () { pilihPenduduk(item); });

                            boxHasil.appendChild(row);
                        });

                        boxHasil.style.display = 'block';
                    });
                }, 250);
            });

            document.addEventListener('click', function (e) {
                if (!boxHasil.contains(e.target) && e.target !== inputCari) {
                    boxHasil.style.display = 'none';
                }
            });
        }
        <?php endif; ?>

        if (formBansos) {
            formBansos.addEventListener('submit', function (e) {
                if (fieldId && !fieldId.value) {
                    e.preventDefault();
                    if (typeof window.tampilkanToast === 'function') {
                        window.tampilkanToast('Silakan cari dan pilih data penduduk terlebih dahulu.', 'peringatan');
                    }
                    const inputCariEl = document.getElementById('inputCariPendudukBansos');
                    if (inputCariEl) inputCariEl.focus();
                    return;
                }

                if (adaKonflikGanda) {
                    e.preventDefault();
                    if (boxNotifDuplikat) {
                        boxNotifDuplikat.style.display = 'block';
                        boxNotifDuplikat.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    if (typeof window.tampilkanToast === 'function') {
                        window.tampilkanToast(pesanKonflikGanda, 'bahaya');
                    }
                }
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', inisialisasiFormBansos);
    } else {
        inisialisasiFormBansos();
    }
})();
</script>

<?= $this->endSection() ?>
