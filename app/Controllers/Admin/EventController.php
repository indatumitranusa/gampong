<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\EventModel;
use CodeIgniter\Database\BaseConnection;

class EventController extends BaseController
{
    protected BaseConnection $db;
    protected EventModel $eventModel;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
        $this->pastikanTabelEvent();
        $this->eventModel = new EventModel();
    }

    private function pastikanTabelEvent(): void
    {
        if (! $this->db->tableExists('event')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `event` (
                `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                `judul` VARCHAR(200) NOT NULL,
                `slug` VARCHAR(220) NOT NULL,
                `jenis` ENUM('event', 'banner') NOT NULL DEFAULT 'event',
                `ringkasan` VARCHAR(300) NULL DEFAULT NULL,
                `deskripsi` TEXT NULL DEFAULT NULL,
                `gambar` VARCHAR(255) NULL DEFAULT NULL,
                `lokasi` VARCHAR(200) NULL DEFAULT NULL,
                `tanggal_mulai` DATE NULL DEFAULT NULL,
                `tanggal_selesai` DATE NULL DEFAULT NULL,
                `waktu_mulai` TIME NULL DEFAULT NULL,
                `waktu_selesai` TIME NULL DEFAULT NULL,
                `tautan_eksternal` VARCHAR(255) NULL DEFAULT NULL,
                `teks_tombol` VARCHAR(60) NULL DEFAULT 'Selengkapnya',
                `tampil_banner_utama` TINYINT(1) NOT NULL DEFAULT 1,
                `urutan` INT(11) NOT NULL DEFAULT 0,
                `status` ENUM('aktif', 'draft', 'selesai') NOT NULL DEFAULT 'aktif',
                `dibuat_oleh` INT(11) UNSIGNED NULL DEFAULT NULL,
                `diubah_oleh` INT(11) UNSIGNED NULL DEFAULT NULL,
                `created_at` DATETIME NULL DEFAULT NULL,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_event_slug` (`slug`),
                KEY `idx_event_status_urutan` (`status`, `urutan`),
                KEY `idx_event_tanggal` (`tanggal_mulai`, `tanggal_selesai`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
        }
    }

    private function cekIzin(string $aksi = 'lihat'): bool
    {
        $admin = function_exists('perangkat_login') ? perangkat_login() : [];
        if ((int) ($admin['super_admin'] ?? 0) === 1) {
            return true;
        }

        if (! function_exists('punya_akses')) {
            return true;
        }

        if ($aksi === 'lihat') {
            return punya_akses('event', 'lihat')
                || punya_akses('event', 'kelola')
                || punya_akses('event', 'tambah')
                || punya_akses('event', 'ubah')
                || (function_exists('punya_akses_modul') && punya_akses_modul('event'));
        }

        return punya_akses('event', 'kelola')
            || punya_akses('event', $aksi)
            || punya_akses('event', 'tambah')
            || punya_akses('event', 'ubah')
            || punya_akses('event', 'hapus')
            || (function_exists('punya_akses_modul') && punya_akses_modul('event'));
    }

    public function index()
    {
        if (! $this->cekIzin('lihat')) {
            return redirect()->to(site_url('admin/dashboard'))->with('error', 'Akses ke modul Event & Banner Publik ditolak.');
        }

        $kataKunci = trim((string) $this->request->getGet('q'));
        $jenis     = trim((string) $this->request->getGet('jenis'));
        $status    = trim((string) $this->request->getGet('status'));

        $queryDaftar = $this->eventModel->filterAdmin($kataKunci, $jenis, $status);
        $daftarEvent = $queryDaftar->paginate(12, 'event');

        $statistik = [
            'total'   => $this->db->table('event')->countAllResults(),
            'aktif'   => $this->db->table('event')->where('status', 'aktif')->countAllResults(),
            'banner'  => $this->db->table('event')->where('tampil_banner_utama', 1)->where('status', 'aktif')->countAllResults(),
            'selesai' => $this->db->table('event')->where('status', 'selesai')->countAllResults(),
        ];

        return view('admin/event/index', [
            'judul_halaman' => 'Event & Banner Publik',
            'daftarEvent'   => $daftarEvent,
            'pager'         => $this->eventModel->pager,
            'kataKunci'     => $kataKunci,
            'filterJenis'   => $jenis,
            'filterStatus'  => $status,
            'statistik'     => $statistik,
            'bolehKelola'   => $this->cekIzin('kelola'),
        ]);
    }

    public function tambah()
    {
        if (! $this->cekIzin('tambah')) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Akses tambah Event & Banner ditolak.');
        }

        $barisMax         = $this->db->table('event')->selectMax('urutan')->get()->getRowArray();
        $urutanBerikutnya = ((int) ($barisMax['urutan'] ?? 0)) + 1;

        return view('admin/event/form', [
            'judul_halaman' => 'Tambah Event / Banner Publik',
            'mode'          => 'tambah',
            'item'          => [
                'jenis'               => 'event',
                'teks_tombol'         => 'Selengkapnya',
                'tampil_banner_utama' => 1,
                'urutan'              => $urutanBerikutnya,
                'status'              => 'aktif',
            ],
        ]);
    }

    public function simpan()
    {
        if (! $this->cekIzin('tambah')) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Akses simpan Event & Banner ditolak.');
        }

        $aturan = [
            'judul'            => 'required|min_length[3]|max_length[200]',
            'jenis'            => 'required|in_list[event,banner]',
            'ringkasan'        => 'permit_empty|max_length[300]',
            'lokasi'           => 'permit_empty|max_length[200]',
            'tanggal_mulai'    => 'permit_empty|valid_date[Y-m-d]',
            'tanggal_selesai'  => 'permit_empty|valid_date[Y-m-d]',
            'tautan_eksternal' => 'permit_empty|max_length[255]',
            'teks_tombol'      => 'permit_empty|max_length[60]',
            'urutan'           => 'permit_empty|integer',
            'status'           => 'required|in_list[aktif,draft,selesai]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $tglMulai   = trim((string) $this->request->getPost('tanggal_mulai')) ?: null;
        $tglSelesai = trim((string) $this->request->getPost('tanggal_selesai')) ?: null;

        if ($tglMulai !== null && $tglSelesai !== null && $tglSelesai < $tglMulai) {
            return redirect()->back()->withInput()->with('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        $namaGambar = $this->prosesUploadGambar(null);
        if ($namaGambar === null) {
            return redirect()->back()->withInput()->with('error', 'Gambar poster atau banner wajib diunggah.');
        }
        if ($namaGambar === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar harus JPG/PNG/WEBP dengan ukuran maksimal 10 MB.');
        }

        $admin = function_exists('perangkat_login') ? perangkat_login() : [];
        $judul = trim((string) $this->request->getPost('judul'));

        $this->eventModel->insert([
            'judul'               => $judul,
            'slug'                => $this->eventModel->buatSlugUnik($judul),
            'jenis'               => trim((string) $this->request->getPost('jenis')),
            'ringkasan'           => trim((string) $this->request->getPost('ringkasan')) ?: null,
            'deskripsi'           => trim((string) $this->request->getPost('deskripsi')) ?: null,
            'gambar'              => $namaGambar,
            'lokasi'              => trim((string) $this->request->getPost('lokasi')) ?: null,
            'tanggal_mulai'       => $tglMulai,
            'tanggal_selesai'     => $tglSelesai,
            'waktu_mulai'         => trim((string) $this->request->getPost('waktu_mulai')) ?: null,
            'waktu_selesai'       => trim((string) $this->request->getPost('waktu_selesai')) ?: null,
            'tautan_eksternal'    => trim((string) $this->request->getPost('tautan_eksternal')) ?: null,
            'teks_tombol'         => trim((string) $this->request->getPost('teks_tombol')) ?: 'Selengkapnya',
            'tampil_banner_utama' => $this->request->getPost('tampil_banner_utama') ? 1 : 0,
            'urutan'              => (int) ($this->request->getPost('urutan') ?? 0),
            'status'              => trim((string) $this->request->getPost('status')),
            'dibuat_oleh'         => (int) ($admin['id'] ?? 0) ?: null,
            'diubah_oleh'         => (int) ($admin['id'] ?? 0) ?: null,
        ]);

        return redirect()->to(site_url('admin/event'))->with('sukses', 'Event / Banner publik berhasil ditambahkan.');
    }

    public function ubah(int $id)
    {
        if (! $this->cekIzin('ubah')) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Akses ubah Event & Banner ditolak.');
        }

        $item = $this->eventModel->find($id);
        if (! $item) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Data event atau banner tidak ditemukan.');
        }

        return view('admin/event/form', [
            'judul_halaman' => 'Ubah Event / Banner Publik',
            'mode'          => 'ubah',
            'item'          => $item,
        ]);
    }

    public function perbarui(int $id)
    {
        if (! $this->cekIzin('ubah')) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Akses perbarui Event & Banner ditolak.');
        }

        $itemLama = $this->eventModel->find($id);
        if (! $itemLama) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Data event atau banner tidak ditemukan.');
        }

        $aturan = [
            'judul'            => 'required|min_length[3]|max_length[200]',
            'jenis'            => 'required|in_list[event,banner]',
            'ringkasan'        => 'permit_empty|max_length[300]',
            'lokasi'           => 'permit_empty|max_length[200]',
            'tanggal_mulai'    => 'permit_empty|valid_date[Y-m-d]',
            'tanggal_selesai'  => 'permit_empty|valid_date[Y-m-d]',
            'tautan_eksternal' => 'permit_empty|max_length[255]',
            'teks_tombol'      => 'permit_empty|max_length[60]',
            'urutan'           => 'permit_empty|integer',
            'status'           => 'required|in_list[aktif,draft,selesai]',
        ];

        if (! $this->validate($aturan)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $tglMulai   = trim((string) $this->request->getPost('tanggal_mulai')) ?: null;
        $tglSelesai = trim((string) $this->request->getPost('tanggal_selesai')) ?: null;

        if ($tglMulai !== null && $tglSelesai !== null && $tglSelesai < $tglMulai) {
            return redirect()->back()->withInput()->with('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        $gambarLama     = $itemLama['gambar'] ?? null;
        $namaGambarBaru = $this->prosesUploadGambar($gambarLama);
        if ($namaGambarBaru === false) {
            return redirect()->back()->withInput()->with('error', 'Format gambar harus JPG/PNG/WEBP dengan ukuran maksimal 10 MB.');
        }

        $gambarFinal = $namaGambarBaru !== null ? $namaGambarBaru : $gambarLama;
        $admin       = function_exists('perangkat_login') ? perangkat_login() : [];
        $judul       = trim((string) $this->request->getPost('judul'));

        $this->eventModel->update($id, [
            'judul'               => $judul,
            'slug'                => $this->eventModel->buatSlugUnik($judul, $id),
            'jenis'               => trim((string) $this->request->getPost('jenis')),
            'ringkasan'           => trim((string) $this->request->getPost('ringkasan')) ?: null,
            'deskripsi'           => trim((string) $this->request->getPost('deskripsi')) ?: null,
            'gambar'              => $gambarFinal,
            'lokasi'              => trim((string) $this->request->getPost('lokasi')) ?: null,
            'tanggal_mulai'       => $tglMulai,
            'tanggal_selesai'     => $tglSelesai,
            'waktu_mulai'         => trim((string) $this->request->getPost('waktu_mulai')) ?: null,
            'waktu_selesai'       => trim((string) $this->request->getPost('waktu_selesai')) ?: null,
            'tautan_eksternal'    => trim((string) $this->request->getPost('tautan_eksternal')) ?: null,
            'teks_tombol'         => trim((string) $this->request->getPost('teks_tombol')) ?: 'Selengkapnya',
            'tampil_banner_utama' => $this->request->getPost('tampil_banner_utama') ? 1 : 0,
            'urutan'              => (int) ($this->request->getPost('urutan') ?? 0),
            'status'              => trim((string) $this->request->getPost('status')),
            'diubah_oleh'         => (int) ($admin['id'] ?? 0) ?: null,
        ]);

        return redirect()->to(site_url('admin/event'))->with('sukses', 'Perubahan Event / Banner publik berhasil disimpan.');
    }

    public function ubahStatus(int $id)
    {
        if (! $this->cekIzin('ubah')) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Akses ubah status Event & Banner ditolak.');
        }

        $item = $this->eventModel->find($id);
        if (! $item) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Data event atau banner tidak ditemukan.');
        }

        $statusBaru = trim((string) $this->request->getPost('status'));
        if (! in_array($statusBaru, ['aktif', 'draft', 'selesai'], true)) {
            $statusBaru = ($item['status'] ?? 'aktif') === 'aktif' ? 'draft' : 'aktif';
        }

        $admin = function_exists('perangkat_login') ? perangkat_login() : [];
        $this->eventModel->update($id, [
            'status'      => $statusBaru,
            'diubah_oleh' => (int) ($admin['id'] ?? 0) ?: null,
        ]);

        return redirect()->to(site_url('admin/event'))->with('sukses', 'Status "' . $item['judul'] . '" diubah menjadi ' . strtoupper($statusBaru) . '.');
    }

    public function hapus(int $id)
    {
        if (! $this->cekIzin('hapus')) {
            return redirect()->to(site_url('admin/event'))->with('error', 'Akses hapus Event & Banner ditolak.');
        }

        $item = $this->eventModel->find($id);
        if ($item) {
            $this->hapusFileGambar($item['gambar'] ?? null);
            $this->eventModel->delete($id);
        }

        return redirect()->to(site_url('admin/event'))->with('sukses', 'Data Event / Banner publik berhasil dihapus.');
    }

    /**
     * Mengunggah, mengubah ukuran (maks 1600px), mengompres gambar agar ringan,
     * serta otomatis menghapus file gambar lama agar tidak memenuhi ruang penyimpanan.
     *
     * @return string|false|null
     */
    private function prosesUploadGambar(?string $gambarLama = null)
    {
        $file = $this->request->getFile('gambar');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return false;
        }

        if ($file->getSizeByUnit('kb') > 10240) {
            return false;
        }

        $tempPath = $file->getTempName();
        $infoImg  = @getimagesize($tempPath);
        if ($infoImg === false) {
            return false;
        }

        $mimeValid = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        $mime      = $infoImg['mime'] ?? $file->getMimeType();
        if (! in_array($mime, $mimeValid, true)) {
            return false;
        }

        $folderTujuan = FCPATH . 'uploads/event';
        if (! is_dir($folderTujuan)) {
            mkdir($folderTujuan, 0755, true);
        }
        $fileIndex = $folderTujuan . '/index.html';
        if (! is_file($fileIndex)) {
            @file_put_contents($fileIndex, '');
        }

        if (function_exists('imagecreatetruecolor')) {
            $sumber = match ($mime) {
                'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($tempPath),
                'image/png'               => @imagecreatefrompng($tempPath),
                'image/webp'              => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tempPath) : false,
                default                   => false,
            };

            if ($sumber !== false) {
                if (in_array($mime, ['image/jpeg', 'image/jpg'], true) && function_exists('exif_read_data')) {
                    $exif      = @exif_read_data($tempPath);
                    $orientasi = (int) ($exif['Orientation'] ?? 1);
                    if ($orientasi === 3) {
                        $sumber = imagerotate($sumber, 180, 0);
                    } elseif ($orientasi === 6) {
                        $sumber = imagerotate($sumber, -90, 0);
                    } elseif ($orientasi === 8) {
                        $sumber = imagerotate($sumber, 90, 0);
                    }
                }

                $lebarAsli  = imagesx($sumber);
                $tinggiAsli = imagesy($sumber);
                $maksSisi   = 1600;

                if ($lebarAsli > $maksSisi || $tinggiAsli > $maksSisi) {
                    $rasio      = min($maksSisi / $lebarAsli, $maksSisi / $tinggiAsli);
                    $lebarBaru  = max(1, (int) round($lebarAsli * $rasio));
                    $tinggiBaru = max(1, (int) round($tinggiAsli * $rasio));
                } else {
                    $lebarBaru  = $lebarAsli;
                    $tinggiBaru = $tinggiAsli;
                }

                $kanvas = imagecreatetruecolor($lebarBaru, $tinggiBaru);

                if (function_exists('imagewebp')) {
                    imagealphablending($kanvas, false);
                    imagesavealpha($kanvas, true);
                    $transparan = imagecolorallocatealpha($kanvas, 255, 255, 255, 127);
                    imagefilledrectangle($kanvas, 0, 0, $lebarBaru, $tinggiBaru, $transparan);
                    imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli);

                    $namaBaru   = 'event_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.webp';
                    $pathTujuan = $folderTujuan . '/' . $namaBaru;
                    $berhasil   = @imagewebp($kanvas, $pathTujuan, 82);
                } else {
                    $putih = imagecolorallocate($kanvas, 255, 255, 255);
                    imagefilledrectangle($kanvas, 0, 0, $lebarBaru, $tinggiBaru, $putih);
                    imagecopyresampled($kanvas, $sumber, 0, 0, 0, 0, $lebarBaru, $tinggiBaru, $lebarAsli, $tinggiAsli);

                    $namaBaru   = 'event_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.jpg';
                    $pathTujuan = $folderTujuan . '/' . $namaBaru;
                    $berhasil   = @imagejpeg($kanvas, $pathTujuan, 82);
                }

                imagedestroy($kanvas);
                imagedestroy($sumber);

                if ($berhasil && is_file($pathTujuan)) {
                    if (! empty($gambarLama) && basename($gambarLama) !== $namaBaru) {
                        $this->hapusFileGambar($gambarLama);
                    }
                    return $namaBaru;
                }
            }
        }

        $namaBaru = $file->getRandomName();
        $file->move($folderTujuan, $namaBaru);

        if (! empty($gambarLama) && basename($gambarLama) !== $namaBaru) {
            $this->hapusFileGambar($gambarLama);
        }

        return $namaBaru;
    }

    private function hapusFileGambar(?string $namaFile): void
    {
        if (! empty($namaFile)) {
            $path = FCPATH . 'uploads/event/' . basename($namaFile);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
