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
    $pid = (int) $prog['id'];
    $petaKonfigProgram[$pid] = [
        'nominal' => (int) ($prog['nominal_bantuan'] ?? 0),
        'konfig'  => \App\Models\BansosPenerimaModel::getKonfigurasiPeriodeProgram($prog['periode_salur'] ?? 'Triwulan'),
    ];
}

$periodeTerpilihAwal = [];
foreach (($riwayatTerpilih ?? []) as $rw) {
    $periodeTerpilihAwal[] = (int) ($rw['periode_ke'] ?? 0);
}
?>

<div class="kartu" style="max-width: 840px; margin: 0 auto;">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= $isUbah ? 'Ubah Data Penerima & Penyaluran Bansos' : 'Tambah Penerima Bansos Warga' ?></div>
            <div class="kartu-sub">Checklist bulan atau triwulan penyaluran otomatis menyesuaikan jadwal program yang dipilih</div>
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

        <div class="grid-2" style="margin-bottom: 14px;">
            <div class="form-grup">
                <label class="form-label" for="id_program">Program Bantuan Sosial *</label>
                <select id="id_program" name="id_program" class="form-kontrol" required>
                    <option value="">-- Pilih Program Bansos --</option>
                    <?php foreach ($daftarProgram as $prog) : ?>
                        <option value="<?= (int) $prog['id'] ?>" <?= $valProg === (int) $prog['id'] ? 'selected' : '' ?>>
                            <?= esc($prog['nama_program']) ?> (<?= esc($prog['tahun_anggaran']) ?> · <?= esc($prog['periode_salur']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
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

        <div
            id="panelChecklistFormBansos"
            style="display: none; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 10px; padding: 14px; margin-bottom: 16px;"
        >
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                <div>
                    <div id="judulChecklistForm" style="font-weight: 700; font-size: 13.5px; color: #0f172a;">
                        Checklist Penyaluran (Sinkron Program)
                    </div>
                    <div id="infoSisaChecklistForm" style="font-size: 12.5px; font-weight: 600; color: #0f766e; margin-top: 2px;">
                        Belum ada periode dicentang
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <div id="akumulasiChecklistForm" style="font-size: 13px; font-weight: 700; color: #0f766e; background: #f0fdfa; border: 1px solid #99f6e4; padding: 4px 10px; border-radius: 8px;">
                        Akumulasi: Rp 0
                    </div>
                    <button type="button" id="btnFormCentangSemua" class="tombol tombol-garis tombol-kecil" style="min-height: 28px; padding: 2px 8px; font-size: 11.5px;">Semua</button>
                    <button type="button" id="btnFormKosongkan" class="tombol tombol-netral tombol-kecil" style="min-height: 28px; padding: 2px 8px; font-size: 11.5px;">Reset</button>
                </div>
            </div>

            <div
                id="gridChecklistForm"
                style="display: grid; grid-template-columns: repeat(auto-fill, minmax(155px, 1fr)); gap: 8px;"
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
                <label class="form-label" for="tanggal_penetapan">Tanggal Penetapan / Salur</label>
                <input
                    type="date"
                    id="tanggal_penetapan"
                    name="tanggal_penetapan"
                    class="form-kontrol"
                    value="<?= esc(old('tanggal_penetapan', $penerima['tanggal_penetapan'] ?? date('Y-m-d'))) ?>"
                >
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
            <button type="submit" class="tombol tombol-utama tombol-kecil">
                <span data-ikon="centang" class="ikon-kecil"></span>
                <span><?= $isUbah ? 'Simpan Perubahan' : 'Simpan Penerima' ?></span>
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const petaKonfigProgram = <?= json_encode($petaKonfigProgram, JSON_UNESCAPED_UNICODE) ?>;
    let terpilihAwal        = <?= json_encode($periodeTerpilihAwal) ?>;

    const selectProgram      = document.getElementById('id_program');
    const panelChecklist     = document.getElementById('panelChecklistFormBansos');
    const judulChecklist     = document.getElementById('judulChecklistForm');
    const infoSisaChecklist  = document.getElementById('infoSisaChecklistForm');
    const akumulasiChecklist = document.getElementById('akumulasiChecklistForm');
    const gridChecklist      = document.getElementById('gridChecklistForm');
    const btnCentangSemua    = document.getElementById('btnFormCentangSemua');
    const btnKosongkan       = document.getElementById('btnFormKosongkan');

    let dataProgramAktif = null;

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function perbaruiHitunganChecklistForm() {
        if (!dataProgramAktif || !gridChecklist) return;

        const semuaBox    = gridChecklist.querySelectorAll('input[type="checkbox"]');
        const terpilihBox = gridChecklist.querySelectorAll('input[type="checkbox"]:checked');
        const jumlahSudah = terpilihBox.length;
        const konfig      = dataProgramAktif.konfig;
        const totalTarget = parseInt(konfig.total_target, 10) || semuaBox.length;
        const sisa        = Math.max(0, totalTarget - jumlahSudah);
        const satuan      = konfig.satuan || 'Tahap';
        const nominalUnit = parseFloat(dataProgramAktif.nominal) || 0;

        semuaBox.forEach(function (cb) {
            const kartu = cb.closest('label');
            if (!kartu) return;
            if (cb.checked) {
                kartu.style.background = '#f0fdfa';
                kartu.style.borderColor = '#0f766e';
            } else {
                kartu.style.background = '#ffffff';
                kartu.style.borderColor = '#cbd5e1';
            }
        });

        if (jumlahSudah === 0) {
            infoSisaChecklist.textContent = 'Belum Salur (0/' + totalTarget + ' ' + satuan + ' · Sisa ' + totalTarget + ' ' + satuan + ' lagi)';
            infoSisaChecklist.style.color = '#d97706';
        } else if (jumlahSudah >= totalTarget) {
            infoSisaChecklist.textContent = 'Tersalur Semua (' + jumlahSudah + '/' + totalTarget + ' ' + satuan + ' · Lunas 100%)';
            infoSisaChecklist.style.color = '#0f766e';
        } else {
            infoSisaChecklist.textContent = 'Sudah Salur ' + jumlahSudah + '/' + totalTarget + ' ' + satuan + ' (Sisa ' + sisa + ' ' + satuan + ' lagi)';
            infoSisaChecklist.style.color = '#0369a1';
        }

        akumulasiChecklist.textContent = 'Akumulasi: ' + formatRupiah(jumlahSudah * nominalUnit);
    }

    function renderChecklistProgram(idProg, daftarTerpilih) {
        const infoProg = petaKonfigProgram[idProg];
        if (!infoProg) {
            panelChecklist.style.display = 'none';
            gridChecklist.innerHTML = '';
            dataProgramAktif = null;
            return;
        }

        dataProgramAktif = infoProg;
        const konfig = infoProg.konfig;

        judulChecklist.textContent = 'Checklist Penyaluran ' + konfig.nama_jenis + ' (' + formatRupiah(infoProg.nominal) + ' / ' + konfig.satuan + ')';
        gridChecklist.innerHTML = '';

        (konfig.items || []).forEach(function (item) {
            const ke         = parseInt(item.ke, 10);
            const labelKartu = document.createElement('label');
            labelKartu.style.cssText = 'display: flex; align-items: flex-start; gap: 8px; padding: 8px 10px; border: 1.5px solid #cbd5e1; border-radius: 8px; cursor: pointer; user-select: none; background: #ffffff;';

            const cb = document.createElement('input');
            cb.type    = 'checkbox';
            cb.name    = 'periode_ke[]';
            cb.value   = String(ke);
            cb.checked = daftarTerpilih.includes(ke);
            cb.style.marginTop = '3px';
            cb.addEventListener('change', perbaruiHitunganChecklistForm);

            const wrap = document.createElement('div');
            const jdl  = document.createElement('div');
            jdl.style.cssText = 'font-size: 12.5px; font-weight: 700; color: #0f172a;';
            jdl.textContent = item.label_pendek || item.label;

            const ket = document.createElement('div');
            ket.style.cssText = 'font-size: 11px; color: #64748b;';
            ket.textContent = item.keterangan || '';

            wrap.appendChild(jdl);
            wrap.appendChild(ket);
            labelKartu.appendChild(cb);
            labelKartu.appendChild(wrap);
            gridChecklist.appendChild(labelKartu);
        });

        panelChecklist.style.display = 'block';
        perbaruiHitunganChecklistForm();
    }

    if (selectProgram) {
        if (selectProgram.value) {
            renderChecklistProgram(parseInt(selectProgram.value, 10), terpilihAwal);
        }

        selectProgram.addEventListener('change', function () {
            const pid = parseInt(this.value, 10) || 0;
            terpilihAwal = [];
            renderChecklistProgram(pid, []);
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
    const fieldId      = document.getElementById('fieldIdPendudukBansos');
    const kartuPreview = document.getElementById('kartuPreviewPendudukBansos');
    const prevNama     = document.getElementById('prevNamaPenduduk');
    const prevDetail   = document.getElementById('prevDetailPenduduk');
    const btnGanti     = document.getElementById('btnGantiPendudukBansos');
    const formBansos   = document.getElementById('formBansosWarga');

    if (inputCari && boxHasil && fieldId) {
        let timer = null;

        function pilihPenduduk(item) {
            fieldId.value = item.id;
            prevNama.textContent = item.nama_lengkap;
            prevDetail.textContent = 'NIK: ' + (item.nik || '-') + ' • No. KK: ' + (item.nomor_kk || '-') + ' • Dusun ' + (item.nama_dusun || '-');
            kartuPreview.style.display = 'block';
            inputCari.parentElement.style.display = 'none';
            boxHasil.style.display = 'none';
        }

        if (btnGanti) {
            btnGanti.addEventListener('click', function () {
                fieldId.value = '';
                kartuPreview.style.display = 'none';
                inputCari.parentElement.style.display = 'block';
                inputCari.value = '';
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

        if (formBansos) {
            formBansos.addEventListener('submit', function (e) {
                if (!fieldId.value) {
                    e.preventDefault();
                    if (typeof window.tampilkanToast === 'function') {
                        window.tampilkanToast('Silakan cari dan pilih data penduduk terlebih dahulu.', 'peringatan');
                    }
                    inputCari.focus();
                }
            });
        }
    }
    <?php endif; ?>
});
</script>

<?= $this->endSection() ?>
