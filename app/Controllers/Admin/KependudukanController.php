<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\KartuKeluargaModel;
use App\Models\PendudukModel;
use Config\Database;

class KependudukanController extends BaseController
{
    protected PendudukModel $pendudukModel;
    protected KartuKeluargaModel $kkModel;

    public function __construct()
    {
        $this->pendudukModel = new PendudukModel();
        $this->kkModel       = new KartuKeluargaModel();
    }

    private function ambilDaftarDusun(): array
    {
        $db      = Database::connect();
        $builder = $db->table('dusun');

        if ($db->fieldExists('aktif', 'dusun')) {
            $builder->where('aktif', 1);
        } elseif ($db->fieldExists('status_aktif', 'dusun')) {
            $builder->where('status_aktif', 1);
        }

        return $builder->orderBy('nama_dusun', 'ASC')->get()->getResultArray();
    }

    private function referensiKependudukan(): array
    {
        return [
            'jenis_kelamin' => [
                'Laki-Laki',
                'Perempuan',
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
                'Tidak / Belum Sekolah',
                'Belum Tamat SD / Sederajat',
                'Tamat SD / Sederajat',
                'SLTP / Sederajat',
                'SLTA / Sederajat',
                'Diploma I / II',
                'Akademi / Diploma III / S. Muda',
                'Diploma IV / Strata I',
                'Strata II',
                'Strata III',
            ],
            'pekerjaan' => [
                'Belum / Tidak Bekerja',
                'Mengurus Rumah Tangga',
                'Pelajar / Mahasiswa',
                'Pensiunan',
                'Pegawai Negeri Sipil',
                'Tentara Nasional Indonesia',
                'Kepolisian RI',
                'Perdagangan',
                'Petani / Pekebun',
                'Peternak',
                'Nelayan / Perikanan',
                'Karyawan Swasta',
                'Karyawan BUMN',
                'Karyawan BUMD',
                'Karyawan Honorer',
                'Buruh Harian Lepas',
                'Buruh Tani / Perkebunan',
                'Buruh Nelayan / Perikanan',
                'Wiraswasta',
                'Guru',
                'Dosen',
                'Dokter',
                'Bidan',
                'Perawat',
                'Sopir',
                'Pedagang',
                'Perangkat Desa',
                'Kepala Desa',
                'Ustadz / Mubaligh',
                'Lainnya',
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
                'Orangtua',
                'Mertua',
                'Famili Lain',
                'Pembantu',
                'Lainnya',
            ],
            'golongan_darah' => [
                'A', 'B', 'AB', 'O',
                'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-',
                'Tidak Tahu',
            ],
            'status_dasar' => [
                'Hidup',
                'Pindah',
                'Mati',
                'Hilang',
            ],
        ];
    }

