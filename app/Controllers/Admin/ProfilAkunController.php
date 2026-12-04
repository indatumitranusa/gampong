<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Config\Database;

class ProfilAkunController extends BaseController
{
    /**
     * Memastikan kolom foto_profil tersedia pada tabel akun_perangkat.
     */
    private function pastikanKolomFotoProfil($db): bool
    {
        if (! $db->tableExists('akun_perangkat')) {
            return false;
        }

        try {
            $cekKolom = $db->query("SHOW COLUMNS FROM `akun_perangkat` LIKE 'foto_profil'")->getRowArray();
            if (! $cekKolom) {
                $db->query("ALTER TABLE `akun_perangkat` ADD COLUMN `foto_profil` VARCHAR(255) NULL");
                $cekUlang = $db->query("SHOW COLUMNS FROM `akun_perangkat` LIKE 'foto_profil'")->getRowArray();
                return (bool) $cekUlang;
            }
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Memperbarui baris akun_perangkat hanya pada kolom yang valid di database.
     */
    private function updateAkunPerangkat($db, int $idAkun, array $data): bool
    {
        try {
            $kolomAda = $db->getFieldNames('akun_perangkat');
            if (in_array('updated_at', $kolomAda, true)) {
                $data['updated_at'] = date('Y-m-d H:i:s');
            }

            $payloadValid = [];
            foreach ($data as $kolom => $nilai) {
                if (in_array($kolom, $kolomAda, true)) {
                    $payloadValid[$kolom] = $nilai;
                }
            }

            if (empty($payloadValid)) {
                return false;
            }

            return (bool) $db->table('akun_perangkat')->where('id', $idAkun)->update($payloadValid);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Menyinkronkan perubahan data akun (nama, username, foto_profil) ke seluruh kunci sesi admin yang aktif.
     */
    private function sinkronkanSesiAdmin(int $idAkun, array $perubahan): void
    {
        $sesiSemua = session()->get();
        if (! is_array($sesiSemua)) {
            return;
        }

        foreach ($sesiSemua as $kunci => $nilai) {
            if (is_array($nilai) && (int) ($nilai['id'] ?? 0) === $idAkun) {
                session()->set((string) $kunci, array_merge($nilai, $perubahan));
            }
        }
    }

    /**
     * Mengambil data lengkap akun perangkat yang sedang masuk.
     */
    private function ambilAkunLogin($db, int $idAkun): ?array
    {
        if ($idAkun <= 0 || ! $db->tableExists('akun_perangkat')) {
            return null;
        }

        $this->pastikanKolomFotoProfil($db);

        $builder = $db->table('akun_perangkat a')->where('a.id', $idAkun);
        if ($db->tableExists('dusun')) {
            $builder->select('a.*, d.nama_dusun')->join('dusun d', 'd.id = a.id_dusun', 'left');
        } else {
            $builder->select('a.*, NULL AS nama_dusun');
        }

        return $builder->get()->getRowArray();
    }

    /**
     * Menghapus file foto lama maupun sisa file lama milik akun yang sama agar penyimpanan tetap hemat.
     */
    private function bersihkanFotoLamaAkun(string $dirUpload, int $idAkun, ?string $namaFileLama = null, ?string $kecualiFile = null): void
    {
        $dirBersih = rtrim($dirUpload, '/\\');

        if ($namaFileLama !== null && trim($namaFileLama) !== '') {
            $bersih = basename(trim($namaFileLama));
            if ($bersih !== '' && $bersih !== $kecualiFile) {
                $pathLama = $dirBersih . DIRECTORY_SEPARATOR . $bersih;
                if (is_file($pathLama)) {
                    @unlink($pathLama);
                }
            }
        }

        // Bersihkan juga file lama berpola profil_{id}_* yang mungkin tertinggal
        $daftarFile = @glob($dirBersih . DIRECTORY_SEPARATOR . 'profil_' . $idAkun . '_*');
        if (is_array($daftarFile)) {
            foreach ($daftarFile as $filePath) {
                if (is_file($filePath) && basename($filePath) !== $kecualiFile) {
                    @unlink($filePath);
                }
            }
        }
    }

    /**
     * Menyimpan dan mengompresi data gambar biner ke maksimal 512x512 px.
     */
    private function simpanDanKompresBinerGambar(string $binerGambar, string $dirTujuan, int $idAkun, int $orientasiExif = 1): ?string
    {
        $info = @getimagesizefromstring($binerGambar);
        if (! $info) {
            return null;
        }

        $mime      = strtolower((string) ($info['mime'] ?? ''));
        $mimeValid = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
        if (! in_array($mime, $mimeValid, true)) {
            return null;
        }

        $dirBersih = rtrim($dirTujuan, '/\\');
        $stamp     = time() . '_' . mt_rand(100, 999);

        // Jika ekstensi PHP GD tersedia, kompres dan ubah ukuran ke maksimal 512x512 JPEG
        if (function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor') && function_exists('imagejpeg')) {
            $sumber = @imagecreatefromstring($binerGambar);
            if ($sumber) {
                if ($orientasiExif !== 1 && function_exists('imagerotate')) {
                    $sumber = match ($orientasiExif) {
                        3       => @imagerotate($sumber, 180, 0) ?: $sumber,
                        6       => @imagerotate($sumber, -90, 0) ?: $sumber,
                        8       => @imagerotate($sumber, 90, 0) ?: $sumber,
                        default => $sumber,
                    };
                }

                $lebarAsli  = imagesx($sumber);
                $tinggiAsli = imagesy($sumber);

                if ($lebarAsli > 0 && $tinggiAsli > 0) {
                    $batasMaks  = 512;
                    $skala      = min(1.0, $batasMaks / max($lebarAsli, $tinggiAsli));
                    $lebarBaru  = max(1, (int) round($lebarAsli * $skala));
                    $tinggiBaru = max(1, (int) round($tinggiAsli * $skala));

                    $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);
                    $putih  = imagecolorallocate($kanvas, 255, 255, 255);
                    imagefill($kanvas, 0, 0, $putih);
                    imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli);

                    $namaBaru   = 'profil_' . $idAkun . '_' . $stamp . '.jpg';
                    $pathTujuan = $dirBersih . DIRECTORY_SEPARATOR . $namaBaru;
                    $tersimpan  = @imagejpeg($kanvas, $pathTujuan, 84);

                    imagedestroy($sumber);
                    imagedestroy($kanvas);

                    if ($tersimpan && is_file($pathTujuan) && filesize($pathTujuan) > 0) {
                        return $namaBaru;
                    }
                } else {
                    imagedestroy($sumber);
                }
            }
        }

        // Cadangan langsung ke disk apabila GD tidak aktif atau format tidak didukung GD (sudah terkompresi dari kanvas browser)
        $ekstensi = match ($mime) {
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            default      => 'jpg',
        };

        $namaCadangan = 'profil_' . $idAkun . '_' . $stamp . '.' . $ekstensi;
        $pathCadangan = $dirBersih . DIRECTORY_SEPARATOR . $namaCadangan;

        if (@file_put_contents($pathCadangan, $binerGambar) !== false && is_file($pathCadangan) && filesize($pathCadangan) > 0) {
            return $namaCadangan;
        }

        return null;
    }

    /**
     * Endpoint untuk menampilkan file foto profil secara langsung dan konsisten.
     */
    public function foto(string $namaFile)
    {
        $bersih      = basename(trim($namaFile));
        $pathLengkap = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profil' . DIRECTORY_SEPARATOR . $bersih;

        if ($bersih === '' || ! is_file($pathLengkap)) {
            return $this->response->setStatusCode(404);
        }

        $info = @getimagesize($pathLengkap);
        $mime = is_array($info) && ! empty($info['mime']) ? $info['mime'] : 'image/jpeg';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'public, max-age=86400')
            ->setBody((string) file_get_contents($pathLengkap));
    }

    /**
     * Halaman Pengaturan Akun Mandiri (Foto Profil, Profil, Username, Kata Sandi, & Ringkasan Otoritas).
     */
    public function index()
    {
        $adminLogin = perangkat_login() ?? [];
        $idLogin    = (int) ($adminLogin['id'] ?? 0);
        $db         = Database::connect();

        $akun = $this->ambilAkunLogin($db, $idLogin);
        if (! $akun) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Data akun pengguna tidak ditemukan.');
        }

        $this->sinkronkanSesiAdmin($idLogin, [
            'foto_profil' => $akun['foto_profil'] ?? null,
        ]);

        $kamusModul = function_exists('daftar_modul_otoritas') ? daftar_modul_otoritas() : [];
        $hakAkses   = json_decode((string) ($akun['hak_akses'] ?? ''), true);
        if (! is_array($hakAkses)) {
            $hakAkses = [];
        }

        $ringkasanAkses = [];
        foreach ($kamusModul as $kodeModul => $meta) {
            $izinModul = $hakAkses[$kodeModul] ?? [];
            if (! is_array($izinModul)) {
                continue;
            }
            $labelAksiAktif = [];
            foreach (($meta['aksi'] ?? []) as $kodeAksi => $labelAksi) {
                if (! empty($izinModul[$kodeAksi])) {
                    $labelAksiAktif[] = $labelAksi;
                }
            }
            if (! empty($labelAksiAktif)) {
                $ringkasanAkses[] = [
                    'grup' => $meta['grup'] ?? 'Umum',
                    'nama' => $meta['nama'] ?? $kodeModul,
                    'aksi' => $labelAksiAktif,
                ];
            }
        }

        return view('admin/akun/profil', [
            'judul_halaman'  => 'Pengaturan Akun Saya',
            'sebutanDesa'    => pengaturan_desa('sebutan_desa', 'Gampong'),
            'akun'           => $akun,
            'isSuperAdmin'   => (int) ($akun['super_admin'] ?? 0) === 1,
            'ringkasanAkses' => $ringkasanAkses,
        ]);
    }

