<?php

namespace App\Controllers\Warga;

use App\Controllers\Admin\PengaduanController as AdminPengaduanController;
use App\Controllers\BaseController;
use Config\Database;

class PengaduanController extends BaseController
{
    private function ambilDataWarga(): array
    {
        if (function_exists('warga_login')) {
            return warga_login() ?? [];
        }
        return (array) (session()->get('warga_login') ?? []);
    }

    private function parseTanggalIndo(?string $tanggal): ?string
    {
        $bersih = trim((string) $tanggal);
        if ($bersih === '') {
            return null;
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $bersih, $m)) {
            $hari  = (int) $m[1];
            $bulan = (int) $m[2];
            $tahun = (int) $m[3];
            if (checkdate($bulan, $hari, $tahun)) {
                return sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
            }
        }
        return null;
    }

    private function buatNomorTiket($db): string
    {
        $awalan = 'ADU-' . date('Ym') . '-';
        $urut   = 1;
        while (true) {
            $tiket = $awalan . str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
            if ($db->table('pengaduan_warga')->where('nomor_tiket', $tiket)->countAllResults() === 0) {
                return $tiket;
            }
            $urut++;
        }
    }

    public function index()
    {
        $warga = $this->ambilDataWarga();
        if (empty($warga)) {
            return redirect()->to(site_url('warga/login'))->with('error', 'Silakan masuk terlebih dahulu ke portal warga.');
        }

        $db = Database::connect();
        AdminPengaduanController::pastikanTabelPengaduan($db);

        $idWarga  = (int) ($warga['id'] ?? 0);
        $nikWarga = trim((string) ($warga['nik'] ?? ''));

        $builder = $db->table('pengaduan_warga')->groupStart()
            ->where('id_warga', $idWarga);
        if ($nikWarga !== '') {
            $builder->orWhere('nik_pelapor', $nikWarga);
        }
        $builder->groupEnd();

        $daftarPengaduan = $builder->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        $sebutanDesa     = pengaturan_desa('sebutan_desa', 'Gampong');

        return view('warga/pengaduan/index', [
            'judul_halaman'   => 'Pengaduan & Aspirasi Saya',
            'sebutanDesa'     => $sebutanDesa,
            'wargaLogin'      => $warga,
            'daftarPengaduan' => $daftarPengaduan,
            'kategoriList'    => [
                'Infrastruktur & Pembangunan',
                'Pelayanan Administrasi Gampong',
                'Bantuan Sosial & Kesejahteraan',
                'Kebersihan & Lingkungan Hidup',
                'Keamanan & Ketertiban Gampong',
                'Kesehatan, Posyandu & Stunting',
                'Pertanian, Irigasi & Ekonomi',
                'Aspirasi & Usulan Musyawarah',
            ],
        ]);
    }

    public function simpan()
    {
        $warga = $this->ambilDataWarga();
        if (empty($warga)) {
            return redirect()->to(site_url('warga/login'))->with('error', 'Sesi warga telah berakhir. Silakan masuk kembali.');
        }

        $db = Database::connect();
        AdminPengaduanController::pastikanTabelPengaduan($db);

        $kategori       = trim((string) ($this->request->getPost('kategori') ?? ''));
        $judul          = trim((string) ($this->request->getPost('judul') ?? ''));
        $lokasiKejadian = trim((string) ($this->request->getPost('lokasi_kejadian') ?? ''));
        $tglKejadianRaw = trim((string) ($this->request->getPost('tanggal_kejadian') ?? ''));
        $isiPengaduan   = trim((string) ($this->request->getPost('isi_pengaduan') ?? ''));
        $noHp           = trim((string) ($this->request->getPost('no_hp_pelapor') ?? ($warga['no_hp'] ?? '')));
        $anonim         = (int) ($this->request->getPost('anonim') ?? 0) === 1 ? 1 : 0;

        if ($kategori === '' || $judul === '' || $isiPengaduan === '') {
            return redirect()->back()->withInput()->with('error', 'Kategori, judul laporan, dan uraian pengaduan wajib diisi.');
        }

        $tglKejadian = $this->parseTanggalIndo($tglKejadianRaw);
        if ($tglKejadianRaw !== '' && $tglKejadian === null) {
            return redirect()->back()->withInput()->with('error', 'Tanggal kejadian tidak valid. Gunakan format standar dd/mm/yyyy.');
        }

        $upload = AdminPengaduanController::prosesUnggahBukti($this->request, 'lampiran_bukti');
        if (! $upload['sukses']) {
            return redirect()->back()->withInput()->with('error', $upload['pesan'] ?? 'Gagal mengunggah lampiran bukti.');
        }

        $sekarang   = date('Y-m-d H:i:s');
        $nomorTiket = $this->buatNomorTiket($db);

        $db->table('pengaduan_warga')->insert([
            'nomor_tiket'        => $nomorTiket,
            'id_warga'           => ! empty($warga['id']) ? (int) $warga['id'] : null,
            'nik_pelapor'        => $warga['nik'] ?? null,
            'nama_pelapor'       => (string) ($warga['nama_lengkap'] ?? 'Warga Gampong'),
            'no_hp_pelapor'      => $noHp !== '' ? $noHp : null,
            'dusun'              => $warga['dusun'] ?? null,
            'anonim'             => $anonim,
            'kategori'           => $kategori,
            'judul'              => $judul,
            'lokasi_kejadian'    => $lokasiKejadian !== '' ? $lokasiKejadian : null,
            'tanggal_kejadian'   => $tglKejadian ?? date('Y-m-d'),
            'isi_pengaduan'      => $isiPengaduan,
            'lampiran_bukti'     => $upload['nama_file'] ?? null,
            'lampiran_nama_asli' => $upload['nama_file_asli'] ?? null,
            'status'             => 'menunggu',
            'prioritas'          => 'normal',
            'created_at'         => $sekarang,
            'updated_at'         => $sekarang,
        ]);

        return redirect()->to(site_url('warga/pengaduan'))
            ->with('sukses', 'Laporan pengaduan berhasil dikirim dengan Nomor Tiket #' . $nomorTiket . '.');
    }

    public function detail(int $id)
    {
        $warga = $this->ambilDataWarga();
        if (empty($warga)) {
            return redirect()->to(site_url('warga/login'));
        }

        $db = Database::connect();
        AdminPengaduanController::pastikanTabelPengaduan($db);

        $pengaduan = $db->table('pengaduan_warga')->where('id', $id)->get()->getRowArray();
        if (! $pengaduan) {
            return redirect()->to(site_url('warga/pengaduan'))->with('error', 'Laporan pengaduan tidak ditemukan.');
        }

        $idWarga  = (int) ($warga['id'] ?? 0);
        $nikWarga = trim((string) ($warga['nik'] ?? ''));
        $milikWarga = ((int) ($pengaduan['id_warga'] ?? 0) === $idWarga && $idWarga > 0)
            || ($nikWarga !== '' && ($pengaduan['nik_pelapor'] ?? '') === $nikWarga);

        if (! $milikWarga) {
            return redirect()->to(site_url('warga/pengaduan'))->with('error', 'Anda tidak memiliki akses ke laporan tersebut.');
        }

        $riwayat = $db->table('pengaduan_riwayat')
            ->where('id_pengaduan', $id)
            ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('warga/pengaduan/detail', [
            'judul_halaman' => 'Tiket Pengaduan #' . $pengaduan['nomor_tiket'],
            'sebutanDesa'   => pengaturan_desa('sebutan_desa', 'Gampong'),
            'pengaduan'     => $pengaduan,
            'riwayat'       => $riwayat,
        ]);
    }

    public function balas(int $id)
    {
        $warga = $this->ambilDataWarga();
        if (empty($warga)) {
            return redirect()->to(site_url('warga/login'));
        }

        $db = Database::connect();
        AdminPengaduanController::pastikanTabelPengaduan($db);

        $pengaduan = $db->table('pengaduan_warga')->where('id', $id)->get()->getRowArray();
        if (! $pengaduan) {
            return redirect()->to(site_url('warga/pengaduan'))->with('error', 'Laporan pengaduan tidak ditemukan.');
        }

        $pesan = trim((string) ($this->request->getPost('pesan') ?? ''));
        if ($pesan === '') {
            return redirect()->back()->with('error', 'Pesan tanggapan tidak boleh kosong.');
        }

        $upload = AdminPengaduanController::prosesUnggahBukti($this->request, 'lampiran_balasan');
        if (! $upload['sukses']) {
            return redirect()->back()->with('error', $upload['pesan'] ?? 'Gagal mengunggah lampiran.');
        }

        $sekarang = date('Y-m-d H:i:s');
        $db->table('pengaduan_riwayat')->insert([
            'id_pengaduan'     => $id,
            'pengirim_tipe'    => 'warga',
            'nama_pengirim'    => (string) ($warga['nama_lengkap'] ?? 'Warga Pelapor'),
            'jabatan_pengirim' => 'Warga Pelapor',
            'pesan'            => $pesan,
            'lampiran_file'    => ! empty($upload['ada']) ? ($upload['nama_file'] ?? null) : null,
            'created_at'       => $sekarang,
        ]);

        $db->table('pengaduan_warga')->where('id', $id)->update(['updated_at' => $sekarang]);

        return redirect()->to(site_url('warga/pengaduan/detail/' . $id))
            ->with('sukses', 'Keterangan tambahan berhasil dikirim ke perangkat gampong.');
    }
}