    private function konversiTanggalKeDb(?string $tanggal): ?string
    {
        $tanggal = trim((string) $tanggal);
        if ($tanggal === '') {
            return null;
        }

        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $tanggal, $cocok)) {
            $hari  = (int) $cocok[1];
            $bulan = (int) $cocok[2];
            $tahun = (int) $cocok[3];

            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }

            return null;
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $cocok)) {
            if (checkdate((int) $cocok[2], (int) $cocok[3], (int) $cocok[1])) {
                return $tanggal;
            }
        }

        return null;
    }

    public function index()
    {
        if (! punya_akses('penduduk', 'lihat')) {
            return redirect()->to('/admin/dashboard')->with('error', 'Anda tidak memiliki hak akses untuk melihat data penduduk.');
        }

        $dusunTugas   = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $pilihanLimit = [10, 30, 100, 500];
        $perPage      = (int) ($this->request->getGet('per_page') ?: 10);
        if (! in_array($perPage, $pilihanLimit, true)) {
            $perPage = 10;
        }

        $filter = [
            'q'             => trim((string) $this->request->getGet('q')),
            'dusun'         => $dusunTugas ?: (int) $this->request->getGet('dusun'),
            'status'        => trim((string) ($this->request->getGet('status') ?: 'HIDUP')),
            'jenis_kelamin' => trim((string) $this->request->getGet('jenis_kelamin')),
            'hubungan'      => trim((string) $this->request->getGet('hubungan')),
            'perkawinan'    => trim((string) $this->request->getGet('perkawinan')),
            'umur_min'      => trim((string) $this->request->getGet('umur_min')),
            'umur_max'      => trim((string) $this->request->getGet('umur_max')),
        ];

        return view('admin/kependudukan/index', [
            'judul_halaman' => 'Pusat Data Kependudukan',
            'statistik'     => $this->pendudukModel->rekapStatistik($filter['dusun'] ?: null),
            'daftarWarga'   => $this->pendudukModel->daftarLengkap($filter)->paginate($perPage, 'penduduk'),
            'pager'         => $this->pendudukModel->pager,
            'daftarDusun'   => $this->ambilDaftarDusun(),
            'referensi'     => $this->referensiKependudukan(),
            'filter'        => $filter,
            'perPage'       => $perPage,
            'pilihanLimit'  => $pilihanLimit,
            'terkunciDusun' => $dusunTugas,
        ]);
    }

    public function tambah()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to('/admin/kependudukan/penduduk')->with('error', 'Anda tidak memiliki hak akses untuk menambah data penduduk.');
        }

        $dusunTugas = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;

        return view('admin/kependudukan/form', [
            'judul_halaman' => 'Tambah Biodata Penduduk',
            'mode'          => 'tambah',
            'penduduk'      => null,
            'daftarDusun'   => $this->ambilDaftarDusun(),
            'referensi'     => $this->referensiKependudukan(),
            'terkunciDusun' => $dusunTugas,
        ]);
    }

    public function ubah(int $id)
    {
        if (! punya_akses('penduduk', 'ubah')) {
            return redirect()->to('/admin/kependudukan/penduduk')->with('error', 'Anda tidak memiliki hak akses untuk mengubah data penduduk.');
        }

        $dusunTugas = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $penduduk   = $this->pendudukModel->find($id);

        if (! $penduduk || ($dusunTugas && (int) $penduduk['id_dusun'] !== $dusunTugas)) {
            return redirect()->to('/admin/kependudukan/penduduk')->with('error', 'Data penduduk tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        return view('admin/kependudukan/form', [
            'judul_halaman' => 'Perbarui Biodata Penduduk',
            'mode'          => 'ubah',
            'penduduk'      => $penduduk,
            'daftarDusun'   => $this->ambilDaftarDusun(),
            'referensi'     => $this->referensiKependudukan(),
            'terkunciDusun' => $dusunTugas,
        ]);
    }

