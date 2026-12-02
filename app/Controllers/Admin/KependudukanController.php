<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\ExcelPendudukService;
use CodeIgniter\Model;

class KependudukanController extends BaseController
{
    /**
     * Halaman utama Buku Induk Penduduk beserta filter lengkap dan pagination.
     */
    public function index()
    {
        if (! punya_akses('penduduk', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Data Penduduk.');
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();
        $pilihanLimit  = [10, 30, 100, 500];
        $perPageReq    = (int) ($this->request->getGet('per_page') ?? 30);
        $perPage       = in_array($perPageReq, $pilihanLimit, true) ? $perPageReq : 30;

        $hasilFilter = $this->ambilParameterFilter();
        $filter      = $hasilFilter['filter'];

        $pendudukModel = new class extends Model {
            protected $table      = 'penduduk';
            protected $primaryKey = 'id';
            protected $returnType = 'array';
        };

        $pendudukModel->select('penduduk.*, dusun.nama_dusun, TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) AS umur')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left');

        $this->terapkanKondisiFilter($pendudukModel, $filter);

        $daftarWarga = $pendudukModel
            ->orderBy('penduduk.id_dusun', 'ASC')
            ->orderBy('penduduk.nomor_kk', 'ASC')
            ->orderBy('penduduk.nama_lengkap', 'ASC')
            ->paginate($perPage, 'penduduk');

        $pager = $pendudukModel->pager;

        $statBuilder = $db->table('penduduk')->where('UPPER(status_dasar)', 'HIDUP');
        if ($terkunciDusun) {
            $statBuilder->where('id_dusun', (int) $terkunciDusun);
        }

        $totalHidup = (clone $statBuilder)->countAllResults();
        $kepalaKk   = (clone $statBuilder)->where('UPPER(status_hubungan_keluarga)', 'KEPALA KELUARGA')->countAllResults();
        $lakiLaki   = (clone $statBuilder)->where('UPPER(jenis_kelamin)', 'LAKI-LAKI')->countAllResults();
        $perempuan  = (clone $statBuilder)->where('UPPER(jenis_kelamin)', 'PEREMPUAN')->countAllResults();

        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/index', [
            'judul_halaman' => 'Data Penduduk',
            'daftarWarga'   => $daftarWarga,
            'pager'         => $pager,
            'perPage'       => $perPage,
            'pilihanLimit'  => $pilihanLimit,
            'filter'        => $filter,
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'referensi'     => $this->ambilReferensiDukcapil(),
            'statistik'     => [
                'total_hidup' => $totalHidup,
                'kepala_kk'   => $kepalaKk,
                'laki_laki'   => $lakiLaki,
                'perempuan'   => $perempuan,
            ],
        ]);
    }

