<?php

namespace App\Models;

use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Model;
use CodeIgniter\Validation\ValidationInterface;

class EventModel extends Model
{
    protected $table            = 'event';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'judul',
        'slug',
        'jenis',
        'ringkasan',
        'deskripsi',
        'gambar',
        'lokasi',
        'tanggal_mulai',
        'tanggal_selesai',
        'waktu_mulai',
        'waktu_selesai',
        'tautan_eksternal',
        'teks_tombol',
        'tampil_banner_utama',
        'urutan',
        'status',
        'dibuat_oleh',
        'diubah_oleh',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    private static bool $tabelSudahDicek = false;

    public function __construct(?ConnectionInterface $db = null, ?ValidationInterface $validation = null)
    {
        parent::__construct($db, $validation);
        $this->pastikanTabelTersedia();
    }

    /**
     * Membuat tabel event dan melengkapi kolom secara otomatis saat pertama kali diakses.
     */
    public function pastikanTabelTersedia(): void
    {
        if (self::$tabelSudahDicek) {
            return;
        }

        try {
            if (! $this->db->tableExists($this->table)) {
                $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `judul` VARCHAR(200) NOT NULL,
                    `slug` VARCHAR(220) NOT NULL,
                    `jenis` ENUM('event', 'banner') NOT NULL DEFAULT 'event',
                    `ringkasan` VARCHAR(300) NULL DEFAULT NULL,
                    `deskripsi` TEXT NULL,
                    `gambar` VARCHAR(255) NULL DEFAULT NULL,
                    `lokasi` VARCHAR(200) NULL DEFAULT NULL,
                    `tanggal_mulai` DATE NULL DEFAULT NULL,
                    `tanggal_selesai` DATE NULL DEFAULT NULL,
                    `waktu_mulai` TIME NULL DEFAULT NULL,
                    `waktu_selesai` TIME NULL DEFAULT NULL,
                    `tautan_eksternal` VARCHAR(255) NULL DEFAULT NULL,
                    `teks_tombol` VARCHAR(60) NULL DEFAULT 'Selengkapnya',
                    `tampil_banner_utama` TINYINT(1) NOT NULL DEFAULT 1,
                    `urutan` INT NOT NULL DEFAULT 0,
                    `status` ENUM('aktif', 'draft', 'selesai') NOT NULL DEFAULT 'aktif',
                    `dibuat_oleh` INT UNSIGNED NULL DEFAULT NULL,
                    `diubah_oleh` INT UNSIGNED NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_event_slug` (`slug`),
                    KEY `idx_event_status_urutan` (`status`, `urutan`),
                    KEY `idx_event_tanggal` (`tanggal_mulai`, `tanggal_selesai`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

                $this->db->query($sql);
            } else {
                $kolomAda = $this->db->getFieldNames($this->table);
                $definisiKolom = [
                    'slug'                => "VARCHAR(220) NOT NULL AFTER `judul`",
                    'jenis'               => "ENUM('event', 'banner') NOT NULL DEFAULT 'event' AFTER `slug`",
                    'ringkasan'           => "VARCHAR(300) NULL DEFAULT NULL AFTER `jenis`",
                    'deskripsi'           => "TEXT NULL AFTER `ringkasan`",
                    'gambar'              => "VARCHAR(255) NULL DEFAULT NULL AFTER `deskripsi`",
                    'lokasi'              => "VARCHAR(200) NULL DEFAULT NULL AFTER `gambar`",
                    'tanggal_mulai'       => "DATE NULL DEFAULT NULL AFTER `lokasi`",
                    'tanggal_selesai'     => "DATE NULL DEFAULT NULL AFTER `tanggal_mulai`",
                    'waktu_mulai'         => "TIME NULL DEFAULT NULL AFTER `tanggal_selesai`",
                    'waktu_selesai'       => "TIME NULL DEFAULT NULL AFTER `waktu_mulai`",
                    'tautan_eksternal'    => "VARCHAR(255) NULL DEFAULT NULL AFTER `waktu_selesai`",
                    'teks_tombol'         => "VARCHAR(60) NULL DEFAULT 'Selengkapnya' AFTER `tautan_eksternal`",
                    'tampil_banner_utama' => "TINYINT(1) NOT NULL DEFAULT 1 AFTER `teks_tombol`",
                    'urutan'              => "INT NOT NULL DEFAULT 0 AFTER `tampil_banner_utama`",
                    'status'              => "ENUM('aktif', 'draft', 'selesai') NOT NULL DEFAULT 'aktif' AFTER `urutan`",
                    'dibuat_oleh'         => "INT UNSIGNED NULL DEFAULT NULL AFTER `status`",
                    'diubah_oleh'         => "INT UNSIGNED NULL DEFAULT NULL AFTER `dibuat_oleh`",
                    'created_at'          => "DATETIME NULL DEFAULT NULL AFTER `diubah_oleh`",
                    'updated_at'          => "DATETIME NULL DEFAULT NULL AFTER `created_at`",
                ];

                foreach ($definisiKolom as $namaKolom => $tipeSql) {
                    if (! in_array($namaKolom, $kolomAda, true)) {
                        $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `{$namaKolom}` {$tipeSql}");
                    }
                }
            }

            self::$tabelSudahDicek = true;
        } catch (\Throwable $e) {
            log_message('error', 'Gagal menginisialisasi tabel event secara otomatis: ' . $e->getMessage());
        }
    }

    /**
     * Membuat slug unik otomatis dari judul event atau banner.
     */
    public function buatSlugUnik(string $judul, ?int $kecualiId = null): string
    {
        $dasar = url_title(trim($judul), '-', true);
        if ($dasar === '') {
            $dasar = 'event-' . date('YmdHis');
        }

        $slug = $dasar;
        $urut = 1;

        while (true) {
            $builder = $this->builder()->select('id')->where('slug', $slug);
            if ($kecualiId !== null) {
                $builder->where('id !=', $kecualiId);
            }
            if ($builder->countAllResults() === 0) {
                break;
            }
            $urut++;
            $slug = $dasar . '-' . $urut;
        }

        return $slug;
    }

    /**
     * Query daftar event dan banner untuk halaman administrasi dengan filter.
     */
    public function filterAdmin(string $kataKunci = '', string $jenis = '', string $status = '')
    {
        $builder = $this->orderBy('urutan', 'ASC')
            ->orderBy('tanggal_mulai', 'DESC')
            ->orderBy('id', 'DESC');

        if ($kataKunci !== '') {
            $builder->groupStart()
                ->like('judul', $kataKunci)
                ->orLike('lokasi', $kataKunci)
                ->orLike('ringkasan', $kataKunci)
                ->groupEnd();
        }

        if (in_array($jenis, ['event', 'banner'], true)) {
            $builder->where('jenis', $jenis);
        }

        if (in_array($status, ['aktif', 'draft', 'selesai'], true)) {
            $builder->where('status', $status);
        }

        return $builder;
    }

    /**
     * Mengambil daftar banner atau event aktif untuk portal publik.
     */
    public function ambilPublikAktif(int $limit = 6, bool $khususBannerUtama = false): array
    {
        $builder = $this->where('status', 'aktif');

        if ($khususBannerUtama) {
            $builder->where('tampil_banner_utama', 1);
        }

        return $builder->orderBy('urutan', 'ASC')
            ->orderBy('tanggal_mulai', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }

    /**
     * Mengambil detail satu event berdasarkan slug untuk halaman publik.
     */
    public function ambilDetailPublik(string $slug): ?array
    {
        $data = $this->where('slug', trim($slug))
            ->whereIn('status', ['aktif', 'selesai'])
            ->first();

        return is_array($data) ? $data : null;
    }
}
