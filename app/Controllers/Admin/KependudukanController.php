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
     * Halaman daftar Kartu Keluarga (rute: admin/kependudukan/kk).
     */
    public function daftarKk()
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Data Keluarga.');
        }

        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();
        $kataKunci     = trim((string) $this->request->getGet('q'));
        $filterDusun   = $terkunciDusun ? (string) $terkunciDusun : trim((string) $this->request->getGet('dusun'));

        $pakaiTabelKk = $db->tableExists('kartu_keluarga') && $db->fieldExists('status_kk', 'kartu_keluarga');
        $kolomStatus  = $pakaiTabelKk
            ? "COALESCE(MAX(kartu_keluarga.status_kk), 'AKTIF') AS status_kk"
            : "'AKTIF' AS status_kk";

        $builder = $db->table('penduduk')
            ->select("
                penduduk.nomor_kk,
                COALESCE(
                    MAX(CASE WHEN UPPER(penduduk.status_hubungan_keluarga) = 'KEPALA KELUARGA' THEN penduduk.nama_lengkap ELSE NULL END),
                    MIN(penduduk.nama_lengkap),
                    '-'
                ) AS kepala_keluarga_nama,
                MAX(CASE WHEN UPPER(penduduk.status_hubungan_keluarga) = 'KEPALA KELUARGA' THEN penduduk.nik ELSE NULL END) AS kepala_keluarga_nik,
                COALESCE(MAX(penduduk.alamat_sekarang), '-') AS alamat,
                COALESCE(MAX(dusun.nama_dusun), '-') AS nama_dusun,
                COUNT(penduduk.id) AS jumlah_anggota,
                {$kolomStatus}
            ", false)
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->where('UPPER(penduduk.status_dasar)', 'HIDUP')
            ->where('penduduk.nomor_kk !=', '')
            ->groupBy('penduduk.nomor_kk');

        if ($pakaiTabelKk) {
            $builder->join('kartu_keluarga', 'kartu_keluarga.nomor_kk = penduduk.nomor_kk', 'left');
        }

        if ($filterDusun !== '') {
            $builder->where('penduduk.id_dusun', (int) $filterDusun);
        }

        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('penduduk.nomor_kk', $kataKunci)
                ->orLike('penduduk.nama_lengkap', $kataKunci)
                ->orLike('penduduk.alamat_sekarang', $kataKunci)
                ->groupEnd();
        }

        $daftarKk = $builder
            ->orderBy('nama_dusun', 'ASC')
            ->orderBy('penduduk.nomor_kk', 'ASC')
            ->get()
            ->getResultArray();

        $daftarDusun = $db->table('dusun')->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/kartu_keluarga', [
            'judul_halaman' => 'Data Kartu Keluarga',
            'daftarKk'      => $daftarKk,
            'daftarDusun'   => $daftarDusun,
            'terkunciDusun' => $terkunciDusun,
            'kataKunci'     => $kataKunci,
            'filterDusun'   => $filterDusun,
        ]);
    }

    /**
     * Halaman rincian anggota dalam satu Nomor Kartu Keluarga (rute: admin/kependudukan/kk/(:segment)).
     */
    public function detailKk(string $nomorKk)
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Anda tidak memiliki hak akses ke modul Data Keluarga.');
        }

        $nomorKkBersih = preg_replace('/\D/', '', $nomorKk);
        $db            = \Config\Database::connect();
        $terkunciDusun = filter_dusun_aktif();

        $builder = $db->table('penduduk')
            ->select('penduduk.*, dusun.nama_dusun, TIMESTAMPDIFF(YEAR, penduduk.tanggal_lahir, CURDATE()) AS umur')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->where('penduduk.nomor_kk', $nomorKkBersih);

        if ($terkunciDusun) {
            $builder->where('penduduk.id_dusun', (int) $terkunciDusun);
        }

        $anggota = $builder->orderBy('penduduk.id', 'ASC')->get()->getResultArray();

        if (empty($anggota)) {
            return redirect()->to(site_url('admin/kependudukan/kk'))->with('error', 'Data Kartu Keluarga tidak ditemukan.');
        }

        $kepalaNama = $anggota[0]['nama_lengkap'] ?? '-';
        $kepalaNik  = $anggota[0]['nik'] ?? '-';
        foreach ($anggota as $ag) {
            if (mb_strtoupper(trim((string) $ag['status_hubungan_keluarga']), 'UTF-8') === 'KEPALA KELUARGA') {
                $kepalaNama = $ag['nama_lengkap'];
                $kepalaNik  = $ag['nik'];
                break;
            }
        }

        $infoKk = [
            'nomor_kk'             => $nomorKkBersih,
            'kepala_keluarga_nama' => $kepalaNama,
            'kepala_keluarga_nik'  => $kepalaNik,
            'nama_dusun'           => $anggota[0]['nama_dusun'] ?? '-',
            'alamat'               => $anggota[0]['alamat_sekarang'] ?? '-',
            'status_kk'            => 'AKTIF',
        ];

        $namaViewDetail = is_file(APPPATH . 'Views/admin/kependudukan/detail_kartu_keluarga.php')
            ? 'admin/kependudukan/detail_kartu_keluarga'
            : 'admin/kependudukan/detail_kk';

        return view($namaViewDetail, [
            'judul_halaman' => 'Rincian Kartu Keluarga ' . $nomorKkBersih,
            'nomorKk'       => $nomorKkBersih,
            'kk'            => $infoKk,
            'anggota'       => $anggota,
        ]);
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
}