public function simpan()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to('/admin/kependudukan/penduduk')->with('error', 'Anda tidak memiliki hak akses untuk menyimpan data penduduk.');
        }

        $dusunTugas = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $nik        = preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        $nomorKk    = preg_replace('/\D/', '', (string) $this->request->getPost('nomor_kk'));
        $idDusun    = $dusunTugas ?: (int) $this->request->getPost('id_dusun');

        $tglLahirDb = $this->konversiTanggalKeDb((string) $this->request->getPost('tanggal_lahir'));
        if (! $tglLahirDb) {
            return redirect()->back()->with('error', 'Format tanggal lahir wajib dd/mm/yyyy yang valid (contoh: 17/08/1995).');
        }

        $tglKawinInput = trim((string) $this->request->getPost('tanggal_perkawinan'));
        $tglKawinDb    = $tglKawinInput !== '' ? $this->konversiTanggalKeDb($tglKawinInput) : null;
        if ($tglKawinInput !== '' && ! $tglKawinDb) {
            return redirect()->back()->with('error', 'Format tanggal perkawinan wajib dd/mm/yyyy yang valid.');
        }

        $aturan = [
            'nik'                      => 'required|exact_length[16]|numeric|is_unique[penduduk.nik]',
            'nomor_kk'                 => 'required|exact_length[16]|numeric',
            'nama_lengkap'             => 'required|min_length[2]|max_length[150]',
            'jenis_kelamin'            => 'required|in_list[Laki-Laki,Perempuan,LAKI-LAKI,PEREMPUAN]',
            'tempat_lahir'             => 'required|max_length[100]',
            'agama'                    => 'required',
            'pendidikan_kk'            => 'required',
            'jenis_pekerjaan'          => 'required|max_length[100]',
            'status_perkawinan'        => 'required',
            'status_hubungan_keluarga' => 'required',
            'nama_ayah'                => 'required|max_length[150]',
            'nama_ibu'                 => 'required|max_length[150]',
            'id_dusun'                 => 'required|integer|greater_than[0]',
        ];

        $inputValidasi = array_merge($this->request->getPost(), [
            'nik'      => $nik,
            'nomor_kk' => $nomorKk,
            'id_dusun' => $idDusun,
        ]);

        if (! $this->validateData($inputValidasi, $aturan)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $namaLengkap = trim((string) $this->request->getPost('nama_lengkap'));
        $statusHub   = trim((string) $this->request->getPost('status_hubungan_keluarga'));
        $isKepalaKk  = mb_strtoupper($statusHub, 'UTF-8') === 'KEPALA KELUARGA';
        $alamat      = mb_strtoupper(trim((string) $this->request->getPost('alamat_sekarang')), 'UTF-8');

        $kk = $this->kkModel->where('nomor_kk', $nomorKk)->first();
        if (! $kk) {
            $idKk = $this->kkModel->insert([
                'nomor_kk'             => $nomorKk,
                'kepala_keluarga_nik'  => $isKepalaKk ? $nik : null,
                'kepala_keluarga_nama' => $isKepalaKk ? $namaLengkap : mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
                'id_dusun'             => $idDusun,
                'alamat'               => $alamat,
                'status_kk'            => 'AKTIF',
            ], true);
        } else {
            $idKk = $kk['id'];
            if ($isKepalaKk) {
                $this->kkModel->update($idKk, [
                    'kepala_keluarga_nik'  => $nik,
                    'kepala_keluarga_nama' => $namaLengkap,
                    'id_dusun'             => $idDusun,
                    'alamat'               => $alamat,
                ]);
            }
        }

        $this->pendudukModel->insert([
            'id_kk'                    => $idKk,
            'nomor_kk'                 => $nomorKk,
            'nik'                      => $nik,
            'nama_lengkap'             => $namaLengkap,
            'jenis_kelamin'            => trim((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'             => mb_strtoupper(trim((string) $this->request->getPost('tempat_lahir')), 'UTF-8'),
            'tanggal_lahir'            => $tglLahirDb,
            'agama'                    => trim((string) $this->request->getPost('agama')),
            'pendidikan_kk'            => trim((string) $this->request->getPost('pendidikan_kk')),
            'jenis_pekerjaan'          => trim((string) $this->request->getPost('jenis_pekerjaan')),
            'golongan_darah'           => trim((string) ($this->request->getPost('golongan_darah') ?: 'Tidak Tahu')),
            'status_perkawinan'        => trim((string) $this->request->getPost('status_perkawinan')),
            'tanggal_perkawinan'       => $tglKawinDb,
            'status_hubungan_keluarga' => $statusHub,
            'kewarganegaraan'          => strtoupper(trim((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI'))),
            'no_paspor'                => mb_strtoupper(trim((string) $this->request->getPost('no_paspor')), 'UTF-8') ?: null,
            'no_kitap'                 => mb_strtoupper(trim((string) $this->request->getPost('no_kitap')), 'UTF-8') ?: null,
            'nik_ayah'                 => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ayah')) ?: null,
            'nama_ayah'                => mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
            'nik_ibu'                  => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ibu')) ?: null,
            'nama_ibu'                 => mb_strtoupper(trim((string) $this->request->getPost('nama_ibu')), 'UTF-8'),
            'id_dusun'                 => $idDusun,
            'alamat_sekarang'          => $alamat,
            'no_telepon'               => preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_telepon')) ?: null,
            'status_dasar'             => 'Hidup',
        ]);

        return redirect()->to('/admin/kependudukan/penduduk')->with('sukses', 'Data penduduk atas nama ' . $namaLengkap . ' berhasil disimpan.');
    }

    public function perbarui(int $id)
    {
        if (! punya_akses('penduduk', 'ubah')) {
            return redirect()->to('/admin/kependudukan/penduduk')->with('error', 'Anda tidak memiliki hak akses untuk memperbarui data penduduk.');
        }

        $dusunTugas = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $penduduk   = $this->pendudukModel->find($id);

        if (! $penduduk || ($dusunTugas && (int) $penduduk['id_dusun'] !== $dusunTugas)) {
            return redirect()->to('/admin/kependudukan/penduduk')->with('error', 'Data penduduk tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        $nik     = preg_replace('/\D/', '', (string) $this->request->getPost('nik'));
        $nomorKk = preg_replace('/\D/', '', (string) $this->request->getPost('nomor_kk'));
        $idDusun = $dusunTugas ?: (int) $this->request->getPost('id_dusun');

        $tglLahirDb = $this->konversiTanggalKeDb((string) $this->request->getPost('tanggal_lahir'));
        if (! $tglLahirDb) {
            return redirect()->back()->with('error', 'Format tanggal lahir wajib dd/mm/yyyy yang valid (contoh: 17/08/1995).');
        }

        $tglKawinInput = trim((string) $this->request->getPost('tanggal_perkawinan'));
        $tglKawinDb    = $tglKawinInput !== '' ? $this->konversiTanggalKeDb($tglKawinInput) : null;
        if ($tglKawinInput !== '' && ! $tglKawinDb) {
            return redirect()->back()->with('error', 'Format tanggal perkawinan wajib dd/mm/yyyy yang valid.');
        }

        $aturan = [
            'nik'                      => "required|exact_length[16]|numeric|is_unique[penduduk.nik,id,{$id}]",
            'nomor_kk'                 => 'required|exact_length[16]|numeric',
            'nama_lengkap'             => 'required|min_length[2]|max_length[150]',
            'jenis_kelamin'            => 'required|in_list[Laki-Laki,Perempuan,LAKI-LAKI,PEREMPUAN]',
            'tempat_lahir'             => 'required|max_length[100]',
            'agama'                    => 'required',
            'pendidikan_kk'            => 'required',
            'jenis_pekerjaan'          => 'required|max_length[100]',
            'status_perkawinan'        => 'required',
            'status_hubungan_keluarga' => 'required',
            'nama_ayah'                => 'required|max_length[150]',
            'nama_ibu'                 => 'required|max_length[150]',
            'id_dusun'                 => 'required|integer|greater_than[0]',
            'status_dasar'             => 'required|in_list[Hidup,Pindah,Mati,Hilang,HIDUP,PINDAH,MATI,HILANG]',
        ];

        $inputValidasi = array_merge($this->request->getPost(), [
            'nik'      => $nik,
            'nomor_kk' => $nomorKk,
            'id_dusun' => $idDusun,
        ]);

        if (! $this->validateData($inputValidasi, $aturan)) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $namaLengkap = trim((string) $this->request->getPost('nama_lengkap'));
        $statusHub   = trim((string) $this->request->getPost('status_hubungan_keluarga'));
        $isKepalaKk  = mb_strtoupper($statusHub, 'UTF-8') === 'KEPALA KELUARGA';
        $alamat      = mb_strtoupper(trim((string) $this->request->getPost('alamat_sekarang')), 'UTF-8');

        $kk = $this->kkModel->where('nomor_kk', $nomorKk)->first();
        if (! $kk) {
            $idKk = $this->kkModel->insert([
                'nomor_kk'             => $nomorKk,
                'kepala_keluarga_nik'  => $isKepalaKk ? $nik : null,
                'kepala_keluarga_nama' => $isKepalaKk ? $namaLengkap : mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
                'id_dusun'             => $idDusun,
                'alamat'               => $alamat,
                'status_kk'            => 'AKTIF',
            ], true);
        } else {
            $idKk = $kk['id'];
            if ($isKepalaKk) {
                $this->kkModel->update($idKk, [
                    'kepala_keluarga_nik'  => $nik,
                    'kepala_keluarga_nama' => $namaLengkap,
                    'id_dusun'             => $idDusun,
                    'alamat'               => $alamat,
                ]);
            }
        }

        $this->pendudukModel->update($id, [
            'id_kk'                    => $idKk,
            'nomor_kk'                 => $nomorKk,
            'nik'                      => $nik,
            'nama_lengkap'             => $namaLengkap,
            'jenis_kelamin'            => trim((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'             => mb_strtoupper(trim((string) $this->request->getPost('tempat_lahir')), 'UTF-8'),
            'tanggal_lahir'            => $tglLahirDb,
            'agama'                    => trim((string) $this->request->getPost('agama')),
            'pendidikan_kk'            => trim((string) $this->request->getPost('pendidikan_kk')),
            'jenis_pekerjaan'          => trim((string) $this->request->getPost('jenis_pekerjaan')),
            'golongan_darah'           => trim((string) ($this->request->getPost('golongan_darah') ?: 'Tidak Tahu')),
            'status_perkawinan'        => trim((string) $this->request->getPost('status_perkawinan')),
            'tanggal_perkawinan'       => $tglKawinDb,
            'status_hubungan_keluarga' => $statusHub,
            'kewarganegaraan'          => strtoupper(trim((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI'))),
            'no_paspor'                => mb_strtoupper(trim((string) $this->request->getPost('no_paspor')), 'UTF-8') ?: null,
            'no_kitap'                 => mb_strtoupper(trim((string) $this->request->getPost('no_kitap')), 'UTF-8') ?: null,
            'nik_ayah'                 => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ayah')) ?: null,
            'nama_ayah'                => mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
            'nik_ibu'                  => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ibu')) ?: null,
            'nama_ibu'                 => mb_strtoupper(trim((string) $this->request->getPost('nama_ibu')), 'UTF-8'),
            'id_dusun'                 => $idDusun,
            'alamat_sekarang'          => $alamat,
            'no_telepon'               => preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_telepon')) ?: null,
            'status_dasar'             => trim((string) $this->request->getPost('status_dasar')),
        ]);

        return redirect()->to('/admin/kependudukan/penduduk')->with('sukses', 'Biodata penduduk atas nama ' . $namaLengkap . ' berhasil diperbarui.');
    }

    public function daftarKk()
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to('/admin/dashboard')->with('error', 'Anda tidak memiliki hak akses untuk melihat data Kartu Keluarga.');
        }

        $dusunTugas  = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $kataKunci   = trim((string) $this->request->getGet('q'));
        $filterDusun = $dusunTugas ?: (int) $this->request->getGet('dusun');

        return view('admin/kependudukan/kartu_keluarga', [
            'judul_halaman' => 'Data Kartu Keluarga',
            'daftarKk'      => $this->kkModel->daftarLengkap($kataKunci, $filterDusun ?: null)->paginate(20, 'kk'),
            'pager'         => $this->kkModel->pager,
            'daftarDusun'   => $this->ambilDaftarDusun(),
            'kataKunci'     => $kataKunci,
            'filterDusun'   => $filterDusun,
            'terkunciDusun' => $dusunTugas,
        ]);
    }

    public function detailKk(string $nomorKk)
    {
        if (! punya_akses('keluarga', 'lihat')) {
            return redirect()->to('/admin/dashboard')->with('error', 'Anda tidak memiliki hak akses untuk melihat rincian Kartu Keluarga.');
        }

        $dusunTugas    = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $nomorKkBersih = preg_replace('/\D/', '', $nomorKk);

        $kk = $this->kkModel->select('kartu_keluarga.*, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = kartu_keluarga.id_dusun', 'left')
            ->where('kartu_keluarga.nomor_kk', $nomorKkBersih)
            ->first();

        if (! $kk || ($dusunTugas && (int) $kk['id_dusun'] !== $dusunTugas)) {
            return redirect()->to('/admin/kependudukan/kk')->with('error', 'Nomor Kartu Keluarga tidak ditemukan atau berada di luar wilayah tugas Anda.');
        }

        $anggota = $this->pendudukModel->where('nomor_kk', $nomorKkBersih)
            ->orderBy('tanggal_lahir', 'ASC')
            ->findAll();

        return view('admin/kependudukan/detail_kk', [
            'judul_halaman' => 'Rincian Kartu Keluarga',
            'kk'            => $kk,
            'anggota'       => $anggota,
        ]);
    }

    public function cekNik()
    {
        $nik      = preg_replace('/\D/', '', (string) $this->request->getGet('nik'));
        $ignoreId = (int) $this->request->getGet('ignore_id');

        if (strlen($nik) !== 16) {
            return $this->response->setJSON([
                'valid'    => false,
                'tersedia' => false,
                'pesan'    => 'NIK harus terdiri dari 16 digit angka.',
            ]);
        }

        $builder = $this->pendudukModel
            ->select('penduduk.id, penduduk.nik, penduduk.nama_lengkap, penduduk.nomor_kk, penduduk.status_dasar, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = penduduk.id_dusun', 'left')
            ->where('penduduk.nik', $nik);

        if ($ignoreId > 0) {
            $builder->where('penduduk.id !=', $ignoreId);
        }

        $data = $builder->first();

        if ($data) {
            return $this->response->setJSON([
                'valid'        => true,
                'tersedia'     => false,
                'nama_lengkap' => $data['nama_lengkap'],
                'nomor_kk'     => $data['nomor_kk'],
                'status_dasar' => $data['status_dasar'],
                'nama_dusun'   => $data['nama_dusun'] ?? '-',
            ]);
        }

        return $this->response->setJSON([
            'valid'    => true,
            'tersedia' => true,
        ]);
    }

    public function cekKk()
    {
        $nomorKk = preg_replace('/\D/', '', (string) $this->request->getGet('nomor_kk'));

        if (strlen($nomorKk) !== 16) {
            return $this->response->setJSON([
                'valid'     => false,
                'ditemukan' => false,
            ]);
        }

        $kk = $this->kkModel
            ->select('kartu_keluarga.*, dusun.nama_dusun')
            ->join('dusun', 'dusun.id = kartu_keluarga.id_dusun', 'left')
            ->where('kartu_keluarga.nomor_kk', $nomorKk)
            ->first();

        $anggota = $this->pendudukModel
            ->select('id, nik, nama_lengkap, jenis_kelamin, tanggal_lahir, status_hubungan_keluarga, status_dasar')
            ->where('nomor_kk', $nomorKk)
            ->orderBy('tanggal_lahir', 'ASC')
            ->findAll();

        $ayah = ['nik' => '', 'nama' => ''];
        $ibu  = ['nik' => '', 'nama' => ''];

        foreach ($anggota as $item) {
            $hub = mb_strtoupper(trim((string) $item['status_hubungan_keluarga']), 'UTF-8');
            $jk  = mb_strtoupper(trim((string) $item['jenis_kelamin']), 'UTF-8');

            if (($hub === 'KEPALA KELUARGA' || $hub === 'SUAMI') && $jk === 'LAKI-LAKI' && $ayah['nama'] === '') {
                $ayah = [
                    'nik'  => $item['nik'],
                    'nama' => $item['nama_lengkap'],
                ];
            }

            if (($hub === 'ISTRI' || ($hub === 'KEPALA KELUARGA' && $jk === 'PEREMPUAN')) && $ibu['nama'] === '') {
                $ibu = [
                    'nik'  => $item['nik'],
                    'nama' => $item['nama_lengkap'],
                ];
            }
        }

        return $this->response->setJSON([
            'valid'     => true,
            'ditemukan' => (bool) ($kk || ! empty($anggota)),
            'kk'        => $kk,
            'anggota'   => $anggota,
            'ayah'      => $ayah,
            'ibu'       => $ibu,
        ]);
    }
}
