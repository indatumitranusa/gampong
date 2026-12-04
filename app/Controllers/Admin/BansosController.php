<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BansosPenerimaModel;
use App\Models\BansosProgramModel;
use CodeIgniter\Database\BaseConnection;

class BansosController extends BaseController
{
    protected BaseConnection $db;
    protected BansosProgramModel $programModel;
    protected BansosPenerimaModel $penerimaModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->pastikanTabelBansos();

        $this->programModel  = new BansosProgramModel();
        $this->penerimaModel = new BansosPenerimaModel();
    }

    private function pastikanTabelBansos(): void
    {
        if (! $this->db->tableExists('bansos_program')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `bansos_program` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `kode_program` VARCHAR(30) NULL DEFAULT NULL,
                `nama_program` VARCHAR(150) NOT NULL,
                `sumber_dana` VARCHAR(60) NOT NULL DEFAULT 'APBN',
                `jenis_bantuan` VARCHAR(60) NOT NULL DEFAULT 'Uang Tunai',
                `sasaran_target` ENUM('INDIVIDU', 'KK') NOT NULL DEFAULT 'KK',
                `nominal_bantuan` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `periode_salur` VARCHAR(50) NOT NULL DEFAULT 'Triwulan (3 Bulan)',
                `tahun_anggaran` YEAR(4) NOT NULL,
                `kuota` INT(11) NOT NULL DEFAULT 0,
                `kriteria` TEXT NULL DEFAULT NULL,
                `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `tahun_anggaran` (`tahun_anggaran`),
                KEY `status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }

        if (! $this->db->tableExists('bansos_penerima')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `bansos_penerima` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_program` INT(11) UNSIGNED NOT NULL,
                `id_penduduk` INT(11) UNSIGNED NOT NULL,
                `id_keluarga` INT(11) UNSIGNED NULL DEFAULT NULL,
                `id_dusun` INT(11) UNSIGNED NULL DEFAULT NULL,
                `tahun_penerima` YEAR(4) NOT NULL,
                `tahap_penyaluran` VARCHAR(120) NULL DEFAULT NULL,
                `nomor_rekening_kks` VARCHAR(60) NULL DEFAULT NULL,
                `status_penerima` ENUM('aktif', 'usulan', 'graduasi', 'ditolak') NOT NULL DEFAULT 'aktif',
                `tanggal_penetapan` DATE NULL DEFAULT NULL,
                `keterangan` TEXT NULL DEFAULT NULL,
                `dibuat_oleh` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `id_program` (`id_program`),
                KEY `id_penduduk` (`id_penduduk`),
                KEY `id_keluarga` (`id_keluarga`),
                KEY `id_dusun` (`id_dusun`),
                KEY `tahun_status` (`tahun_penerima`, `status_penerima`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        } else {
            try {
                $this->db->query("ALTER TABLE `bansos_penerima` MODIFY COLUMN `tahap_penyaluran` VARCHAR(120) NULL DEFAULT NULL");
            } catch (\Throwable $e) {
            }
        }

        if (! $this->db->tableExists('bansos_penyaluran')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `bansos_penyaluran` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_penerima` INT(11) UNSIGNED NOT NULL,
                `id_program` INT(11) UNSIGNED NOT NULL,
                `tahun_salur` YEAR(4) NOT NULL,
                `jenis_periode` VARCHAR(30) NOT NULL DEFAULT 'TRIWULAN',
                `periode_ke` TINYINT(2) UNSIGNED NOT NULL DEFAULT 1,
                `label_periode` VARCHAR(60) NOT NULL,
                `tanggal_salur` DATE NOT NULL,
                `nominal_salur` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `metode_salur` VARCHAR(60) NOT NULL DEFAULT 'Tunai Langsung',
                `catatan` VARCHAR(255) NULL DEFAULT NULL,
                `dibuat_oleh` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `id_penerima` (`id_penerima`),
                KEY `id_program` (`id_program`),
                KEY `tahun_periode` (`tahun_salur`, `jenis_periode`, `periode_ke`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        } else {
            try {
                $this->db->query("ALTER TABLE `bansos_penyaluran` MODIFY COLUMN `jenis_periode` VARCHAR(30) NOT NULL DEFAULT 'TRIWULAN'");
            } catch (\Throwable $e) {
            }
        }
    }

    private function parseNominal($raw): float
    {
        $str = trim((string) $raw);
        if ($str === '') {
            return 0.0;
        }
        $str = preg_replace('/[^0-9.,]/', '', $str);
        if (preg_match('/^\d+\.\d{1,2}$/', $str)) {
            return (float) $str;
        }
        $str   = preg_replace('/,\d{1,2}$/', '', $str);
        $angka = preg_replace('/[^0-9]/', '', $str);

        return $angka !== '' ? (float) $angka : 0.0;
    }

    private function parseTanggalId(?string $input, ?string $fallback = null): string
    {
        $val = trim((string) $input);
        if ($val !== '') {
            if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m)) {
                $hari  = (int) $m[1];
                $bulan = (int) $m[2];
                $tahun = (int) $m[3];
                if (checkdate($bulan, $hari, $tahun)) {
                    return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
                }
            }
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $m)) {
                if (checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                    return $val;
                }
            }
        }

        return ($fallback !== null && $fallback !== '') ? $fallback : date('Y-m-d');
    }

    public function index()
    {
        if (punya_akses('bansos', 'warga') || punya_akses('bansos', 'lihat')) {
            return redirect()->to(site_url('admin/bansos/warga'));
        }
        if (punya_akses('bansos', 'program')) {
            return redirect()->to(site_url('admin/bansos/program'));
        }

        return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ke modul Bansos tidak tersedia.');
    }

    /* ======================================================================
       SUBMODUL 1: PROGRAM BANSOS
       ====================================================================== */

    public function program()
    {
        if (! punya_akses('bansos', 'program') && ! punya_akses('bansos', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ke Program Bansos ditolak.');
        }

        $admin         = perangkat_login();
        $terkunciDusun = filter_dusun_aktif() ? (int) ($admin['id_dusun'] ?? 0) : null;

        $filter = [
            'q'           => trim((string) $this->request->getGet('q')),
            'tahun'       => trim((string) $this->request->getGet('tahun')),
            'status'      => trim((string) $this->request->getGet('status')),
            'sumber_dana' => trim((string) $this->request->getGet('sumber_dana')),
        ];

        $daftarProgram = $this->programModel->getDaftarDenganRingkasan($filter, $terkunciDusun);
        $daftarTahun   = $this->ambilDaftarTahunProgram();

        return view('admin/bansos/program/index', [
            'judul_halaman' => 'Program Bantuan Sosial',
            'daftarProgram' => $daftarProgram,
            'daftarTahun'   => $daftarTahun,
            'filter'        => $filter,
            'terkunciDusun' => $terkunciDusun,
        ]);
    }

    public function tambahProgram()
    {
        if (! punya_akses('bansos', 'program')) {
            return redirect()->to(site_url('admin/bansos/program'))->with('error', 'Akses tambah program ditolak.');
        }

        return view('admin/bansos/program/form', [
            'judul_halaman' => 'Tambah Program Bansos',
            'mode'          => 'tambah',
            'program'       => null,
        ]);
    }

    public function simpanProgram()
    {
        if (! punya_akses('bansos', 'program')) {
            return redirect()->to(site_url('admin/bansos/program'))->with('error', 'Akses simpan program ditolak.');
        }

        $aturan = [
            'nama_program'   => 'required|min_length[3]|max_length[150]',
            'sumber_dana'    => 'required|max_length[60]',
            'jenis_bantuan'  => 'required|max_length[60]',
            'sasaran_target' => 'required|in_list[INDIVIDU,KK]',
            'tahun_anggaran' => 'required|integer|greater_than[2000]',
            'status'         => 'required|in_list[aktif,nonaktif]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $nominal = $this->parseNominal($this->request->getPost('nominal_bantuan'));

        $this->programModel->insert([
            'kode_program'    => strtoupper(trim((string) $this->request->getPost('kode_program'))) ?: null,
            'nama_program'    => trim((string) $this->request->getPost('nama_program')),
            'sumber_dana'     => trim((string) $this->request->getPost('sumber_dana')),
            'jenis_bantuan'   => trim((string) $this->request->getPost('jenis_bantuan')),
            'sasaran_target'  => trim((string) $this->request->getPost('sasaran_target')),
            'nominal_bantuan' => $nominal,
            'periode_salur'   => trim((string) $this->request->getPost('periode_salur')) ?: 'Triwulan (3 Bulan)',
            'tahun_anggaran'  => (int) $this->request->getPost('tahun_anggaran'),
            'kuota'           => max(0, (int) $this->request->getPost('kuota')),
            'kriteria'        => trim((string) $this->request->getPost('kriteria')) ?: null,
            'status'          => trim((string) $this->request->getPost('status')),
        ]);

        return redirect()->to(site_url('admin/bansos/program'))->with('sukses', 'Program bansos baru berhasil ditambahkan.');
    }

    public function ubahProgram(int $id)
    {
        if (! punya_akses('bansos', 'program')) {
            return redirect()->to(site_url('admin/bansos/program'))->with('error', 'Akses ubah program ditolak.');
        }

        $program = $this->programModel->find($id);
        if (! $program) {
            return redirect()->to(site_url('admin/bansos/program'))->with('error', 'Data program bansos tidak ditemukan.');
        }

        return view('admin/bansos/program/form', [
            'judul_halaman' => 'Ubah Program Bansos',
            'mode'          => 'ubah',
            'program'       => $program,
        ]);
    }

    public function perbaruiProgram(int $id)
    {
        if (! punya_akses('bansos', 'program')) {
            return redirect()->to(site_url('admin/bansos/program'))->with('error', 'Akses perbarui program ditolak.');
        }

        $program = $this->programModel->find($id);
        if (! $program) {
            return redirect()->to(site_url('admin/bansos/program'))->with('error', 'Data program bansos tidak ditemukan.');
        }

        $nominal = $this->parseNominal($this->request->getPost('nominal_bantuan'));

        $this->programModel->update($id, [
            'kode_program'    => strtoupper(trim((string) $this->request->getPost('kode_program'))) ?: null,
            'nama_program'    => trim((string) $this->request->getPost('nama_program')),
            'sumber_dana'     => trim((string) $this->request->getPost('sumber_dana')),
            'jenis_bantuan'   => trim((string) $this->request->getPost('jenis_bantuan')),
            'sasaran_target'  => trim((string) $this->request->getPost('sasaran_target')),
            'nominal_bantuan' => $nominal,
            'periode_salur'   => trim((string) $this->request->getPost('periode_salur')) ?: 'Triwulan (3 Bulan)',
            'tahun_anggaran'  => (int) $this->request->getPost('tahun_anggaran'),
            'kuota'           => max(0, (int) $this->request->getPost('kuota')),
            'kriteria'        => trim((string) $this->request->getPost('kriteria')) ?: null,
            'status'          => trim((string) $this->request->getPost('status')),
        ]);

        if ($nominal > 0) {
            $this->db->table('bansos_penyaluran')
                ->where('id_program', $id)
                ->update(['nominal_salur' => $nominal]);
        }

        $semuaPenerimaProg = $this->penerimaModel->where('id_program', $id)->findAll();
        foreach ($semuaPenerimaProg as $pn) {
            $this->perbaruiRingkasanTahapPenerima((int) $pn['id'], $id);
        }

        return redirect()->to(site_url('admin/bansos/program'))->with('sukses', 'Perubahan program bansos berhasil disimpan dan disinkronkan.');
    }

    public function hapusProgram(int $id)
    {
        if (! punya_akses('bansos', 'program')) {
            return redirect()->to(site_url('admin/bansos/program'))->with('error', 'Akses hapus program ditolak.');
        }

        $jumlahTerikat = $this->penerimaModel->where('id_program', $id)->countAllResults();
        if ($jumlahTerikat > 0) {
            return redirect()->to(site_url('admin/bansos/program'))
                ->with('error', 'Program tidak dapat dihapus karena masih memiliki ' . $jumlahTerikat . ' data penerima terdaftar.');
        }

        $this->programModel->delete($id);
        return redirect()->to(site_url('admin/bansos/program'))->with('sukses', 'Program bansos berhasil dihapus.');
    }

    /* ======================================================================
       SUBMODUL 2: BANSOS WARGA & PENYALURAN SINKRON PROGRAM
       ====================================================================== */

    public function warga()
    {
        if (! punya_akses('bansos', 'warga') && ! punya_akses('bansos', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ke data Bansos Warga ditolak.');
        }

        $admin           = perangkat_login();
        $terkunciDusun   = filter_dusun_aktif() ? (int) ($admin['id_dusun'] ?? 0) : null;
        $daftarTahunData = $this->ambilDaftarTahunAdaData();
        $tahunTerbaru    = (int) ($daftarTahunData[0] ?? date('Y'));

        $rawTahun   = $this->request->getGet('tahun');
        $tahunAktif = ($rawTahun === null)
            ? (string) $tahunTerbaru
            : (($rawTahun === 'semua' || $rawTahun === '') ? '' : (string) ((int) $rawTahun));

        $rawTahunRekap = $this->request->getGet('tahun_rekap');
        if ($rawTahunRekap === null || $rawTahunRekap === '') {
            $tahunRekapAktif = $tahunAktif !== '' ? $tahunAktif : (string) $tahunTerbaru;
        } elseif ($rawTahunRekap === 'semua') {
            $tahunRekapAktif = 'semua';
        } else {
            $tahunRekapAktif = (string) ((int) $rawTahunRekap);
        }

        $perPage      = in_array((int) $this->request->getGet('per_page'), [10, 30, 100, 500], true)
            ? (int) $this->request->getGet('per_page')
            : 30;
        $halamanAktif = max(1, (int) ($this->request->getGet('page') ?? 1));

        $filter = [
            'tahun'           => $tahunAktif,
            'q'               => trim((string) $this->request->getGet('q')),
            'id_program'      => trim((string) $this->request->getGet('id_program')),
            'dusun'           => trim((string) $this->request->getGet('dusun')),
            'status_penerima' => trim((string) $this->request->getGet('status_penerima')),
            'status_salur'    => trim((string) $this->request->getGet('status_salur')),
            'periode'         => trim((string) $this->request->getGet('periode')),
        ];

        $builder   = $this->penerimaModel->buildQueryLengkap($filter, $terkunciDusun);
        $totalData = (int) $builder->countAllResults(false);
        $offset    = ($halamanAktif - 1) * $perPage;

        $daftarPenerima   = $builder->limit($perPage, $offset)->get()->getResultArray();
        $daftarPenerima   = $this->penerimaModel->lampirkanRiwayatSalur($daftarPenerima);
        $daftarTabProgram = $this->penerimaModel->getDaftarTabProgram($tahunAktif, $terkunciDusun);

        $filterSemuaProg               = $filter;
        $filterSemuaProg['id_program'] = '';
        $totalSemuaProgram             = (int) $this->penerimaModel->buildQueryLengkap($filterSemuaProg, $terkunciDusun)->countAllResults();

        $programTabAktif = null;
        if ($filter['id_program'] !== '') {
            $pidAktif = (int) $filter['id_program'];
            foreach ($daftarTabProgram as $tp) {
                if ((int) $tp['id'] === $pidAktif) {
                    $programTabAktif = $tp;
                    break;
                }
            }
            if ($programTabAktif === null) {
                $progDb = $this->programModel->find($pidAktif);
                if ($progDb) {
                    $progDb['jumlah_penerima'] = $totalData;
                    $progDb['konfig_periode']  = BansosPenerimaModel::getKonfigurasiPeriodeProgram($progDb['periode_salur'] ?? 'Triwulan');
                    $programTabAktif           = $progDb;
                }
            }
        }

        $statistik     = $this->penerimaModel->getStatistikPenyaluran($filter, $terkunciDusun);
        $rekapKategori = $this->penerimaModel->getRekapAkumulasiPerKategori($tahunRekapAktif, $terkunciDusun);
        $daftarProgram = $this->programModel->orderBy('tahun_anggaran', 'DESC')->orderBy('nama_program', 'ASC')->findAll();
        $daftarDusun   = $this->ambilDaftarDusun();

        return view('admin/bansos/warga/index', [
            'judul_halaman'     => 'Data Penerima & Penyaluran Bansos',
            'daftarPenerima'    => $daftarPenerima,
            'daftarProgram'     => $daftarProgram,
            'daftarTabProgram'  => $daftarTabProgram,
            'totalSemuaProgram' => $totalSemuaProgram,
            'programTabAktif'   => $programTabAktif,
            'daftarDusun'       => $daftarDusun,
            'daftarTahun'       => $daftarTahunData,
            'daftarTahunRekap'  => $daftarTahunData,
            'tahunTerbaru'      => $tahunTerbaru,
            'tahunRekapAktif'   => $tahunRekapAktif,
            'statistik'         => $statistik,
            'rekapKategori'     => $rekapKategori,
            'filter'            => $filter,
            'perPage'           => $perPage,
            'halamanAktif'      => $halamanAktif,
            'totalData'         => $totalData,
            'totalHalaman'      => max(1, (int) ceil($totalData / $perPage)),
            'terkunciDusun'     => $terkunciDusun,
        ]);
    }

    public function cekDuplikatWarga()
    {
        $idProgram     = (int) $this->request->getGet('id_program');
        $idPenduduk    = (int) $this->request->getGet('id_penduduk');
        $tahunPenerima = (int) ($this->request->getGet('tahun_penerima') ?: date('Y'));
        $kecualiId     = (int) $this->request->getGet('kecuali_id');

        $hasil = $this->penerimaModel->cekDuplikatPenerima(
            $idProgram,
            $idPenduduk,
            $tahunPenerima,
            $kecualiId > 0 ? $kecualiId : null
        );

        return $this->response->setJSON($hasil);
    }

    public function simpanPenyaluran()
    {
        if (! punya_akses('bansos', 'warga')) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Akses pencatatan penyaluran ditolak.');
        }

        $redirectQuery = ltrim(trim((string) $this->request->getPost('redirect_query')), '?');
        $urlKembali    = site_url('admin/bansos/warga') . ($redirectQuery !== '' ? '?' . $redirectQuery : '');

        $idPenerima = (int) $this->request->getPost('id_penerima');
        $penerima   = $this->penerimaModel->find($idPenerima);
        if (! $penerima) {
            return redirect()->to($urlKembali)->with('error', 'Data penerima manfaat tidak ditemukan.');
        }

        $program      = $this->programModel->find((int) $penerima['id_program']);
        $konfig       = BansosPenerimaModel::getKonfigurasiPeriodeProgram($program['periode_salur'] ?? 'Triwulan (3 Bulan)');
        $nominalInput = $this->parseNominal($this->request->getPost('nominal_salur'));
        $nominalUnit  = $nominalInput > 0 ? $nominalInput : (float) ($program['nominal_bantuan'] ?? 0);

        $tanggalDefault = $this->parseTanggalId((string) $this->request->getPost('tanggal_salur_default'), date('Y-m-d'));
        $tanggalPerItem = (array) $this->request->getPost('tanggal_salur');
        $metodeSalur    = trim((string) $this->request->getPost('metode_salur')) ?: 'Tunai Langsung';
        $catatan        = trim((string) $this->request->getPost('catatan')) ?: null;

        $daftarTerpilihRaw = $this->request->getPost('periode_ke');
        $daftarTerpilih    = is_array($daftarTerpilihRaw)
            ? array_values(array_unique(array_map('intval', $daftarTerpilihRaw)))
            : ($daftarTerpilihRaw !== null ? [(int) $daftarTerpilihRaw] : []);

        $this->sinkronkanChecklistPenyaluran(
            $idPenerima,
            (int) $penerima['id_program'],
            (int) ($penerima['tahun_penerima'] ?? date('Y')),
            $konfig,
            $daftarTerpilih,
            $tanggalPerItem,
            $tanggalDefault,
            $nominalUnit,
            $metodeSalur,
            $catatan
        );

        $ringkasan = $this->perbaruiRingkasanTahapPenerima($idPenerima, (int) $penerima['id_program'], ! empty($daftarTerpilih));

        return redirect()->to($urlKembali)->with('sukses', 'Checklist penyaluran berhasil disimpan (' . $ringkasan . ').');
    }

    public function hapusPenyaluran(int $idSalur)
    {
        if (! punya_akses('bansos', 'warga')) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Akses hapus riwayat penyaluran ditolak.');
        }

        $baris = $this->db->table('bansos_penyaluran')->where('id', $idSalur)->get()->getRowArray();
        if ($baris) {
            $idPenerima = (int) $baris['id_penerima'];
            $idProgram  = (int) $baris['id_program'];
            $this->db->table('bansos_penyaluran')->where('id', $idSalur)->delete();
            $this->perbaruiRingkasanTahapPenerima($idPenerima, $idProgram);
        }

        return redirect()->to(site_url('admin/bansos/warga'))->with('sukses', 'Catatan penyaluran berhasil dibatalkan.');
    }

    private function sinkronkanChecklistPenyaluran(
        int $idPenerima,
        int $idProgram,
        int $tahunSalur,
        array $konfig,
        array $periodeKeTerpilih,
        array $tanggalPerPeriode,
        string $tanggalFallback,
        float $nominalPerPeriode,
        string $metodeSalur,
        ?string $catatan
    ): void {
        $admin        = perangkat_login();
        $jenisPeriode = $konfig['jenis'];
        $petaItem     = [];
        foreach ($konfig['items'] as $it) {
            $petaItem[(int) $it['ke']] = $it;
        }

        $periodeValid = array_values(array_filter(
            $periodeKeTerpilih,
            static fn ($ke) => isset($petaItem[$ke])
        ));

        $eksistingRows = $this->db->table('bansos_penyaluran')
            ->where('id_penerima', $idPenerima)
            ->where('jenis_periode', $jenisPeriode)
            ->get()
            ->getResultArray();

        $petaEksisting = [];
        foreach ($eksistingRows as $r) {
            $petaEksisting[(int) $r['periode_ke']] = $r;
        }

        foreach ($petaEksisting as $keLama => $rowLama) {
            if (! in_array($keLama, $periodeValid, true)) {
                $this->db->table('bansos_penyaluran')->where('id', (int) $rowLama['id'])->delete();
            }
        }

        foreach ($periodeValid as $keBaru) {
            $itemInfo    = $petaItem[$keBaru];
            $rawTglKe    = $tanggalPerPeriode[$keBaru] ?? ($tanggalPerPeriode[(string) $keBaru] ?? '');
            $tglLama     = $petaEksisting[$keBaru]['tanggal_salur'] ?? $tanggalFallback;
            $tanggalItem = $this->parseTanggalId((string) $rawTglKe, $tglLama);

            if (isset($petaEksisting[$keBaru])) {
                $dataUpdate = [
                    'label_periode' => $itemInfo['label'],
                    'tanggal_salur' => $tanggalItem,
                    'nominal_salur' => $nominalPerPeriode,
                ];
                if ($metodeSalur !== '') {
                    $dataUpdate['metode_salur'] = $metodeSalur;
                }
                if ($catatan !== null && $catatan !== '') {
                    $dataUpdate['catatan'] = $catatan;
                }
                $this->db->table('bansos_penyaluran')
                    ->where('id', (int) $petaEksisting[$keBaru]['id'])
                    ->update($dataUpdate);
            } else {
                $this->db->table('bansos_penyaluran')->insert([
                    'id_penerima'   => $idPenerima,
                    'id_program'    => $idProgram,
                    'tahun_salur'   => $tahunSalur,
                    'jenis_periode' => $jenisPeriode,
                    'periode_ke'    => $keBaru,
                    'label_periode' => $itemInfo['label'],
                    'tanggal_salur' => $tanggalItem,
                    'nominal_salur' => $nominalPerPeriode,
                    'metode_salur'  => $metodeSalur !== '' ? $metodeSalur : 'Tunai Langsung',
                    'catatan'       => $catatan,
                    'dibuat_oleh'   => (int) ($admin['id'] ?? 0) ?: null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function perbaruiRingkasanTahapPenerima(int $idPenerima, int $idProgram, bool $paksaAktif = false): string
    {
        $program = $this->programModel->find($idProgram);
        $konfig  = BansosPenerimaModel::getKonfigurasiPeriodeProgram($program['periode_salur'] ?? 'Triwulan');

        $jumlahSudah = (int) $this->db->table('bansos_penyaluran')
            ->where('id_penerima', $idPenerima)
            ->where('jenis_periode', $konfig['jenis'])
            ->countAllResults();

        $totalTarget = (int) $konfig['total_target'];
        $sisa        = max(0, $totalTarget - $jumlahSudah);

        if ($jumlahSudah <= 0) {
            $ringkasan = 'Belum Salur (0/' . $totalTarget . ' ' . $konfig['satuan'] . ')';
        } elseif ($jumlahSudah >= $totalTarget) {
            $ringkasan = 'Tersalur Semua (' . $jumlahSudah . '/' . $totalTarget . ' ' . $konfig['satuan'] . ')';
        } else {
            $ringkasan = $jumlahSudah . '/' . $totalTarget . ' ' . $konfig['satuan'] . ' (Sisa ' . $sisa . ' ' . $konfig['satuan'] . ')';
        }

        $dataUpdate = ['tahap_penyaluran' => $ringkasan];
        if ($paksaAktif) {
            $dataUpdate['status_penerima'] = 'aktif';
        }

        $this->penerimaModel->update($idPenerima, $dataUpdate);

        return $ringkasan;
    }

    public function tambahWarga()
    {
        if (! punya_akses('bansos', 'warga')) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Akses tambah penerima bansos ditolak.');
        }

        $daftarProgram = $this->programModel
            ->where('status', 'aktif')
            ->orderBy('tahun_anggaran', 'DESC')
            ->orderBy('nama_program', 'ASC')
            ->findAll();

        $idProgramDefault = (int) $this->request->getGet('id_program');

        return view('admin/bansos/warga/form', [
            'judul_halaman'    => 'Tambah Penerima Bansos Warga',
            'mode'             => 'tambah',
            'penerima'         => null,
            'riwayatTerpilih'  => [],
            'daftarProgram'    => $daftarProgram,
            'idProgramDefault' => $idProgramDefault,
        ]);
    }

    public function simpanWarga()
    {
        if (! punya_akses('bansos', 'warga')) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Akses simpan penerima bansos ditolak.');
        }

        $idProgram  = (int) $this->request->getPost('id_program');
        $idPenduduk = (int) $this->request->getPost('id_penduduk');
        $tahun      = (int) ($this->request->getPost('tahun_penerima') ?: date('Y'));

        $program  = $this->programModel->find($idProgram);
        $penduduk = $this->db->table('penduduk')->where('id', $idPenduduk)->get()->getRowArray();

        if (! $program || ! $penduduk) {
            return redirect()->back()->withInput()->with('error', 'Program bansos atau data penduduk belum dipilih dengan benar.');
        }

        $admin   = perangkat_login();
        $idDusun = $penduduk['id_dusun'] ?? $penduduk['dusun_id'] ?? null;

        if (filter_dusun_aktif() && (int) $idDusun !== (int) ($admin['id_dusun'] ?? 0)) {
            return redirect()->back()->withInput()->with('error', 'Penduduk tersebut bukan warga di wilayah dusun yang ditugaskan.');
        }

        $cek = $this->penerimaModel->cekDuplikatPenerima($idProgram, $idPenduduk, $tahun);
        if (! empty($cek['duplikat'])) {
            return redirect()->back()->withInput()->with('error', $cek['pesan']);
        }

        $idKeluarga = ! empty($cek['id_keluarga'])
            ? (int) $cek['id_keluarga']
            : (int) ($penduduk['id_keluarga'] ?? $penduduk['keluarga_id'] ?? $penduduk['id_kk'] ?? $penduduk['kk_id'] ?? 0);

        $tanggalPenetapan = $this->parseTanggalId((string) $this->request->getPost('tanggal_penetapan'), date('Y-m-d'));

        $idPenerimaBaru = (int) $this->penerimaModel->insert([
            'id_program'         => $idProgram,
            'id_penduduk'        => $idPenduduk,
            'id_keluarga'        => $idKeluarga > 0 ? $idKeluarga : null,
            'id_dusun'           => ! empty($idDusun) ? (int) $idDusun : null,
            'tahun_penerima'     => $tahun,
            'nomor_rekening_kks' => trim((string) $this->request->getPost('nomor_rekening_kks')) ?: null,
            'status_penerima'    => trim((string) $this->request->getPost('status_penerima')) ?: 'aktif',
            'tanggal_penetapan'  => $tanggalPenetapan,
            'keterangan'         => trim((string) $this->request->getPost('keterangan')) ?: null,
            'dibuat_oleh'        => (int) ($admin['id'] ?? 0) ?: null,
        ], true);

        $konfig            = BansosPenerimaModel::getKonfigurasiPeriodeProgram($program['periode_salur'] ?? 'Triwulan (3 Bulan)');
        $periodeKeRaw      = $this->request->getPost('periode_ke');
        $periodeKeTerpilih = is_array($periodeKeRaw) ? array_map('intval', $periodeKeRaw) : [];
        $tanggalPerItem    = (array) $this->request->getPost('tanggal_salur');

        $this->sinkronkanChecklistPenyaluran(
            $idPenerimaBaru,
            $idProgram,
            $tahun,
            $konfig,
            $periodeKeTerpilih,
            $tanggalPerItem,
            $tanggalPenetapan,
            (float) ($program['nominal_bantuan'] ?? 0),
            'Tunai Langsung',
            null
        );
        $this->perbaruiRingkasanTahapPenerima($idPenerimaBaru, $idProgram);

        return redirect()->to(site_url('admin/bansos/warga?id_program=' . $idProgram))->with('sukses', 'Data penerima bansos warga berhasil disimpan.');
    }

    public function ubahWarga(int $id)
    {
        if (! punya_akses('bansos', 'warga')) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Akses ubah penerima bansos ditolak.');
        }

        $penerima = $this->penerimaModel->buildQueryLengkap()->where('bp.id', $id)->get()->getRowArray();
        if (! $penerima) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Data penerima bansos tidak ditemukan.');
        }

        $konfigProgram   = BansosPenerimaModel::getKonfigurasiPeriodeProgram($penerima['periode_salur'] ?? 'Triwulan (3 Bulan)');
        $daftarProgram   = $this->programModel->orderBy('tahun_anggaran', 'DESC')->orderBy('nama_program', 'ASC')->findAll();
        $riwayatTerpilih = $this->db->table('bansos_penyaluran')
            ->where('id_penerima', $id)
            ->where('jenis_periode', $konfigProgram['jenis'])
            ->orderBy('periode_ke', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/bansos/warga/form', [
            'judul_halaman'    => 'Ubah Data Penerima Bansos',
            'mode'             => 'ubah',
            'penerima'         => $penerima,
            'riwayatTerpilih'  => $riwayatTerpilih,
            'daftarProgram'    => $daftarProgram,
            'idProgramDefault' => (int) ($penerima['id_program'] ?? 0),
        ]);
    }

    public function perbaruiWarga(int $id)
    {
        if (! punya_akses('bansos', 'warga')) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Akses perbarui penerima bansos ditolak.');
        }

        $penerima = $this->penerimaModel->find($id);
        if (! $penerima) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Data penerima bansos tidak ditemukan.');
        }

        $idProgram  = (int) $this->request->getPost('id_program');
        $tahun      = (int) ($this->request->getPost('tahun_penerima') ?: $penerima['tahun_penerima']);
        $idPenduduk = (int) ($penerima['id_penduduk'] ?? 0);
        $program    = $this->programModel->find($idProgram);

        if (! $program) {
            return redirect()->back()->withInput()->with('error', 'Program bansos belum dipilih dengan benar.');
        }

        $cek = $this->penerimaModel->cekDuplikatPenerima($idProgram, $idPenduduk, $tahun, $id);
        if (! empty($cek['duplikat'])) {
            return redirect()->back()->withInput()->with('error', $cek['pesan']);
        }

        $tanggalPenetapan = $this->parseTanggalId((string) $this->request->getPost('tanggal_penetapan'), date('Y-m-d'));

        $this->penerimaModel->update($id, [
            'id_program'         => $idProgram,
            'tahun_penerima'     => $tahun,
            'nomor_rekening_kks' => trim((string) $this->request->getPost('nomor_rekening_kks')) ?: null,
            'status_penerima'    => trim((string) $this->request->getPost('status_penerima')) ?: 'aktif',
            'tanggal_penetapan'  => $tanggalPenetapan,
            'keterangan'         => trim((string) $this->request->getPost('keterangan')) ?: null,
        ]);

        $konfig            = BansosPenerimaModel::getKonfigurasiPeriodeProgram($program['periode_salur'] ?? 'Triwulan (3 Bulan)');
        $periodeKeRaw      = $this->request->getPost('periode_ke');
        $periodeKeTerpilih = is_array($periodeKeRaw) ? array_map('intval', $periodeKeRaw) : [];
        $tanggalPerItem    = (array) $this->request->getPost('tanggal_salur');

        $this->sinkronkanChecklistPenyaluran(
            $id,
            $idProgram,
            $tahun,
            $konfig,
            $periodeKeTerpilih,
            $tanggalPerItem,
            $tanggalPenetapan,
            (float) ($program['nominal_bantuan'] ?? 0),
            'Tunai Langsung',
            null
        );
        $this->perbaruiRingkasanTahapPenerima($id, $idProgram);

        return redirect()->to(site_url('admin/bansos/warga?id_program=' . $idProgram))->with('sukses', 'Data penerima & checklist penyaluran berhasil diperbarui.');
    }

    public function hapusWarga(int $id)
    {
        if (! punya_akses('bansos', 'warga')) {
            return redirect()->to(site_url('admin/bansos/warga'))->with('error', 'Akses hapus penerima bansos ditolak.');
        }

        $penerima  = $this->penerimaModel->find($id);
        $idProgram = (int) ($penerima['id_program'] ?? 0);

        $this->db->table('bansos_penyaluran')->where('id_penerima', $id)->delete();
        $this->penerimaModel->delete($id);

        $urlKembali = $idProgram > 0
            ? site_url('admin/bansos/warga?id_program=' . $idProgram)
            : site_url('admin/bansos/warga');

        return redirect()->to($urlKembali)->with('sukses', 'Data penerima bansos beserta riwayat penyalurannya berhasil dihapus.');
    }

    public function cariPenduduk()
    {
        $q = trim((string) $this->request->getGet('q'));
        if (mb_strlen($q) < 2) {
            return $this->response->setJSON([]);
        }

        $admin         = perangkat_login();
        $kolomPenduduk = $this->db->tableExists('penduduk') ? $this->db->getFieldNames('penduduk') : [];
        $tabelDusun    = $this->db->tableExists('wilayah_dusun') ? 'wilayah_dusun' : ($this->db->tableExists('dusun') ? 'dusun' : null);

        $tabelKk = null;
        foreach (['keluarga', 'kartu_keluarga', 'kk', 'data_keluarga'] as $kandidatKk) {
            if ($this->db->tableExists($kandidatKk)) {
                $tabelKk = $kandidatKk;
                break;
            }
        }

        $kolomNoKkTbl = null;
        if ($tabelKk !== null) {
            $kolomKk      = $this->db->getFieldNames($tabelKk);
            $kolomNoKkTbl = in_array('nomor_kk', $kolomKk, true) ? 'nomor_kk'
                : (in_array('no_kk', $kolomKk, true) ? 'no_kk' : null);
        }

        $fkKkPenduduk = null;
        foreach (['id_keluarga', 'keluarga_id', 'id_kk', 'kk_id'] as $kandidatFk) {
            if (in_array($kandidatFk, $kolomPenduduk, true)) {
                $fkKkPenduduk = $kandidatFk;
                break;
            }
        }

        $builder = $this->db->table('penduduk p')
            ->select('p.id, p.nik, p.nama_lengkap, p.jenis_kelamin');

        if (in_array('alamat', $kolomPenduduk, true)) {
            $builder->select('p.alamat');
        }

        $ekspresiNoKk = null;
        if ($tabelKk !== null && $kolomNoKkTbl !== null && $fkKkPenduduk !== null) {
            $builder->join($tabelKk . ' k', "k.id = p.{$fkKkPenduduk}", 'left');
            $ekspresiNoKk = in_array('nomor_kk', $kolomPenduduk, true)
                ? "COALESCE(k.{$kolomNoKkTbl}, p.nomor_kk)"
                : "k.{$kolomNoKkTbl}";
            $builder->select("{$ekspresiNoKk} AS nomor_kk", false);
        } elseif (in_array('nomor_kk', $kolomPenduduk, true)) {
            $ekspresiNoKk = 'p.nomor_kk';
            $builder->select('p.nomor_kk AS nomor_kk');
        } elseif (in_array('no_kk', $kolomPenduduk, true)) {
            $ekspresiNoKk = 'p.no_kk';
            $builder->select('p.no_kk AS nomor_kk');
        } else {
            $builder->select('NULL AS nomor_kk', false);
        }

        if ($tabelDusun !== null) {
            $fkDusun = in_array('id_dusun', $kolomPenduduk, true) ? 'id_dusun' : 'dusun_id';
            $builder->select('d.nama_dusun')->join($tabelDusun . ' d', "d.id = p.{$fkDusun}", 'left');
        }

        if (in_array('status_dasar', $kolomPenduduk, true)) {
            $builder->where('p.status_dasar', 'HIDUP');
        }

        if (filter_dusun_aktif()) {
            $fkDusun = in_array('id_dusun', $kolomPenduduk, true) ? 'id_dusun' : 'dusun_id';
            $builder->where("p.{$fkDusun}", (int) ($admin['id_dusun'] ?? 0));
        }

        $qEsc = $this->db->escapeLikeString($q);
        $builder->groupStart()
            ->like('p.nik', $q)
            ->orLike('p.nama_lengkap', $q);

        if ($ekspresiNoKk !== null) {
            $builder->orWhere("{$ekspresiNoKk} LIKE '%{$qEsc}%' ESCAPE '!'", null, false);
        }
        $builder->groupEnd();

        $hasil = $builder->limit(15)->get()->getResultArray();

        return $this->response->setJSON($hasil);
    }

    public function cetakWarga()
    {
        return $this->renderLaporanWarga(false);
    }

    public function eksporExcelWarga()
    {
        $namaFile = 'Laporan_Penyaluran_Bansos_' . date('Ymd_His') . '.xls';
        $this->response->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"');
        $this->response->setHeader('Pragma', 'no-cache');
        $this->response->setHeader('Expires', '0');

        return $this->renderLaporanWarga(true);
    }

    private function renderLaporanWarga(bool $modeExcel)
    {
        $admin         = perangkat_login();
        $terkunciDusun = filter_dusun_aktif() ? (int) ($admin['id_dusun'] ?? 0) : null;

        $rawTahun = (string) $this->request->getGet('tahun');
        $filter   = [
            'tahun'           => ($rawTahun === 'semua' ? '' : trim($rawTahun)),
            'q'               => trim((string) $this->request->getGet('q')),
            'id_program'      => trim((string) $this->request->getGet('id_program')),
            'dusun'           => trim((string) $this->request->getGet('dusun')),
            'status_penerima' => trim((string) $this->request->getGet('status_penerima')),
            'status_salur'    => trim((string) $this->request->getGet('status_salur')),
            'periode'         => trim((string) $this->request->getGet('periode')),
        ];

        $daftarPenerima = $this->penerimaModel->buildQueryLengkap($filter, $terkunciDusun)->get()->getResultArray();
        $daftarPenerima = $this->penerimaModel->lampirkanRiwayatSalur($daftarPenerima);
        $programDipilih = ! empty($filter['id_program']) ? $this->programModel->find((int) $filter['id_program']) : null;
        $sebutanDesa    = pengaturan_desa('sebutan_desa', 'Gampong');

        return view('admin/bansos/warga/cetak', [
            'modeExcel'      => $modeExcel,
            'daftarPenerima' => $daftarPenerima,
            'programDipilih' => $programDipilih,
            'filter'         => $filter,
            'sebutanDesa'    => $sebutanDesa,
            'namaDesa'       => pengaturan_desa('nama_desa', ''),
            'kecamatan'      => pengaturan_desa('kecamatan', ''),
            'kabupaten'      => pengaturan_desa('kabupaten', ''),
            'sebutanKades'   => pengaturan_desa('sebutan_kepala_desa', 'Keuchik'),
            'namaKades'      => pengaturan_desa('nama_kepala_desa', '.........................'),
            'sebutanSekdes'  => pengaturan_desa('sebutan_sekretaris_desa', pengaturan_desa('sebutan_sekdes', 'Sekretaris ' . $sebutanDesa)),
            'namaSekdes'     => pengaturan_desa('nama_sekretaris_desa', '.........................'),
        ]);
    }

    private function ambilDaftarTahunProgram(): array
    {
        $rows  = $this->db->table('bansos_program')->select('DISTINCT(tahun_anggaran) AS th', false)->orderBy('th', 'DESC')->get()->getResultArray();
        $tahun = [(int) date('Y')];
        foreach ($rows as $r) {
            if ((int) $r['th'] > 1900) {
                $tahun[] = (int) $r['th'];
            }
        }
        rsort($tahun, SORT_NUMERIC);
        return array_values(array_unique($tahun));
    }

    private function ambilDaftarTahunAdaData(): array
    {
        $tahunSet = [];

        $rowsPenerima = $this->db->table('bansos_penerima')
            ->select('DISTINCT(tahun_penerima) AS th', false)
            ->get()
            ->getResultArray();
        foreach ($rowsPenerima as $r) {
            $th = (int) ($r['th'] ?? 0);
            if ($th > 1900) {
                $tahunSet[$th] = $th;
            }
        }

        $rowsSalur = $this->db->table('bansos_penyaluran')
            ->select('DISTINCT(tahun_salur) AS th', false)
            ->get()
            ->getResultArray();
        foreach ($rowsSalur as $r) {
            $th = (int) ($r['th'] ?? 0);
            if ($th > 1900) {
                $tahunSet[$th] = $th;
            }
        }

        if (empty($tahunSet)) {
            $thSekarang            = (int) date('Y');
            $tahunSet[$thSekarang] = $thSekarang;
        }

        krsort($tahunSet, SORT_NUMERIC);

        return array_values($tahunSet);
    }

    private function ambilDaftarDusun(): array
    {
        $tabelDusun = $this->db->tableExists('wilayah_dusun') ? 'wilayah_dusun' : ($this->db->tableExists('dusun') ? 'dusun' : null);
        if ($tabelDusun === null) {
            return [];
        }
        return $this->db->table($tabelDusun)->orderBy('id', 'ASC')->get()->getResultArray();
    }
}