    /**
     * Form tambah biodata penduduk baru.
     */
    public function tambah()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses menambah data penduduk.');
        }

        $db          = \Config\Database::connect();
        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/form', [
            'judul_halaman' => 'Tambah Biodata Penduduk',
            'mode'          => 'tambah',
            'penduduk'      => [],
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => filter_dusun_aktif(),
            'referensi'     => $this->ambilReferensiDukcapil(),
        ]);
    }

    /**
     * Menyimpan data penduduk baru dengan validasi 16 digit NIK/KK dan anti-duplikat.
     */
    public function simpan()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses menambah data penduduk.');
        }

        $db            = \Config\Database::connect();
        $excel         = new ExcelPendudukService();
        $terkunciDusun = filter_dusun_aktif();

        $nik     = preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        $nomorKk = preg_replace('/\D/', '', (string) $this->request->getPost('nomor_kk'));

        if (! preg_match('/^\d{16}$/', $nik) || ! preg_match('/^\d{16}$/', $nomorKk)) {
            return redirect()->back()->withInput()->with('error', 'NIK dan Nomor Kartu Keluarga wajib tepat 16 digit angka.');
        }

        $duplikat = $db->table('penduduk')->where('nik', $nik)->get()->getRowArray();
        if ($duplikat) {
            return redirect()->back()->withInput()->with('error', 'NIK ' . $nik . ' sudah terdaftar atas nama ' . $duplikat['nama_lengkap'] . '.');
        }

        $tglLahirDb = $this->konversiTanggalFormKeDb((string) $this->request->getPost('tanggal_lahir'));
        if ($tglLahirDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Lahir wajib dd/mm/yyyy yang valid.');
        }

        $tglKawinRaw = trim((string) $this->request->getPost('tanggal_perkawinan'));
        $tglKawinDb  = $tglKawinRaw !== '' ? $this->konversiTanggalFormKeDb($tglKawinRaw) : null;
        if ($tglKawinRaw !== '' && $tglKawinDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Perkawinan wajib dd/mm/yyyy yang valid.');
        }

        $idDusun   = $terkunciDusun ? (int) $terkunciDusun : (int) $this->request->getPost('id_dusun');
        $dusunRow  = $db->table('dusun')->where('id', $idDusun)->get()->getRowArray();
        $alamatRaw = trim((string) $this->request->getPost('alamat_sekarang'));
        $alamat    = $alamatRaw !== '' ? $excel->formatTitleCase($alamatRaw) : ($dusunRow['nama_dusun'] ?? '');

        $nikAyah  = preg_replace('/\D/', '', (string) $this->request->getPost('nik_ayah'));
        $nikIbu   = preg_replace('/\D/', '', (string) $this->request->getPost('nik_ibu'));
        $sekarang = date('Y-m-d H:i:s');

        $dataSimpan = [
            'nik'                      => $nik,
            'nomor_kk'                 => $nomorKk,
            'nama_lengkap'             => $excel->formatNamaGelar((string) $this->request->getPost('nama_lengkap')),
            'jenis_kelamin'            => trim((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'             => $excel->formatTitleCase((string) $this->request->getPost('tempat_lahir')),
            'tanggal_lahir'            => $tglLahirDb,
            'golongan_darah'           => trim((string) ($this->request->getPost('golongan_darah') ?: 'Tidak Tahu')),
            'agama'                    => trim((string) ($this->request->getPost('agama') ?: 'Islam')),
            'pendidikan_kk'            => trim((string) $this->request->getPost('pendidikan_kk')),
            'jenis_pekerjaan'          => trim((string) $this->request->getPost('jenis_pekerjaan')),
            'status_perkawinan'        => trim((string) $this->request->getPost('status_perkawinan')),
            'tanggal_perkawinan'       => $tglKawinDb,
            'status_hubungan_keluarga' => trim((string) $this->request->getPost('status_hubungan_keluarga')),
            'kewarganegaraan'          => strtoupper(trim((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI'))),
            'no_paspor'                => strtoupper(trim((string) $this->request->getPost('no_paspor'))) ?: null,
            'no_kitap'                 => strtoupper(trim((string) $this->request->getPost('no_kitap'))) ?: null,
            'no_telepon'               => preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_telepon')) ?: null,
            'nik_ayah'                 => $nikAyah !== '' ? $nikAyah : null,
            'nama_ayah'                => $excel->formatNamaGelar((string) $this->request->getPost('nama_ayah')),
            'nik_ibu'                  => $nikIbu !== '' ? $nikIbu : null,
            'nama_ibu'                 => $excel->formatNamaGelar((string) $this->request->getPost('nama_ibu')),
            'id_dusun'                 => $idDusun,
            'alamat_sekarang'          => $alamat,
            'status_dasar'             => 'Hidup',
            'created_at'               => $sekarang,
            'updated_at'               => $sekarang,
        ];

        $kolomPenduduk = $db->getFieldNames('penduduk');
        $db->table('penduduk')->insert(array_intersect_key($dataSimpan, array_flip($kolomPenduduk)));

        $this->sinkronKartuKeluarga($dataSimpan);

        return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('sukses', 'Biodata penduduk atas nama ' . $dataSimpan['nama_lengkap'] . ' berhasil disimpan.');
    }

    /**
     * Form ubah biodata penduduk.
     */
    public function ubah(int $id)
    {
        if (! punya_akses('penduduk', 'ubah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses mengubah data penduduk.');
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();
        $penduduk      = $db->table('penduduk')->where('id', $id)->get()->getRowArray();

        if (! $penduduk || ($terkunciDusun && (int) $penduduk['id_dusun'] !== (int) $terkunciDusun)) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Data penduduk tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/form', [
            'judul_halaman' => 'Ubah Biodata Penduduk',
            'mode'          => 'ubah',
            'penduduk'      => $penduduk,
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'referensi'     => $this->ambilReferensiDukcapil(),
        ]);
    }

/**
     * Memperbarui biodata penduduk yang sudah tersimpan.
     */
    public function perbarui(int $id)
    {
        if (! punya_akses('penduduk', 'ubah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses mengubah data penduduk.');
        }

        $db            = \Config\Database::connect();
        $excel         = new ExcelPendudukService();
        $terkunciDusun = filter_dusun_aktif();
        $lama          = $db->table('penduduk')->where('id', $id)->get()->getRowArray();

        if (! $lama || ($terkunciDusun && (int) $lama['id_dusun'] !== (int) $terkunciDusun)) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Data penduduk tidak ditemukan.');
        }

        $nik     = preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        $nomorKk = preg_replace('/\D/', '', (string) $this->request->getPost('nomor_kk'));

        if (! preg_match('/^\d{16}$/', $nik) || ! preg_match('/^\d{16}$/', $nomorKk)) {
            return redirect()->back()->withInput()->with('error', 'NIK dan Nomor Kartu Keluarga wajib tepat 16 digit angka.');
        }

        $duplikat = $db->table('penduduk')->where('nik', $nik)->where('id !=', $id)->get()->getRowArray();
        if ($duplikat) {
            return redirect()->back()->withInput()->with('error', 'NIK ' . $nik . ' sudah digunakan oleh penduduk lain (' . $duplikat['nama_lengkap'] . ').');
        }

        $tglLahirDb = $this->konversiTanggalFormKeDb((string) $this->request->getPost('tanggal_lahir'));
        if ($tglLahirDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Lahir wajib dd/mm/yyyy yang valid.');
        }

        $tglKawinRaw = trim((string) $this->request->getPost('tanggal_perkawinan'));
        $tglKawinDb  = $tglKawinRaw !== '' ? $this->konversiTanggalFormKeDb($tglKawinRaw) : null;
        if ($tglKawinRaw !== '' && $tglKawinDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Perkawinan wajib dd/mm/yyyy yang valid.');
        }

        $idDusun   = $terkunciDusun ? (int) $terkunciDusun : (int) $this->request->getPost('id_dusun');
        $dusunRow  = $db->table('dusun')->where('id', $idDusun)->get()->getRowArray();
        $alamatRaw = trim((string) $this->request->getPost('alamat_sekarang'));
        $alamat    = $alamatRaw !== '' ? $excel->formatTitleCase($alamatRaw) : ($dusunRow['nama_dusun'] ?? '');

        $nikAyah = preg_replace('/\D/', '', (string) $this->request->getPost('nik_ayah'));
        $nikIbu  = preg_replace('/\D/', '', (string) $this->request->getPost('nik_ibu'));

        $dataUpdate = [
            'nik'                      => $nik,
            'nomor_kk'                 => $nomorKk,
            'nama_lengkap'             => $excel->formatNamaGelar((string) $this->request->getPost('nama_lengkap')),
            'jenis_kelamin'            => trim((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'             => $excel->formatTitleCase((string) $this->request->getPost('tempat_lahir')),
            'tanggal_lahir'            => $tglLahirDb,
            'golongan_darah'           => trim((string) ($this->request->getPost('golongan_darah') ?: 'Tidak Tahu')),
            'agama'                    => trim((string) ($this->request->getPost('agama') ?: 'Islam')),
            'pendidikan_kk'            => trim((string) $this->request->getPost('pendidikan_kk')),
            'jenis_pekerjaan'          => trim((string) $this->request->getPost('jenis_pekerjaan')),
            'status_perkawinan'        => trim((string) $this->request->getPost('status_perkawinan')),
            'tanggal_perkawinan'       => $tglKawinDb,
            'status_hubungan_keluarga' => trim((string) $this->request->getPost('status_hubungan_keluarga')),
            'kewarganegaraan'          => strtoupper(trim((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI'))),
            'no_paspor'                => strtoupper(trim((string) $this->request->getPost('no_paspor'))) ?: null,
            'no_kitap'                 => strtoupper(trim((string) $this->request->getPost('no_kitap'))) ?: null,
            'no_telepon'               => preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_telepon')) ?: null,
            'nik_ayah'                 => $nikAyah !== '' ? $nikAyah : null,
            'nama_ayah'                => $excel->formatNamaGelar((string) $this->request->getPost('nama_ayah')),
            'nik_ibu'                  => $nikIbu !== '' ? $nikIbu : null,
            'nama_ibu'                 => $excel->formatNamaGelar((string) $this->request->getPost('nama_ibu')),
            'id_dusun'                 => $idDusun,
            'alamat_sekarang'          => $alamat,
            'status_dasar'             => trim((string) ($this->request->getPost('status_dasar') ?: 'Hidup')),
            'updated_at'               => date('Y-m-d H:i:s'),
        ];

        $kolomPenduduk = $db->getFieldNames('penduduk');
        $db->table('penduduk')->where('id', $id)->update(array_intersect_key($dataUpdate, array_flip($kolomPenduduk)));

        $this->sinkronKartuKeluarga($dataUpdate);

        $dataWargaMutasi = array_merge($lama, $dataUpdate);
        $this->catatMutasiOtomatisDariPenduduk(
            $db,
            $dataWargaMutasi,
            (string) ($lama['status_dasar'] ?? 'Hidup'),
            (string) $dataUpdate['status_dasar']
        );

        return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('sukses', 'Perubahan biodata penduduk atas nama ' . $dataUpdate['nama_lengkap'] . ' berhasil disimpan.');
    }

    /**
     * Endpoint AJAX pengecekan ketersediaan NIK secara langsung saat mengetik.
     */
    public function cekNik()
    {
        $nik      = preg_replace('/\D/', '', (string) $this->request->getGet('nik'));
        $ignoreId = (int) ($this->request->getGet('ignore_id') ?? 0);

        if (strlen($nik) !== 16) {
            return $this->response->setJSON(['tersedia' => true]);
        }

        $db      = \Config\Database::connect();
        $builder = $db->table('penduduk')
            ->select('penduduk.id, penduduk.nik, penduduk.nama_lengkap, penduduk.nomor_kk, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->where('penduduk.nik', $nik);

        if ($ignoreId > 0) {
            $builder->where('penduduk.id !=', $ignoreId);
        }

        $ditemukan = $builder->get()->getRowArray();

        if ($ditemukan) {
            return $this->response->setJSON([
                'tersedia'     => false,
                'nama_lengkap' => $ditemukan['nama_lengkap'],
                'nomor_kk'     => $ditemukan['nomor_kk'],
                'nama_dusun'   => $ditemukan['nama_dusun'] ?? '-',
            ]);
        }

        return $this->response->setJSON(['tersedia' => true]);
    }

    /**
     * Endpoint AJAX pencarian data Kartu Keluarga beserta anggota dan data Ayah/Ibu.
     */
    public function cekKk()
    {
        $nomorKk = preg_replace('/\D/', '', (string) $this->request->getGet('nomor_kk'));

        if (strlen($nomorKk) !== 16) {
            return $this->response->setJSON(['ditemukan' => false]);
        }

        $db = \Config\Database::connect();
        $kk = null;

        if ($db->tableExists('kartu_keluarga')) {
            $kk = $db->table('kartu_keluarga')
                ->select('kartu_keluarga.*, dusun.nama_dusun')
                ->join('dusun', 'dusun.id = kartu_keluarga.id_dusun', 'left')
                ->where('kartu_keluarga.nomor_kk', $nomorKk)
                ->get()
                ->getRowArray();
        }

        $anggota = $db->table('penduduk')
            ->select('nik, nama_lengkap, jenis_kelamin, status_hubungan_keluarga, status_dasar')
            ->where('nomor_kk', $nomorKk)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        if (! $kk && empty($anggota)) {
            return $this->response->setJSON(['ditemukan' => false]);
        }

        $ayah = null;
        $ibu  = null;

        foreach ($anggota as $ag) {
            $hub = mb_strtoupper(trim((string) $ag['status_hubungan_keluarga']), 'UTF-8');
            $jk  = mb_strtoupper(trim((string) $ag['jenis_kelamin']), 'UTF-8');

            if ($hub === 'KEPALA KELUARGA' && $jk === 'LAKI-LAKI') {
                $ayah = ['nik' => $ag['nik'], 'nama' => $ag['nama_lengkap']];
            } elseif ($hub === 'SUAMI') {
                $ayah = ['nik' => $ag['nik'], 'nama' => $ag['nama_lengkap']];
            } elseif ($hub === 'KEPALA KELUARGA' && $jk === 'PEREMPUAN') {
                $ibu = ['nik' => $ag['nik'], 'nama' => $ag['nama_lengkap']];
            } elseif ($hub === 'ISTRI') {
                $ibu = ['nik' => $ag['nik'], 'nama' => $ag['nama_lengkap']];
            }
        }

        return $this->response->setJSON([
            'ditemukan' => true,
            'kk'        => $kk,
            'anggota'   => $anggota,
            'ayah'      => $ayah,
            'ibu'       => $ibu,
        ]);
    }

    /**
     * Halaman Daftar Kartu Keluarga dengan statistik, filter lipat, dan pagination.
     */
    public function daftarKk()
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Data Keluarga.');
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();
        $pilihanLimit  = [10, 30, 100, 500];
        $perPageReq    = (int) ($this->request->getGet('per_page') ?? 30);
        $perPage       = in_array($perPageReq, $pilihanLimit, true) ? $perPageReq : 30;

        $hasilQuery    = $this->bangunQueryKk();
        $filter        = $hasilQuery['filter'];
        $sqlSubquery   = $hasilQuery['sql'];
        $bindings      = $hasilQuery['bindings'];

        $halamanSaatIni = max(1, (int) ($this->request->getGet('page_kk') ?? 1));
        $offset         = ($halamanSaatIni - 1) * $perPage;

        $totalBaris = (int) ($db->query("SELECT COUNT(*) AS jml FROM ({$sqlSubquery}) AS tbl_kk", $bindings)->getRow()->jml ?? 0);

        $orderBySql = match ($filter['urutkan']) {
            'nama_asc'     => 'kepala_keluarga_nama ASC, nomor_kk ASC',
            'anggota_desc' => 'jumlah_anggota DESC, nomor_kk ASC',
            'anggota_asc'  => 'jumlah_anggota ASC, nomor_kk ASC',
            default        => 'nama_dusun ASC, nomor_kk ASC',
        };

        $daftarKk = $db->query(
            "SELECT * FROM ({$sqlSubquery}) AS tbl_kk ORDER BY {$orderBySql} LIMIT {$perPage} OFFSET {$offset}",
            $bindings
        )->getResultArray();

        $pager = service('pager');
        $pager->store('kk', $halamanSaatIni, $perPage, $totalBaris);

        // Statistik ringkas KK
        $querySemua = $this->bangunQueryKk(true);
        $semuaKk    = $db->query($querySemua['sql'], $querySemua['bindings'])->getResultArray();
        $stat       = [
            'total_kk_aktif'      => 0,
            'total_anggota_aktif' => 0,
            'kk_pindah'           => 0,
            'kk_nonaktif'         => 0,
        ];
        foreach ($semuaKk as $rowKk) {
            $st = strtoupper((string) ($rowKk['status_kk'] ?? 'AKTIF'));
            if ($st === 'AKTIF') {
                $stat['total_kk_aktif']++;
                $stat['total_anggota_aktif'] += (int) ($rowKk['jumlah_anggota'] ?? 0);
            } elseif ($st === 'PINDAH') {
                $stat['kk_pindah']++;
            } else {
                $stat['kk_nonaktif']++;
            }
        }

        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/kartu_keluarga', [
            'judul_halaman' => 'Data Kartu Keluarga',
            'daftarKk'      => $daftarKk,
            'pager'         => $pager,
            'perPage'       => $perPage,
            'pilihanLimit'  => $pilihanLimit,
            'kataKunci'     => $filter['q'],
            'filterDusun'   => $filter['dusun'],
            'filter'        => $filter,
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'statistik'     => $stat,
        ]);
    }
/**
     * Halaman rincian anggota keluarga berdasarkan Nomor Kartu Keluarga.
     */
    public function detailKk(string $nomorKk)
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Data Keluarga.');
        }

        $hasil = $this->ambilDataSatuKk($nomorKk);
        if ($hasil === null) {
            return redirect()->to(site_url('admin/kependudukan/kk'))->with('error', 'Data Kartu Keluarga tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        $pathView = is_file(APPPATH . 'Views/admin/detail_kk.php')
            ? 'admin/detail_kk'
            : 'admin/kependudukan/detail_kk';

        return view($pathView, [
            'judul_halaman' => 'Rincian Kartu Keluarga ' . $hasil['nomorKk'],
            'nomorKk'       => $hasil['nomorKk'],
            'ringkasanKk'   => $hasil['ringkasanKk'],
            'anggota'       => $hasil['anggota'],
        ]);
    }

    /**
     * Halaman cetak Salinan Lembar Rincian Kartu Keluarga (per 1 KK) dengan kop surat resmi.
     */
    public function cetakDetailKk(string $nomorKk)
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses untuk mencetak rincian Kartu Keluarga.');
        }

        $hasil = $this->ambilDataSatuKk($nomorKk);
        if ($hasil === null) {
            return redirect()->to(site_url('admin/kependudukan/kk'))->with('error', 'Data Kartu Keluarga tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        $profilDesa = [
            'sebutan_kabupaten'   => pengaturan_desa('sebutan_kabupaten', 'Kabupaten'),
            'nama_kabupaten'      => pengaturan_desa('nama_kabupaten', 'Aceh Timur'),
            'sebutan_kecamatan'   => pengaturan_desa('sebutan_kecamatan', 'Kecamatan'),
            'nama_kecamatan'      => pengaturan_desa('nama_kecamatan', ''),
            'sebutan_desa'        => pengaturan_desa('sebutan_desa', 'Desa'),
            'nama_desa'           => pengaturan_desa('nama_desa', ''),
            'alamat_kantor'       => pengaturan_desa('alamat_kantor', ''),
            'kode_pos'            => pengaturan_desa('kode_pos', ''),
            'email_desa'          => pengaturan_desa('email_desa', ''),
            'telepon_desa'        => pengaturan_desa('telepon_desa', ''),
            'logo_desa'           => pengaturan_desa('logo_desa', ''),
            'sebutan_kepala_desa' => pengaturan_desa('sebutan_kepala_desa', 'Kepala Desa'),
            'nama_kepala_desa'    => pengaturan_desa('nama_kepala_desa', ''),
            'nip_kepala_desa'     => pengaturan_desa('nip_kepala_desa', ''),
        ];

        $pathView = is_file(APPPATH . 'Views/admin/cetak_detail_kk.php')
            ? 'admin/cetak_detail_kk'
            : 'admin/kependudukan/cetak_detail_kk';

        return view($pathView, [
            'judul_halaman' => 'Cetak Kartu Keluarga ' . $hasil['nomorKk'],
            'nomorKk'       => $hasil['nomorKk'],
            'ringkasanKk'   => $hasil['ringkasanKk'],
            'anggota'       => $hasil['anggota'],
            'profilDesa'    => $profilDesa,
        ]);
    }

    /**
     * Mengambil data lengkap 1 Kartu Keluarga beserta seluruh anggotanya
     * yang diurutkan sesuai susunan hubungan dalam keluarga standar Dukcapil.
     */
    private function ambilDataSatuKk(string $nomorKk): ?array
    {
        $nomorKkBersih = (string) preg_replace('/\D/', '', $nomorKk);
        if (strlen($nomorKkBersih) !== 16) {
            return null;
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();

        $infoKk = null;
        if ($db->tableExists('kartu_keluarga')) {
            $builderKk = $db->table('kartu_keluarga')
                ->select('kartu_keluarga.*, dusun.nama_dusun')
                ->join('dusun', 'dusun.id = kartu_keluarga.id_dusun', 'left')
                ->where('kartu_keluarga.nomor_kk', $nomorKkBersih);

            if ($terkunciDusun) {
                $builderKk->where('kartu_keluarga.id_dusun', (int) $terkunciDusun);
            }

            $infoKk = $builderKk->get()->getRowArray();
        }

        $builderAnggota = $db->table('penduduk')
            ->select('penduduk.*, dusun.nama_dusun, TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) AS umur')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->where('penduduk.nomor_kk', $nomorKkBersih);

        if ($terkunciDusun) {
            $builderAnggota->where('penduduk.id_dusun', (int) $terkunciDusun);
        }

        $urutanHubungan = "
            CASE UPPER(penduduk.status_hubungan_keluarga)
                WHEN 'KEPALA KELUARGA' THEN 1
                WHEN 'SUAMI' THEN 2
                WHEN 'ISTRI' THEN 3
                WHEN 'ANAK' THEN 4
                WHEN 'MENANTU' THEN 5
                WHEN 'CUCU' THEN 6
                WHEN 'ORANG TUA' THEN 7
                WHEN 'MERTUA' THEN 8
                WHEN 'FAMILI LAIN' THEN 9
                WHEN 'PEMBANTU' THEN 10
                ELSE 11
            END ASC
        ";

        $anggota = $builderAnggota
            ->orderBy($urutanHubungan, '', false)
            ->orderBy('penduduk.tanggal_lahir', 'ASC')
            ->get()
            ->getResultArray();

        if (! $infoKk && empty($anggota)) {
            return null;
        }

        $kepalaNama = (string) ($infoKk['kepala_keluarga_nama'] ?? '');
        $kepalaNik  = (string) ($infoKk['kepala_keluarga_nik'] ?? '');
        $namaDusun  = (string) ($infoKk['nama_dusun'] ?? '');
        $alamat     = (string) ($infoKk['alamat'] ?? '');
        $statusKk   = strtoupper((string) ($infoKk['status_kk'] ?? 'AKTIF'));

        foreach ($anggota as $ag) {
            if ($namaDusun === '' && ! empty($ag['nama_dusun'])) {
                $namaDusun = (string) $ag['nama_dusun'];
            }
            if ($alamat === '' && ! empty($ag['alamat_sekarang'])) {
                $alamat = (string) $ag['alamat_sekarang'];
            }
            if (mb_strtoupper((string) $ag['status_hubungan_keluarga'], 'UTF-8') === 'KEPALA KELUARGA') {
                $kepalaNama = (string) $ag['nama_lengkap'];
                $kepalaNik  = (string) $ag['nik'];
            }
        }

        return [
            'nomorKk'     => $nomorKkBersih,
            'ringkasanKk' => [
                'kepala_nama' => $kepalaNama !== '' ? $kepalaNama : '(Belum Ditentukan)',
                'kepala_nik'  => $kepalaNik,
                'nama_dusun'  => $namaDusun !== '' ? $namaDusun : '-',
                'alamat'      => $alamat !== '' ? $alamat : '-',
                'status_kk'   => $statusKk,
            ],
            'anggota'     => $anggota,
        ];
    }
    /**
     * Menyusun query gabungan tabel kartu_keluarga dan penduduk tanpa batasan pagination.
     */
    private function bangunQueryKk(bool $abaikanFilterUser = false): array
    {
        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();
        $adaTabelKk    = $db->tableExists('kartu_keluarga');

        $filter = [
            'q'                  => $abaikanFilterUser ? '' : trim((string) $this->request->getGet('q')),
            'dusun'              => $terkunciDusun ? (string) $terkunciDusun : ($abaikanFilterUser ? '' : trim((string) $this->request->getGet('dusun'))),
            'status_kk'          => $abaikanFilterUser ? '' : strtoupper(trim((string) $this->request->getGet('status_kk'))),
            'kelengkapan_kepala' => $abaikanFilterUser ? '' : strtoupper(trim((string) $this->request->getGet('kelengkapan_kepala'))),
            'urutkan'            => $abaikanFilterUser ? '' : trim((string) $this->request->getGet('urutkan')),
            'anggota_min'        => $abaikanFilterUser ? '' : trim((string) $this->request->getGet('anggota_min')),
            'anggota_max'        => $abaikanFilterUser ? '' : trim((string) $this->request->getGet('anggota_max')),
        ];

        $bindings = [];

        if ($adaTabelKk) {
            $kolomKk   = $db->getFieldNames('kartu_keluarga');
            $adaStatus = in_array('status_kk', $kolomKk, true);
            $kolStatus = $adaStatus
                ? "COALESCE(NULLIF(UPPER(kk.status_kk), ''), IF(COALESCE(p_agg.jumlah_anggota, 0) > 0, 'AKTIF', 'NONAKTIF'))"
                : "IF(COALESCE(p_agg.jumlah_anggota, 0) > 0, 'AKTIF', 'NONAKTIF')";

            $sql = "
                SELECT
                    kk.nomor_kk,
                    COALESCE(NULLIF(p_agg.kepala_nama, ''), kk.kepala_keluarga_nama, '') AS kepala_keluarga_nama,
                    COALESCE(NULLIF(p_agg.kepala_nik, ''), kk.kepala_keluarga_nik, '') AS kepala_keluarga_nik,
                    COALESCE(kk.id_dusun, p_agg.id_dusun_utama) AS id_dusun,
                    COALESCE(d.nama_dusun, '-') AS nama_dusun,
                    COALESCE(NULLIF(kk.alamat, ''), p_agg.alamat_utama, '-') AS alamat,
                    COALESCE(p_agg.jumlah_anggota, 0) AS jumlah_anggota,
                    COALESCE(p_agg.daftar_anggota, '') AS daftar_anggota,
                    COALESCE(p_agg.daftar_nik_anggota, '') AS daftar_nik_anggota,
                    {$kolStatus} AS status_kk
                FROM kartu_keluarga kk
                LEFT JOIN (
                    SELECT
                        nomor_kk,
                        MAX(CASE WHEN UPPER(status_hubungan_keluarga) = 'KEPALA KELUARGA' AND UPPER(status_dasar) = 'HIDUP' THEN nama_lengkap ELSE NULL END) AS kepala_nama,
                        MAX(CASE WHEN UPPER(status_hubungan_keluarga) = 'KEPALA KELUARGA' AND UPPER(status_dasar) = 'HIDUP' THEN nik ELSE NULL END) AS kepala_nik,
                        MAX(id_dusun) AS id_dusun_utama,
                        MAX(alamat_sekarang) AS alamat_utama,
                        SUM(CASE WHEN UPPER(status_dasar) = 'HIDUP' THEN 1 ELSE 0 END) AS jumlah_anggota,
                        GROUP_CONCAT(CASE WHEN UPPER(status_dasar) = 'HIDUP' THEN nama_lengkap ELSE NULL END SEPARATOR ', ') AS daftar_anggota,
                        GROUP_CONCAT(nik SEPARATOR ',') AS daftar_nik_anggota
                    FROM penduduk
                    GROUP BY nomor_kk
                ) p_agg ON p_agg.nomor_kk = kk.nomor_kk
                LEFT JOIN dusun d ON d.id = COALESCE(kk.id_dusun, p_agg.id_dusun_utama)
                WHERE 1=1
            ";
        } else {
            $sql = "
                SELECT
                    p.nomor_kk,
                    COALESCE(MAX(CASE WHEN UPPER(p.status_hubungan_keluarga) = 'KEPALA KELUARGA' THEN p.nama_lengkap ELSE NULL END), '') AS kepala_keluarga_nama,
                    COALESCE(MAX(CASE WHEN UPPER(p.status_hubungan_keluarga) = 'KEPALA KELUARGA' THEN p.nik ELSE NULL END), '') AS kepala_keluarga_nik,
                    MAX(p.id_dusun) AS id_dusun,
                    COALESCE(MAX(d.nama_dusun), '-') AS nama_dusun,
                    COALESCE(MAX(p.alamat_sekarang), '-') AS alamat,
                    SUM(CASE WHEN UPPER(p.status_dasar) = 'HIDUP' THEN 1 ELSE 0 END) AS jumlah_anggota,
                    COALESCE(GROUP_CONCAT(CASE WHEN UPPER(p.status_dasar) = 'HIDUP' THEN p.nama_lengkap ELSE NULL END SEPARATOR ', '), '') AS daftar_anggota,
                    COALESCE(GROUP_CONCAT(p.nik SEPARATOR ','), '') AS daftar_nik_anggota,
                    IF(SUM(CASE WHEN UPPER(p.status_dasar) = 'HIDUP' THEN 1 ELSE 0 END) > 0, 'AKTIF', 'NONAKTIF') AS status_kk
                FROM penduduk p
                LEFT JOIN dusun d ON d.id = p.id_dusun
                GROUP BY p.nomor_kk
            ";
        }

        $outerSql = "SELECT * FROM ({$sql}) AS base_kk WHERE 1=1";

        if ($filter['dusun'] !== '') {
            $outerSql  .= " AND id_dusun = ?";
            $bindings[] = (int) $filter['dusun'];
        }

        if ($filter['status_kk'] !== '') {
            $outerSql  .= " AND status_kk = ?";
            $bindings[] = $filter['status_kk'];
        }

        if ($filter['kelengkapan_kepala'] === 'ADA') {
            $outerSql .= " AND kepala_keluarga_nama != ''";
        } elseif ($filter['kelengkapan_kepala'] === 'BELUM') {
            $outerSql .= " AND kepala_keluarga_nama = ''";
        }

        if ($filter['anggota_min'] !== '' && is_numeric($filter['anggota_min'])) {
            $outerSql  .= " AND jumlah_anggota >= ?";
            $bindings[] = (int) $filter['anggota_min'];
        }

        if ($filter['anggota_max'] !== '' && is_numeric($filter['anggota_max'])) {
            $outerSql  .= " AND jumlah_anggota <= ?";
            $bindings[] = (int) $filter['anggota_max'];
        }

        if ($filter['q'] !== '') {
            $like       = '%' . $filter['q'] . '%';
            $outerSql  .= " AND (nomor_kk LIKE ? OR kepala_keluarga_nama LIKE ? OR kepala_keluarga_nik LIKE ? OR alamat LIKE ? OR daftar_anggota LIKE ? OR daftar_nik_anggota LIKE ?)";
            $bindings[] = $like;
            $bindings[] = $like;
            $bindings[] = $like;
            $bindings[] = $like;
            $bindings[] = $like;
            $bindings[] = $like;
        }

        return [
            'sql'      => $outerSql,
            'bindings' => $bindings,
            'filter'   => $filter,
        ];
    }

    /**
     * Export Excel (.xlsx asli) untuk Daftar Kartu Keluarga tanpa terpengaruh pagination.
     */
    public function eksporExcelKk()
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses untuk mengekspor data Kartu Keluarga.');
        }

        $db         = \Config\Database::connect();
        $hasilQuery = $this->bangunQueryKk();
        $filter     = $hasilQuery['filter'];

        $daftarKk = $db->query(
            "SELECT * FROM ({$hasilQuery['sql']}) AS tbl_ekspor ORDER BY nama_dusun ASC, nomor_kk ASC",
            $hasilQuery['bindings']
        )->getResultArray();

        $header = [
            'No',
            'Nomor KK',
            'NIK Kepala Keluarga',
            'Nama Kepala Keluarga',
            'Wilayah Dusun',
            'Alamat Domisili',
            'Jumlah Anggota Aktif (Jiwa)',
            'Daftar Nama Anggota Aktif',
            'Status KK',
        ];

        $baris = [];
        foreach ($daftarKk as $idx => $kk) {
            $baris[] = [
                $idx + 1,
                (string) ($kk['nomor_kk'] ?? ''),
                (string) ($kk['kepala_keluarga_nik'] ?? ''),
                (string) ($kk['kepala_keluarga_nama'] ?? ''),
                (string) ($kk['nama_dusun'] ?? '-'),
                (string) ($kk['alamat'] ?? '-'),
                (int) ($kk['jumlah_anggota'] ?? 0),
                (string) ($kk['daftar_anggota'] ?? '-'),
                (string) ($kk['status_kk'] ?? 'AKTIF'),
            ];
        }

        $ketBagian = [];
        if ($filter['dusun'] !== '') {
            $d = $db->table('dusun')->where('id', (int) $filter['dusun'])->get()->getRowArray();
            if ($d) {
                $ketBagian[] = 'Dusun: ' . $d['nama_dusun'];
            }
        }
        if ($filter['status_kk'] !== '') {
            $ketBagian[] = 'Status KK: ' . $filter['status_kk'];
        }
        if ($filter['anggota_min'] !== '' || $filter['anggota_max'] !== '') {
            $ketBagian[] = 'Anggota: ' . ($filter['anggota_min'] !== '' ? $filter['anggota_min'] : '0') . '-' . ($filter['anggota_max'] !== '' ? $filter['anggota_max'] : '50') . ' Jiwa';
        }
        if ($filter['q'] !== '') {
            $ketBagian[] = 'Kata Kunci: "' . $filter['q'] . '"';
        }

        $keterangan  = ! empty($ketBagian) ? implode(' | ', $ketBagian) : 'Semua Data Kartu Keluarga Lengkap';
        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
        $namaDesa    = pengaturan_desa('nama_desa', '');
        $excel       = new ExcelPendudukService();

        $binaryXlsx = $excel->buatBinaryXlsx([
            [
                'nama'     => 'Data_Kartu_Keluarga',
                'judul'    => 'REKAPITULASI KARTU KELUARGA ' . mb_strtoupper($sebutanDesa . ' ' . $namaDesa, 'UTF-8'),
                'subjudul' => 'Kriteria: ' . $keterangan . ' | Total: ' . count($daftarKk) . ' KK | Diekspor: ' . date('d/m/Y H:i') . ' WIB',
                'header'   => $header,
                'baris'    => $baris,
            ],
        ]);

        $namaFile = 'Data_Kartu_Keluarga_' . preg_replace('/[^A-Za-z0-9_]/', '_', $namaDesa) . '_' . date('Ymd_His') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"')
            ->setHeader('Content-Length', (string) strlen($binaryXlsx))
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($binaryXlsx);
    }
/**
     * Halaman cetak rekapitulasi Kartu Keluarga siap cetak (F4/A4) dengan kop surat resmi.
     * Mengikuti seluruh kriteria filter aktif tanpa batasan pagination.
     */
    public function cetakKk()
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses untuk mencetak rekapitulasi Kartu Keluarga.');
        }

        $db         = \Config\Database::connect();
        $hasilQuery = $this->bangunQueryKk();
        $filter     = $hasilQuery['filter'];

        $orderBySql = match ($filter['urutkan']) {
            'nama_asc'     => 'kepala_keluarga_nama ASC, nomor_kk ASC',
            'anggota_desc' => 'jumlah_anggota DESC, nomor_kk ASC',
            'anggota_asc'  => 'jumlah_anggota ASC, nomor_kk ASC',
            default        => 'nama_dusun ASC, nomor_kk ASC',
        };

        $daftarKk = $db->query(
            "SELECT * FROM ({$hasilQuery['sql']}) AS tbl_cetak ORDER BY {$orderBySql}",
            $hasilQuery['bindings']
        )->getResultArray();

        $ketBagian = [];
        if ($filter['dusun'] !== '') {
            $d = $db->table('dusun')->where('id', (int) $filter['dusun'])->get()->getRowArray();
            if ($d) {
                $ketBagian[] = 'Wilayah Dusun: ' . $d['nama_dusun'];
            }
        }
        if ($filter['status_kk'] !== '') {
            $ketBagian[] = 'Status KK: ' . $filter['status_kk'];
        }
        if ($filter['kelengkapan_kepala'] === 'ADA') {
            $ketBagian[] = 'Kepala Keluarga: Sudah Terisi';
        } elseif ($filter['kelengkapan_kepala'] === 'BELUM') {
            $ketBagian[] = 'Kepala Keluarga: Belum Terisi';
        }
        if ($filter['anggota_min'] !== '' || $filter['anggota_max'] !== '') {
            $ketBagian[] = 'Jumlah Anggota: '
                . ($filter['anggota_min'] !== '' ? $filter['anggota_min'] : '0')
                . ' s/d '
                . ($filter['anggota_max'] !== '' ? $filter['anggota_max'] : '50')
                . ' Jiwa';
        }
        if ($filter['q'] !== '') {
            $ketBagian[] = 'Kata Kunci: "' . $filter['q'] . '"';
        }

        $totalJiwa = 0;
        foreach ($daftarKk as $kk) {
            $totalJiwa += (int) ($kk['jumlah_anggota'] ?? 0);
        }

        $profilDesa = [
            'sebutan_kabupaten'   => pengaturan_desa('sebutan_kabupaten', 'Kabupaten'),
            'nama_kabupaten'      => pengaturan_desa('nama_kabupaten', 'Aceh Timur'),
            'sebutan_kecamatan'   => pengaturan_desa('sebutan_kecamatan', 'Kecamatan'),
            'nama_kecamatan'      => pengaturan_desa('nama_kecamatan', ''),
            'sebutan_desa'        => pengaturan_desa('sebutan_desa', 'Desa'),
            'nama_desa'           => pengaturan_desa('nama_desa', ''),
            'alamat_kantor'       => pengaturan_desa('alamat_kantor', ''),
            'kode_pos'            => pengaturan_desa('kode_pos', ''),
            'email_desa'          => pengaturan_desa('email_desa', ''),
            'telepon_desa'        => pengaturan_desa('telepon_desa', ''),
            'logo_desa'           => pengaturan_desa('logo_desa', ''),
            'sebutan_kepala_desa' => pengaturan_desa('sebutan_kepala_desa', 'Kepala Desa'),
            'nama_kepala_desa'    => pengaturan_desa('nama_kepala_desa', ''),
            'nip_kepala_desa'     => pengaturan_desa('nip_kepala_desa', ''),
        ];

        return view('admin/kependudukan/cetak_kk', [
            'judul_halaman'    => 'Cetak Rekapitulasi Kartu Keluarga',
            'daftarKk'         => $daftarKk,
            'totalKk'          => count($daftarKk),
            'totalJiwa'        => $totalJiwa,
            'keteranganFilter' => ! empty($ketBagian) ? implode(' | ', $ketBagian) : 'Semua Data Kartu Keluarga Lengkap',
            'profilDesa'       => $profilDesa,
        ]);
    }
    /**
     * Halaman utama Import Kartu Keluarga.
     */
    public function importKkForm()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/kk'))->with('error', 'Anda tidak memiliki hak akses untuk mengimpor data Kartu Keluarga.');
        }

        return view('admin/kependudukan/import_kk', [
            'judul_halaman'  => 'Import Data Kartu Keluarga',
            'hasilPratinjau' => null,
        ]);
    }

    /**
     * Mengunduh template import Kartu Keluarga .xlsx asli berisi 2 lembar kerja.
     */
    public function unduhTemplateImportKk()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/kk'))->with('error', 'Anda tidak memiliki hak akses untuk mengunduh template KK.');
        }

        $db              = \Config\Database::connect();
        $daftarDusun     = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();
        $namaDusunContoh = $daftarDusun[0]['nama_dusun'] ?? 'Dusun Meunasah Baro';

        $headerTemplate = [
            'Nomor KK',
            'NIK Kepala Keluarga',
            'Nama Kepala Keluarga',
            'Wilayah Dusun',
            'Alamat Domisili',
            'Status KK',
        ];

        $contohBaris = [
            [
                '1103010101100001',
                '1103010101850001',
                'Dr. H. Syarifuddin, S.Sos.',
                $namaDusunContoh,
                $namaDusunContoh,
                'AKTIF',
            ],
        ];

        $listDusun  = array_map(static fn ($d) => (string) $d['nama_dusun'], $daftarDusun);
        $listStatus = ['AKTIF', 'PINDAH', 'NONAKTIF'];
        $maxBaris   = max(count($listDusun), count($listStatus));
        $barisRef   = [];

        for ($i = 0; $i < $maxBaris; $i++) {
            $barisRef[] = [
                $listDusun[$i] ?? '',
                $listStatus[$i] ?? '',
            ];
        }

        $excel      = new ExcelPendudukService();
        $binaryXlsx = $excel->buatBinaryXlsx([
            [
                'nama'   => 'Template_Import_KK',
                'header' => $headerTemplate,
                'baris'  => $contohBaris,
            ],
            [
                'nama'     => 'Referensi_KK',
                'judul'    => 'REFERENSI WILAYAH DUSUN & STATUS KARTU KELUARGA',
                'subjudul' => 'Hapus baris contoh pada lembar Template_Import_KK sebelum mengunggah data asli.',
                'header'   => ['Wilayah Dusun Terdaftar', 'Status KK Valid'],
                'baris'    => $barisRef,
            ],
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="Template_Import_Kartu_Keluarga.xlsx"')
            ->setHeader('Content-Length', (string) strlen($binaryXlsx))
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($binaryXlsx);
    }

    /**
     * Memeriksa file unggahan KK dan menampilkan pratinjau validasi & anti-duplikat Nomor KK.
     */
    public function pratinjauImportKk()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/kk'))->with('error', 'Anda tidak memiliki hak akses untuk mengimpor data Kartu Keluarga.');
        }

        $file = $this->request->getFile('file_excel');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.');
        }

        $ekstensi = strtolower($file->getClientExtension());
        if (! in_array($ekstensi, ['xlsx', 'csv'], true)) {
            return redirect()->back()->with('error', 'Format berkas harus .xlsx (Excel) atau .csv.');
        }

        $excel = new ExcelPendudukService();
        try {
            $semuaBaris = $excel->bacaFileTabel($file->getTempName(), $ekstensi);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca berkas: ' . $e->getMessage());
        }

        $indeksHeader = null;
        $petaKolom    = [];

        foreach ($semuaBaris as $idx => $baris) {
            $kandidat = [];
            foreach ($baris as $colIdx => $namaCol) {
                $norm = $excel->normalisasiKunci((string) $namaCol);
                if (in_array($norm, ['NOMOR KK', 'NO KK', 'NO KARTU KELUARGA', 'NOMOR KARTU KELUARGA'], true)) {
                    $kandidat['nomor_kk'] = $colIdx;
                }
                if (in_array($norm, ['NIK KEPALA KELUARGA', 'NIK KEPALA', 'NIK'], true)) {
                    $kandidat['kepala_nik'] = $colIdx;
                }
                if (in_array($norm, ['NAMA KEPALA KELUARGA', 'KEPALA KELUARGA', 'NAMA LENGKAP'], true)) {
                    $kandidat['kepala_nama'] = $colIdx;
                }
                if (in_array($norm, ['WILAYAH DUSUN', 'DUSUN', 'NAMA DUSUN'], true)) {
                    $kandidat['dusun'] = $colIdx;
                }
                if (in_array($norm, ['ALAMAT DOMISILI', 'ALAMAT SEKARANG', 'ALAMAT'], true)) {
                    $kandidat['alamat'] = $colIdx;
                }
                if (in_array($norm, ['STATUS KK', 'STATUS'], true)) {
                    $kandidat['status_kk'] = $colIdx;
                }
            }

            if (isset($kandidat['nomor_kk'], $kandidat['kepala_nama'])) {
                $indeksHeader = $idx;
                $petaKolom    = $kandidat;
                break;
            }
        }

        if ($indeksHeader === null) {
            return redirect()->back()->with('error', 'Struktur kolom tidak sesuai template. Pastikan kolom Nomor KK dan Nama Kepala Keluarga tersedia.');
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();

        // Kumpulkan Nomor KK yang sudah terdaftar di database
        $kkDbMap = [];
        if ($db->tableExists('kartu_keluarga')) {
            foreach ($db->table('kartu_keluarga')->select('nomor_kk, kepala_keluarga_nama')->get()->getResultArray() as $r) {
                $kkDbMap[(string) $r['nomor_kk']] = $r['kepala_keluarga_nama'] ?: 'Terdaftar di Master KK';
            }
        }
        foreach ($db->table('penduduk')->select('nomor_kk, MAX(nama_lengkap) AS nama')->groupBy('nomor_kk')->get()->getResultArray() as $r) {
            if (! isset($kkDbMap[(string) $r['nomor_kk']])) {
                $kkDbMap[(string) $r['nomor_kk']] = $r['nama'] ?: 'Terdaftar di Data Penduduk';
            }
        }

        // Peta wilayah dusun
        $dusunMap = [];
        foreach ($db->table('dusun')->get()->getResultArray() as $d) {
            $kunci            = $excel->normalisasiKunci((string) $d['nama_dusun']);
            $dusunMap[$kunci] = ['id' => (int) $d['id'], 'nama' => (string) $d['nama_dusun']];
            $tanpaPrefix      = trim((string) preg_replace('/^DUSUN\s+/u', '', $kunci));
            if ($tanpaPrefix !== '') {
                $dusunMap[$tanpaPrefix] = ['id' => (int) $d['id'], 'nama' => (string) $d['nama_dusun']];
            }
        }

        $kkDalamFile   = [];
        $dataValidSiap = [];
        $laporanBaris  = [];
        $ringkasan     = [
            'total_dibaca'   => 0,
            'valid'          => 0,
            'duplikat'       => 0,
            'error_validasi' => 0,
        ];

        $ambilSel = static fn (array $baris, string $k): string => isset($petaKolom[$k]) ? trim((string) ($baris[$petaKolom[$k]] ?? '')) : '';

        for ($i = $indeksHeader + 1, $total = count($semuaBaris); $i < $total; $i++) {
            $baris = $semuaBaris[$i];
            if (trim(implode('', $baris)) === '') {
                continue;
            }

            $nomorBarisExcel = $i + 1;
            $ringkasan['total_dibaca']++;

            $kkRaw         = preg_replace('/\D/', '', $ambilSel($baris, 'nomor_kk'));
            $nikKepalaRaw  = preg_replace('/\D/', '', $ambilSel($baris, 'kepala_nik'));
            $namaKepala    = $excel->formatNamaGelar($ambilSel($baris, 'kepala_nama'));
            $dusunRaw      = $ambilSel($baris, 'dusun');
            $alamatFormat  = $excel->formatTitleCase($ambilSel($baris, 'alamat'));
            $statusKkRaw   = strtoupper($ambilSel($baris, 'status_kk') ?: 'AKTIF');

            $masalah       = [];
            $kategoriUtama = 'VALID';

            if (! preg_match('/^\d{16}$/', $kkRaw)) {
                $masalah[]     = 'Nomor KK wajib 16 digit angka (terbaca ' . strlen($kkRaw) . ' digit).';
                $kategoriUtama = 'ERROR';
            } elseif (isset($kkDbMap[$kkRaw])) {
                $masalah[]     = 'Nomor KK sudah terdaftar di database (' . $kkDbMap[$kkRaw] . ').';
                $kategoriUtama = 'DUPLIKAT_DB';
            } elseif (isset($kkDalamFile[$kkRaw])) {
                $masalah[]     = 'Nomor KK duplikat di dalam file Excel (sama dengan baris ke-' . $kkDalamFile[$kkRaw] . ').';
                $kategoriUtama = 'DUPLIKAT_FILE';
            }

            if ($nikKepalaRaw !== '' && ! preg_match('/^\d{16}$/', $nikKepalaRaw)) {
                $masalah[] = 'NIK Kepala Keluarga jika diisi wajib 16 digit angka.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            if ($namaKepala === '') {
                $masalah[] = 'Nama Kepala Keluarga wajib diisi.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            if (! in_array($statusKkRaw, ['AKTIF', 'PINDAH', 'NONAKTIF'], true)) {
                $masalah[] = 'Status KK harus AKTIF, PINDAH, atau NONAKTIF.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $idDusunTerpilih   = null;
            $namaDusunTerpilih = '';
            $kunciDusun        = $excel->normalisasiKunci($dusunRaw);

            if ($terkunciDusun) {
                $idDusunTerpilih = (int) $terkunciDusun;
                foreach ($dusunMap as $dm) {
                    if ($dm['id'] === $idDusunTerpilih) {
                        $namaDusunTerpilih = $dm['nama'];
                        break;
                    }
                }
                if ($kunciDusun !== '' && isset($dusunMap[$kunciDusun]) && $dusunMap[$kunciDusun]['id'] !== $idDusunTerpilih) {
                    $masalah[] = 'Wilayah Dusun di luar hak akses akun Anda (' . $dusunRaw . ').';
                    if ($kategoriUtama === 'VALID') {
                        $kategoriUtama = 'ERROR';
                    }
                }
            } else {
                if ($kunciDusun !== '' && isset($dusunMap[$kunciDusun])) {
                    $idDusunTerpilih   = $dusunMap[$kunciDusun]['id'];
                    $namaDusunTerpilih = $dusunMap[$kunciDusun]['nama'];
                } else {
                    $masalah[] = 'Wilayah Dusun tidak ditemukan di master dusun ("' . $dusunRaw . '").';
                    if ($kategoriUtama === 'VALID') {
                        $kategoriUtama = 'ERROR';
                    }
                }
            }

            if (preg_match('/^\d{16}$/', $kkRaw) && ! isset($kkDalamFile[$kkRaw])) {
                $kkDalamFile[$kkRaw] = $nomorBarisExcel;
            }

            if (empty($masalah)) {
                $ringkasan['valid']++;
                $dataValidSiap[] = [
                    'nomor_kk'             => $kkRaw,
                    'kepala_keluarga_nik'  => $nikKepalaRaw !== '' ? $nikKepalaRaw : null,
                    'kepala_keluarga_nama' => $namaKepala,
                    'id_dusun'             => $idDusunTerpilih,
                    'alamat'               => $alamatFormat !== '' ? $alamatFormat : $namaDusunTerpilih,
                    'status_kk'            => $statusKkRaw,
                ];

                $laporanBaris[] = [
                    'baris'       => $nomorBarisExcel,
                    'nomor_kk'    => $kkRaw,
                    'kepala_nik'  => $nikKepalaRaw,
                    'kepala_nama' => $namaKepala,
                    'dusun'       => $namaDusunTerpilih,
                    'alamat'      => $alamatFormat !== '' ? $alamatFormat : $namaDusunTerpilih,
                    'status_kk'   => $statusKkRaw,
                    'status'      => 'VALID',
                    'kategori'    => 'Siap Diimpor',
                    'keterangan'  => 'Lolos seluruh validasi 16 digit Nomor KK & anti-duplikat.',
                ];
            } else {
                if (str_starts_with($kategoriUtama, 'DUPLIKAT')) {
                    $ringkasan['duplikat']++;
                    $labelKategori = $kategoriUtama === 'DUPLIKAT_DB' ? 'Duplikat Nomor KK (Database)' : 'Duplikat Nomor KK (Dalam File)';
                } else {
                    $ringkasan['error_validasi']++;
                    $labelKategori = 'Error Validasi Data';
                }

                $laporanBaris[] = [
                    'baris'       => $nomorBarisExcel,
                    'nomor_kk'    => $kkRaw !== '' ? $kkRaw : '(Kosong)',
                    'kepala_nik'  => $nikKepalaRaw,
                    'kepala_nama' => $namaKepala !== '' ? $namaKepala : '(Kosong)',
                    'dusun'       => $namaDusunTerpilih !== '' ? $namaDusunTerpilih : $dusunRaw,
                    'alamat'      => $alamatFormat,
                    'status_kk'   => $statusKkRaw,
                    'status'      => 'DILEWATI',
                    'kategori'    => $labelKategori,
                    'keterangan'  => implode(' ', $masalah),
                ];
            }
        }

        $tokenImport = bin2hex(random_bytes(16));
        session()->set('import_kk_payload_' . $tokenImport, $dataValidSiap);

        return view('admin/kependudukan/import_kk', [
            'judul_halaman'  => 'Pratinjau Hasil Validasi Import Kartu Keluarga',
            'hasilPratinjau' => [
                'token'     => $tokenImport,
                'namaFile'  => $file->getClientName(),
                'ringkasan' => $ringkasan,
                'baris'     => $laporanBaris,
            ],
        ]);
    }

    /**
     * Menyimpan baris Kartu Keluarga valid hasil pratinjau ke database.
     */
    public function simpanImportKk()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/kk'))->with('error', 'Anda tidak memiliki hak akses untuk menyimpan hasil import Kartu Keluarga.');
        }

        $token     = trim((string) $this->request->getPost('token_import'));
        $kunciSesi = 'import_kk_payload_' . $token;
        $dataValid = session()->get($kunciSesi);

        if (! is_array($dataValid) || empty($dataValid)) {
            return redirect()->to(site_url('admin/kependudukan/kk/import'))->with('error', 'Sesi pratinjau import KK tidak ditemukan atau tidak ada data valid yang dapat disimpan.');
        }

        session()->remove($kunciSesi);

        $db = \Config\Database::connect();
        if (! $db->tableExists('kartu_keluarga')) {
            return redirect()->to(site_url('admin/kependudukan/kk/import'))->with('error', 'Tabel kartu_keluarga belum tersedia di database.');
        }

        $kolomKk        = $db->getFieldNames('kartu_keluarga');
        $sekarang       = date('Y-m-d H:i:s');
        $berhasilSimpan = 0;
        $dilewatiGanda  = 0;

        $db->transBegin();

        try {
            foreach ($dataValid as $item) {
                $sudahAda = $db->table('kartu_keluarga')->where('nomor_kk', $item['nomor_kk'])->countAllResults() > 0;
                if ($sudahAda) {
                    $dilewatiGanda++;
                    continue;
                }

                $item['created_at'] = $sekarang;
                $item['updated_at'] = $sekarang;
                $db->table('kartu_keluarga')->insert(array_intersect_key($item, array_flip($kolomKk)));
                $berhasilSimpan++;
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to(site_url('admin/kependudukan/kk/import'))->with('error', 'Terjadi kegagalan transaksi database saat menyimpan data KK.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('admin/kependudukan/kk/import'))->with('error', 'Gagal menyimpan hasil import KK: ' . $e->getMessage());
        }

        $pesanSukses = 'Import selesai: ' . number_format($berhasilSimpan, 0, ',', '.') . ' Kartu Keluarga berhasil disimpan.';
        if ($dilewatiGanda > 0) {
            $pesanSukses .= ' (' . $dilewatiGanda . ' Nomor KK duplikat otomatis dilewati.)';
        }

        return redirect()->to(site_url('admin/kependudukan/kk'))->with('sukses', $pesanSukses);
    }

    /**
     * Halaman laporan siap cetak (A4 Landscape) sesuai filter aktif.
     */
    public function cetakLaporan()
    {
        if (! punya_akses('penduduk', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses untuk mencetak laporan penduduk.');
        }

        $db          = \Config\Database::connect();
        $hasilFilter = $this->ambilParameterFilter();

        $builder = $db->table('penduduk')
            ->select('penduduk.*, dusun.nama_dusun, TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) AS umur')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left');

        $this->terapkanKondisiFilter($builder, $hasilFilter['filter']);

        $daftarWarga = $builder
            ->orderBy('penduduk.id_dusun', 'ASC')
            ->orderBy('penduduk.nomor_kk', 'ASC')
            ->orderBy('penduduk.nama_lengkap', 'ASC')
            ->get()
            ->getResultArray();

        $totalLaki      = 0;
        $totalPerempuan = 0;
        $daftarKkUnik   = [];

        foreach ($daftarWarga as $w) {
            if (mb_strtoupper((string) $w['jenis_kelamin'], 'UTF-8') === 'LAKI-LAKI') {
                $totalLaki++;
            } else {
                $totalPerempuan++;
            }
            if (! empty($w['nomor_kk'])) {
                $daftarKkUnik[$w['nomor_kk']] = true;
            }
        }

        return view('admin/kependudukan/cetak', [
            'judul_halaman'  => 'Laporan Data Penduduk',
            'daftarWarga'    => $daftarWarga,
            'infoFilter'     => $this->susunKeteranganFilter($hasilFilter['filter']),
            'ringkasanAngka' => [
                'total'     => count($daftarWarga),
                'laki'      => $totalLaki,
                'perempuan' => $totalPerempuan,
                'kk'        => count($daftarKkUnik),
            ],
        ]);
    }

    /**
     * Export Excel (.xlsx asli):
     * - Default (tanpa parameter filter aktif) mengekspor SELURUH data penduduk lengkap.
     * - Jika filter aktif, mengekspor seluruh data hasil filter tanpa terpengaruh pagination.
     */
    public function eksporExcel()
    {
        if (! punya_akses('penduduk', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses untuk mengekspor data penduduk.');
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();

        $getParams = $this->request->getGet();
        unset($getParams['per_page'], $getParams['page_penduduk']);

        $adaFilterAktif = false;
        foreach ($getParams as $nilaiParam) {
            if (trim((string) $nilaiParam) !== '') {
                $adaFilterAktif = true;
                break;
            }
        }

        $builder = $db->table('penduduk')
            ->select('penduduk.*, dusun.nama_dusun, TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) AS umur')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left');

        if ($adaFilterAktif) {
            $hasilFilter      = $this->ambilParameterFilter();
            $this->terapkanKondisiFilter($builder, $hasilFilter['filter']);
            $keteranganFilter = $this->susunKeteranganFilter($hasilFilter['filter']);
        } else {
            if ($terkunciDusun) {
                $builder->where('penduduk.id_dusun', (int) $terkunciDusun);
            }
            $keteranganFilter = 'Semua Data Penduduk Lengkap (Seluruh Status)';
        }

        $daftarWarga = $builder
            ->orderBy('penduduk.id_dusun', 'ASC')
            ->orderBy('penduduk.nomor_kk', 'ASC')
            ->orderBy('penduduk.nama_lengkap', 'ASC')
            ->get()
            ->getResultArray();

        $header = [
            'No',
            'NIK',
            'Nomor KK',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Umur (Tahun)',
            'Golongan Darah',
            'Agama',
            'Pendidikan Dalam KK',
            'Jenis Pekerjaan',
            'Status Perkawinan',
            'Tanggal Perkawinan',
            'Hubungan Dalam Keluarga',
            'Kewarganegaraan',
            'Nomor Paspor',
            'Nomor KITAP/KITAS',
            'No. Telepon/WA',
            'NIK Ayah',
            'Nama Ayah',
            'NIK Ibu',
            'Nama Ibu',
            'Wilayah Dusun',
            'Alamat Domisili',
            'Status Dasar',
        ];

        $baris = [];
        foreach ($daftarWarga as $idx => $w) {
            $tglLahir = (! empty($w['tanggal_lahir']) && $w['tanggal_lahir'] !== '0000-00-00')
                ? date('d/m/Y', strtotime($w['tanggal_lahir']))
                : '';
            $tglKawin = (! empty($w['tanggal_perkawinan']) && $w['tanggal_perkawinan'] !== '0000-00-00')
                ? date('d/m/Y', strtotime($w['tanggal_perkawinan']))
                : '';

            $baris[] = [
                $idx + 1,
                (string) ($w['nik'] ?? ''),
                (string) ($w['nomor_kk'] ?? ''),
                (string) ($w['nama_lengkap'] ?? ''),
                (string) ($w['jenis_kelamin'] ?? ''),
                (string) ($w['tempat_lahir'] ?? ''),
                $tglLahir,
                (int) ($w['umur'] ?? 0),
                (string) ($w['golongan_darah'] ?? 'Tidak Tahu'),
                (string) ($w['agama'] ?? ''),
                (string) ($w['pendidikan_kk'] ?? ''),
                (string) ($w['jenis_pekerjaan'] ?? ''),
                (string) ($w['status_perkawinan'] ?? ''),
                $tglKawin,
                (string) ($w['status_hubungan_keluarga'] ?? ''),
                (string) ($w['kewarganegaraan'] ?? 'WNI'),
                (string) ($w['no_paspor'] ?? ''),
                (string) ($w['no_kitap'] ?? ''),
                (string) ($w['no_telepon'] ?? ''),
                (string) ($w['nik_ayah'] ?? ''),
                (string) ($w['nama_ayah'] ?? ''),
                (string) ($w['nik_ibu'] ?? ''),
                (string) ($w['nama_ibu'] ?? ''),
                (string) ($w['nama_dusun'] ?? ''),
                (string) ($w['alamat_sekarang'] ?? ''),
                (string) ($w['status_dasar'] ?? 'Hidup'),
            ];
        }

        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
        $namaDesa    = pengaturan_desa('nama_desa', '');
        $excel       = new ExcelPendudukService();

        $binaryXlsx = $excel->buatBinaryXlsx([
            [
                'nama'     => 'Data_Penduduk',
                'judul'    => 'BUKU INDUK PENDUDUK ' . mb_strtoupper($sebutanDesa . ' ' . $namaDesa, 'UTF-8'),
                'subjudul' => 'Kriteria: ' . $keteranganFilter . ' | Total: ' . count($daftarWarga) . ' Jiwa | Diekspor: ' . date('d/m/Y H:i') . ' WIB',
                'header'   => $header,
                'baris'    => $baris,
            ],
        ]);

        $namaFile = 'Data_Penduduk_' . preg_replace('/[^A-Za-z0-9_]/', '_', $namaDesa) . '_' . date('Ymd_His') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"')
            ->setHeader('Content-Length', (string) strlen($binaryXlsx))
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($binaryXlsx);
    }

    private function susunKeteranganFilter(array $filter): string
    {
        $db     = \Config\Database::connect();
        $bagian = [];

        if ($filter['status'] !== '') {
            $bagian[] = 'Status: ' . ($filter['status'] === 'SEMUA' ? 'Semua Status' : ucfirst(strtolower($filter['status'])));
        }
        if ($filter['dusun'] !== '') {
            $dusun = $db->table('dusun')->where('id', (int) $filter['dusun'])->get()->getRowArray();
            if ($dusun) {
                $bagian[] = 'Dusun: ' . $dusun['nama_dusun'];
            }
        }
        if ($filter['jenis_kelamin'] !== '') {
            $bagian[] = 'JK: ' . $filter['jenis_kelamin'];
        }
        if ($filter['hubungan'] !== '') {
            $bagian[] = 'Hubungan: ' . $filter['hubungan'];
        }
        if ($filter['perkawinan'] !== '') {
            $bagian[] = 'Perkawinan: ' . $filter['perkawinan'];
        }
        if ($filter['pendidikan'] !== '') {
            $bagian[] = 'Pendidikan: ' . $filter['pendidikan'];
        }
        if ($filter['pekerjaan'] !== '') {
            $bagian[] = 'Pekerjaan: ' . $filter['pekerjaan'];
        }
        if ($filter['umur_min'] !== '' || $filter['umur_max'] !== '') {
            $bagian[] = 'Umur: ' . ($filter['umur_min'] !== '' ? $filter['umur_min'] : '0') . '-' . ($filter['umur_max'] !== '' ? $filter['umur_max'] : '150') . ' Th';
        }
        if ($filter['q'] !== '') {
            $bagian[] = 'Kata Kunci: "' . $filter['q'] . '"';
        }

        return ! empty($bagian) ? implode(' | ', $bagian) : 'Semua Data Penduduk Lengkap';
    }
    /**
     * Halaman utama Import Data Penduduk.
     */
    public function importForm()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses untuk mengimpor data penduduk.');
        }

        return view('admin/kependudukan/import', [
            'judul_halaman'  => 'Import Data Penduduk Standar Dukcapil',
            'hasilPratinjau' => null,
        ]);
    }

    /**
     * Mengunduh template import .xlsx asli berisi 2 lembar kerja:
     * Sheet 1: Template_Import_Penduduk (kolom teks @ agar 16 digit NIK/KK aman)
     * Sheet 2: Referensi_Standar_Dukcapil (daftar dusun & 89 jenis pekerjaan resmi)
     */
    public function unduhTemplateImport()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses untuk mengunduh template import.');
        }

        $db              = \Config\Database::connect();
        $referensi       = $this->ambilReferensiDukcapil();
        $daftarDusun     = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();
        $namaDusunContoh = $daftarDusun[0]['nama_dusun'] ?? 'Dusun Meunasah Baro';

        $headerTemplate = [
            'NIK',
            'Nomor KK',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir (dd/mm/yyyy)',
            'Golongan Darah',
            'Agama',
            'Pendidikan Dalam KK',
            'Jenis Pekerjaan',
            'Status Perkawinan',
            'Tanggal Perkawinan (dd/mm/yyyy)',
            'Status Hubungan Dalam Keluarga',
            'Kewarganegaraan',
            'Nomor Paspor',
            'Nomor KITAP/KITAS',
            'Nomor Telepon/WA',
            'NIK Ayah',
            'Nama Ayah',
            'NIK Ibu',
            'Nama Ibu',
            'Wilayah Dusun',
            'Alamat Domisili',
            'Status Dasar',
        ];

        $contohBaris = [
            [
                '1103010101850001',
                '1103010101100001',
                'Dr. H. Syarifuddin, S.Sos.',
                'Laki-Laki',
                'Aceh Timur',
                '01/01/1985',
                'O',
                'Islam',
                'Diploma IV/Strata I',
                'Pegawai Negeri Sipil (PNS)',
                'Kawin Tercatat',
                '12/05/2010',
                'Kepala Keluarga',
                'WNI',
                '',
                '',
                '081234567890',
                '1103010101550001',
                'H. Abdul Rahman',
                '1103010101600002',
                'Hj. Fatimah',
                $namaDusunContoh,
                $namaDusunContoh,
                'Hidup',
            ],
            [
                '1103014506880002',
                '1103010101100001',
                'Cut Nurhayati, S.Pd.',
                'Perempuan',
                'Idi Rayeuk',
                '05/06/1988',
                'A',
                'Islam',
                'Diploma IV/Strata I',
                'Guru',
                'Kawin Tercatat',
                '12/05/2010',
                'Istri',
                'WNI',
                '',
                '',
                '081234567891',
                '',
                'T. Iskandar',
                '',
                'Cut Aminah',
                $namaDusunContoh,
                $namaDusunContoh,
                'Hidup',
            ],
        ];

        $listDusunNama = array_map(static fn ($d) => (string) $d['nama_dusun'], $daftarDusun);
        $listJk        = $referensi['jenis_kelamin'];
        $listGolDarah  = $referensi['golongan_darah'];
        $listAgama     = $referensi['agama'];
        $listPend      = $referensi['pendidikan_kk'];
        $listKerja     = $referensi['pekerjaan'];
        $listKawin     = $referensi['status_perkawinan'];
        $listHub       = $referensi['status_hubungan'];
        $listStatus    = $referensi['status_dasar'];

        $maxBarisRef = max(
            count($listDusunNama),
            count($listJk),
            count($listGolDarah),
            count($listAgama),
            count($listPend),
            count($listKerja),
            count($listKawin),
            count($listHub),
            count($listStatus)
        );

        $barisReferensi = [];
        for ($i = 0; $i < $maxBarisRef; $i++) {
            $barisReferensi[] = [
                $listDusunNama[$i] ?? '',
                $listJk[$i] ?? '',
                $listGolDarah[$i] ?? '',
                $listAgama[$i] ?? '',
                $listPend[$i] ?? '',
                $listKerja[$i] ?? '',
                $listKawin[$i] ?? '',
                $listHub[$i] ?? '',
                $listStatus[$i] ?? '',
            ];
        }

        $excel      = new ExcelPendudukService();
        $binaryXlsx = $excel->buatBinaryXlsx([
            [
                'nama'   => 'Template_Import_Penduduk',
                'header' => $headerTemplate,
                'baris'  => $contohBaris,
            ],
            [
                'nama'     => 'Referensi_Standar_Dukcapil',
                'judul'    => 'DAFTAR REFERENSI STANDAR DUKCAPIL & WILAYAH DUSUN',
                'subjudul' => 'Gunakan penulisan standar berikut pada lembar Template_Import_Penduduk (Hapus 2 baris contoh sebelum mengisi data asli).',
                'header'   => [
                    'Wilayah Dusun Terdaftar',
                    'Jenis Kelamin',
                    'Golongan Darah',
                    'Agama',
                    'Pendidikan Dalam KK',
                    'Jenis Pekerjaan Standar Dukcapil',
                    'Status Perkawinan',
                    'Status Hubungan Keluarga',
                    'Status Dasar',
                ],
                'baris'    => $barisReferensi,
            ],
        ]);

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="Template_Import_Penduduk_Dukcapil.xlsx"')
            ->setHeader('Content-Length', (string) strlen($binaryXlsx))
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($binaryXlsx);
    }

    /**
     * Memeriksa file unggahan dan menampilkan pratinjau lengkap per kategori
     * (Siap Diimpor, Duplikat NIK, Error Validasi) sebelum klik Simpan.
     */
    public function pratinjauImport()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses untuk mengimpor data penduduk.');
        }

        $file = $this->request->getFile('file_excel');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih berkas Excel (.xlsx) atau CSV terlebih dahulu.');
        }

        $ekstensi = strtolower($file->getClientExtension());
        if (! in_array($ekstensi, ['xlsx', 'csv'], true)) {
            return redirect()->back()->with('error', 'Format berkas harus .xlsx (Excel) atau .csv.');
        }

        $excel = new ExcelPendudukService();
        try {
            $semuaBaris = $excel->bacaFileTabel($file->getTempName(), $ekstensi);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membaca berkas: ' . $e->getMessage());
        }

        if (count($semuaBaris) < 2) {
            return redirect()->back()->with('error', 'Berkas kosong atau tidak memiliki baris data di bawah judul kolom.');
        }

        $indeksHeader = null;
        $petaKolom    = [];

        foreach ($semuaBaris as $idx => $baris) {
            $kandidat = [];
            foreach ($baris as $colIdx => $namaCol) {
                $norm = $excel->normalisasiKunci((string) $namaCol);
                if ($norm === 'NIK') {
                    $kandidat['nik'] = $colIdx;
                }
                if (in_array($norm, ['NOMOR KK', 'NO KK', 'NO KARTU KELUARGA', 'NOMOR KARTU KELUARGA'], true)) {
                    $kandidat['nomor_kk'] = $colIdx;
                }
                if (in_array($norm, ['NAMA LENGKAP', 'NAMA', 'NAMA LENGKAP BESERTA GELAR'], true)) {
                    $kandidat['nama_lengkap'] = $colIdx;
                }
                if (in_array($norm, ['JENIS KELAMIN', 'JK'], true)) {
                    $kandidat['jenis_kelamin'] = $colIdx;
                }
                if ($norm === 'TEMPAT LAHIR') {
                    $kandidat['tempat_lahir'] = $colIdx;
                }
                if (str_starts_with($norm, 'TANGGAL LAHIR') || str_starts_with($norm, 'TGL LAHIR')) {
                    $kandidat['tanggal_lahir'] = $colIdx;
                }
                if (in_array($norm, ['GOLONGAN DARAH', 'GOL DARAH'], true)) {
                    $kandidat['golongan_darah'] = $colIdx;
                }
                if ($norm === 'AGAMA') {
                    $kandidat['agama'] = $colIdx;
                }
                if (in_array($norm, ['PENDIDIKAN DALAM KK', 'PENDIDIKAN'], true)) {
                    $kandidat['pendidikan_kk'] = $colIdx;
                }
                if (in_array($norm, ['JENIS PEKERJAAN', 'PEKERJAAN'], true)) {
                    $kandidat['jenis_pekerjaan'] = $colIdx;
                }
                if ($norm === 'STATUS PERKAWINAN') {
                    $kandidat['status_perkawinan'] = $colIdx;
                }
                if (str_starts_with($norm, 'TANGGAL PERKAWINAN') || str_starts_with($norm, 'TGL PERKAWINAN')) {
                    $kandidat['tanggal_perkawinan'] = $colIdx;
                }
                if (in_array($norm, ['STATUS HUBUNGAN DALAM KELUARGA', 'HUBUNGAN DALAM KELUARGA', 'HUBUNGAN KK', 'STATUS HUBUNGAN'], true)) {
                    $kandidat['status_hubungan_keluarga'] = $colIdx;
                }
                if (in_array($norm, ['KEWARGANEGARAAN', 'WN'], true)) {
                    $kandidat['kewarganegaraan'] = $colIdx;
                }
                if (in_array($norm, ['NOMOR PASPOR', 'NO PASPOR'], true)) {
                    $kandidat['no_paspor'] = $colIdx;
                }
                if (in_array($norm, ['NOMOR KITAP KITAS', 'NO KITAP', 'NOMOR KITAP'], true)) {
                    $kandidat['no_kitap'] = $colIdx;
                }
                if (str_starts_with($norm, 'NOMOR TELEPON') || str_starts_with($norm, 'NO TELEPON') || $norm === 'NO HP') {
                    $kandidat['no_telepon'] = $colIdx;
                }
                if ($norm === 'NIK AYAH') {
                    $kandidat['nik_ayah'] = $colIdx;
                }
                if (in_array($norm, ['NAMA AYAH', 'NAMA LENGKAP AYAH'], true)) {
                    $kandidat['nama_ayah'] = $colIdx;
                }
                if ($norm === 'NIK IBU') {
                    $kandidat['nik_ibu'] = $colIdx;
                }
                if (in_array($norm, ['NAMA IBU', 'NAMA LENGKAP IBU'], true)) {
                    $kandidat['nama_ibu'] = $colIdx;
                }
                if (in_array($norm, ['WILAYAH DUSUN', 'DUSUN', 'NAMA DUSUN'], true)) {
                    $kandidat['dusun'] = $colIdx;
                }
                if (in_array($norm, ['ALAMAT DOMISILI', 'ALAMAT SEKARANG', 'ALAMAT'], true)) {
                    $kandidat['alamat_sekarang'] = $colIdx;
                }
                if (in_array($norm, ['STATUS DASAR', 'STATUS'], true)) {
                    $kandidat['status_dasar'] = $colIdx;
                }
            }

            if (isset($kandidat['nik'], $kandidat['nomor_kk'], $kandidat['nama_lengkap'])) {
                $indeksHeader = $idx;
                $petaKolom    = $kandidat;
                break;
            }
        }

        if ($indeksHeader === null) {
            return redirect()->back()->with('error', 'Struktur kolom tidak sesuai template. Pastikan kolom wajib (NIK, Nomor KK, Nama Lengkap) tersedia.');
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();
        $referensi     = $this->ambilReferensiDukcapil();

        $nikDbMap  = [];
        $rowsNikDb = $db->table('penduduk')->select('nik, nama_lengkap, nomor_kk')->get()->getResultArray();
        foreach ($rowsNikDb as $r) {
            $nikDbMap[(string) $r['nik']] = $r['nama_lengkap'] . ' (KK: ' . $r['nomor_kk'] . ')';
        }

        $dusunMap  = [];
        $rowsDusun = $db->table('dusun')->get()->getResultArray();
        foreach ($rowsDusun as $d) {
            $kunciDusun            = $excel->normalisasiKunci((string) $d['nama_dusun']);
            $dusunMap[$kunciDusun] = [
                'id'   => (int) $d['id'],
                'nama' => (string) $d['nama_dusun'],
            ];
            $tanpaPrefix = trim((string) preg_replace('/^DUSUN\s+/u', '', $kunciDusun));
            if ($tanpaPrefix !== '') {
                $dusunMap[$tanpaPrefix] = [
                    'id'   => (int) $d['id'],
                    'nama' => (string) $d['nama_dusun'],
                ];
            }
        }

        $aliasJk = [
            'L'         => 'Laki-Laki',
            'LAKI LAKI' => 'Laki-Laki',
            'PRIA'      => 'Laki-Laki',
            'P'         => 'Perempuan',
            'WANITA'    => 'Perempuan',
        ];

        $aliasPendidikan = [
            'TIDAK BELUM SEKOLAH'        => 'Tidak/Belum Sekolah',
            'BELUM TAMAT SD SEDERAJAT'   => 'Belum Tamat SD/Sederajat',
            'TAMAT SD SEDERAJAT'         => 'Tamat SD/Sederajat',
            'SD'                         => 'Tamat SD/Sederajat',
            'SLTP SEDERAJAT'             => 'SLTP/Sederajat',
            'SMP'                        => 'SLTP/Sederajat',
            'SLTA SEDERAJAT'             => 'SLTA/Sederajat',
            'SMA'                        => 'SLTA/Sederajat',
            'SMK'                        => 'SLTA/Sederajat',
            'DIPLOMA I II'               => 'Diploma I/II',
            'D1'                         => 'Diploma I/II',
            'D2'                         => 'Diploma I/II',
            'AKADEMI DIPLOMA III S MUDA' => 'Akademi/Diploma III/S. Muda',
            'D3'                         => 'Akademi/Diploma III/S. Muda',
            'DIPLOMA IV STRATA I'        => 'Diploma IV/Strata I',
            'D4'                         => 'Diploma IV/Strata I',
            'S1'                         => 'Diploma IV/Strata I',
            'STRATA II'                  => 'Strata II',
            'S2'                         => 'Strata II',
            'STRATA III'                 => 'Strata III',
            'S3'                         => 'Strata III',
        ];

        $aliasPekerjaan = [
            'BELUM TIDAK BEKERJA'   => 'Belum/Tidak Bekerja',
            'TIDAK BEKERJA'         => 'Belum/Tidak Bekerja',
            'IRT'                   => 'Mengurus Rumah Tangga',
            'IBU RUMAH TANGGA'      => 'Mengurus Rumah Tangga',
            'PELAJAR MAHASISWA'     => 'Pelajar/Mahasiswa',
            'PELAJAR'               => 'Pelajar/Mahasiswa',
            'MAHASISWA'             => 'Pelajar/Mahasiswa',
            'PNS'                   => 'Pegawai Negeri Sipil (PNS)',
            'PEGAWAI NEGERI SIPIL'  => 'Pegawai Negeri Sipil (PNS)',
            'TNI'                   => 'Tentara Nasional Indonesia (TNI)',
            'POLRI'                 => 'Kepolisian RI (POLRI)',
            'PETANI PEKEBUN'        => 'Petani/Pekebun',
            'PETANI'                => 'Petani/Pekebun',
            'BURUH TANI PERKEBUNAN' => 'Buruh Tani/Perkebunan',
            'BURUH HARIAN LEPAS'    => 'Buruh Harian Lepas',
            'KARYAWAN SWASTA'       => 'Karyawan Swasta',
            'WIRASWASTA'            => 'Wiraswasta',
            'PEDAGANG'              => 'Pedagang',
            'NELAYAN PERIKANAN'     => 'Nelayan/Perikanan',
            'NELAYAN'               => 'Nelayan/Perikanan',
            'PERANGKAT DESA'        => 'Perangkat Desa',
            'KEPALA DESA'           => 'Kepala Desa',
            'KEUCHIK'               => 'Kepala Desa',
        ];

        $nikDalamFile  = [];
        $dataValidSiap = [];
        $laporanBaris  = [];
        $ringkasan     = [
            'total_dibaca'   => 0,
            'valid'          => 0,
            'duplikat'       => 0,
            'error_validasi' => 0,
        ];

        $ambilSel = static function (array $baris, string $kunci) use ($petaKolom): string {
            if (! isset($petaKolom[$kunci])) {
                return '';
            }
            return trim((string) ($baris[$petaKolom[$kunci]] ?? ''));
        };

        for ($i = $indeksHeader + 1, $total = count($semuaBaris); $i < $total; $i++) {
            $baris = $semuaBaris[$i];

            if (trim(implode('', $baris)) === '') {
                continue;
            }

            $nomorBarisExcel = $i + 1;
            $ringkasan['total_dibaca']++;

            $nikRaw     = preg_replace('/\D/', '', $ambilSel($baris, 'nik'));
            $kkRaw      = preg_replace('/\D/', '', $ambilSel($baris, 'nomor_kk'));
            $namaRaw    = $ambilSel($baris, 'nama_lengkap');
            $jkRaw      = $ambilSel($baris, 'jenis_kelamin');
            $tmpLahir   = $ambilSel($baris, 'tempat_lahir');
            $tglLahir   = $ambilSel($baris, 'tanggal_lahir');
            $golDarah   = $ambilSel($baris, 'golongan_darah');
            $agamaRaw   = $ambilSel($baris, 'agama');
            $pendRaw    = $ambilSel($baris, 'pendidikan_kk');
            $kerjaRaw   = $ambilSel($baris, 'jenis_pekerjaan');
            $kawinRaw   = $ambilSel($baris, 'status_perkawinan');
            $tglKawin   = $ambilSel($baris, 'tanggal_perkawinan');
            $hubRaw     = $ambilSel($baris, 'status_hubungan_keluarga');
            $wnRaw      = strtoupper($ambilSel($baris, 'kewarganegaraan') ?: 'WNI');
            $pasporRaw  = strtoupper($ambilSel($baris, 'no_paspor'));
            $kitapRaw   = strtoupper($ambilSel($baris, 'no_kitap'));
            $telpRaw    = preg_replace('/[^0-9+]/', '', $ambilSel($baris, 'no_telepon'));
            $nikAyahRaw = preg_replace('/\D/', '', $ambilSel($baris, 'nik_ayah'));
            $namaAyah   = $ambilSel($baris, 'nama_ayah');
            $nikIbuRaw  = preg_replace('/\D/', '', $ambilSel($baris, 'nik_ibu'));
            $namaIbu    = $ambilSel($baris, 'nama_ibu');
            $dusunRaw   = $ambilSel($baris, 'dusun');
            $alamatRaw  = $ambilSel($baris, 'alamat_sekarang');
            $statusRaw  = $ambilSel($baris, 'status_dasar') ?: 'Hidup';

            $namaFormat     = $excel->formatNamaGelar($namaRaw);
            $namaAyahFormat = $excel->formatNamaGelar($namaAyah);
            $namaIbuFormat  = $excel->formatNamaGelar($namaIbu);
            $tmpLahirFormat = $excel->formatTitleCase($tmpLahir);
            $alamatFormat   = $excel->formatTitleCase($alamatRaw);

            $daftarMasalah = [];
            $kategoriUtama = 'VALID';

            if (! preg_match('/^\d{16}$/', $nikRaw)) {
                $daftarMasalah[] = 'NIK wajib 16 digit angka (terbaca ' . strlen($nikRaw) . ' digit).';
                $kategoriUtama   = 'ERROR';
            } elseif (isset($nikDbMap[$nikRaw])) {
                $daftarMasalah[] = 'NIK sudah terdaftar di database atas nama ' . $nikDbMap[$nikRaw] . '.';
                $kategoriUtama   = 'DUPLIKAT_DB';
            } elseif (isset($nikDalamFile[$nikRaw])) {
                $daftarMasalah[] = 'NIK duplikat di dalam berkas Excel (sama dengan baris ke-' . $nikDalamFile[$nikRaw] . ').';
                $kategoriUtama   = 'DUPLIKAT_FILE';
            }

            if (! preg_match('/^\d{16}$/', $kkRaw)) {
                $daftarMasalah[] = 'Nomor KK wajib 16 digit angka (terbaca ' . strlen($kkRaw) . ' digit).';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            if ($namaFormat === '') {
                $daftarMasalah[] = 'Nama Lengkap wajib diisi.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $jkStandar = $excel->cocokkanReferensi($jkRaw, $referensi['jenis_kelamin'], $aliasJk);
            if ($jkStandar === null) {
                $daftarMasalah[] = 'Jenis Kelamin tidak valid ("' . $jkRaw . '").';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            if ($tmpLahirFormat === '') {
                $daftarMasalah[] = 'Tempat Lahir wajib diisi.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $tglLahirDb = $excel->parseTanggalKeDb($tglLahir);
            if ($tglLahirDb === null) {
                $daftarMasalah[] = 'Tanggal Lahir tidak valid ("' . $tglLahir . '", gunakan format dd/mm/yyyy).';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $golDarahStandar = $golDarah === ''
                ? 'Tidak Tahu'
                : ($excel->cocokkanReferensi($golDarah, $referensi['golongan_darah']) ?? 'Tidak Tahu');

            $agamaStandar = $agamaRaw === ''
                ? 'Islam'
                : $excel->cocokkanReferensi($agamaRaw, $referensi['agama']);
            if ($agamaStandar === null) {
                $daftarMasalah[] = 'Agama tidak sesuai standar Dukcapil ("' . $agamaRaw . '").';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $pendStandar = $excel->cocokkanReferensi($pendRaw, $referensi['pendidikan_kk'], $aliasPendidikan);
            if ($pendStandar === null) {
                $daftarMasalah[] = 'Pendidikan Dalam KK tidak sesuai standar Dukcapil ("' . $pendRaw . '").';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $kerjaStandar = $excel->cocokkanReferensi($kerjaRaw, $referensi['pekerjaan'], $aliasPekerjaan);
            if ($kerjaStandar === null) {
                $daftarMasalah[] = 'Jenis Pekerjaan tidak sesuai 89 standar Dukcapil ("' . $kerjaRaw . '").';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $kawinStandar = $excel->cocokkanReferensi($kawinRaw, $referensi['status_perkawinan'], [
                'BELUM MENIKAH' => 'Belum Kawin',
                'MENIKAH'       => 'Kawin Tercatat',
                'KAWIN'         => 'Kawin Tercatat',
            ]);
            if ($kawinStandar === null) {
                $daftarMasalah[] = 'Status Perkawinan tidak sesuai standar Dukcapil ("' . $kawinRaw . '").';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $tglKawinDb = $excel->parseTanggalKeDb($tglKawin);
            if ($tglKawin !== '' && $tglKawin !== '-' && $tglKawinDb === null) {
                $daftarMasalah[] = 'Format Tanggal Perkawinan tidak valid ("' . $tglKawin . '").';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $hubStandar = $excel->cocokkanReferensi($hubRaw, $referensi['status_hubungan'], [
                'KK'       => 'Kepala Keluarga',
                'ISTRI'    => 'Istri',
                'SUAMI'    => 'Suami',
                'ANAK'     => 'Anak',
                'ORANGTUA' => 'Orang Tua',
            ]);
            if ($hubStandar === null) {
                $daftarMasalah[] = 'Hubungan Dalam Keluarga tidak valid ("' . $hubRaw . '").';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            if (! in_array($wnRaw, ['WNI', 'WNA'], true)) {
                $daftarMasalah[] = 'Kewarganegaraan harus WNI atau WNA.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            if ($nikAyahRaw !== '' && ! preg_match('/^\d{16}$/', $nikAyahRaw)) {
                $daftarMasalah[] = 'NIK Ayah jika diisi wajib 16 digit angka.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }
            if ($namaAyahFormat === '') {
                $daftarMasalah[] = 'Nama Lengkap Ayah wajib diisi.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            if ($nikIbuRaw !== '' && ! preg_match('/^\d{16}$/', $nikIbuRaw)) {
                $daftarMasalah[] = 'NIK Ibu jika diisi wajib 16 digit angka.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }
            if ($namaIbuFormat === '') {
                $daftarMasalah[] = 'Nama Lengkap Ibu wajib diisi.';
                if ($kategoriUtama === 'VALID') {
                    $kategoriUtama = 'ERROR';
                }
            }

            $idDusunTerpilih   = null;
            $namaDusunTerpilih = '';
            $kunciDusunInput   = $excel->normalisasiKunci($dusunRaw);
            if ($terkunciDusun) {
                $idDusunTerpilih = (int) $terkunciDusun;
                foreach ($dusunMap as $dm) {
                    if ($dm['id'] === $idDusunTerpilih) {
                        $namaDusunTerpilih = $dm['nama'];
                        break;
                    }
                }
                if ($kunciDusunInput !== '' && isset($dusunMap[$kunciDusunInput]) && $dusunMap[$kunciDusunInput]['id'] !== $idDusunTerpilih) {
                    $daftarMasalah[] = 'Wilayah Dusun di luar hak akses akun Anda (' . $dusunRaw . ').';
                    if ($kategoriUtama === 'VALID') {
                        $kategoriUtama = 'ERROR';
                    }
                }
            } else {
                if ($kunciDusunInput !== '' && isset($dusunMap[$kunciDusunInput])) {
                    $idDusunTerpilih   = $dusunMap[$kunciDusunInput]['id'];
                    $namaDusunTerpilih = $dusunMap[$kunciDusunInput]['nama'];
                } else {
                    $daftarMasalah[] = 'Wilayah Dusun tidak ditemukan di master dusun ("' . $dusunRaw . '").';
                    if ($kategoriUtama === 'VALID') {
                        $kategoriUtama = 'ERROR';
                    }
                }
            }

            $statusStandar = $excel->cocokkanReferensi($statusRaw, $referensi['status_dasar']) ?? 'Hidup';

            if (preg_match('/^\d{16}$/', $nikRaw) && ! isset($nikDalamFile[$nikRaw])) {
                $nikDalamFile[$nikRaw] = $nomorBarisExcel;
            }

            if (empty($daftarMasalah)) {
                $ringkasan['valid']++;
                $dataValidSiap[] = [
                    'nik'                      => $nikRaw,
                    'nomor_kk'                 => $kkRaw,
                    'nama_lengkap'             => $namaFormat,
                    'jenis_kelamin'            => $jkStandar,
                    'tempat_lahir'             => $tmpLahirFormat,
                    'tanggal_lahir'            => $tglLahirDb,
                    'golongan_darah'           => $golDarahStandar,
                    'agama'                    => $agamaStandar,
                    'pendidikan_kk'            => $pendStandar,
                    'jenis_pekerjaan'          => $kerjaStandar,
                    'status_perkawinan'        => $kawinStandar,
                    'tanggal_perkawinan'       => $tglKawinDb,
                    'status_hubungan_keluarga' => $hubStandar,
                    'kewarganegaraan'          => $wnRaw,
                    'no_paspor'                => $pasporRaw !== '' ? $pasporRaw : null,
                    'no_kitap'                 => $kitapRaw !== '' ? $kitapRaw : null,
                    'no_telepon'               => $telpRaw !== '' ? $telpRaw : null,
                    'nik_ayah'                 => $nikAyahRaw !== '' ? $nikAyahRaw : null,
                    'nama_ayah'                => $namaAyahFormat,
                    'nik_ibu'                  => $nikIbuRaw !== '' ? $nikIbuRaw : null,
                    'nama_ibu'                 => $namaIbuFormat,
                    'id_dusun'                 => $idDusunTerpilih,
                    'alamat_sekarang'          => $alamatFormat !== '' ? $alamatFormat : $namaDusunTerpilih,
                    'status_dasar'             => $statusStandar,
                ];

                $laporanBaris[] = [
                    'baris'      => $nomorBarisExcel,
                    'nik'        => $nikRaw,
                    'nomor_kk'   => $kkRaw,
                    'nama'       => $namaFormat,
                    'jk'         => $jkStandar,
                    'pekerjaan'  => $kerjaStandar,
                    'dusun'      => $namaDusunTerpilih,
                    'status'     => 'VALID',
                    'kategori'   => 'Siap Diimpor',
                    'keterangan' => 'Lolos seluruh validasi standar Dukcapil & anti-duplikat NIK.',
                ];
            } else {
                if (str_starts_with($kategoriUtama, 'DUPLIKAT')) {
                    $ringkasan['duplikat']++;
                    $labelKategori = $kategoriUtama === 'DUPLIKAT_DB' ? 'Duplikat NIK (Database)' : 'Duplikat NIK (Dalam File)';
                } else {
                    $ringkasan['error_validasi']++;
                    $labelKategori = 'Error Validasi Data';
                }

                $laporanBaris[] = [
                    'baris'      => $nomorBarisExcel,
                    'nik'        => $nikRaw !== '' ? $nikRaw : '(Kosong)',
                    'nomor_kk'   => $kkRaw !== '' ? $kkRaw : '(Kosong)',
                    'nama'       => $namaFormat !== '' ? $namaFormat : '(Kosong)',
                    'jk'         => $jkStandar ?? $jkRaw,
                    'pekerjaan'  => $kerjaStandar ?? $kerjaRaw,
                    'dusun'      => $namaDusunTerpilih !== '' ? $namaDusunTerpilih : $dusunRaw,
                    'status'     => 'DILEWATI',
                    'kategori'   => $labelKategori,
                    'keterangan' => implode(' ', $daftarMasalah),
                ];
            }
        }

        $tokenImport = bin2hex(random_bytes(16));
        session()->set('import_penduduk_payload_' . $tokenImport, $dataValidSiap);

        return view('admin/kependudukan/import', [
            'judul_halaman'  => 'Pratinjau Hasil Validasi Import Penduduk',
            'hasilPratinjau' => [
                'token'     => $tokenImport,
                'namaFile'  => $file->getClientName(),
                'ringkasan' => $ringkasan,
                'baris'     => $laporanBaris,
            ],
        ]);
    }

    /**
     * Menyimpan seluruh baris valid hasil pratinjau ke database dan otomatis
     * melewati baris yang duplikat atau error.
     */
    public function simpanImport()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('error', 'Anda tidak memiliki hak akses untuk menyimpan hasil import.');
        }

        $token     = trim((string) $this->request->getPost('token_import'));
        $kunciSesi = 'import_penduduk_payload_' . $token;
        $dataValid = session()->get($kunciSesi);

        if (! is_array($dataValid) || empty($dataValid)) {
            return redirect()->to(site_url('admin/kependudukan/penduduk/import'))->with('error', 'Sesi pratinjau import tidak ditemukan atau tidak ada data valid yang dapat disimpan.');
        }

        session()->remove($kunciSesi);

        $db             = \Config\Database::connect();
        $kolomPenduduk  = $db->getFieldNames('penduduk');
        $sekarang       = date('Y-m-d H:i:s');
        $berhasilSimpan = 0;
        $dilewatiGanda  = 0;

        $db->transBegin();

        try {
            foreach ($dataValid as $item) {
                $sudahAda = $db->table('penduduk')->where('nik', $item['nik'])->countAllResults() > 0;
                if ($sudahAda) {
                    $dilewatiGanda++;
                    continue;
                }

                $this->sinkronKartuKeluarga($item);

                $item['created_at'] = $sekarang;
                $item['updated_at'] = $sekarang;
                $dataInsertBersih   = array_intersect_key($item, array_flip($kolomPenduduk));

                $db->table('penduduk')->insert($dataInsertBersih);
                $berhasilSimpan++;
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to(site_url('admin/kependudukan/penduduk/import'))->with('error', 'Terjadi kegagalan transaksi database saat menyimpan data import.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('admin/kependudukan/penduduk/import'))->with('error', 'Gagal menyimpan hasil import: ' . $e->getMessage());
        }

        $pesanSukses = 'Import selesai: ' . number_format($berhasilSimpan, 0, ',', '.') . ' data penduduk berhasil disimpan sesuai standar Dukcapil.';
        if ($dilewatiGanda > 0) {
            $pesanSukses .= ' (' . $dilewatiGanda . ' data duplikat NIK otomatis dilewati.)';
        }

        return redirect()->to(site_url('admin/kependudukan/penduduk'))->with('sukses', $pesanSukses);
    }

    /**
     * Mengambil parameter filter aktif dari URL query string.
     */
    private function ambilParameterFilter(): array
    {
        $terkunciDusun = filter_dusun_aktif();
        $statusParam   = $this->request->getGet('status');
        $statusNilai   = ($statusParam === null || trim((string) $statusParam) === '')
            ? 'HIDUP'
            : strtoupper(trim((string) $statusParam));

        $filter = [
            'q'             => trim((string) $this->request->getGet('q')),
            'dusun'         => $terkunciDusun ? (string) $terkunciDusun : trim((string) $this->request->getGet('dusun')),
            'status'        => $statusNilai,
            'jenis_kelamin' => trim((string) $this->request->getGet('jenis_kelamin')),
            'hubungan'      => trim((string) $this->request->getGet('hubungan')),
            'perkawinan'    => trim((string) $this->request->getGet('perkawinan')),
            'pendidikan'    => trim((string) $this->request->getGet('pendidikan')),
            'pekerjaan'     => trim((string) $this->request->getGet('pekerjaan')),
            'umur_min'      => trim((string) $this->request->getGet('umur_min')),
            'umur_max'      => trim((string) $this->request->getGet('umur_max')),
        ];

        return [
            'filter'        => $filter,
            'terkunciDusun' => $terkunciDusun,
        ];
    }

    /**
     * Menerapkan seluruh kriteria filter pada Model atau Query Builder.
     */
    private function terapkanKondisiFilter($builder, array $filter): void
    {
        if ($filter['q'] !== '') {
            $kataKunci = $filter['q'];
            $builder->groupStart()
                ->like('penduduk.nik', $kataKunci)
                ->orLike('penduduk.nomor_kk', $kataKunci)
                ->orLike('penduduk.nama_lengkap', $kataKunci)
                ->orLike('penduduk.nama_ayah', $kataKunci)
                ->orLike('penduduk.nama_ibu', $kataKunci)
                ->orLike('penduduk.alamat_sekarang', $kataKunci)
                ->groupEnd();
        }

        if ($filter['dusun'] !== '') {
            $builder->where('penduduk.id_dusun', (int) $filter['dusun']);
        }

        if ($filter['status'] !== '' && $filter['status'] !== 'SEMUA') {
            $builder->where('UPPER(penduduk.status_dasar)', $filter['status']);
        }

        if ($filter['jenis_kelamin'] !== '') {
            $builder->where('UPPER(penduduk.jenis_kelamin)', mb_strtoupper($filter['jenis_kelamin'], 'UTF-8'));
        }

        if ($filter['hubungan'] !== '') {
            $builder->where('UPPER(penduduk.status_hubungan_keluarga)', mb_strtoupper($filter['hubungan'], 'UTF-8'));
        }

        if ($filter['perkawinan'] !== '') {
            $builder->where('UPPER(penduduk.status_perkawinan)', mb_strtoupper($filter['perkawinan'], 'UTF-8'));
        }

        if ($filter['pendidikan'] !== '') {
            $builder->where('UPPER(penduduk.pendidikan_kk)', mb_strtoupper($filter['pendidikan'], 'UTF-8'));
        }

        if ($filter['pekerjaan'] !== '') {
            $builder->where('UPPER(penduduk.jenis_pekerjaan)', mb_strtoupper($filter['pekerjaan'], 'UTF-8'));
        }

        if ($filter['umur_min'] !== '' && is_numeric($filter['umur_min'])) {
            $builder->where('TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) >=', (int) $filter['umur_min']);
        }

        if ($filter['umur_max'] !== '' && is_numeric($filter['umur_max'])) {
            $builder->where('TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) <=', (int) $filter['umur_max']);
        }
    }

    /**
     * Sinkronisasi otomatis tabel kartu_keluarga saat tambah, ubah, atau import penduduk.
     */
    private function sinkronKartuKeluarga(array $item): void
    {
        $db = \Config\Database::connect();
        if (! $db->tableExists('kartu_keluarga')) {
            return;
        }

        $kolomKk  = $db->getFieldNames('kartu_keluarga');
        $sekarang = date('Y-m-d H:i:s');
        $kkAda    = $db->table('kartu_keluarga')->where('nomor_kk', $item['nomor_kk'])->get()->getRowArray();
        $isKepala = mb_strtoupper((string) ($item['status_hubungan_keluarga'] ?? ''), 'UTF-8') === 'KEPALA KELUARGA';

        if (! $kkAda) {
            $dataKkBaru = [
                'nomor_kk'   => $item['nomor_kk'],
                'id_dusun'   => $item['id_dusun'] ?? null,
                'alamat'     => $item['alamat_sekarang'] ?? '',
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
            if ($isKepala) {
                $dataKkBaru['kepala_keluarga_nik']  = $item['nik'];
                $dataKkBaru['kepala_keluarga_nama'] = $item['nama_lengkap'];
            }
            $db->table('kartu_keluarga')->insert(array_intersect_key($dataKkBaru, array_flip($kolomKk)));
        } elseif ($isKepala) {
            $updateKk = [
                'kepala_keluarga_nik'  => $item['nik'],
                'kepala_keluarga_nama' => $item['nama_lengkap'],
                'id_dusun'             => $item['id_dusun'] ?? $kkAda['id_dusun'],
                'alamat'               => $item['alamat_sekarang'] ?? $kkAda['alamat'],
                'updated_at'           => $sekarang,
            ];
            $db->table('kartu_keluarga')->where('nomor_kk', $item['nomor_kk'])->update(array_intersect_key($updateKk, array_flip($kolomKk)));
        }
    }

    /**
     * Konversi tanggal format dd/mm/yyyy atau yyyy-mm-dd ke format database Y-m-d.
     */
    private function konversiTanggalFormKeDb(string $tanggal): ?string
    {
        $bersih = trim($tanggal);
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $bersih, $m)) {
            $hari  = (int) $m[1];
            $bulan = (int) $m[2];
            $tahun = (int) $m[3];
            return checkdate($bulan, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari) : null;
        }
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $bersih, $m)) {
            $tahun = (int) $m[1];
            $bulan = (int) $m[2];
            $hari  = (int) $m[3];
            return checkdate($bulan, $hari, $tahun) ? sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari) : null;
        }
        return null;
    }

    /**
     * Menyediakan daftar referensi baku administrasi kependudukan
     * beserta pengelompokan 89 jenis pekerjaan standar Dukcapil.
     */
    private function ambilReferensiDukcapil(): array
    {
        $sektorUmum = [
            'Belum/Tidak Bekerja',
            'Mengurus Rumah Tangga',
            'Pelajar/Mahasiswa',
            'Pensiunan',
            'Wiraswasta',
            'Pedagang',
            'Perdagangan',
            'Lainnya',
        ];

        $sektorAparaturNegara = [
            'Pegawai Negeri Sipil (PNS)',
            'Tentara Nasional Indonesia (TNI)',
            'Kepolisian RI (POLRI)',
            'Perangkat Desa',
            'Kepala Desa',
            'Presiden',
            'Wakil Presiden',
            'Anggota Kabinet/Kementerian',
            'Duta Besar',
            'Anggota DPR-RI',
            'Anggota DPD',
            'Anggota BPK',
            'Anggota Mahkamah Konstitusi',
            'Gubernur',
            'Wakil Gubernur',
            'Bupati',
            'Wakil Bupati',
            'Walikota',
            'Wakil Walikota',
            'Anggota DPRD Provinsi',
            'Anggota DPRD Kabupaten/Kota',
        ];

        $sektorPertanianIndustri = [
            'Petani/Pekebun',
            'Peternak',
            'Nelayan/Perikanan',
            'Buruh Tani/Perkebunan',
            'Buruh Nelayan/Perikanan',
            'Buruh Peternakan',
            'Buruh Harian Lepas',
            'Industri',
            'Konstruksi',
            'Transportasi',
        ];

        $sektorKaryawanKeahlian = [
            'Karyawan Swasta',
            'Karyawan BUMN',
            'Karyawan BUMD',
            'Karyawan Honorer',
            'Pembantu Rumah Tangga',
            'Tukang Cukur',
            'Tukang Listrik',
            'Tukang Batu',
            'Tukang Kayu',
            'Tukang Sol Sepatu',
            'Tukang Las/Pandai Besi',
            'Tukang Jahit',
            'Tukang Gigi',
            'Mekanik',
            'Sopir',
            'Pelaut',
            'Pilot',
            'Juru Masak',
        ];

        $sektorPendidikanKesehatan = [
            'Dosen',
            'Guru',
            'Peneliti',
            'Dokter',
            'Bidan',
            'Perawat',
            'Apoteker',
            'Psikiater/Psikolog',
            'Tabib',
            'Paraji',
            'Paranormal',
        ];

        $sektorProfesiMediaAgama = [
            'Pengacara',
            'Notaris',
            'Arsitek',
            'Akuntan',
            'Konsultan',
            'Pialang',
            'Penterjemah',
            'Wartawan',
            'Penyiar Televisi',
            'Penyiar Radio',
            'Promotor Acara',
            'Seniman',
            'Penata Rias',
            'Penata Busana',
            'Penata Rambut',
            'Perancang Busana',
            'Imam Masjid',
            'Ustadz/Mubaligh',
            'Pendeta',
            'Pastor',
            'Biarawati',
        ];

        return [
            'jenis_kelamin' => [
                'Laki-Laki',
                'Perempuan',
            ],
            'golongan_darah' => [
                'A',
                'B',
                'AB',
                'O',
                'A+',
                'A-',
                'B+',
                'B-',
                'AB+',
                'AB-',
                'O+',
                'O-',
                'Tidak Tahu',
            ],
            'agama' => [
                'Islam',
                'Kristen',
                'Katolik',
                'Hindu',
                'Buddha',
                'Khonghucu',
                'Kepercayaan Terhadap Tuhan YME',
            ],
            'pendidikan_kk' => [
                'Tidak/Belum Sekolah',
                'Belum Tamat SD/Sederajat',
                'Tamat SD/Sederajat',
                'SLTP/Sederajat',
                'SLTA/Sederajat',
                'Diploma I/II',
                'Akademi/Diploma III/S. Muda',
                'Diploma IV/Strata I',
                'Strata II',
                'Strata III',
            ],
            'status_perkawinan' => [
                'Belum Kawin',
                'Kawin Tercatat',
                'Kawin Belum Tercatat',
                'Cerai Hidup',
                'Cerai Mati',
            ],
            'status_hubungan' => [
                'Kepala Keluarga',
                'Suami',
                'Istri',
                'Anak',
                'Menantu',
                'Cucu',
                'Orang Tua',
                'Mertua',
                'Famili Lain',
                'Pembantu',
                'Lainnya',
            ],
            'status_dasar' => [
                'Hidup',
                'Pindah',
                'Mati',
                'Hilang',
            ],
            'pekerjaan' => array_merge(
                $sektorUmum,
                $sektorAparaturNegara,
                $sektorPertanianIndustri,
                $sektorKaryawanKeahlian,
                $sektorPendidikanKesehatan,
                $sektorProfesiMediaAgama
            ),
        ];
    }
/**
     * Mencatat riwayat mutasi otomatis apabila status_dasar diubah langsung dari modul Data Penduduk.
     */
    private function catatMutasiOtomatisDariPenduduk($db, array $dataWarga, string $statusLama, string $statusBaru, ?string $tanggalMutasi = null): void
    {
        $lama = mb_strtoupper(trim($statusLama), 'UTF-8');
        $baru = mb_strtoupper(trim($statusBaru), 'UTF-8');

        if ($lama !== 'HIDUP' || ! in_array($baru, ['MATI', 'PINDAH', 'HILANG'], true)) {
            return;
        }

        $this->pastikanTabelMutasi($db);

        $tglMutasi = ($tanggalMutasi !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMutasi))
            ? $tanggalMutasi
            : date('Y-m-d');

        $sudahAda = $db->table('mutasi_penduduk')
            ->where('nik', (string) ($dataWarga['nik'] ?? ''))
            ->where('jenis_mutasi', $baru)
            ->where('tanggal_mutasi', $tglMutasi)
            ->countAllResults();

        if ($sudahAda > 0) {
            return;
        }

        $sekarang     = date('Y-m-d H:i:s');
        $idOperator   = (int) (session()->get('admin_id') ?? 0);
        $hubunganAsal = trim((string) ($dataWarga['status_hubungan_keluarga'] ?? ''));
        $nikPengganti = $this->prosesSuksesiKepalaKeluarga($db, $dataWarga, $baru, $sekarang);

        $keteranganTambahan = 'Perubahan status dasar melalui modul Data Penduduk';
        if ($nikPengganti !== null) {
            $keteranganTambahan .= ' (Status Kepala Keluarga otomatis dialihkan ke Istri)';
        }

        $db->table('mutasi_penduduk')->insert([
            'id_penduduk'          => ! empty($dataWarga['id']) ? (int) $dataWarga['id'] : null,
            'nik'                  => (string) ($dataWarga['nik'] ?? ''),
            'nomor_kk'             => (string) ($dataWarga['nomor_kk'] ?? ''),
            'nama_lengkap'         => (string) ($dataWarga['nama_lengkap'] ?? ''),
            'jenis_kelamin'        => (string) ($dataWarga['jenis_kelamin'] ?? ''),
            'id_dusun'             => ! empty($dataWarga['id_dusun']) ? (int) $dataWarga['id_dusun'] : null,
            'status_hubungan_asal' => $hubunganAsal !== '' ? $hubunganAsal : null,
            'nik_pengganti_kk'     => $nikPengganti,
            'jenis_mutasi'         => $baru,
            'tanggal_mutasi'       => $tglMutasi,
            'nomor_surat'          => null,
            'daerah_asal_tujuan'   => null,
            'alasan_keterangan'    => $keteranganTambahan,
            'dibuat_oleh'          => $idOperator > 0 ? $idOperator : null,
            'created_at'           => $sekarang,
            'updated_at'           => $sekarang,
        ]);
    }
    /**
     * Memastikan tabel mutasi_penduduk tersedia di database.
     */
private function pastikanTabelMutasi($db): void
    {
        if (! $db->tableExists('mutasi_penduduk')) {
            $db->query("
                CREATE TABLE IF NOT EXISTS `mutasi_penduduk` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `id_penduduk` INT UNSIGNED NULL,
                    `nik` VARCHAR(16) NOT NULL,
                    `nomor_kk` VARCHAR(16) NOT NULL,
                    `nama_lengkap` VARCHAR(150) NOT NULL,
                    `jenis_kelamin` VARCHAR(20) NOT NULL,
                    `id_dusun` INT UNSIGNED NULL,
                    `status_hubungan_asal` VARCHAR(50) NULL,
                    `nik_pengganti_kk` VARCHAR(16) NULL,
                    `jenis_mutasi` VARCHAR(20) NOT NULL,
                    `tanggal_mutasi` DATE NOT NULL,
                    `nomor_surat` VARCHAR(100) NULL,
                    `daerah_asal_tujuan` VARCHAR(200) NULL,
                    `alasan_keterangan` TEXT NULL,
                    `dibuat_oleh` INT UNSIGNED NULL,
                    `created_at` DATETIME NULL,
                    `updated_at` DATETIME NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_mutasi_nik` (`nik`),
                    KEY `idx_mutasi_jenis` (`jenis_mutasi`),
                    KEY `idx_mutasi_tanggal` (`tanggal_mutasi`),
                    KEY `idx_mutasi_dusun` (`id_dusun`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            return;
        }

        $kolomAda = $db->getFieldNames('mutasi_penduduk');
        if (! in_array('status_hubungan_asal', $kolomAda, true)) {
            $db->query("ALTER TABLE `mutasi_penduduk` ADD COLUMN `status_hubungan_asal` VARCHAR(50) NULL AFTER `id_dusun`");
        }
        if (! in_array('nik_pengganti_kk', $kolomAda, true)) {
            $db->query("ALTER TABLE `mutasi_penduduk` ADD COLUMN `nik_pengganti_kk` VARCHAR(16) NULL AFTER `status_hubungan_asal`");
        }
    }
/**
     * Mengalihkan status Kepala Keluarga ke Istri aktif dalam Nomor KK yang sama saat Kepala Keluarga dimutasi keluar,
     * serta memperbarui status Kartu Keluarga. Mengembalikan NIK Istri pengganti jika terjadi peralihan.
     */
    private function prosesSuksesiKepalaKeluarga($db, array $wargaKeluar, string $jenisMutasi, string $sekarang): ?string
    {
        $nomorKk = trim((string) ($wargaKeluar['nomor_kk'] ?? ''));
        if ($nomorKk === '') {
            return null;
        }

        $nikPengganti = null;
        $hubunganAsal = mb_strtoupper(trim((string) ($wargaKeluar['status_hubungan_keluarga'] ?? '')), 'UTF-8');

        // Jika yang dimutasi keluar adalah Kepala Keluarga, alihkan status Kepala Keluarga ke Istri aktif di KK yang sama
        if ($hubunganAsal === 'KEPALA KELUARGA') {
            $istriAktif = $db->table('penduduk')
                ->where('nomor_kk', $nomorKk)
                ->where('id !=', (int) ($wargaKeluar['id'] ?? 0))
                ->where('UPPER(status_dasar)', 'HIDUP')
                ->where('UPPER(status_hubungan_keluarga)', 'ISTRI')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            if ($istriAktif) {
                $db->table('penduduk')
                    ->where('id', (int) $istriAktif['id'])
                    ->update([
                        'status_hubungan_keluarga' => 'Kepala Keluarga',
                        'updated_at'               => $sekarang,
                    ]);

                $nikPengganti = (string) $istriAktif['nik'];

                $istriSebagaiKk = array_merge($istriAktif, [
                    'status_hubungan_keluarga' => 'Kepala Keluarga',
                    'status_dasar'             => 'Hidup',
                ]);
                $this->sinkronKartuKeluarga($istriSebagaiKk);
            }
        }

        // Perbarui status Kartu Keluarga apabila seluruh anggota KK sudah tidak aktif
        if ($db->tableExists('kartu_keluarga')) {
            $sisaAktif = $db->table('penduduk')
                ->where('nomor_kk', $nomorKk)
                ->where('UPPER(status_dasar)', 'HIDUP')
                ->countAllResults();

            $kolomKk = $db->getFieldNames('kartu_keluarga');
            if ($sisaAktif === 0 && in_array('status_kk', $kolomKk, true)) {
                $db->table('kartu_keluarga')
                    ->where('nomor_kk', $nomorKk)
                    ->update([
                        'status_kk'  => $jenisMutasi === 'PINDAH' ? 'PINDAH' : 'NONAKTIF',
                        'updated_at' => $sekarang,
                    ]);
            }
        }

        return $nikPengganti;
    }
    /**
     * Halaman utama Riwayat Mutasi Penduduk beserta statistik, filter lipat, dan pagination.
     */
    public function mutasi()
    {
        // Ganti baris: if (! punya_akses('penduduk', 'lihat')) {
        if (! punya_akses('mutasi', 'lihat') && ! punya_akses('penduduk', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Mutasi Penduduk.');
        }

        $db            = \Config\Database::connect();
        $this->pastikanTabelMutasi($db);

        $terkunciDusun = filter_dusun_aktif();
        $pilihanLimit  = [10, 30, 100, 500];
        $perPageReq    = (int) ($this->request->getGet('per_page') ?? 30);
        $perPage       = in_array($perPageReq, $pilihanLimit, true) ? $perPageReq : 30;

        $hasilQuery     = $this->bangunQueryMutasi();
        $filter         = $hasilQuery['filter'];
        $builder        = $hasilQuery['builder'];
        $halamanSaatIni = max(1, (int) ($this->request->getGet('page_mutasi') ?? 1));
        $offset         = ($halamanSaatIni - 1) * $perPage;

        $totalBaris   = (clone $builder)->countAllResults(false);
        $daftarMutasi = $builder
            ->orderBy('mutasi_penduduk.tanggal_mutasi', 'DESC')
            ->orderBy('mutasi_penduduk.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $pager = service('pager');
        $pager->store('mutasi', $halamanSaatIni, $perPage, $totalBaris);

        // Statistik mutasi tahun berjalan
        $tahunIni    = date('Y');
        $statBuilder = $db->table('mutasi_penduduk')->where('YEAR(tanggal_mutasi)', $tahunIni);
        if ($terkunciDusun) {
            $statBuilder->where('id_dusun', (int) $terkunciDusun);
        }

        $stat = [
            'tahun'  => $tahunIni,
            'lahir'  => (clone $statBuilder)->where('jenis_mutasi', 'LAHIR')->countAllResults(),
            'datang' => (clone $statBuilder)->where('jenis_mutasi', 'DATANG')->countAllResults(),
            'pindah' => (clone $statBuilder)->where('jenis_mutasi', 'PINDAH')->countAllResults(),
            'mati'   => (clone $statBuilder)->where('jenis_mutasi', 'MATI')->countAllResults(),
        ];

        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/mutasi', [
            'judul_halaman' => 'Mutasi Penduduk',
            'daftarMutasi'  => $daftarMutasi,
            'pager'         => $pager,
            'perPage'       => $perPage,
            'pilihanLimit'  => $pilihanLimit,
            'filter'        => $filter,
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'statistik'     => $stat,
        ]);
    }

    /**
     * Menyusun query dasar mutasi penduduk sesuai filter aktif tanpa pagination.
     */
    private function bangunQueryMutasi(): array
    {
        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();

        $filter = [
            'q'            => trim((string) $this->request->getGet('q')),
            'dusun'        => $terkunciDusun ? (string) $terkunciDusun : trim((string) $this->request->getGet('dusun')),
            'jenis_mutasi' => strtoupper(trim((string) $this->request->getGet('jenis_mutasi'))),
            'tgl_dari'     => trim((string) $this->request->getGet('tgl_dari')),
            'tgl_sampai'   => trim((string) $this->request->getGet('tgl_sampai')),
        ];

        $builder = $db->table('mutasi_penduduk')
            ->select('mutasi_penduduk.*, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = mutasi_penduduk.id_dusun', 'left');

        if ($filter['q'] !== '') {
            $q = $filter['q'];
            $builder->groupStart()
                ->like('mutasi_penduduk.nik', $q)
                ->orLike('mutasi_penduduk.nomor_kk', $q)
                ->orLike('mutasi_penduduk.nama_lengkap', $q)
                ->orLike('mutasi_penduduk.nomor_surat', $q)
                ->orLike('mutasi_penduduk.daerah_asal_tujuan', $q)
                ->groupEnd();
        }

        if ($filter['dusun'] !== '') {
            $builder->where('mutasi_penduduk.id_dusun', (int) $filter['dusun']);
        }

        if ($filter['jenis_mutasi'] !== '') {
            $builder->where('mutasi_penduduk.jenis_mutasi', $filter['jenis_mutasi']);
        }

        if ($filter['tgl_dari'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter['tgl_dari'])) {
            $builder->where('mutasi_penduduk.tanggal_mutasi >=', $filter['tgl_dari']);
        }

        if ($filter['tgl_sampai'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter['tgl_sampai'])) {
            $builder->where('mutasi_penduduk.tanggal_mutasi <=', $filter['tgl_sampai']);
        }

        return [
            'builder' => $builder,
            'filter'  => $filter,
        ];
    }

    /**
     * Endpoint AJAX pencarian cepat penduduk aktif untuk pencatatan mutasi keluar/meninggal/hilang.
     */
    public function cariWargaMutasi()
    {
        // Ganti baris: if (! punya_akses('penduduk', 'lihat')) {
        if (! punya_akses('mutasi', 'lihat') && ! punya_akses('penduduk', 'lihat')) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $q             = trim((string) $this->request->getGet('q'));
        $terkunciDusun = filter_dusun_aktif();

        if (mb_strlen($q, 'UTF-8') < 2) {
            return $this->response->setJSON(['hasil' => []]);
        }

        $db      = \Config\Database::connect();
        $builder = $db->table('penduduk')
            ->select('penduduk.id, penduduk.nik, penduduk.nomor_kk, penduduk.nama_lengkap, penduduk.jenis_kelamin, penduduk.tempat_lahir, penduduk.tanggal_lahir, penduduk.id_dusun, penduduk.alamat_sekarang, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->where('UPPER(penduduk.status_dasar)', 'HIDUP')
            ->groupStart()
                ->like('penduduk.nik', $q)
                ->orLike('penduduk.nomor_kk', $q)
                ->orLike('penduduk.nama_lengkap', $q)
            ->groupEnd();

        if ($terkunciDusun) {
            $builder->where('penduduk.id_dusun', (int) $terkunciDusun);
        }

        $hasil = $builder->orderBy('penduduk.nama_lengkap', 'ASC')->limit(15)->get()->getResultArray();

        return $this->response->setJSON(['hasil' => $hasil]);
    }

    /**
     * Halaman form pencatatan peristiwa mutasi penduduk.
     */
    public function tambahMutasi()
    {
        // Ganti baris: if (! punya_akses('penduduk', 'tambah')) {
        if (! punya_akses('mutasi', 'tambah') && ! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Anda tidak memiliki hak akses mencatat mutasi penduduk.');
        }

        $db            = \Config\Database::connect();
        $this->pastikanTabelMutasi($db);

        $daftarDusun   = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();
        $terkunciDusun = filter_dusun_aktif();

        return view('admin/kependudukan/form_mutasi', [
            'judul_halaman' => 'Catat Peristiwa Mutasi Penduduk',
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'referensi'     => $this->ambilReferensiDukcapil(),
        ]);
    }

/**
     * Menyimpan peristiwa mutasi dan menyinkronkan status pada tabel penduduk & kartu_keluarga.
     */
    public function simpanMutasi()
    {
        if (! punya_akses('mutasi', 'tambah') && ! punya_akses('penduduk', 'tambah')) {
            return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Anda tidak memiliki hak akses menyimpan mutasi penduduk.');
        }

        $db            = \Config\Database::connect();
        $this->pastikanTabelMutasi($db);

        $excel         = new ExcelPendudukService();
        $terkunciDusun = filter_dusun_aktif();
        $jenisMutasi   = strtoupper(trim((string) $this->request->getPost('jenis_mutasi')));

        if (! in_array($jenisMutasi, ['LAHIR', 'DATANG', 'PINDAH', 'MATI', 'HILANG'], true)) {
            return redirect()->back()->withInput()->with('error', 'Jenis peristiwa mutasi tidak valid.');
        }

        $tglMutasiDb = $this->konversiTanggalFormKeDb((string) $this->request->getPost('tanggal_mutasi'));
        if ($tglMutasiDb === null) {
            return redirect()->back()->withInput()->with('error', 'Format Tanggal Peristiwa Mutasi wajib dd/mm/yyyy yang valid.');
        }

        $nomorSurat   = strtoupper(trim((string) $this->request->getPost('nomor_surat')));
        $daerahAsal   = $excel->formatTitleCase((string) $this->request->getPost('daerah_asal_tujuan'));
        $keterangan   = trim((string) $this->request->getPost('alasan_keterangan'));
        $sekarang     = date('Y-m-d H:i:s');
        $idOperator   = (int) (session()->get('admin_id') ?? 0);

        $db->transBegin();

        try {
            if (in_array($jenisMutasi, ['PINDAH', 'MATI', 'HILANG'], true)) {
                $nik = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nik_terdaftar'));
                if (! preg_match('/^\d{16}$/', $nik)) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'Pilih penduduk dengan NIK 16 digit yang valid terlebih dahulu.');
                }

                $warga = $db->table('penduduk')->where('nik', $nik)->get()->getRowArray();
                if (! $warga || ($terkunciDusun && (int) $warga['id_dusun'] !== (int) $terkunciDusun)) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'Data penduduk tidak ditemukan atau berada di luar wilayah tugas Anda.');
                }

                if (mb_strtoupper((string) $warga['status_dasar'], 'UTF-8') !== 'HIDUP') {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'Penduduk tersebut sudah berstatus ' . $warga['status_dasar'] . '.');
                }

                $statusDasarBaru = match ($jenisMutasi) {
                    'PINDAH' => 'Pindah',
                    'MATI'   => 'Mati',
                    default  => 'Hilang',
                };

                $db->table('penduduk')->where('id', (int) $warga['id'])->update([
                    'status_dasar' => $statusDasarBaru,
                    'updated_at'   => $sekarang,
                ]);

                $hubunganAsal = trim((string) ($warga['status_hubungan_keluarga'] ?? ''));
                $nikPengganti = $this->prosesSuksesiKepalaKeluarga($db, $warga, $jenisMutasi, $sekarang);

                $ketFinal = $keterangan;
                if ($nikPengganti !== null) {
                    $catatanSuksesi = 'Status Kepala Keluarga otomatis dialihkan ke Istri';
                    $ketFinal = $ketFinal !== '' ? $ketFinal . ' (' . $catatanSuksesi . ')' : $catatanSuksesi;
                }

                $db->table('mutasi_penduduk')->insert([
                    'id_penduduk'          => (int) $warga['id'],
                    'nik'                  => $warga['nik'],
                    'nomor_kk'             => $warga['nomor_kk'],
                    'nama_lengkap'         => $warga['nama_lengkap'],
                    'jenis_kelamin'        => $warga['jenis_kelamin'],
                    'id_dusun'             => $warga['id_dusun'],
                    'status_hubungan_asal' => $hubunganAsal !== '' ? $hubunganAsal : null,
                    'nik_pengganti_kk'     => $nikPengganti,
                    'jenis_mutasi'         => $jenisMutasi,
                    'tanggal_mutasi'       => $tglMutasiDb,
                    'nomor_surat'          => $nomorSurat !== '' ? $nomorSurat : null,
                    'daerah_asal_tujuan'   => $daerahAsal !== '' ? $daerahAsal : null,
                    'alasan_keterangan'    => $ketFinal !== '' ? $ketFinal : null,
                    'dibuat_oleh'          => $idOperator > 0 ? $idOperator : null,
                    'created_at'           => $sekarang,
                    'updated_at'           => $sekarang,
                ]);
            } else {
                // Mutasi Masuk: LAHIR atau DATANG
                $nik     = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nik_baru'));
                $nomorKk = (string) preg_replace('/\D/', '', (string) $this->request->getPost('nomor_kk_baru'));

                if (! preg_match('/^\d{16}$/', $nik) || ! preg_match('/^\d{16}$/', $nomorKk)) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'NIK dan Nomor Kartu Keluarga wajib tepat 16 digit angka.');
                }

                $duplikat = $db->table('penduduk')->where('nik', $nik)->get()->getRowArray();
                if ($duplikat) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'NIK ' . $nik . ' sudah terdaftar atas nama ' . $duplikat['nama_lengkap'] . '.');
                }

                $tglLahirRaw = trim((string) $this->request->getPost('tanggal_lahir'));
                $tglLahirDb  = $jenisMutasi === 'LAHIR' && $tglLahirRaw === ''
                    ? $tglMutasiDb
                    : $this->konversiTanggalFormKeDb($tglLahirRaw);

                if ($tglLahirDb === null) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'Format Tanggal Lahir wajib dd/mm/yyyy yang valid.');
                }

                $idDusun   = $terkunciDusun ? (int) $terkunciDusun : (int) $this->request->getPost('id_dusun');
                $dusunRow  = $db->table('dusun')->where('id', $idDusun)->get()->getRowArray();
                $alamatRaw = trim((string) $this->request->getPost('alamat_sekarang'));
                $alamat    = $alamatRaw !== '' ? $excel->formatTitleCase($alamatRaw) : ($dusunRow['nama_dusun'] ?? '');

                $namaLengkap = $excel->formatNamaGelar((string) $this->request->getPost('nama_lengkap'));
                $jk          = trim((string) $this->request->getPost('jenis_kelamin'));
                $tmpLahir    = $excel->formatTitleCase((string) $this->request->getPost('tempat_lahir'));
                $namaAyah    = $excel->formatNamaGelar((string) $this->request->getPost('nama_ayah'));
                $namaIbu     = $excel->formatNamaGelar((string) $this->request->getPost('nama_ibu'));
                $hubKeluarga = $jenisMutasi === 'LAHIR' ? 'Anak' : trim((string) ($this->request->getPost('status_hubungan_keluarga') ?: 'Kepala Keluarga'));

                if ($namaLengkap === '' || $jk === '' || $tmpLahir === '' || $namaAyah === '' || $namaIbu === '' || $idDusun <= 0) {
                    $db->transRollback();
                    return redirect()->back()->withInput()->with('error', 'Lengkapi seluruh biodata wajib (Nama, Jenis Kelamin, Tempat Lahir, Dusun, Nama Ayah, dan Nama Ibu).');
                }

                $dataPendudukBaru = [
                    'nik'                      => $nik,
                    'nomor_kk'                 => $nomorKk,
                    'nama_lengkap'             => $namaLengkap,
                    'jenis_kelamin'            => $jk,
                    'tempat_lahir'             => $tmpLahir,
                    'tanggal_lahir'            => $tglLahirDb,
                    'golongan_darah'           => trim((string) ($this->request->getPost('golongan_darah') ?: 'Tidak Tahu')),
                    'agama'                    => trim((string) ($this->request->getPost('agama') ?: 'Islam')),
                    'pendidikan_kk'            => $jenisMutasi === 'LAHIR' ? 'Tidak/Belum Sekolah' : trim((string) ($this->request->getPost('pendidikan_kk') ?: 'SLTA/Sederajat')),
                    'jenis_pekerjaan'          => $jenisMutasi === 'LAHIR' ? 'Belum/Tidak Bekerja' : trim((string) ($this->request->getPost('jenis_pekerjaan') ?: 'Belum/Tidak Bekerja')),
                    'status_perkawinan'        => $jenisMutasi === 'LAHIR' ? 'Belum Kawin' : trim((string) ($this->request->getPost('status_perkawinan') ?: 'Belum Kawin')),
                    'status_hubungan_keluarga' => $hubKeluarga,
                    'kewarganegaraan'          => 'WNI',
                    'nama_ayah'                => $namaAyah,
                    'nama_ibu'                 => $namaIbu,
                    'id_dusun'                 => $idDusun,
                    'alamat_sekarang'          => $alamat,
                    'status_dasar'             => 'Hidup',
                    'created_at'               => $sekarang,
                    'updated_at'               => $sekarang,
                ];

                $kolomPenduduk = $db->getFieldNames('penduduk');
                $db->table('penduduk')->insert(array_intersect_key($dataPendudukBaru, array_flip($kolomPenduduk)));
                $idPendudukBaru = (int) $db->insertID();

                $this->sinkronKartuKeluarga($dataPendudukBaru);

                $db->table('mutasi_penduduk')->insert([
                    'id_penduduk'          => $idPendudukBaru > 0 ? $idPendudukBaru : null,
                    'nik'                  => $nik,
                    'nomor_kk'             => $nomorKk,
                    'nama_lengkap'         => $namaLengkap,
                    'jenis_kelamin'        => $jk,
                    'id_dusun'             => $idDusun,
                    'status_hubungan_asal' => $hubKeluarga,
                    'nik_pengganti_kk'     => null,
                    'jenis_mutasi'         => $jenisMutasi,
                    'tanggal_mutasi'       => $tglMutasiDb,
                    'nomor_surat'          => $nomorSurat !== '' ? $nomorSurat : null,
                    'daerah_asal_tujuan'   => $daerahAsal !== '' ? $daerahAsal : null,
                    'alasan_keterangan'    => $keterangan !== '' ? $keterangan : null,
                    'dibuat_oleh'          => $idOperator > 0 ? $idOperator : null,
                    'created_at'           => $sekarang,
                    'updated_at'           => $sekarang,
                ]);
            }

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan transaksi mutasi penduduk.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Terjadi kesalahan sistem: ' . $e->getMessage());
        }

        return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('sukses', 'Peristiwa mutasi (' . $jenisMutasi . ') berhasil dicatat dan disinkronkan ke Buku Induk Penduduk.');
    }
/**
     * Memulihkan data penduduk dari kesalahan pencatatan mutasi secara utuh,
     * serta mengembalikan susunan Kepala Keluarga dan Istri di dalam Nomor KK yang sama.
     */
    public function pulihkanMutasi(int $id)
    {
        if (! punya_akses('mutasi', 'ubah') && ! punya_akses('mutasi', 'hapus') && ! punya_akses('penduduk', 'ubah')) {
            return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Anda tidak memiliki hak akses memulihkan data mutasi penduduk.');
        }

        $db            = \Config\Database::connect();
        $this->pastikanTabelMutasi($db);
        $terkunciDusun = filter_dusun_aktif();

        $mutasi = $db->table('mutasi_penduduk')->where('id', $id)->get()->getRowArray();
        if (! $mutasi || ($terkunciDusun && (int) ($mutasi['id_dusun'] ?? 0) !== (int) $terkunciDusun)) {
            return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Catatan mutasi tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        $jenisMutasi = strtoupper(trim((string) ($mutasi['jenis_mutasi'] ?? '')));
        $sekarang    = date('Y-m-d H:i:s');
        $pesanSukses = 'Data penduduk atas nama ' . $mutasi['nama_lengkap'] . ' berhasil dipulihkan secara utuh.';

        $db->transBegin();

        try {
            $warga = null;
            if (! empty($mutasi['id_penduduk'])) {
                $warga = $db->table('penduduk')->where('id', (int) $mutasi['id_penduduk'])->get()->getRowArray();
            }
            if (! $warga && ! empty($mutasi['nik'])) {
                $warga = $db->table('penduduk')->where('nik', (string) $mutasi['nik'])->get()->getRowArray();
            }

            if (in_array($jenisMutasi, ['MATI', 'PINDAH', 'HILANG'], true)) {
                if (! $warga) {
                    $db->transRollback();
                    return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Data induk penduduk tidak ditemukan di database sehingga tidak dapat dipulihkan.');
                }

                $nomorKk      = trim((string) ($warga['nomor_kk'] ?? $mutasi['nomor_kk'] ?? ''));
                $hubunganAsal = trim((string) ($mutasi['status_hubungan_asal'] ?? $warga['status_hubungan_keluarga'] ?? ''));
                $adalahKkAsal = mb_strtoupper($hubunganAsal, 'UTF-8') === 'KEPALA KELUARGA';

                $updateWarga = [
                    'status_dasar' => 'Hidup',
                    'updated_at'   => $sekarang,
                ];
                if ($adalahKkAsal) {
                    $updateWarga['status_hubungan_keluarga'] = 'Kepala Keluarga';
                }

                $db->table('penduduk')
                    ->where('id', (int) $warga['id'])
                    ->update($updateWarga);

                // Jika yang dipulihkan adalah Kepala Keluarga, kembalikan status Istri yang sempat menggantikan
                if ($adalahKkAsal && $nomorKk !== '') {
                    $istriPengganti = null;
                    $nikPengganti   = trim((string) ($mutasi['nik_pengganti_kk'] ?? ''));

                    if ($nikPengganti !== '') {
                        $istriPengganti = $db->table('penduduk')
                            ->where('nomor_kk', $nomorKk)
                            ->where('nik', $nikPengganti)
                            ->where('id !=', (int) $warga['id'])
                            ->get()
                            ->getRowArray();
                    }

                    // Cadangan apabila mutasi dicatat sebelum kolom nik_pengganti_kk tersedia
                    if (! $istriPengganti) {
                        $istriPengganti = $db->table('penduduk')
                            ->where('nomor_kk', $nomorKk)
                            ->where('id !=', (int) $warga['id'])
                            ->where('UPPER(status_dasar)', 'HIDUP')
                            ->where('UPPER(status_hubungan_keluarga)', 'KEPALA KELUARGA')
                            ->where('UPPER(jenis_kelamin)', 'PEREMPUAN')
                            ->orderBy('id', 'ASC')
                            ->get()
                            ->getRowArray();
                    }

                    if ($istriPengganti) {
                        $db->table('penduduk')
                            ->where('id', (int) $istriPengganti['id'])
                            ->update([
                                'status_hubungan_keluarga' => 'Istri',
                                'updated_at'               => $sekarang,
                            ]);

                        $pesanSukses = 'Data ' . $warga['nama_lengkap'] . ' berhasil dipulihkan kembali sebagai Kepala Keluarga, dan status ' . $istriPengganti['nama_lengkap'] . ' dikembalikan menjadi Istri.';
                    }
                }

                // Aktifkan dan sinkronkan kembali Kartu Keluarga terkait
                if ($nomorKk !== '' && $db->tableExists('kartu_keluarga')) {
                    $kolomKk = $db->getFieldNames('kartu_keluarga');
                    if (in_array('status_kk', $kolomKk, true)) {
                        $db->table('kartu_keluarga')
                            ->where('nomor_kk', $nomorKk)
                            ->update([
                                'status_kk'  => 'AKTIF',
                                'updated_at' => $sekarang,
                            ]);
                    }

                    $wargaTerpulihkan = array_merge($warga, $updateWarga);
                    if ($adalahKkAsal) {
                        $this->sinkronKartuKeluarga($wargaTerpulihkan);
                    } else {
                        $kkAktif = $db->table('penduduk')
                            ->where('nomor_kk', $nomorKk)
                            ->where('UPPER(status_dasar)', 'HIDUP')
                            ->where('UPPER(status_hubungan_keluarga)', 'KEPALA KELUARGA')
                            ->get()
                            ->getRowArray();
                        $this->sinkronKartuKeluarga($kkAktif ?: $wargaTerpulihkan);
                    }
                }
            } elseif (in_array($jenisMutasi, ['LAHIR', 'DATANG'], true) && $warga) {
                // Pembatalan mutasi masuk yang keliru diinput
                $mutasiLain = $db->table('mutasi_penduduk')
                    ->where('nik', (string) $warga['nik'])
                    ->where('id !=', $id)
                    ->countAllResults();

                if ($mutasiLain > 0) {
                    $db->transRollback();
                    return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Tidak dapat membatalkan mutasi masuk karena penduduk ini sudah memiliki riwayat mutasi lanjutan.');
                }

                $nomorKk = trim((string) ($warga['nomor_kk'] ?? ''));
                $db->table('penduduk')->where('id', (int) $warga['id'])->delete();

                if ($nomorKk !== '' && $db->tableExists('kartu_keluarga')) {
                    $sisaAnggota = $db->table('penduduk')->where('nomor_kk', $nomorKk)->countAllResults();
                    if ($sisaAnggota === 0) {
                        $db->table('kartu_keluarga')->where('nomor_kk', $nomorKk)->delete();
                    }
                }

                $pesanSukses = 'Pencatatan mutasi masuk (' . $jenisMutasi . ') atas nama ' . $mutasi['nama_lengkap'] . ' berhasil dibatalkan.';
            }

            // Hapus catatan mutasi yang telah dipulihkan agar Buku Mutasi bersih
            $db->table('mutasi_penduduk')->where('id', $id)->delete();

            if ($db->transStatus() === false) {
                $db->transRollback();
                return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Gagal memulihkan data mutasi penduduk.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('error', 'Terjadi kesalahan saat pemulihan: ' . $e->getMessage());
        }

        return redirect()->to(site_url('admin/kependudukan/mutasi'))->with('sukses', $pesanSukses);
    }
    /**
     * Export Excel (.xlsx asli) Riwayat Mutasi Penduduk tanpa terpengaruh pagination.
     */
    public function eksporExcelMutasi()
    {
        // Ganti baris: if (! punya_akses('penduduk', 'lihat')) {
        if (! punya_akses('mutasi', 'lihat') && ! punya_akses('penduduk', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses mengekspor data mutasi penduduk.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelMutasi($db);

        $hasilQuery   = $this->bangunQueryMutasi();
        $daftarMutasi = $hasilQuery['builder']
            ->orderBy('mutasi_penduduk.tanggal_mutasi', 'DESC')
            ->orderBy('mutasi_penduduk.id', 'DESC')
            ->get()
            ->getResultArray();

        $header = [
            'No',
            'Tanggal Mutasi',
            'Jenis Peristiwa',
            'NIK',
            'Nomor KK',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Wilayah Dusun',
            'Nomor Surat / Akta',
            'Daerah Asal / Tujuan',
            'Keterangan',
        ];

        $baris = [];
        foreach ($daftarMutasi as $idx => $m) {
            $baris[] = [
                $idx + 1,
                ! empty($m['tanggal_mutasi']) ? date('d/m/Y', strtotime($m['tanggal_mutasi'])) : '-',
                (string) ($m['jenis_mutasi'] ?? ''),
                (string) ($m['nik'] ?? ''),
                (string) ($m['nomor_kk'] ?? ''),
                (string) ($m['nama_lengkap'] ?? ''),
                (string) ($m['jenis_kelamin'] ?? ''),
                (string) ($m['nama_dusun'] ?? '-'),
                (string) ($m['nomor_surat'] ?? '-'),
                (string) ($m['daerah_asal_tujuan'] ?? '-'),
                (string) ($m['alasan_keterangan'] ?? '-'),
            ];
        }

        $sebutanDesa = pengaturan_desa('sebutan_desa', 'Desa');
        $namaDesa    = pengaturan_desa('nama_desa', '');
        $excel       = new ExcelPendudukService();

        $binaryXlsx = $excel->buatBinaryXlsx([
            [
                'nama'     => 'Mutasi_Penduduk',
                'judul'    => 'BUKU MUTASI PENDUDUK ' . mb_strtoupper($sebutanDesa . ' ' . $namaDesa, 'UTF-8'),
                'subjudul' => 'Total Catatan: ' . count($daftarMutasi) . ' Peristiwa | Diekspor: ' . date('d/m/Y H:i') . ' WIB',
                'header'   => $header,
                'baris'    => $baris,
            ],
        ]);

        $namaFile = 'Mutasi_Penduduk_' . preg_replace('/[^A-Za-z0-9_]/', '_', $namaDesa) . '_' . date('Ymd_His') . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $namaFile . '"')
            ->setHeader('Content-Length', (string) strlen($binaryXlsx))
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setBody($binaryXlsx);
    }

    /**
     * Halaman cetak Buku Mutasi Penduduk resmi dengan kop surat.
     */
    public function cetakMutasi()
    {
        // Ganti baris: if (! punya_akses('penduduk', 'lihat')) {
        if (! punya_akses('mutasi', 'lihat') && ! punya_akses('penduduk', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses mencetak Buku Mutasi Penduduk.');
        }

        $db = \Config\Database::connect();
        $this->pastikanTabelMutasi($db);

        $hasilQuery   = $this->bangunQueryMutasi();
        $filter       = $hasilQuery['filter'];
        $daftarMutasi = $hasilQuery['builder']
            ->orderBy('mutasi_penduduk.tanggal_mutasi', 'ASC')
            ->orderBy('mutasi_penduduk.id', 'ASC')
            ->get()
            ->getResultArray();

        $ketBagian = [];
        if ($filter['dusun'] !== '') {
            $d = $db->table('dusun')->where('id', (int) $filter['dusun'])->get()->getRowArray();
            if ($d) {
                $ketBagian[] = 'Wilayah Dusun: ' . $d['nama_dusun'];
            }
        }
        if ($filter['jenis_mutasi'] !== '') {
            $ketBagian[] = 'Jenis Mutasi: ' . $filter['jenis_mutasi'];
        }
        if ($filter['tgl_dari'] !== '' || $filter['tgl_sampai'] !== '') {
            $dariTeks   = $filter['tgl_dari'] !== '' ? date('d/m/Y', strtotime($filter['tgl_dari'])) : 'Awal';
            $sampaiTeks = $filter['tgl_sampai'] !== '' ? date('d/m/Y', strtotime($filter['tgl_sampai'])) : 'Sekarang';
            $ketBagian[] = 'Periode: ' . $dariTeks . ' s/d ' . $sampaiTeks;
        }
        if ($filter['q'] !== '') {
            $ketBagian[] = 'Kata Kunci: "' . $filter['q'] . '"';
        }

        $profilDesa = [
            'sebutan_kabupaten'   => pengaturan_desa('sebutan_kabupaten', 'Kabupaten'),
            'nama_kabupaten'      => pengaturan_desa('nama_kabupaten', 'Aceh Timur'),
            'sebutan_kecamatan'   => pengaturan_desa('sebutan_kecamatan', 'Kecamatan'),
            'nama_kecamatan'      => pengaturan_desa('nama_kecamatan', ''),
            'sebutan_desa'        => pengaturan_desa('sebutan_desa', 'Gampong'),
            'nama_desa'           => pengaturan_desa('nama_desa', ''),
            'alamat_kantor'       => pengaturan_desa('alamat_kantor', ''),
            'kode_pos'            => pengaturan_desa('kode_pos', ''),
            'email_desa'          => pengaturan_desa('email_desa', ''),
            'telepon_desa'        => pengaturan_desa('telepon_desa', ''),
            'logo_desa'           => pengaturan_desa('logo_desa', '') ?: pengaturan_desa('logo', ''),
            'sebutan_kepala_desa' => pengaturan_desa('sebutan_kepala_desa', 'Keuchik'),
            'nama_kepala_desa'    => pengaturan_desa('nama_kepala_desa', ''),
            'nip_kepala_desa'     => pengaturan_desa('nip_kepala_desa', ''),
        ];

        return view('admin/kependudukan/cetak_mutasi', [
            'judul_halaman'    => 'Cetak Buku Mutasi Penduduk',
            'daftarMutasi'     => $daftarMutasi,
            'keteranganFilter' => ! empty($ketBagian) ? implode(' | ', $ketBagian) : 'Seluruh Catatan Mutasi Penduduk',
            'profilDesa'       => $profilDesa,
        ]);
    }
}
