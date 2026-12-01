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

    private function referensiDukcapil(): array
    {
        return [
            'agama' => [
                'ISLAM',
                'KRISTEN',
                'KATHOLIK',
                'HINDU',
                'BUDHA',
                'KHONGHUCU',
                'KEPERCAYAAN TERHADAP TUHAN YME',
            ],
            'pendidikan_kk' => [
                'TIDAK / BELUM SEKOLAH',
                'BELUM TAMAT SD / SEDERAJAT',
                'TAMAT SD / SEDERAJAT',
                'SLTP / SEDERAJAT',
                'SLTA / SEDERAJAT',
                'DIPLOMA I / II',
                'AKADEMI / DIPLOMA III / S. MUDA',
                'DIPLOMA IV / STRATA I',
                'STRATA II',
                'STRATA III',
            ],
            'status_perkawinan' => [
                'BELUM KAWIN',
                'KAWIN TERCATAT',
                'KAWIN BELUM TERCATAT',
                'CERAI HIDUP',
                'CERAI MATI',
            ],
            'status_hubungan' => [
                'KEPALA KELUARGA',
                'SUAMI',
                'ISTRI',
                'ANAK',
                'MENANTU',
                'CUCU',
                'ORANGTUA',
                'MERTUA',
                'FAMILI LAIN',
                'PEMBANTU',
                'LAINNYA',
            ],
            'golongan_darah' => [
                'A', 'B', 'AB', 'O',
                'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-',
                'TIDAK TAHU',
            ],
        ];
    }

    public function index()
    {
        if (! punya_akses('penduduk', 'lihat')) {
            return redirect()->to('/admin/dashboard')->with('error', 'Anda tidak memiliki hak akses untuk melihat data penduduk.');
        }

        $dusunTugas  = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $kataKunci   = trim((string) $this->request->getGet('q'));
        $filterDusun = $dusunTugas ?: (int) $this->request->getGet('dusun');
        $statusDasar = strtoupper(trim((string) ($this->request->getGet('status') ?: 'HIDUP')));

        $db          = Database::connect();
        $daftarDusun = $db->table('dusun')->where('aktif', 1)->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/index', [
            'judul_halaman' => 'Pusat Data Kependudukan',
            'statistik'     => $this->pendudukModel->rekapStatistik($filterDusun ?: null),
            'daftarWarga'   => $this->pendudukModel->daftarLengkap($kataKunci, $filterDusun ?: null, $statusDasar)->paginate(20, 'penduduk'),
            'pager'         => $this->pendudukModel->pager,
            'daftarDusun'   => $daftarDusun,
            'kataKunci'     => $kataKunci,
            'filterDusun'   => $filterDusun,
            'statusDasar'   => $statusDasar,
            'terkunciDusun' => $dusunTugas,
        ]);
    }

    public function tambah()
    {
        if (! punya_akses('penduduk', 'tambah')) {
            return redirect()->to('/admin/kependudukan/penduduk')->with('error', 'Anda tidak memiliki hak akses untuk menambah data penduduk.');
        }

        $dusunTugas  = filter_dusun_aktif() ? (int) filter_dusun_aktif() : null;
        $db          = Database::connect();
        $daftarDusun = $db->table('dusun')->where('aktif', 1)->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/form', [
            'judul_halaman' => 'Tambah Biodata Penduduk',
            'mode'          => 'tambah',
            'penduduk'      => null,
            'daftarDusun'   => $daftarDusun,
            'referensi'     => $this->referensiDukcapil(),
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

        $aturan = [
            'nik'                      => 'required|exact_length[16]|numeric|is_unique[penduduk.nik]',
            'nomor_kk'                 => 'required|exact_length[16]|numeric',
            'nama_lengkap'             => 'required|min_length[2]|max_length[150]',
            'jenis_kelamin'            => 'required|in_list[LAKI-LAKI,PEREMPUAN]',
            'tempat_lahir'             => 'required|max_length[100]',
            'tanggal_lahir'            => 'required|valid_date[Y-m-d]',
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
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $namaLengkap = trim((string) $this->request->getPost('nama_lengkap'));
        $statusHub   = strtoupper(trim((string) $this->request->getPost('status_hubungan_keluarga')));
        $alamat      = mb_strtoupper(trim((string) $this->request->getPost('alamat_sekarang')), 'UTF-8');

        $kk = $this->kkModel->where('nomor_kk', $nomorKk)->first();
        if (! $kk) {
            $idKk = $this->kkModel->insert([
                'nomor_kk'             => $nomorKk,
                'kepala_keluarga_nik'  => $statusHub === 'KEPALA KELUARGA' ? $nik : null,
                'kepala_keluarga_nama' => $statusHub === 'KEPALA KELUARGA' ? $namaLengkap : mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
                'id_dusun'             => $idDusun,
                'alamat'               => $alamat,
                'status_kk'            => 'AKTIF',
            ], true);
        } else {
            $idKk = $kk['id'];
            if ($statusHub === 'KEPALA KELUARGA') {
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
            'jenis_kelamin'            => strtoupper((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'             => mb_strtoupper(trim((string) $this->request->getPost('tempat_lahir')), 'UTF-8'),
            'tanggal_lahir'            => $this->request->getPost('tanggal_lahir'),
            'agama'                    => strtoupper((string) $this->request->getPost('agama')),
            'pendidikan_kk'            => strtoupper((string) $this->request->getPost('pendidikan_kk')),
            'jenis_pekerjaan'          => mb_strtoupper(trim((string) $this->request->getPost('jenis_pekerjaan')), 'UTF-8'),
            'golongan_darah'           => strtoupper((string) ($this->request->getPost('golongan_darah') ?: 'TIDAK TAHU')),
            'status_perkawinan'        => strtoupper((string) $this->request->getPost('status_perkawinan')),
            'tanggal_perkawinan'       => $this->request->getPost('tanggal_perkawinan') ?: null,
            'status_hubungan_keluarga' => $statusHub,
            'kewarganegaraan'          => strtoupper((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI')),
            'no_paspor'                => mb_strtoupper(trim((string) $this->request->getPost('no_paspor')), 'UTF-8') ?: null,
            'no_kitap'                 => mb_strtoupper(trim((string) $this->request->getPost('no_kitap')), 'UTF-8') ?: null,
            'nik_ayah'                 => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ayah')) ?: null,
            'nama_ayah'                => mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
            'nik_ibu'                  => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ibu')) ?: null,
            'nama_ibu'                 => mb_strtoupper(trim((string) $this->request->getPost('nama_ibu')), 'UTF-8'),
            'id_dusun'                 => $idDusun,
            'alamat_sekarang'          => $alamat,
            'no_telepon'               => preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_telepon')) ?: null,
            'status_dasar'             => 'HIDUP',
        ]);

        return redirect()->to('/admin/kependudukan/penduduk')->with('sukses', 'Data penduduk atas nama ' . $namaLengkap . ' berhasil disimpan.');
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

        $db          = Database::connect();
        $daftarDusun = $db->table('dusun')->where('aktif', 1)->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/form', [
            'judul_halaman' => 'Perbarui Biodata Penduduk',
            'mode'          => 'ubah',
            'penduduk'      => $penduduk,
            'daftarDusun'   => $daftarDusun,
            'referensi'     => $this->referensiDukcapil(),
            'terkunciDusun' => $dusunTugas,
        ]);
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

        $aturan = [
            'nik'                      => "required|exact_length[16]|numeric|is_unique[penduduk.nik,id,{$id}]",
            'nomor_kk'                 => 'required|exact_length[16]|numeric',
            'nama_lengkap'             => 'required|min_length[2]|max_length[150]',
            'jenis_kelamin'            => 'required|in_list[LAKI-LAKI,PEREMPUAN]',
            'tempat_lahir'             => 'required|max_length[100]',
            'tanggal_lahir'            => 'required|valid_date[Y-m-d]',
            'agama'                    => 'required',
            'pendidikan_kk'            => 'required',
            'jenis_pekerjaan'          => 'required|max_length[100]',
            'status_perkawinan'        => 'required',
            'status_hubungan_keluarga' => 'required',
            'nama_ayah'                => 'required|max_length[150]',
            'nama_ibu'                 => 'required|max_length[150]',
            'id_dusun'                 => 'required|integer|greater_than[0]',
            'status_dasar'             => 'required|in_list[HIDUP,MATI,PINDAH,HILANG]',
        ];

        $inputValidasi = array_merge($this->request->getPost(), [
            'nik'      => $nik,
            'nomor_kk' => $nomorKk,
            'id_dusun' => $idDusun,
        ]);

        if (! $this->validateData($inputValidasi, $aturan)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $namaLengkap = trim((string) $this->request->getPost('nama_lengkap'));
        $statusHub   = strtoupper(trim((string) $this->request->getPost('status_hubungan_keluarga')));
        $alamat      = mb_strtoupper(trim((string) $this->request->getPost('alamat_sekarang')), 'UTF-8');

        $kk = $this->kkModel->where('nomor_kk', $nomorKk)->first();
        if (! $kk) {
            $idKk = $this->kkModel->insert([
                'nomor_kk'             => $nomorKk,
                'kepala_keluarga_nik'  => $statusHub === 'KEPALA KELUARGA' ? $nik : null,
                'kepala_keluarga_nama' => $statusHub === 'KEPALA KELUARGA' ? $namaLengkap : mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
                'id_dusun'             => $idDusun,
                'alamat'               => $alamat,
                'status_kk'            => 'AKTIF',
            ], true);
        } else {
            $idKk = $kk['id'];
            if ($statusHub === 'KEPALA KELUARGA') {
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
            'jenis_kelamin'            => strtoupper((string) $this->request->getPost('jenis_kelamin')),
            'tempat_lahir'             => mb_strtoupper(trim((string) $this->request->getPost('tempat_lahir')), 'UTF-8'),
            'tanggal_lahir'            => $this->request->getPost('tanggal_lahir'),
            'agama'                    => strtoupper((string) $this->request->getPost('agama')),
            'pendidikan_kk'            => strtoupper((string) $this->request->getPost('pendidikan_kk')),
            'jenis_pekerjaan'          => mb_strtoupper(trim((string) $this->request->getPost('jenis_pekerjaan')), 'UTF-8'),
            'golongan_darah'           => strtoupper((string) ($this->request->getPost('golongan_darah') ?: 'TIDAK TAHU')),
            'status_perkawinan'        => strtoupper((string) $this->request->getPost('status_perkawinan')),
            'tanggal_perkawinan'       => $this->request->getPost('tanggal_perkawinan') ?: null,
            'status_hubungan_keluarga' => $statusHub,
            'kewarganegaraan'          => strtoupper((string) ($this->request->getPost('kewarganegaraan') ?: 'WNI')),
            'no_paspor'                => mb_strtoupper(trim((string) $this->request->getPost('no_paspor')), 'UTF-8') ?: null,
            'no_kitap'                 => mb_strtoupper(trim((string) $this->request->getPost('no_kitap')), 'UTF-8') ?: null,
            'nik_ayah'                 => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ayah')) ?: null,
            'nama_ayah'                => mb_strtoupper(trim((string) $this->request->getPost('nama_ayah')), 'UTF-8'),
            'nik_ibu'                  => preg_replace('/\D/', '', (string) $this->request->getPost('nik_ibu')) ?: null,
            'nama_ibu'                 => mb_strtoupper(trim((string) $this->request->getPost('nama_ibu')), 'UTF-8'),
            'id_dusun'                 => $idDusun,
            'alamat_sekarang'          => $alamat,
            'no_telepon'               => preg_replace('/[^0-9+]/', '', (string) $this->request->getPost('no_telepon')) ?: null,
            'status_dasar'             => strtoupper((string) $this->request->getPost('status_dasar')),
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

        $db          = Database::connect();
        $daftarDusun = $db->table('dusun')->where('aktif', 1)->orderBy('nama_dusun', 'ASC')->get()->getResultArray();

        return view('admin/kependudukan/kartu_keluarga', [
            'judul_halaman' => 'Data Kartu Keluarga',
            'daftarKk'      => $this->kkModel->daftarLengkap($kataKunci, $filterDusun ?: null)->paginate(20, 'kk'),
            'pager'         => $this->kkModel->pager,
            'daftarDusun'   => $daftarDusun,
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
}
