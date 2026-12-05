<?php

namespace App\Controllers;

use App\Controllers\Admin\PengaturanPublikController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Psr\Log\LoggerInterface;

class PortalPublikController extends BaseController
{
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        if (is_file(APPPATH . 'Helpers/portal_publik_helper.php')) {
            helper('portal_publik');
        }
    }

    private function dataUmumPortal(string $judulHalaman): array
    {
        $db = Database::connect();
        PengaturanPublikController::pastikanTabelPortalPublik($db);

        $sebutanDesa = function_exists('pengaturan_desa') ? pengaturan_desa('sebutan_desa', 'Gampong') : 'Gampong';
        $namaDesa    = function_exists('pengaturan_desa') ? pengaturan_desa('nama_desa', '') : '';

        return [
            'judul_halaman' => $judulHalaman,
            'sebutanDesa'   => $sebutanDesa,
            'namaDesa'      => $namaDesa,
            'namaLengkap'   => trim($sebutanDesa . ' ' . $namaDesa),
            'pengaturan'    => PengaturanPublikController::ambilSemuaPengaturan($db),
            'menuPublik'    => function_exists('menu_portal_publik') ? menu_portal_publik() : [],
        ];
    }

    private function cariKolomCocok(array $daftarKolom, array $kandidat): string
    {
        foreach ($kandidat as $kolom) {
            if (in_array($kolom, $daftarKolom, true)) {
                return $kolom;
            }
        }
        return '';
    }

    private function formatTanggalIndo(?string $tanggal): string
    {
        $raw = trim((string) $tanggal);
        if ($raw === '' || $raw === '0000-00-00' || $raw === '0000-00-00 00:00:00') {
            return '-';
        }
        $ts = strtotime($raw);
        if ($ts === false) {
            return $raw;
        }
        return date('d/m/Y', $ts);
    }

    private function samarkanSebagian(string $teks, int $awal = 4, int $akhir = 3): string
    {
        $bersih = trim($teks);
        $len    = mb_strlen($bersih);
        if ($len <= ($awal + $akhir)) {
            return $bersih;
        }
        return mb_substr($bersih, 0, $awal)
            . str_repeat('*', max(3, $len - $awal - $akhir))
            . mb_substr($bersih, -$akhir);
    }

    private function cariPendudukByNikDanKk($db, string $nik, string $noKk): ?array
    {
        $tabelPenduduk = '';
        foreach (['penduduk', 'data_penduduk', 'warga'] as $tbl) {
            if ($db->tableExists($tbl)) {
                $tabelPenduduk = $tbl;
                break;
            }
        }

        if ($tabelPenduduk === '') {
            return null;
        }

        $kolom    = $db->getFieldNames($tabelPenduduk);
        $kolomNik = $this->cariKolomCocok($kolom, ['nik', 'no_nik', 'nomor_nik']);
        $kolomKk  = $this->cariKolomCocok($kolom, ['no_kk', 'nomor_kk', 'kk', 'nokk']);

        if ($kolomNik === '' || $kolomKk === '') {
            return null;
        }

        $row = $db->table($tabelPenduduk)
            ->where($kolomNik, $nik)
            ->where($kolomKk, $noKk)
            ->get()
            ->getRowArray();

        if (! $row) {
            return null;
        }

        $kolomNama   = $this->cariKolomCocok($kolom, ['nama_lengkap', 'nama', 'nama_penduduk']);
        $kolomJk     = $this->cariKolomCocok($kolom, ['jenis_kelamin', 'jk', 'kelamin']);
        $kolomTptLhr = $this->cariKolomCocok($kolom, ['tempat_lahir', 'tmp_lahir']);
        $kolomTglLhr = $this->cariKolomCocok($kolom, ['tanggal_lahir', 'tgl_lahir']);
        $kolomAgama  = $this->cariKolomCocok($kolom, ['agama']);
        $kolomPend   = $this->cariKolomCocok($kolom, ['pendidikan', 'pendidikan_terakhir', 'pendidikan_kk']);
        $kolomKerja  = $this->cariKolomCocok($kolom, ['pekerjaan', 'jenis_pekerjaan']);
        $kolomKawin  = $this->cariKolomCocok($kolom, ['status_perkawinan', 'status_kawin']);
        $kolomShdk   = $this->cariKolomCocok($kolom, ['status_hubungan_keluarga', 'hubungan_keluarga', 'shdk']);
        $kolomDusun  = $this->cariKolomCocok($kolom, ['dusun', 'nama_dusun', 'wilayah']);
        $kolomAlamat = $this->cariKolomCocok($kolom, ['alamat', 'alamat_lengkap']);
        $kolomStatus = $this->cariKolomCocok($kolom, ['status_dasar', 'status_penduduk', 'status_aktif', 'status', 'aktif']);

        $statusTeks = 'Terdaftar Aktif';
        $isAktif    = true;
        if ($kolomStatus !== '' && isset($row[$kolomStatus])) {
            $stRaw = strtolower(trim((string) $row[$kolomStatus]));
            if (in_array($stRaw, ['0', 'nonaktif', 'tidak aktif', 'meninggal', 'pindah', 'hilang'], true)) {
                $statusTeks = ucfirst($stRaw === '0' ? 'Tidak Aktif' : $stRaw);
                $isAktif    = false;
            } elseif ($stRaw !== '' && $stRaw !== '1') {
                $statusTeks = ucwords($stRaw);
            }
        }

        // Ambil nama dusun jika kolom berupa id_dusun
        $namaDusun = $kolomDusun !== '' ? (string) ($row[$kolomDusun] ?? '') : '';
        if ($namaDusun === '' && in_array('id_dusun', $kolom, true) && ! empty($row['id_dusun']) && $db->tableExists('dusun')) {
            $dusunRow = $db->table('dusun')->where('id', $row['id_dusun'])->get()->getRowArray();
            if ($dusunRow) {
                $namaDusun = (string) ($dusunRow['nama_dusun'] ?? $dusunRow['nama'] ?? '');
            }
        }

        return [
            'raw'             => $row,
            'nik'             => (string) ($row[$kolomNik] ?? $nik),
            'no_kk'           => (string) ($row[$kolomKk] ?? $noKk),
            'nama_lengkap'    => $kolomNama !== '' ? (string) ($row[$kolomNama] ?? '-') : '-',
            'jenis_kelamin'   => $kolomJk !== '' ? (string) ($row[$kolomJk] ?? '-') : '-',
            'tempat_lahir'    => $kolomTptLhr !== '' ? (string) ($row[$kolomTptLhr] ?? '-') : '-',
            'tanggal_lahir'   => $kolomTglLhr !== '' ? $this->formatTanggalIndo((string) ($row[$kolomTglLhr] ?? '')) : '-',
            'agama'           => $kolomAgama !== '' ? (string) ($row[$kolomAgama] ?? '-') : '-',
            'pendidikan'      => $kolomPend !== '' ? (string) ($row[$kolomPend] ?? '-') : '-',
            'pekerjaan'       => $kolomKerja !== '' ? (string) ($row[$kolomKerja] ?? '-') : '-',
            'status_kawin'    => $kolomKawin !== '' ? (string) ($row[$kolomKawin] ?? '-') : '-',
            'hubungan_kk'     => $kolomShdk !== '' ? (string) ($row[$kolomShdk] ?? '-') : '-',
            'dusun'           => $namaDusun !== '' ? $namaDusun : '-',
            'alamat'          => $kolomAlamat !== '' ? (string) ($row[$kolomAlamat] ?? '-') : '-',
            'status_teks'     => $statusTeks,
            'is_aktif'        => $isAktif,
        ];
    }

    /**
     * Halaman & Proses Cek Penerima Bansos menggunakan Nomor NIK dan Nomor KK.
     */
    public function cekBansos()
    {
        if (function_exists('cek_status_modul_publik')) {
            $cek = cek_status_modul_publik('cek_bansos');
            if ($cek !== null) {
                return $cek;
            }
        }

        $data = $this->dataUmumPortal('Cek Penerima Bantuan Sosial (Bansos)');
        $data['inputNik']       = '';
        $data['inputKk']        = '';
        $data['sudahCari']      = false;
        $data['pesanError']     = '';
        $data['penduduk']       = null;
        $data['daftarBansos']   = [];

        if (strtolower($this->request->getMethod()) === 'post') {
            $nik  = preg_replace('/\D+/', '', (string) ($this->request->getPost('nik') ?? ''));
            $noKk = preg_replace('/\D+/', '', (string) ($this->request->getPost('no_kk') ?? ''));

            $data['inputNik']  = $nik;
            $data['inputKk']   = $noKk;
            $data['sudahCari'] = true;

            if (strlen($nik) !== 16 || strlen($noKk) !== 16) {
                $data['pesanError'] = 'Nomor NIK dan Nomor KK wajib diisi tepat 16 digit angka.';
                return view('publik/cek_bansos', $data);
            }

            $db       = Database::connect();
            $penduduk = $this->cariPendudukByNikDanKk($db, $nik, $noKk);

            if (! $penduduk) {
                $data['pesanError'] = 'Kombinasi Nomor NIK dan Nomor KK tidak ditemukan atau tidak cocok dalam database kependudukan.';
                return view('publik/cek_bansos', $data);
            }

            $data['penduduk'] = $penduduk;

            // Cari data bantuan sosial pada tabel bansos yang tersedia
            $tabelBansos = '';
            foreach (['bansos', 'data_bansos', 'penerima_bansos', 'bansos_penerima'] as $tbl) {
                if ($db->tableExists($tbl)) {
                    $tabelBansos = $tbl;
                    break;
                }
            }

            if ($tabelBansos !== '') {
                $kolomB = $db->getFieldNames($tabelBansos);
                $kNikB  = $this->cariKolomCocok($kolomB, ['nik', 'no_nik', 'nomor_nik']);
                $kKkB   = $this->cariKolomCocok($kolomB, ['no_kk', 'nomor_kk', 'kk']);
                $kIdP   = $this->cariKolomCocok($kolomB, ['penduduk_id', 'id_penduduk', 'warga_id']);

                $builder = $db->table($tabelBansos);
                $builder->groupStart();
                $adaKondisi = false;
                if ($kNikB !== '') {
                    $builder->where($kNikB, $nik);
                    $adaKondisi = true;
                }
                if ($kKkB !== '') {
                    if ($adaKondisi) {
                        $builder->orWhere($kKkB, $noKk);
                    } else {
                        $builder->where($kKkB, $noKk);
                        $adaKondisi = true;
                    }
                }
                if ($kIdP !== '' && ! empty($penduduk['raw']['id'])) {
                    if ($adaKondisi) {
                        $builder->orWhere($kIdP, $penduduk['raw']['id']);
                    } else {
                        $builder->where($kIdP, $penduduk['raw']['id']);
                        $adaKondisi = true;
                    }
                }
                $builder->groupEnd();

                if ($adaKondisi) {
                    $barisBansos = $builder->get()->getResultArray();
                    $kProgram = $this->cariKolomCocok($kolomB, ['jenis_bansos', 'nama_program', 'program', 'kategori_bansos', 'jenis_bantuan', 'nama_bansos']);
                    $kTahun   = $this->cariKolomCocok($kolomB, ['tahun', 'tahun_anggaran', 'periode']);
                    $kTahap   = $this->cariKolomCocok($kolomB, ['tahap', 'bulan', 'triwulan']);
                    $kNominal = $this->cariKolomCocok($kolomB, ['nominal', 'jumlah_bantuan', 'besaran', 'nilai']);
                    $kStatus  = $this->cariKolomCocok($kolomB, ['status', 'status_penyaluran', 'status_bansos', 'keterangan_status']);
                    $kTgl     = $this->cariKolomCocok($kolomB, ['tanggal_salur', 'tgl_salur', 'tanggal_terima', 'created_at']);

                    foreach ($barisBansos as $b) {
                        $nominalVal = $kNominal !== '' ? (float) ($b[$kNominal] ?? 0) : 0;
                        $data['daftarBansos'][] = [
                            'program'    => $kProgram !== '' ? (string) ($b[$kProgram] ?? 'Bantuan Sosial') : 'Bantuan Sosial',
                            'tahun'      => $kTahun !== '' ? (string) ($b[$kTahun] ?? '-') : '-',
                            'tahap'      => $kTahap !== '' ? (string) ($b[$kTahap] ?? '-') : '-',
                            'nominal'    => $nominalVal > 0 ? 'Rp ' . number_format($nominalVal, 0, ',', '.') : '-',
                            'status'     => $kStatus !== '' ? ucwords((string) ($b[$kStatus] ?? 'Terdaftar')) : 'Terdaftar',
                            'tanggal'    => $kTgl !== '' ? $this->formatTanggalIndo((string) ($b[$kTgl] ?? '')) : '-',
                            'nik_penerima' => $kNikB !== '' ? (string) ($b[$kNikB] ?? $nik) : $nik,
                        ];
                    }
                }
            }
        }

        return view('publik/cek_bansos', $data);
    }

    /**
     * Halaman & Proses Cek Identitas Penduduk menggunakan Nomor NIK dan Nomor KK.
     */
    public function cekPenduduk()
    {
        if (function_exists('cek_status_modul_publik')) {
            $cek = cek_status_modul_publik('cek_penduduk');
            if ($cek !== null) {
                return $cek;
            }
        }

        $data = $this->dataUmumPortal('Cek Identitas Penduduk');
        $data['inputNik']   = '';
        $data['inputKk']    = '';
        $data['sudahCari']  = false;
        $data['pesanError'] = '';
        $data['penduduk']   = null;

        if (strtolower($this->request->getMethod()) === 'post') {
            $nik  = preg_replace('/\D+/', '', (string) ($this->request->getPost('nik') ?? ''));
            $noKk = preg_replace('/\D+/', '', (string) ($this->request->getPost('no_kk') ?? ''));

            $data['inputNik']  = $nik;
            $data['inputKk']   = $noKk;
            $data['sudahCari'] = true;

            if (strlen($nik) !== 16 || strlen($noKk) !== 16) {
                $data['pesanError'] = 'Nomor NIK dan Nomor KK wajib diisi tepat 16 digit angka.';
                return view('publik/cek_penduduk', $data);
            }

            $db       = Database::connect();
            $penduduk = $this->cariPendudukByNikDanKk($db, $nik, $noKk);

            if (! $penduduk) {
                $data['pesanError'] = 'Data identitas tidak ditemukan. Pastikan Nomor NIK dan Nomor KK yang Anda masukkan sudah benar dan sesuai Kartu Keluarga.';
                return view('publik/cek_penduduk', $data);
            }

            $data['penduduk'] = $penduduk;
        }

        return view('publik/cek_penduduk', $data);
    }

    /**
     * Halaman Verifikasi QR Surat & Kode Surat (Mendukung Scanner Kamera, URL QR, dan Input Manual).
     */
    public function verifikasiSurat(?string $kodeSegmen = null)
    {
        if (function_exists('cek_status_modul_publik')) {
            $cek = cek_status_modul_publik('verifikasi_surat');
            if ($cek !== null) {
                return $cek;
            }
        }

        $kodeInput = trim((string) ($kodeSegmen ?? ''));
        if ($kodeInput === '') {
            $kodeInput = trim((string) ($this->request->getPost('kode_surat') ?? $this->request->getGet('kode') ?? $this->request->getGet('token') ?? ''));
        }

        // Jika hasil scan QR berupa URL penuh, ekstrak segmen terakhir atau parameter kode
        if (preg_match('#^https?://#i', $kodeInput)) {
            $parsed = parse_url($kodeInput);
            if (! empty($parsed['query'])) {
                parse_str($parsed['query'], $qParams);
                if (! empty($qParams['kode'])) {
                    $kodeInput = trim((string) $qParams['kode']);
                } elseif (! empty($qParams['token'])) {
                    $kodeInput = trim((string) $qParams['token']);
                }
            }
            if (preg_match('#^https?://#i', $kodeInput) && ! empty($parsed['path'])) {
                $segmen = array_values(array_filter(explode('/', $parsed['path'])));
                if (! empty($segmen)) {
                    $kodeInput = urldecode((string) end($segmen));
                }
            }
        }

        $data = $this->dataUmumPortal('Verifikasi Keaslian QR & Kode Surat');
        $data['kodeInput']  = $kodeInput;
        $data['sudahCek']   = $kodeInput !== '';
        $data['valid']      = false;
        $data['hasilSurat'] = null;
        $data['pesanError'] = '';

        if ($kodeInput !== '') {
            $db = Database::connect();
            $kandidatTabel = ['surat_keluar', 'permohonan_surat', 'arsip_surat', 'surat', 'pelayanan_surat'];
            $ditemukan     = null;

            foreach ($kandidatTabel as $tbl) {
                if (! $db->tableExists($tbl)) {
                    continue;
                }

                $kolom = $db->getFieldNames($tbl);
                $kolomPencarian = array_values(array_intersect($kolom, [
                    'kode_verifikasi',
                    'token_qr',
                    'qr_token',
                    'hash_verifikasi',
                    'kode_surat',
                    'nomor_surat',
                    'no_surat',
                    'nomor_resi',
                    'kode_resi',
                ]));

                if (empty($kolomPencarian)) {
                    continue;
                }

                $builder = $db->table($tbl)->groupStart();
                foreach ($kolomPencarian as $idx => $kol) {
                    if ($idx === 0) {
                        $builder->where($kol, $kodeInput);
                    } else {
                        $builder->orWhere($kol, $kodeInput);
                    }
                }
                $builder->groupEnd();

                $row = $builder->get()->getRowArray();
                if ($row) {
                    $kNoSurat   = $this->cariKolomCocok($kolom, ['nomor_surat', 'no_surat', 'kode_surat', 'nomor_resi']);
                    $kKodeVerif = $this->cariKolomCocok($kolom, ['kode_verifikasi', 'token_qr', 'qr_token', 'hash_verifikasi', 'kode_resi', 'kode_surat', 'nomor_surat']);
                    $kJenis     = $this->cariKolomCocok($kolom, ['jenis_surat', 'nama_surat', 'perihal', 'judul_surat', 'keperluan']);
                    $kPemohon   = $this->cariKolomCocok($kolom, ['nama_pemohon', 'nama_lengkap', 'nama_warga', 'nama', 'tujuan']);
                    $kNikPem    = $this->cariKolomCocok($kolom, ['nik', 'nik_pemohon']);
                    $kTglTerbit = $this->cariKolomCocok($kolom, ['tanggal_surat', 'tgl_surat', 'tanggal_terbit', 'tanggal_disetujui', 'updated_at', 'created_at']);
                    $kPenanda   = $this->cariKolomCocok($kolom, ['penandatangan', 'nama_penandatangan', 'pejabat_ttd', 'disetujui_oleh']);
                    $kStatus    = $this->cariKolomCocok($kolom, ['status', 'status_surat', 'status_permohonan']);

                    $statusRaw = $kStatus !== '' ? strtolower(trim((string) ($row[$kStatus] ?? ''))) : 'selesai';
                    $batal     = in_array($statusRaw, ['ditolak', 'batal', 'dibatalkan', 'tidak sah', 'dicabut'], true);

                    if (! $batal) {
                        $namaAsli = $kPemohon !== '' ? trim((string) ($row[$kPemohon] ?? '-')) : '-';
                        $nikAsli  = $kNikPem !== '' ? trim((string) ($row[$kNikPem] ?? '')) : '';

                        $ditemukan = [
                            'nomor_surat'     => $kNoSurat !== '' ? (string) ($row[$kNoSurat] ?? $kodeInput) : $kodeInput,
                            'kode_verifikasi' => $kKodeVerif !== '' ? (string) ($row[$kKodeVerif] ?? $kodeInput) : $kodeInput,
                            'jenis_surat'     => $kJenis !== '' ? (string) ($row[$kJenis] ?? 'Surat Keterangan Resmi') : 'Surat Keterangan Resmi',
                            'nama_pemohon'    => $namaAsli !== '' ? $namaAsli : '-',
                            'nik_samaran'     => $nikAsli !== '' ? $this->samarkanSebagian($nikAsli, 4, 4) : '-',
                            'tanggal_terbit'  => $kTglTerbit !== '' ? $this->formatTanggalIndo((string) ($row[$kTglTerbit] ?? '')) : '-',
                            'penandatangan'   => $kPenanda !== '' && ! empty($row[$kPenanda])
                                ? (string) $row[$kPenanda]
                                : 'Pemerintah ' . $data['namaLengkap'],
                            'status_dokumen'  => 'SAH & TERDAFTAR RESMI',
                        ];
                        break;
                    }
                }
            }

            if ($ditemukan !== null) {
                $data['valid']      = true;
                $data['hasilSurat'] = $ditemukan;
            } else {
                $data['pesanError'] = 'Kode surat atau tanda tangan QR "' . $kodeInput . '" tidak ditemukan atau belum diterbitkan secara resmi.';
            }
        }

        return view('publik/verifikasi_surat', $data);
    }

    /**
     * Halaman Publik Pelengkap: Lembaga Kemasyarakatan.
     */
    public function lembaga()
    {
        $data = $this->dataUmumPortal('Lembaga Kemasyarakatan');
        $db   = Database::connect();

        $daftarLembaga = [];
        foreach (['lembaga_desa', 'lembaga', 'kelembagaan'] as $tbl) {
            if ($db->tableExists($tbl)) {
                $daftarLembaga = $db->table($tbl)->get()->getResultArray();
                break;
            }
        }

        $data['tipeHalaman'] = 'lembaga';
        $data['items']       = $daftarLembaga;
        return view('publik/halaman_lengkap', $data);
    }

    /**
     * Halaman Publik Pelengkap: Transparansi APBG / Anggaran.
     */
    public function apbg()
    {
        $data = $this->dataUmumPortal('Transparansi Anggaran (APBG)');
        $db   = Database::connect();

        $daftarApbg = [];
        foreach (['apbdes', 'apbg', 'anggaran_desa', 'transparansi_anggaran'] as $tbl) {
            if ($db->tableExists($tbl)) {
                $daftarApbg = $db->table($tbl)->get()->getResultArray();
                break;
            }
        }

        $data['tipeHalaman'] = 'apbg';
        $data['items']       = $daftarApbg;
        return view('publik/halaman_lengkap', $data);
    }

    /**
     * Halaman Publik Pelengkap: Agenda Kegiatan.
     */
    public function agenda()
    {
        $data = $this->dataUmumPortal('Agenda Kegiatan');
        $db   = Database::connect();

        $daftarAgenda = [];
        foreach (['agenda', 'agenda_desa', 'kegiatan_desa', 'jadwal_kegiatan'] as $tbl) {
            if ($db->tableExists($tbl)) {
                $daftarAgenda = $db->table($tbl)->get()->getResultArray();
                break;
            }
        }

        $data['tipeHalaman'] = 'agenda';
        $data['items']       = $daftarAgenda;
        return view('publik/halaman_lengkap', $data);
    }

    /**
     * Halaman Publik Pelengkap: Galeri Dokumentasi.
     */
    public function galeri()
    {
        $data = $this->dataUmumPortal('Galeri Dokumentasi');
        $db   = Database::connect();

        $daftarGaleri = [];
        foreach (['galeri', 'galeri_foto', 'dokumentasi'] as $tbl) {
            if ($db->tableExists($tbl)) {
                $daftarGaleri = $db->table($tbl)->get()->getResultArray();
                break;
            }
        }

        $data['tipeHalaman'] = 'galeri';
        $data['items']       = $daftarGaleri;
        return view('publik/halaman_lengkap', $data);
    }

    /**
     * Halaman Publik Pelengkap: Panduan & Syarat Layanan Surat.
     */
    public function layananSurat()
    {
        $data = $this->dataUmumPortal('Panduan & Persyaratan Layanan Surat');
        $db   = Database::connect();

        $daftarJenis = [];
        foreach (['jenis_surat', 'template_surat', 'master_surat'] as $tbl) {
            if ($db->tableExists($tbl)) {
                $daftarJenis = $db->table($tbl)->get()->getResultArray();
                break;
            }
        }

        $data['tipeHalaman'] = 'layanan_surat';
        $data['items']       = $daftarJenis;
        return view('publik/halaman_lengkap', $data);
    }

    /**
     * Halaman Publik Pelengkap: Kontak & Lokasi Kantor.
     */
    public function kontak()
    {
        $data = $this->dataUmumPortal('Kontak & Lokasi Kantor');
        $data['tipeHalaman'] = 'kontak';
        $data['items']       = [];
        return view('publik/halaman_lengkap', $data);
    }
}