    /**
     * Mengunggah foto profil hasil crop & kompresi serta otomatis menimpa/menghapus foto lama.
     */
    public function simpanFoto()
    {
        $adminLogin = perangkat_login() ?? [];
        $idLogin    = (int) ($adminLogin['id'] ?? 0);
        $db         = Database::connect();

        $akun = $this->ambilAkunLogin($db, $idLogin);
        if (! $akun) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Sesi akun tidak valid.');
        }

        if (! $this->pastikanKolomFotoProfil($db)) {
            return redirect()->to(site_url('admin/profil-akun'))
                ->with('error', 'Kolom foto_profil pada tabel akun_perangkat gagal disiapkan.');
        }

        $binerGambar   = null;
        $orientasiExif = 1;

        // 1. Prioritaskan hasil potongan & kompresi dari kanvas browser (Base64)
        $fotoCropped = trim((string) ($this->request->getPost('foto_cropped') ?? ''));
        if ($fotoCropped !== '' && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $fotoCropped, $cocok)) {
            $decoded = base64_decode($cocok[2], true);
            if ($decoded !== false && strlen($decoded) > 0) {
                if (strlen($decoded) > 6 * 1024 * 1024) {
                    return redirect()->to(site_url('admin/profil-akun'))
                        ->with('error', 'Ukuran hasil potongan gambar terlalu besar.');
                }
                $binerGambar = $decoded;
            }
        }

        // 2. Cadangan jika dikirim lewat input file standar
        if ($binerGambar === null) {
            $file = $this->request->getFile('foto_profil');
            if ($file && $file->isValid() && ! $file->hasMoved()) {
                if ($file->getSizeByUnit('mb') > 10) {
                    return redirect()->to(site_url('admin/profil-akun'))
                        ->with('error', 'Ukuran file foto maksimal 10 MB.');
                }

                $tmpPath = $file->getTempName();
                if (function_exists('exif_read_data')) {
                    $exif          = @exif_read_data($tmpPath);
                    $orientasiExif = (int) ($exif['Orientation'] ?? 1);
                }

                $isiFile = @file_get_contents($tmpPath);
                if ($isiFile !== false && strlen($isiFile) > 0) {
                    $binerGambar = $isiFile;
                }
            }
        }

        if ($binerGambar === null) {
            return redirect()->to(site_url('admin/profil-akun'))
                ->with('error', 'Tidak ada data gambar yang diterima. Silakan pilih foto dan klik Terapkan Potongan.');
        }

        $dirUpload = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profil';
        if (! is_dir($dirUpload) && ! @mkdir($dirUpload, 0755, true)) {
            return redirect()->to(site_url('admin/profil-akun'))
                ->with('error', 'Folder penyimpanan uploads/profil tidak dapat dibuat.');
        }

        $indexKosong = $dirUpload . DIRECTORY_SEPARATOR . 'index.html';
        if (! is_file($indexKosong)) {
            @file_put_contents($indexKosong, '');
        }

        $fotoLama     = (string) ($akun['foto_profil'] ?? '');
        $namaFileBaru = $this->simpanDanKompresBinerGambar($binerGambar, $dirUpload, $idLogin, $orientasiExif);

        if (! $namaFileBaru) {
            return redirect()->to(site_url('admin/profil-akun'))
                ->with('error', 'Format gambar tidak valid atau gagal disimpan ke disk.');
        }

        $tersimpanDb = $this->updateAkunPerangkat($db, $idLogin, [
            'foto_profil' => $namaFileBaru,
        ]);

        if (! $tersimpanDb) {
            $this->bersihkanFotoLamaAkun($dirUpload, $idLogin, $namaFileBaru, $fotoLama);
            return redirect()->to(site_url('admin/profil-akun'))
                ->with('error', 'Gagal memperbarui kolom foto_profil pada database.');
        }

        // Hapus foto lama agar tidak menumpuk di penyimpanan server
        $this->bersihkanFotoLamaAkun($dirUpload, $idLogin, $fotoLama, $namaFileBaru);

        $this->sinkronkanSesiAdmin($idLogin, [
            'foto_profil' => $namaFileBaru,
        ]);

        return redirect()->to(site_url('admin/profil-akun'))
            ->with('sukses', 'Foto profil berhasil dipotong, dikompresi, dan disimpan.');
    }

    /**
     * Menghapus foto profil saat ini dan membersihkan filenya dari penyimpanan.
     */
    public function hapusFoto()
    {
        $adminLogin = perangkat_login() ?? [];
        $idLogin    = (int) ($adminLogin['id'] ?? 0);
        $db         = Database::connect();

        $akun = $this->ambilAkunLogin($db, $idLogin);
        if (! $akun) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Sesi akun tidak valid.');
        }

        $dirUpload = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'profil';
        $fotoLama  = (string) ($akun['foto_profil'] ?? '');
        $this->bersihkanFotoLamaAkun($dirUpload, $idLogin, $fotoLama, null);

        $this->updateAkunPerangkat($db, $idLogin, [
            'foto_profil' => null,
        ]);

        $this->sinkronkanSesiAdmin($idLogin, [
            'foto_profil' => null,
        ]);

        return redirect()->to(site_url('admin/profil-akun'))
            ->with('sukses', 'Foto profil berhasil dihapus dari penyimpanan.');
    }

    /**
     * Memperbarui nama lengkap, NIK, dan username login milik sendiri.
     */
    public function simpanProfil()
    {
        $adminLogin = perangkat_login() ?? [];
        $idLogin    = (int) ($adminLogin['id'] ?? 0);
        $db         = Database::connect();

        $akun = $this->ambilAkunLogin($db, $idLogin);
        if (! $akun) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Sesi akun tidak valid.');
        }

        $namaLengkap = trim((string) ($this->request->getPost('nama_lengkap') ?? ''));
        $nik         = (string) preg_replace('/\D/', '', (string) ($this->request->getPost('nik') ?? ''));
        $username    = strtolower(trim((string) ($this->request->getPost('username') ?? '')));

        if ($namaLengkap === '') {
            return redirect()->back()->withInput()->with('error', 'Nama lengkap wajib diisi.');
        }

        if ($nik !== '' && strlen($nik) !== 16) {
            return redirect()->back()->withInput()->with('error', 'NIK harus terdiri dari 16 digit angka atau dikosongkan.');
        }

        if (! preg_match('/^[a-z0-9._]{4,40}$/', $username)) {
            return redirect()->back()->withInput()->with('error', 'Username harus 4–40 karakter huruf kecil, angka, titik, atau garis bawah tanpa spasi.');
        }

        $usernameTerpakai = $db->table('akun_perangkat')
            ->where('LOWER(username)', $username)
            ->where('id !=', $idLogin)
            ->countAllResults() > 0;

        if ($usernameTerpakai) {
            return redirect()->back()->withInput()->with('error', 'Username "' . $username . '" sudah digunakan oleh akun lain.');
        }

        $this->updateAkunPerangkat($db, $idLogin, [
            'nama_lengkap' => $namaLengkap,
            'nik'          => $nik !== '' ? $nik : null,
            'username'     => $username,
        ]);

        $this->sinkronkanSesiAdmin($idLogin, [
            'nama_lengkap' => $namaLengkap,
            'username'     => $username,
        ]);

        return redirect()->to(site_url('admin/profil-akun'))
            ->with('sukses', 'Informasi profil dan username login Anda berhasil diperbarui.');
    }

    /**
     * Mengganti kata sandi akun yang sedang login dengan verifikasi sandi lama.
     */
    public function simpanSandi()
    {
        $adminLogin = perangkat_login() ?? [];
        $idLogin    = (int) ($adminLogin['id'] ?? 0);
        $db         = Database::connect();

        $akun = $this->ambilAkunLogin($db, $idLogin);
        if (! $akun) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Sesi akun tidak valid.');
        }

        $sandiLama       = (string) ($this->request->getPost('password_lama') ?? '');
        $sandiBaru       = (string) ($this->request->getPost('password_baru') ?? '');
        $konfirmasiSandi = (string) ($this->request->getPost('konfirmasi_password') ?? '');

        if ($sandiLama === '' || ! password_verify($sandiLama, (string) ($akun['password_hash'] ?? ''))) {
            return redirect()->to(site_url('admin/profil-akun'))->with('error', 'Kata sandi saat ini tidak sesuai.');
        }

        if (strlen($sandiBaru) < 6) {
            return redirect()->to(site_url('admin/profil-akun'))->with('error', 'Kata sandi baru minimal harus 6 karakter.');
        }

        if ($sandiBaru !== $konfirmasiSandi) {
            return redirect()->to(site_url('admin/profil-akun'))->with('error', 'Konfirmasi kata sandi baru tidak cocok.');
        }

        if (password_verify($sandiBaru, (string) ($akun['password_hash'] ?? ''))) {
            return redirect()->to(site_url('admin/profil-akun'))->with('error', 'Kata sandi baru tidak boleh sama dengan kata sandi lama.');
        }

        $this->updateAkunPerangkat($db, $idLogin, [
            'password_hash' => password_hash($sandiBaru, PASSWORD_DEFAULT),
        ]);

        return redirect()->to(site_url('admin/profil-akun'))
            ->with('sukses', 'Kata sandi akun Anda berhasil diperbarui.');
    }
}
