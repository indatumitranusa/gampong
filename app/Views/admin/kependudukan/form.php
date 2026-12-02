<?= $this->extend('layouts/admin') ?>

<?= $this->section('konten') ?>

<?php
$aksiForm = $mode === 'ubah'
    ? site_url('admin/kependudukan/penduduk/perbarui/' . $penduduk['id'])
    : site_url('admin/kependudukan/penduduk/simpan');

$ignoreId = $mode === 'ubah' ? (int) $penduduk['id'] : 0;

$formatTglForm = static function (?string $tglDb): string {
    $tglDb = trim((string) $tglDb);
    if ($tglDb === '' || $tglDb === '0000-00-00') {
        return '';
    }
    $ts = strtotime($tglDb);
    return $ts ? date('d/m/Y', $ts) : $tglDb;
};

$nilaiTglLahir = $formatTglForm($penduduk['tanggal_lahir'] ?? '');
$nilaiTglKawin = $formatTglForm($penduduk['tanggal_perkawinan'] ?? '');

$cocokOpsi = static function (string $nilaiDb, string $opsi): bool {
    return mb_strtoupper(trim($nilaiDb), 'UTF-8') === mb_strtoupper(trim($opsi), 'UTF-8');
};
?>

<div class="kartu">
    <div class="kartu-header">
        <div>
            <div class="kartu-judul"><?= esc($judul_halaman) ?></div>
            <div class="kartu-sub">Lengkapi elemen biodata kependudukan sesuai dokumen Kartu Keluarga atau KTP-el</div>
        </div>
        <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis tombol-kecil">
            <span data-ikon="panah-kiri" class="ikon-kecil"></span>
            <span>Kembali ke Daftar</span>
        </a>
    </div>

    <form id="formPenduduk" action="<?= $aksiForm ?>" method="post" autocomplete="off" data-konfirmasi="Pastikan seluruh 16 digit NIK, Nomor KK, dan biodata penduduk sudah sesuai dengan dokumen resmi. Lanjutkan menyimpan?">
        <?= csrf_field() ?>

        <input type="text" name="fake_username_prevent_autofill" style="display:none;" tabindex="-1" autocomplete="off">

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="nik">Nomor Induk Kependudukan *</label>
                <input
                    type="text"
                    id="nik"
                    name="nik"
                    class="form-kontrol input-bebas"
                    data-nik
                    maxlength="16"
                    inputmode="numeric"
                    autocomplete="off"
                    value="<?= esc($penduduk['nik'] ?? '') ?>"
                    placeholder="16 digit NIK"
                    required
                >
                <div id="infoCekNik" style="font-size: 12px; margin-top: 5px; display: none;"></div>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nomor_kk">Nomor Kartu Keluarga *</label>
                <input
                    type="text"
                    id="nomor_kk"
                    name="nomor_kk"
                    class="form-kontrol input-bebas"
                    data-kk
                    maxlength="16"
                    inputmode="numeric"
                    autocomplete="off"
                    value="<?= esc($penduduk['nomor_kk'] ?? '') ?>"
                    placeholder="16 digit Nomor KK"
                    required
                >
                <div id="infoCekKk" style="font-size: 12px; margin-top: 5px; display: none;"></div>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nama_lengkap">Nama Lengkap Beserta Gelar *</label>
                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    class="form-kontrol input-bebas input-nama-gelar"
                    data-nama-gelar
                    style="text-transform: none;"
                    autocomplete="off"
                    value="<?= esc($penduduk['nama_lengkap'] ?? '') ?>"
                    placeholder="Contoh: Dr. H. Syarifuddin, S.Sos."
                    required
                >
            </div>
        </div>

        <div id="panelAnggotaKk" style="display: none; background: var(--warna-info-lembut); border: 1px solid #bae6fd; border-radius: var(--radius-sedang); padding: 14px; margin-bottom: 18px;">
            <div style="font-weight: 700; font-size: 13px; color: var(--warna-info); margin-bottom: 6px;" id="judulPanelKk">
                Data Kartu Keluarga Ditemukan
            </div>
            <div id="ringkasanKk" style="font-size: 12.5px; color: var(--warna-teks-sekunder); margin-bottom: 8px;"></div>
            <div class="tabel-pembungkus" style="background: #ffffff;">
                <table class="tabel" style="font-size: 12.5px;">
                    <thead>
                        <tr>
                            <th>NIK</th>
                            <th>Nama Anggota</th>
                            <th>L/P</th>
                            <th>Hubungan Keluarga</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="tbodyAnggotaKk"></tbody>
                </table>
            </div>
        </div>

        <div class="grid-4">
            <div class="form-grup">
                <label class="form-label" for="jenis_kelamin">Jenis Kelamin *</label>
                <?php $jk = (string) ($penduduk['jenis_kelamin'] ?? ''); ?>
                <select id="jenis_kelamin" name="jenis_kelamin" class="form-kontrol" autocomplete="off" required>
                    <option value="">-- Pilih Jenis Kelamin --</option>
                    <?php foreach ($referensi['jenis_kelamin'] as $opsiJk) : ?>
                        <option value="<?= esc($opsiJk) ?>" <?= $cocokOpsi($jk, $opsiJk) ? 'selected' : '' ?>>
                            <?= esc($opsiJk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="tempat_lahir">Tempat Lahir *</label>
                <input
                    type="text"
                    id="tempat_lahir"
                    name="tempat_lahir"
                    class="form-kontrol input-bebas"
                    data-judul
                    style="text-transform: none;"
                    autocomplete="off"
                    value="<?= esc($penduduk['tempat_lahir'] ?? '') ?>"
                    placeholder="Contoh: Aceh Timur"
                    required
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="tanggal_lahir">Tanggal Lahir *</label>
                <input
                    type="text"
                    id="tanggal_lahir"
                    name="tanggal_lahir"
                    class="form-kontrol input-bebas"
                    data-tanggal
                    maxlength="10"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="dd/mm/yyyy"
                    value="<?= esc($nilaiTglLahir) ?>"
                    required
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="golongan_darah">Golongan Darah</label>
                <?php $golDarah = (string) ($penduduk['golongan_darah'] ?? 'Tidak Tahu'); ?>
                <select id="golongan_darah" name="golongan_darah" class="form-kontrol" autocomplete="off">
                    <?php foreach ($referensi['golongan_darah'] as $gd) : ?>
                        <option value="<?= esc($gd) ?>" <?= $cocokOpsi($golDarah, $gd) ? 'selected' : '' ?>>
                            <?= esc($gd) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="agama">Agama *</label>
                <?php $agama = (string) ($penduduk['agama'] ?? 'Islam'); ?>
                <select id="agama" name="agama" class="form-kontrol" autocomplete="off" required>
                    <?php foreach ($referensi['agama'] as $ag) : ?>
                        <option value="<?= esc($ag) ?>" <?= $cocokOpsi($agama, $ag) ? 'selected' : '' ?>>
                            <?= esc($ag) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="pendidikan_kk">Pendidikan Dalam KK *</label>
                <?php $pendidikan = (string) ($penduduk['pendidikan_kk'] ?? ''); ?>
                <select id="pendidikan_kk" name="pendidikan_kk" class="form-kontrol" autocomplete="off" required>
                    <option value="">-- Pilih Pendidikan --</option>
                    <?php foreach ($referensi['pendidikan_kk'] as $pd) : ?>
                        <option value="<?= esc($pd) ?>" <?= $cocokOpsi($pendidikan, $pd) ? 'selected' : '' ?>>
                            <?= esc($pd) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="jenis_pekerjaan">Jenis Pekerjaan *</label>
                <?php
                $pekerjaan      = (string) ($penduduk['jenis_pekerjaan'] ?? '');
                $daftarKerja    = $referensi['pekerjaan'];
                $adaDiReferensi = false;
                foreach ($daftarKerja as $pk) {
                    if ($cocokOpsi($pekerjaan, $pk)) {
                        $adaDiReferensi = true;
                        break;
                    }
                }
                if ($pekerjaan !== '' && ! $adaDiReferensi) {
                    $daftarKerja[] = $pekerjaan;
                }
                ?>
                <select id="jenis_pekerjaan" name="jenis_pekerjaan" class="form-kontrol" autocomplete="off" required>
                    <option value="">-- Pilih Jenis Pekerjaan --</option>
                    <?php foreach ($daftarKerja as $pk) : ?>
                        <option value="<?= esc($pk) ?>" <?= $cocokOpsi($pekerjaan, $pk) ? 'selected' : '' ?>>
                            <?= esc($pk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="status_perkawinan">Status Perkawinan *</label>
                <?php $kawin = (string) ($penduduk['status_perkawinan'] ?? ''); ?>
                <select id="status_perkawinan" name="status_perkawinan" class="form-kontrol" autocomplete="off" required>
                    <option value="">-- Pilih Status Perkawinan --</option>
                    <?php foreach ($referensi['status_perkawinan'] as $sk) : ?>
                        <option value="<?= esc($sk) ?>" <?= $cocokOpsi($kawin, $sk) ? 'selected' : '' ?>>
                            <?= esc($sk) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="tanggal_perkawinan">Tanggal Perkawinan</label>
                <input
                    type="text"
                    id="tanggal_perkawinan"
                    name="tanggal_perkawinan"
                    class="form-kontrol input-bebas"
                    data-tanggal
                    maxlength="10"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="dd/mm/yyyy"
                    value="<?= esc($nilaiTglKawin) ?>"
                >
            </div>

            <div class="form-grup">
                <label class="form-label" for="status_hubungan_keluarga">Status Hubungan Dalam Keluarga *</label>
                <?php $hub = (string) ($penduduk['status_hubungan_keluarga'] ?? ''); ?>
                <select id="status_hubungan_keluarga" name="status_hubungan_keluarga" class="form-kontrol" autocomplete="off" required>
                    <option value="">-- Pilih Hubungan Keluarga --</option>
                    <?php foreach ($referensi['status_hubungan'] as $sh) : ?>
                        <option value="<?= esc($sh) ?>" <?= $cocokOpsi($hub, $sh) ? 'selected' : '' ?>>
                            <?= esc($sh) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="grid-4">
            <div class="form-grup">
                <label class="form-label" for="kewarganegaraan">Kewarganegaraan *</label>
                <?php $wn = strtoupper((string) ($penduduk['kewarganegaraan'] ?? 'WNI')); ?>
                <select id="kewarganegaraan" name="kewarganegaraan" class="form-kontrol" autocomplete="off" required>
                    <option value="WNI" <?= $wn === 'WNI' ? 'selected' : '' ?>>WNI</option>
                    <option value="WNA" <?= $wn === 'WNA' ? 'selected' : '' ?>>WNA</option>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="no_paspor">Nomor Paspor</label>
                <input type="text" id="no_paspor" name="no_paspor" class="form-kontrol input-kapital" data-kapital autocomplete="off" value="<?= esc($penduduk['no_paspor'] ?? '') ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="no_kitap">Nomor KITAP / KITAS</label>
                <input type="text" id="no_kitap" name="no_kitap" class="form-kontrol input-kapital" data-kapital autocomplete="off" value="<?= esc($penduduk['no_kitap'] ?? '') ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="no_telepon">Nomor Telepon / WhatsApp</label>
                <input type="text" id="no_telepon" name="no_telepon" class="form-kontrol input-bebas" autocomplete="off" value="<?= esc($penduduk['no_telepon'] ?? '') ?>">
            </div>
        </div>

        <div class="grid-4">
            <div class="form-grup">
                <label class="form-label" for="nik_ayah">NIK Ayah</label>
                <input type="text" id="nik_ayah" name="nik_ayah" class="form-kontrol input-bebas" data-nik maxlength="16" inputmode="numeric" autocomplete="off" value="<?= esc($penduduk['nik_ayah'] ?? '') ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="nama_ayah">Nama Lengkap Ayah *</label>
                <input type="text" id="nama_ayah" name="nama_ayah" class="form-kontrol input-bebas input-nama-gelar" data-nama-gelar style="text-transform: none;" autocomplete="off" value="<?= esc($penduduk['nama_ayah'] ?? '') ?>" required>
            </div>

            <div class="form-grup">
                <label class="form-label" for="nik_ibu">NIK Ibu</label>
                <input type="text" id="nik_ibu" name="nik_ibu" class="form-kontrol input-bebas" data-nik maxlength="16" inputmode="numeric" autocomplete="off" value="<?= esc($penduduk['nik_ibu'] ?? '') ?>">
            </div>

            <div class="form-grup">
                <label class="form-label" for="nama_ibu">Nama Lengkap Ibu *</label>
                <input type="text" id="nama_ibu" name="nama_ibu" class="form-kontrol input-bebas input-nama-gelar" data-nama-gelar style="text-transform: none;" autocomplete="off" value="<?= esc($penduduk['nama_ibu'] ?? '') ?>" required>
            </div>
        </div>

        <div class="grid-3">
            <div class="form-grup">
                <label class="form-label" for="id_dusun">Wilayah Dusun *</label>
                <?php $idDusun = $terkunciDusun ?: ($penduduk['id_dusun'] ?? ''); ?>
                <?php if ($terkunciDusun) : ?>
                    <input type="hidden" name="id_dusun" value="<?= (int) $terkunciDusun ?>">
                <?php endif; ?>
                <select id="id_dusun" name="id_dusun" class="form-kontrol" autocomplete="off" <?= $terkunciDusun ? 'disabled' : 'required' ?>>
                    <option value="">-- Pilih Wilayah Dusun --</option>
                    <?php foreach ($daftarDusun as $dusun) : ?>
                        <option value="<?= $dusun['id'] ?>" <?= (int) $idDusun === (int) $dusun['id'] ? 'selected' : '' ?>>
                            <?= esc($dusun['nama_dusun']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-grup">
                <label class="form-label" for="alamat_sekarang">Alamat Domisili</label>
                <input type="text" id="alamat_sekarang" name="alamat_sekarang" class="form-kontrol input-bebas" data-judul style="text-transform: none;" autocomplete="off" value="<?= esc($penduduk['alamat_sekarang'] ?? '') ?>" placeholder="Contoh: Dusun Meunasah Baro">
            </div>

            <?php if ($mode === 'ubah') : ?>
                <div class="form-grup">
                    <label class="form-label" for="status_dasar">Status Dasar Penduduk *</label>
                    <?php $stDasar = (string) ($penduduk['status_dasar'] ?? 'Hidup'); ?>
                    <select id="status_dasar" name="status_dasar" class="form-kontrol" autocomplete="off" required>
                        <?php foreach ($referensi['status_dasar'] as $sd) : ?>
                            <option value="<?= esc($sd) ?>" <?= $cocokOpsi($stDasar, $sd) ? 'selected' : '' ?>>
                                <?= esc($sd) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
        </div>

        <div class="grup-tombol" style="margin-top: 10px;">
            <button type="submit" id="btnSimpanPenduduk" class="tombol tombol-utama">
                <span data-ikon="centang" class="ikon-kecil"></span>
                <span>Simpan Biodata Penduduk</span>
            </button>
            <a href="<?= site_url('admin/kependudukan/penduduk') ?>" class="tombol tombol-garis">Batal</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const formPenduduk  = document.getElementById('formPenduduk');
    const inputNik      = document.getElementById('nik');
    const infoCekNik    = document.getElementById('infoCekNik');
    const inputKk       = document.getElementById('nomor_kk');
    const infoCekKk     = document.getElementById('infoCekKk');
    const panelKk       = document.getElementById('panelAnggotaKk');
    const ringkasanKk   = document.getElementById('ringkasanKk');
    const tbodyKk       = document.getElementById('tbodyAnggotaKk');
    const selectHub     = document.getElementById('status_hubungan_keluarga');
    const inputNikAyah  = document.getElementById('nik_ayah');
    const inputNamaAyah = document.getElementById('nama_ayah');
    const inputNikIbu   = document.getElementById('nik_ibu');
    const inputNamaIbu  = document.getElementById('nama_ibu');
    const selectDusun   = document.getElementById('id_dusun');
    const inputAlamat   = document.getElementById('alamat_sekarang');
    const btnSimpan     = document.getElementById('btnSimpanPenduduk');

    const urlCekNik     = '<?= site_url('admin/kependudukan/cek-nik') ?>';
    const urlCekKk      = '<?= site_url('admin/kependudukan/cek-kk') ?>';
    const ignoreId      = <?= $ignoreId ?>;
    const dusunTerkunci = <?= $terkunciDusun ? 'true' : 'false' ?>;

    let dataKkTerakhir  = null;

    const KAMUS_GELAR = {
        'dr': 'Dr.', 'drs': 'Drs.', 'dra': 'Dra.', 'ir': 'Ir.', 'prof': 'Prof.',
        'h': 'H.', 'hj': 'Hj.', 'tgk': 'Tgk.', 't': 'T.', 'cut': 'Cut', 'pocut': 'Pocut',
        'ust': 'Ust.', 'kh': 'K.H.', 'ns': 'Ns.', 'apt': 'Apt.',
        'sh': 'S.H.', 'se': 'S.E.', 'st': 'S.T.', 'si': 'S.I.', 'ss': 'S.S.',
        'spd': 'S.Pd.', 'spdi': 'S.Pd.I.', 'skom': 'S.Kom.', 'ssos': 'S.Sos.',
        'skep': 'S.Kep.', 'skm': 'S.K.M.', 'sag': 'S.Ag.', 'sip': 'S.I.P.',
        'sikom': 'S.I.Kom.', 'sp': 'S.P.', 'spi': 'S.Pi.', 'spt': 'S.Pt.',
        'sfarm': 'S.Farm.', 'spsi': 'S.Psi.', 'sgz': 'S.Gz.', 'sei': 'S.E.I.',
        'ssy': 'S.Sy.', 'shi': 'S.H.I.', 'sak': 'S.Ak.', 'sm': 'S.M.',
        'sstat': 'S.Stat.', 'smat': 'S.Mat.', 'ssi': 'S.Si.', 'sked': 'S.Ked.', 'skeb': 'S.Keb.',
        'mh': 'M.H.', 'mm': 'M.M.', 'mt': 'M.T.', 'msi': 'M.Si.', 'mpd': 'M.Pd.', 'mpdi': 'M.Pd.I.',
        'mkom': 'M.Kom.', 'mkes': 'M.Kes.', 'mag': 'M.Ag.', 'map': 'M.A.P.', 'mak': 'M.Ak.',
        'me': 'M.E.', 'mei': 'M.E.I.', 'msy': 'M.Sy.', 'mhi': 'M.H.I.', 'msos': 'M.Sos.',
        'mikom': 'M.I.Kom.', 'mkn': 'M.Kn.', 'mpsi': 'M.Psi.', 'mfarm': 'M.Farm.',
        'mhum': 'M.Hum.', 'mhan': 'M.Han.', 'phd': 'Ph.D.', 'msc': 'M.Sc.', 'mba': 'M.B.A.',
        'amd': 'A.Md.', 'amdkeb': 'A.Md.Keb.', 'amdkep': 'A.Md.Kep.', 'amdpd': 'A.Md.Pd.',
        'amdkom': 'A.Md.Kom.', 'amdak': 'A.Md.Ak.', 'amdfarm': 'A.Md.Farm.', 'amdgz': 'A.Md.Gz.',
        'ama': 'A.Ma.', 'amapd': 'A.Ma.Pd.', 'ners': 'Ners'
    };

    function formatTitleCase(teks) {
        return teks.toLowerCase().replace(/(^|[\s\-\/(\.])([a-z\u00C0-\u017F])/g, function (_, pemisah, huruf) {
            return pemisah + huruf.toUpperCase();
        });
    }

    function formatSatuKataGelar(kata, konversiSingkatan) {
        if (!kata) return '';
        const kunci = kata.replace(/\./g, '').toLowerCase();
        if (konversiSingkatan && KAMUS_GELAR[kunci]) {
            return KAMUS_GELAR[kunci];
        }
        return formatTitleCase(kata);
    }

    function formatNamaGelarLangsung(teks, paksaSemua) {
        const bagianList = teks.split(/(\s+|,)/);
        return bagianList.map(function (bagian, idx) {
            if (!bagian || /^(\s+|,)+$/.test(bagian)) return bagian;
            const kataSudahSelesai = paksaSemua || idx < bagianList.length - 1;
            return formatSatuKataGelar(bagian, kataSudahSelesai);
        }).join('');
    }

    function rapikanSemuaInput() {
        document.querySelectorAll('[data-nama-gelar]').forEach(function (el) {
            const nilai = el.value.trim();
            if (nilai !== '') {
                el.value = formatNamaGelarLangsung(nilai, true);
            }
        });
        document.querySelectorAll('[data-judul]').forEach(function (el) {
            const nilai = el.value.trim();
            if (nilai !== '') {
                el.value = formatTitleCase(nilai);
            }
        });
    }

    function tanganiNamaGelarLive(el, e) {
        if (e) {
            e.stopPropagation();
            e.stopImmediatePropagation();
        }
        const sedangMenghapus = e && e.inputType && e.inputType.startsWith('delete');
        const posKursor = typeof el.selectionStart === 'number' ? el.selectionStart : el.value.length;
        const sebelum   = el.value.slice(0, posKursor);
        const sesudah   = el.value.slice(posKursor);

        const sebelumBaru = sedangMenghapus
            ? formatTitleCase(sebelum)
            : formatNamaGelarLangsung(sebelum, false);
        const sesudahBaru = formatTitleCase(sesudah);
        const hasil       = sebelumBaru + sesudahBaru;

        el.style.setProperty('text-transform', 'none', 'important');
        if (el.value !== hasil) {
            el.value = hasil;
            if (typeof el.selectionStart === 'number') {
                el.setSelectionRange(sebelumBaru.length, sebelumBaru.length);
            }
        }
    }

    function tanganiJudulLive(el, e) {
        if (e) {
            e.stopPropagation();
            e.stopImmediatePropagation();
        }
        const awal  = el.selectionStart;
        const akhir = el.selectionEnd;
        const hasil = formatTitleCase(el.value);

        el.style.setProperty('text-transform', 'none', 'important');
        if (el.value !== hasil) {
            el.value = hasil;
            if (typeof awal === 'number' && typeof akhir === 'number') {
                el.setSelectionRange(awal, akhir);
            }
        }
    }

    document.querySelectorAll('[data-nama-gelar]').forEach(function (el) {
        el.style.setProperty('text-transform', 'none', 'important');

        el.addEventListener('input', function (e) { tanganiNamaGelarLive(el, e); });
        el.addEventListener('keyup', function (e) { tanganiNamaGelarLive(el, e); });
        el.addEventListener('compositionend', function (e) { tanganiNamaGelarLive(el, e); });

        el.addEventListener('blur', function (e) {
            e.stopPropagation();
            e.stopImmediatePropagation();
            const bersih = el.value.trim();
            el.value = bersih ? formatNamaGelarLangsung(bersih, true) : '';
        });
    });

    document.querySelectorAll('[data-judul]').forEach(function (el) {
        el.style.setProperty('text-transform', 'none', 'important');

        el.addEventListener('input', function (e) { tanganiJudulLive(el, e); });
        el.addEventListener('keyup', function (e) { tanganiJudulLive(el, e); });
        el.addEventListener('compositionend', function (e) { tanganiJudulLive(el, e); });

        el.addEventListener('blur', function (e) {
            e.stopPropagation();
            e.stopImmediatePropagation();
            el.value = formatTitleCase(el.value.trim());
        });
    });

    btnSimpan.addEventListener('click', rapikanSemuaInput);
    formPenduduk.addEventListener('submit', rapikanSemuaInput, true);

    // Format otomatis tanggal dd/mm/yyyy
    document.querySelectorAll('[data-tanggal]').forEach(function (el) {
        el.addEventListener('input', function () {
            let angka = el.value.replace(/\D/g, '').slice(0, 8);
            if (angka.length >= 5) {
                el.value = angka.slice(0, 2) + '/' + angka.slice(2, 4) + '/' + angka.slice(4);
            } else if (angka.length >= 3) {
                el.value = angka.slice(0, 2) + '/' + angka.slice(2);
            } else {
                el.value = angka;
            }
        });
    });

    // Validasi anti ganda NIK secara langsung
    async function periksaNik() {
        const nik = inputNik.value.replace(/\D/g, '');
        if (nik.length < 16) {
            btnSimpan.disabled = false;
            infoCekNik.style.display = nik.length > 0 ? 'block' : 'none';
            infoCekNik.style.color = 'var(--warna-redup)';
            infoCekNik.textContent = nik.length + '/16 digit NIK';
            return;
        }

        infoCekNik.style.display = 'block';
        infoCekNik.style.color = 'var(--warna-info)';
        infoCekNik.textContent = 'Memeriksa ketersediaan NIK...';

        try {
            const resp = await fetch(urlCekNik + '?nik=' + encodeURIComponent(nik) + '&ignore_id=' + ignoreId);
            const res  = await resp.json();

            if (!res.tersedia && res.nama_lengkap) {
                btnSimpan.disabled = true;
                infoCekNik.style.color = 'var(--warna-bahaya)';
                infoCekNik.innerHTML = '<strong>NIK Sudah Terdaftar!</strong> Pemilik: <strong>' + res.nama_lengkap + '</strong> (KK: ' + res.nomor_kk + ' &bull; ' + res.nama_dusun + ')';
            } else {
                btnSimpan.disabled = false;
                infoCekNik.style.color = 'var(--warna-utama)';
                infoCekNik.textContent = 'NIK belum terdaftar dan siap digunakan.';
            }
        } catch (err) {
            infoCekNik.style.display = 'none';
        }
    }

    inputNik.addEventListener('input', periksaNik);

    // Pengisian otomatis Ayah & Ibu jika status hubungan = Anak
    function terapkanOrangTuaJikaAnak() {
        if (!dataKkTerakhir || !dataKkTerakhir.ditemukan) return;
        const statusDipilih = (selectHub.value || '').trim().toUpperCase();
        if (statusDipilih !== 'ANAK') return;

        if (dataKkTerakhir.ayah) {
            if (dataKkTerakhir.ayah.nik) inputNikAyah.value = dataKkTerakhir.ayah.nik;
            if (dataKkTerakhir.ayah.nama) inputNamaAyah.value = formatNamaGelarLangsung(dataKkTerakhir.ayah.nama, true);
        }
        if (dataKkTerakhir.ibu) {
            if (dataKkTerakhir.ibu.nik) inputNikIbu.value = dataKkTerakhir.ibu.nik;
            if (dataKkTerakhir.ibu.nama) inputNamaIbu.value = formatNamaGelarLangsung(dataKkTerakhir.ibu.nama, true);
        }
    }

    selectHub.addEventListener('change', terapkanOrangTuaJikaAnak);

    // Pencarian Kartu Keluarga & Daftar Anggota secara langsung
    async function periksaKk() {
        const noKk = inputKk.value.replace(/\D/g, '');
        if (noKk.length < 16) {
            dataKkTerakhir = null;
            panelKk.style.display = 'none';
            infoCekKk.style.display = noKk.length > 0 ? 'block' : 'none';
            infoCekKk.style.color = 'var(--warna-redup)';
            infoCekKk.textContent = noKk.length + '/16 digit Nomor KK';
            return;
        }

        infoCekKk.style.display = 'block';
        infoCekKk.style.color = 'var(--warna-info)';
        infoCekKk.textContent = 'Mencari data Kartu Keluarga...';

        try {
            const resp = await fetch(urlCekKk + '?nomor_kk=' + encodeURIComponent(noKk));
            const res  = await resp.json();
            dataKkTerakhir = res;

            if (res.ditemukan) {
                infoCekKk.style.color = 'var(--warna-utama)';
                infoCekKk.textContent = 'Kartu Keluarga ditemukan (' + (res.anggota ? res.anggota.length : 0) + ' anggota terdaftar).';

                if (res.kk) {
                    ringkasanKk.innerHTML = 'Kepala Keluarga: <strong>' + (res.kk.kepala_keluarga_nama || '-') + '</strong> &bull; Dusun: <strong>' + (res.kk.nama_dusun || '-') + '</strong> &bull; Alamat: ' + (res.kk.alamat || '-');
                    if (!dusunTerkunci && res.kk.id_dusun && !selectDusun.value) {
                        selectDusun.value = res.kk.id_dusun;
                    }
                    if (res.kk.alamat && !inputAlamat.value) {
                        inputAlamat.value = formatTitleCase(res.kk.alamat);
                    }
                } else {
                    ringkasanKk.textContent = 'Anggota keluarga pada Nomor KK ini:';
                }

                tbodyKk.innerHTML = '';
                (res.anggota || []).forEach(function (ag) {
                    const tr = document.createElement('tr');
                    tr.innerHTML =
                        '<td>' + ag.nik + '</td>' +
                        '<td><strong>' + ag.nama_lengkap + '</strong></td>' +
                        '<td>' + (ag.jenis_kelamin.toUpperCase() === 'LAKI-LAKI' ? 'L' : 'P') + '</td>' +
                        '<td>' + ag.status_hubungan_keluarga + '</td>' +
                        '<td>' + ag.status_dasar + '</td>';
                    tbodyKk.appendChild(tr);
                });

                panelKk.style.display = 'block';
                terapkanOrangTuaJikaAnak();
            } else {
                panelKk.style.display = 'none';
                infoCekKk.style.color = 'var(--warna-emas)';
                infoCekKk.textContent = 'Nomor KK baru (belum terdaftar di sistem, akan dibuat otomatis).';
            }
        } catch (err) {
            panelKk.style.display = 'none';
            infoCekKk.style.display = 'none';
        }
    }

    inputKk.addEventListener('input', periksaKk);

    if (inputKk.value.replace(/\D/g, '').length === 16) {
        periksaKk();
    }
});
</script>

<?= $this->endSection() ?>
