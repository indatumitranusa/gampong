<?php

namespace App\Controllers;

use App\Controllers\Admin\PengaturanPublikController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Psr\Log\LoggerInterface;

class LayananPublikController extends BaseController
{
    protected $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        helper(['url', 'text']);
        if (is_file(APPPATH . 'Helpers/portal_publik_helper.php')) {
            helper('portal_publik');
        }

        $this->db = Database::connect();
        if (class_exists(PengaturanPublikController::class)) {
            PengaturanPublikController::pastikanTabelPortalPublik($this->db);
        }
    }

    /**
     * Halaman & API Otomatis Cek Identitas Kependudukan (Input 16 Digit NIK atau Nomor KK)
     */
    public function cekIdentitas()
    {
        if ($redirect = $this->cekModePemeliharaan()) {
            return $redirect;
        }

        $baseData = $this->siapkanDataDasarPublik();
        if (! $this->cekModulAktif($baseData['menuData'], 'cek_penduduk')) {
            return redirect()->to('/');
        }

        $inputKata = $this->ambilParameterInput(['nomor', 'nik', 'kk', 'kata_kunci', 'q']);
        $digitSaja = preg_replace('/\D/', '', $inputKata);
        $hasilCari = null;

        if ($this->request->isAJAX() || $this->inginJson()) {
            if (strlen($digitSaja) !== 16) {
                return $this->response->setJSON([
                    'status' => false,
                    'pesan'  => 'Masukkan tepat 16 digit NIK atau Nomor KK.',
                    'data'   => null,
                ]);
            }

            $hasilCari = $this->prosesPencarianIdentitas($digitSaja);

            return $this->response->setJSON([
                'status' => $hasilCari['ditemukan'],
                'pesan'  => $hasilCari['pesan'],
                'data'   => $hasilCari,
            ]);
        }

        if ($digitSaja !== '') {
            if (strlen($digitSaja) === 16) {
                $hasilCari = $this->prosesPencarianIdentitas($digitSaja);
            } else {
                $hasilCari = [
                    'ditemukan' => false,
                    'tipe'      => '',
                    'pesan'     => 'Nomor NIK atau Nomor KK harus terdiri dari 16 digit angka.',
                    'profil'    => null,
                    'keluarga'  => null,
                ];
            }
        }

        return view('publik/cek_identitas', array_merge($baseData, [
            'pageTitle'  => 'Cek Identitas Penduduk - ' . $baseData['desaLengkap'],
            'activeMenu' => 'cek_penduduk',
            'inputNomor' => $digitSaja,
            'hasilCari'  => $hasilCari,
        ]));
    }

    /**
     * Halaman & API Otomatis Cek Penerima Bantuan Sosial (Deteksi Semua Program via NIK / KK / Nama)
     */
    public function cekBansos()
    {
        if ($redirect = $this->cekModePemeliharaan()) {
            return $redirect;
        }

        $baseData = $this->siapkanDataDasarPublik();
        if (! $this->cekModulAktif($baseData['menuData'], 'cek_bansos')) {
            return redirect()->to('/');
        }

        $kataKunci   = trim($this->ambilParameterInput(['kata_kunci', 'nomor', 'nik', 'kk', 'q', 'nama']));
        $hasilBansos = null;

        if ($this->request->isAJAX() || $this->inginJson()) {
            $digitCek = preg_replace('/\D/', '', $kataKunci);
            if ($kataKunci === '' || (ctype_digit($kataKunci) && strlen($digitCek) !== 16) || (! ctype_digit($kataKunci) && mb_strlen($kataKunci) < 3)) {
                return $this->response->setJSON([
                    'status' => false,
                    'pesan'  => 'Masukkan 16 digit NIK/KK atau minimal 3 huruf nama lengkap.',
                    'data'   => null,
                ]);
            }

            $hasilBansos = $this->prosesPencarianBansos($kataKunci);

            return $this->response->setJSON([
                'status' => $hasilBansos['ditemukan'],
                'pesan'  => $hasilBansos['pesan'],
                'data'   => $hasilBansos,
            ]);
        }

        if ($kataKunci !== '') {
            $digitCek = preg_replace('/\D/', '', $kataKunci);
            if ((ctype_digit($kataKunci) && strlen($digitCek) !== 16) || (! ctype_digit($kataKunci) && mb_strlen($kataKunci) < 3)) {
                $hasilBansos = [
                    'ditemukan' => false,
                    'tipe_cari' => '',
                    'pesan'     => 'Masukkan 16 digit NIK/Nomor KK atau minimal 3 huruf nama lengkap untuk melakukan pencarian.',
                    'penerima'  => [],
                    'total'     => 0,
                ];
            } else {
                $hasilBansos = $this->prosesPencarianBansos($kataKunci);
            }
        }

        return view('publik/cek_bansos', array_merge($baseData, [
            'pageTitle'   => 'Cek Bantuan Sosial (Bansos) - ' . $baseData['desaLengkap'],
            'activeMenu'  => 'cek_bansos',
            'kataKunci'   => $kataKunci,
            'hasilBansos' => $hasilBansos,
        ]));
    }

    /**
     * Halaman & API Verifikasi Keaslian Surat / Dokumen Resmi Gampong
     */
    public function verifikasiSurat(string ...$segmenUrl)
    {
        if ($redirect = $this->cekModePemeliharaan()) {
            return $redirect;
        }

        $baseData = $this->siapkanDataDasarPublik();
        if (! $this->cekModulAktif($baseData['menuData'], 'verifikasi_surat')) {
            return redirect()->to('/');
        }

        $kodeDariSegmen = trim(implode('/', array_filter($segmenUrl, static fn($s) => trim((string) $s) !== '')));
        $kodeMentah     = $kodeDariSegmen !== ''
            ? urldecode($kodeDariSegmen)
            : trim($this->ambilParameterInput(['kode', 'token', 'nomor', 'nomor_surat', 'q', 'id']));

        $kodeBersih      = $this->ekstrakKodeVerifikasi($kodeMentah);
        $hasilVerifikasi = null;

        if ($this->request->isAJAX() || $this->inginJson()) {
            if ($kodeBersih === '') {
                return $this->response->setJSON([
                    'status' => false,
                    'pesan'  => 'Masukkan kode verifikasi QR atau nomor surat yang tertera pada dokumen.',
                    'data'   => null,
                ]);
            }

            $hasilVerifikasi = $this->prosesVerifikasiSurat($kodeBersih, $baseData['desaLengkap']);

            return $this->response->setJSON([
                'status' => $hasilVerifikasi['valid'],
                'pesan'  => $hasilVerifikasi['pesan'],
                'data'   => $hasilVerifikasi,
            ]);
        }

        if ($kodeBersih !== '') {
            $hasilVerifikasi = $this->prosesVerifikasiSurat($kodeBersih, $baseData['desaLengkap']);
        }

        return view('publik/verifikasi_surat', array_merge($baseData, [
            'pageTitle'       => 'Cek Keaslian Surat - ' . $baseData['desaLengkap'],
            'activeMenu'      => 'verifikasi_surat',
            'kodeInput'       => $kodeBersih,
            'hasilVerifikasi' => $hasilVerifikasi,
        ]));
    }

    /* =========================================================================
       LOGIKA PENCARIAN IDENTITAS PENDUDUK (NIK / NOMOR KK + DETEKSI KPM BANSOS)
       ========================================================================= */
    private function prosesPencarianIdentitas(string $digit16): array
    {
        if (! $this->db->tableExists('penduduk')) {
            return [
                'ditemukan' => false,
                'tipe'      => '',
                'pesan'     => 'Data kependudukan belum tersedia pada sistem.',
                'profil'    => null,
                'keluarga'  => null,
            ];
        }

        $kolomPend  = $this->db->getFieldNames('penduduk');
        $tabelDusun = $this->cariTabelPertama(['wilayah_dusun', 'dusun']);

        $kolomNik = in_array('nik', $kolomPend, true) ? 'nik' : null;
        $kolomKk  = $this->cariKolomPertama($kolomPend, ['nomor_kk', 'no_kk']);
        $fkDusun  = $this->cariKolomPertama($kolomPend, ['id_dusun', 'dusun_id']);

        // 1. Cek kecocokan berdasarkan NIK terlebih dahulu
        if ($kolomNik !== null) {
            $builderNik = $this->db->table('penduduk p')->select('p.*');
            if ($tabelDusun !== null && $fkDusun !== null) {
                $builderNik->join($tabelDusun . ' d', "d.id = p.{$fkDusun}", 'left');
                $builderNik->select('d.nama_dusun AS ref_nama_dusun');
            }
            $rowNik = $builderNik->where("p.{$kolomNik}", $digit16)->get()->getRowArray();

            if (! empty($rowNik)) {
                $statusKpmMap  = $this->deteksiStatusKpmBatch([$rowNik], $kolomNik, $kolomKk);
                $kunciIndividu = $this->buatKunciPenduduk($rowNik, $kolomNik);
                $infoKpm       = $statusKpmMap[$kunciIndividu] ?? ['is_kpm' => false, 'program' => []];

                $profil = $this->formatBarisPendudukTersensor($rowNik, $kolomNik, $kolomKk, $infoKpm);

                $jumlahAnggotaKk = 1;
                $rawKk = $kolomKk !== null ? trim((string) ($rowNik[$kolomKk] ?? '')) : '';
                if ($rawKk !== '' && $kolomKk !== null) {
                    $bCount = $this->db->table('penduduk')->where($kolomKk, $rawKk);
                    if (in_array('status_dasar', $kolomPend, true)) {
                        $bCount->where('UPPER(status_dasar)', 'HIDUP');
                    }
                    $jumlahAnggotaKk = max(1, (int) $bCount->countAllResults());
                }
                $profil['jumlah_anggota_kk'] = $jumlahAnggotaKk;

                return [
                    'ditemukan' => true,
                    'tipe'      => 'NIK',
                    'pesan'     => 'Data penduduk ditemukan berdasarkan NIK.',
                    'profil'    => $profil,
                    'keluarga'  => null,
                ];
            }
        }

        // 2. Cek kecocokan berdasarkan Nomor KK
        if ($kolomKk !== null) {
            $builderKk = $this->db->table('penduduk p')->select('p.*');
            if ($tabelDusun !== null && $fkDusun !== null) {
                $builderKk->join($tabelDusun . ' d', "d.id = p.{$fkDusun}", 'left');
                $builderKk->select('d.nama_dusun AS ref_nama_dusun');
            }
            $builderKk->where("p.{$kolomKk}", $digit16);

            if (in_array('status_dasar', $kolomPend, true)) {
                $builderKk->where('UPPER(p.status_dasar)', 'HIDUP');
            }

            $rowsKk = $builderKk->orderBy('p.id', 'ASC')->get()->getResultArray();

            if (! empty($rowsKk)) {
                $statusKpmMap   = $this->deteksiStatusKpmBatch($rowsKk, $kolomNik, $kolomKk);
                $anggotaFormat  = [];
                $kepalaKeluarga = '';
                $alamatKeluarga = '';
                $jumlahKpm      = 0;

                foreach ($rowsKk as $rAnggota) {
                    $kunciIndividu = $this->buatKunciPenduduk($rAnggota, $kolomNik);
                    $infoKpm       = $statusKpmMap[$kunciIndividu] ?? ['is_kpm' => false, 'program' => []];
                    if (! empty($infoKpm['is_kpm'])) {
                        $jumlahKpm++;
                    }

                    $item = $this->formatBarisPendudukTersensor($rAnggota, $kolomNik, $kolomKk, $infoKpm);
                    $anggotaFormat[] = $item;

                    if ($kepalaKeluarga === '' && stripos($item['hubungan_keluarga'], 'kepala') !== false) {
                        $kepalaKeluarga = $item['nama_lengkap'];
                    }
                    if ($alamatKeluarga === '' && $item['alamat_lengkap'] !== '-') {
                        $alamatKeluarga = $item['alamat_lengkap'];
                    }
                }

                usort($anggotaFormat, static function (array $a, array $b): int {
                    $aKepala = stripos($a['hubungan_keluarga'], 'kepala') !== false ? 0 : 1;
                    $bKepala = stripos($b['hubungan_keluarga'], 'kepala') !== false ? 0 : 1;
                    return $aKepala <=> $bKepala;
                });

                if ($kepalaKeluarga === '' && ! empty($anggotaFormat)) {
                    $kepalaKeluarga = $anggotaFormat[0]['nama_lengkap'];
                }

                return [
                    'ditemukan' => true,
                    'tipe'      => 'KK',
                    'pesan'     => 'Data Kartu Keluarga ditemukan (' . count($anggotaFormat) . ' anggota terdaftar).',
                    'profil'    => null,
                    'keluarga'  => [
                        'kk_sensor'       => $this->sensorNomorIdentitas($digit16),
                        'kepala_keluarga' => $kepalaKeluarga,
                        'alamat_lengkap'  => $alamatKeluarga !== '' ? $alamatKeluarga : '-',
                        'jumlah_anggota'  => count($anggotaFormat),
                        'jumlah_kpm'      => $jumlahKpm,
                        'anggota'         => $anggotaFormat,
                    ],
                ];
            }
        }

        return [
            'ditemukan' => false,
            'tipe'      => '',
            'pesan'     => 'Data dengan nomor NIK atau Nomor KK tersebut tidak ditemukan dalam database kependudukan.',
            'profil'    => null,
            'keluarga'  => null,
        ];
    }

    private function deteksiStatusKpmBatch(array $rowsPenduduk, ?string $kolomNik, ?string $kolomKk): array
    {
        $hasil = [];
        if (empty($rowsPenduduk)) {
            return $hasil;
        }

        $tabelPenerima = $this->cariTabelPertama([
            'penerima_bansos',
            'bansos_penerima',
            'bantuan_sosial',
            'bansos',
            'data_bansos',
            'peserta_bansos',
        ]);
        if ($tabelPenerima === null) {
            return $hasil;
        }

        $tabelMaster = $this->cariTabelPertama([
            'program_bansos',
            'bansos_program',
            'jenis_bansos',
            'master_bansos',
            'kategori_bansos',
        ]);

        $kolomPen   = $this->db->getFieldNames($tabelPenerima);
        $fkPenduduk = $this->cariKolomPertama($kolomPen, ['id_penduduk', 'penduduk_id']);
        $colNikPen  = $this->cariKolomPertama($kolomPen, ['nik', 'nik_penerima']);
        $colKkPen   = $this->cariKolomPertama($kolomPen, ['nomor_kk', 'no_kk']);
        $fkProgram  = $this->cariKolomPertama($kolomPen, [
            'id_program',
            'program_id',
            'id_program_bansos',
            'program_bansos_id',
            'id_jenis_bansos',
            'jenis_bansos_id',
            'id_bansos',
            'bansos_id',
        ]);

        $kumpulanId  = [];
        $kumpulanNik = [];
        $kumpulanKk  = [];

        foreach ($rowsPenduduk as $r) {
            if (! empty($r['id'])) {
                $kumpulanId[] = (int) $r['id'];
            }
            if ($kolomNik !== null && ! empty($r[$kolomNik])) {
                $nikClean = preg_replace('/\D/', '', (string) $r[$kolomNik]);
                if ($nikClean !== '') {
                    $kumpulanNik[] = $nikClean;
                }
            }
            if ($kolomKk !== null && ! empty($r[$kolomKk])) {
                $kkClean = preg_replace('/\D/', '', (string) $r[$kolomKk]);
                if ($kkClean !== '') {
                    $kumpulanKk[] = $kkClean;
                }
            }
        }

        $kumpulanId  = array_values(array_unique($kumpulanId));
        $kumpulanNik = array_values(array_unique($kumpulanNik));
        $kumpulanKk  = array_values(array_unique($kumpulanKk));

        if (empty($kumpulanId) && empty($kumpulanNik) && empty($kumpulanKk)) {
            return $hasil;
        }

        try {
            $builder = $this->db->table($tabelPenerima . ' pen')->select('pen.*');
            if ($tabelMaster !== null && $fkProgram !== null) {
                $kolomMaster = $this->db->getFieldNames($tabelMaster);
                $colNamaProg = $this->cariKolomPertama($kolomMaster, [
                    'nama_program',
                    'nama_bansos',
                    'program',
                    'jenis_bansos',
                    'nama_bantuan',
                    'judul',
                    'nama',
                ]);
                $builder->join($tabelMaster . ' prog', "prog.id = pen.{$fkProgram}", 'left');
                if ($colNamaProg !== null) {
                    $builder->select("prog.{$colNamaProg} AS master_nama_program");
                }
            }

            $builder->groupStart();
            $adaSyarat = false;
            if ($fkPenduduk !== null && ! empty($kumpulanId)) {
                $builder->whereIn("pen.{$fkPenduduk}", $kumpulanId);
                $adaSyarat = true;
            }
            if ($colNikPen !== null && ! empty($kumpulanNik)) {
                $adaSyarat ? $builder->orWhereIn("pen.{$colNikPen}", $kumpulanNik) : $builder->whereIn("pen.{$colNikPen}", $kumpulanNik);
                $adaSyarat = true;
            }
            if ($colKkPen !== null && ! empty($kumpulanKk)) {
                $adaSyarat ? $builder->orWhereIn("pen.{$colKkPen}", $kumpulanKk) : $builder->whereIn("pen.{$colKkPen}", $kumpulanKk);
                $adaSyarat = true;
            }
            $builder->groupEnd();

            if (! $adaSyarat) {
                return $hasil;
            }

            $rowsBansos = $builder->get()->getResultArray();
            if (empty($rowsBansos)) {
                return $hasil;
            }

            foreach ($rowsPenduduk as $r) {
                $kunci    = $this->buatKunciPenduduk($r, $kolomNik);
                $idPnd    = (int) ($r['id'] ?? 0);
                $nikPnd   = $kolomNik !== null ? preg_replace('/\D/', '', (string) ($r[$kolomNik] ?? '')) : '';
                $kkPnd    = $kolomKk !== null ? preg_replace('/\D/', '', (string) ($r[$kolomKk] ?? '')) : '';
                $hub      = strtolower(trim((string) (
                    $r['status_hubungan_keluarga']
                    ?? $r['hubungan_keluarga']
                    ?? $r['shdk']
                    ?? ''
                )));
                $isKepala = str_contains($hub, 'kepala');

                $daftarProgram = [];
                foreach ($rowsBansos as $rb) {
                    $statusRaw = strtolower(trim((string) ($rb['status'] ?? $rb['status_penerima'] ?? 'aktif')));
                    if (in_array($statusRaw, ['nonaktif', 'tidak_aktif', 'ditolak', 'batal', 'dihapus', '0'], true)) {
                        continue;
                    }

                    $bId  = $fkPenduduk !== null ? (int) ($rb[$fkPenduduk] ?? 0) : 0;
                    $bNik = $colNikPen !== null ? preg_replace('/\D/', '', (string) ($rb[$colNikPen] ?? '')) : '';
                    $bKk  = $colKkPen !== null ? preg_replace('/\D/', '', (string) ($rb[$colKkPen] ?? '')) : '';

                    $cocokIndividu        = ($idPnd > 0 && $bId === $idPnd) || ($nikPnd !== '' && $bNik === $nikPnd);
                    $cocokKkTanpaIndividu = ($bId === 0 && $bNik === '' && $kkPnd !== '' && $bKk === $kkPnd && ($isKepala || count($rowsPenduduk) === 1));

                    if ($cocokIndividu || $cocokKkTanpaIndividu) {
                        $namaProg = trim((string) (
                            $rb['master_nama_program']
                            ?? $rb['nama_program']
                            ?? $rb['program_bansos']
                            ?? $rb['program']
                            ?? $rb['jenis_bansos']
                            ?? $rb['nama_bantuan']
                            ?? 'Bantuan Sosial'
                        ));
                        if ($namaProg !== '' && ! in_array($namaProg, $daftarProgram, true)) {
                            $daftarProgram[] = $namaProg;
                        }
                    }
                }

                if (! empty($daftarProgram)) {
                    $hasil[$kunci] = [
                        'is_kpm'  => true,
                        'program' => $daftarProgram,
                    ];
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'LayananPublikController::deteksiStatusKpmBatch: ' . $e->getMessage());
        }

        return $hasil;
    }

    private function buatKunciPenduduk(array $row, ?string $kolomNik): string
    {
        if (! empty($row['id'])) {
            return 'id_' . (int) $row['id'];
        }
        if ($kolomNik !== null && ! empty($row[$kolomNik])) {
            return 'nik_' . preg_replace('/\D/', '', (string) $row[$kolomNik]);
        }
        return 'row_' . md5(json_encode($row));
    }

    private function formatBarisPendudukTersensor(array $row, ?string $kolomNik, ?string $kolomKk, array $infoKpm = []): array
    {
        $rawNik = $kolomNik !== null ? (string) ($row[$kolomNik] ?? '') : '';
        $rawKk  = $kolomKk !== null ? (string) ($row[$kolomKk] ?? '') : '';

        $jkRaw = strtoupper(trim((string) ($row['jenis_kelamin'] ?? $row['jk'] ?? '')));
        $jk    = in_array($jkRaw, ['L', 'LAKI-LAKI', 'LAKI LAKI'], true)
            ? 'Laki-Laki'
            : (in_array($jkRaw, ['P', 'PEREMPUAN'], true) ? 'Perempuan' : ($jkRaw !== '' ? $jkRaw : '-'));

        $tempatLahir = trim((string) ($row['tempat_lahir'] ?? $row['tmp_lahir'] ?? ''));
        $tglLahirRaw = trim((string) ($row['tanggal_lahir'] ?? $row['tgl_lahir'] ?? ''));
        $tglLahirFmt = $this->formatTanggalDdmmyyyy($tglLahirRaw, '');
        $ttl         = trim($tempatLahir . ($tempatLahir !== '' && $tglLahirFmt !== '' ? ', ' : '') . $tglLahirFmt);

        $dusun  = trim((string) ($row['ref_nama_dusun'] ?? $row['nama_dusun'] ?? $row['dusun'] ?? ''));
        $alamat = trim((string) ($row['alamat'] ?? ''));
        if ($dusun !== '' && stripos($dusun, 'dusun') === false) {
            $dusun = 'Dusun ' . $dusun;
        }
        $alamatGabung = trim($alamat . ($alamat !== '' && $dusun !== '' ? ' - ' : '') . $dusun);

        $statusDasar = strtoupper(trim((string) ($row['status_dasar'] ?? $row['status_kependudukan'] ?? 'HIDUP')));
        $statusLabel = match ($statusDasar) {
            'HIDUP', 'AKTIF', 'TETAP' => 'Terdaftar Aktif',
            'MENINGGAL', 'MATI'       => 'Meninggal Dunia',
            'PINDAH'                  => 'Pindah Domisili',
            default                   => ucwords(strtolower($statusDasar)),
        };

        $hubungan = trim((string) (
            $row['status_hubungan_keluarga']
            ?? $row['hubungan_keluarga']
            ?? $row['shdk']
            ?? $row['status_keluarga']
            ?? 'Anggota Keluarga'
        ));

        $isKpm      = ! empty($infoKpm['is_kpm']);
        $programKpm = is_array($infoKpm['program'] ?? null) ? $infoKpm['program'] : [];

        return [
            'nama_lengkap'      => trim((string) ($row['nama_lengkap'] ?? $row['nama'] ?? '-')),
            'nik_sensor'        => $this->sensorNomorIdentitas($rawNik),
            'kk_sensor'         => $this->sensorNomorIdentitas($rawKk),
            'jenis_kelamin'     => $jk,
            'ttl'               => $ttl !== '' ? $ttl : '-',
            'tanggal_lahir'     => $tglLahirFmt !== '' ? $tglLahirFmt : '-',
            'agama'             => trim((string) ($row['agama'] ?? '-')) ?: '-',
            'status_perkawinan' => trim((string) ($row['status_perkawinan'] ?? $row['status_kawin'] ?? '-')) ?: '-',
            'pekerjaan'         => trim((string) ($row['pekerjaan'] ?? $row['jenis_pekerjaan'] ?? '-')) ?: '-',
            'pendidikan'        => trim((string) ($row['pendidikan'] ?? $row['pendidikan_terakhir'] ?? '-')) ?: '-',
            'hubungan_keluarga' => $hubungan !== '' ? $hubungan : 'Anggota Keluarga',
            'dusun'             => $dusun !== '' ? $dusun : '-',
            'alamat_lengkap'    => $alamatGabung !== '' ? $alamatGabung : '-',
            'status_dasar'      => $statusDasar,
            'status_label'      => $statusLabel,
            'is_kpm'            => $isKpm,
            'program_bansos'    => $programKpm,
        ];
    }

    /* =========================================================================
       LOGIKA CEK BANTUAN SOSIAL (OTOMATIS DETEKSI SEMUA PROGRAM VIA NIK / KK / NAMA)
       ========================================================================= */
    private function prosesPencarianBansos(string $kataKunci): array
    {
        $tabelPenerima = $this->cariTabelPertama([
            'penerima_bansos',
            'bansos_penerima',
            'bantuan_sosial',
            'bansos',
            'data_bansos',
            'peserta_bansos',
        ]);
        if ($tabelPenerima === null) {
            return [
                'ditemukan' => false,
                'tipe_cari' => '',
                'pesan'     => 'Data program bantuan sosial belum tersedia pada sistem.',
                'penerima'  => [],
                'total'     => 0,
            ];
        }

        $tabelMaster = $this->cariTabelPertama([
            'program_bansos',
            'bansos_program',
            'jenis_bansos',
            'master_bansos',
            'kategori_bansos',
        ]);
        $tabelDusun  = $this->cariTabelPertama(['wilayah_dusun', 'dusun']);
        $adaPenduduk = $this->db->tableExists('penduduk');

        $kolomPen  = $this->db->getFieldNames($tabelPenerima);
        $kolomPend = $adaPenduduk ? $this->db->getFieldNames('penduduk') : [];

        $digitSaja = preg_replace('/\D/', '', $kataKunci);
        $is16Digit = ctype_digit(trim($kataKunci)) && strlen($digitSaja) === 16;

        $idKeluargaDariKk  = [];
        $nikKeluargaDariKk = [];
        $terdeteksiKk      = false;

        if ($is16Digit && $adaPenduduk) {
            $colKkPnd = $this->cariKolomPertama($kolomPend, ['nomor_kk', 'no_kk']);
            if ($colKkPnd !== null) {
                $bKel = $this->db->table('penduduk')->where($colKkPnd, $digitSaja);
                if (in_array('status_dasar', $kolomPend, true)) {
                    $bKel->where('UPPER(status_dasar)', 'HIDUP');
                }
                $anggotaKel = $bKel->get()->getResultArray();
                if (! empty($anggotaKel)) {
                    $terdeteksiKk = true;
                    foreach ($anggotaKel as $ak) {
                        if (! empty($ak['id'])) {
                            $idKeluargaDariKk[] = (int) $ak['id'];
                        }
                        if (! empty($ak['nik'])) {
                            $nikClean = preg_replace('/\D/', '', (string) $ak['nik']);
                            if ($nikClean !== '') {
                                $nikKeluargaDariKk[] = $nikClean;
                            }
                        }
                    }
                }
            }
        }

        $builder = $this->db->table($tabelPenerima . ' pen');
        $selects = ['pen.*'];

        $fkPenduduk = $this->cariKolomPertama($kolomPen, ['id_penduduk', 'penduduk_id']);
        $fkDusunPen = $this->cariKolomPertama($kolomPen, ['id_dusun', 'dusun_id']);
        $fkDusunPnd = $adaPenduduk ? $this->cariKolomPertama($kolomPend, ['id_dusun', 'dusun_id']) : null;

        if ($adaPenduduk && $fkPenduduk !== null) {
            $builder->join('penduduk p', "p.id = pen.{$fkPenduduk}", 'left');
            if (in_array('nama_lengkap', $kolomPend, true)) {
                $selects[] = 'p.nama_lengkap AS pnd_nama';
            }
            if (in_array('nik', $kolomPend, true)) {
                $selects[] = 'p.nik AS pnd_nik';
            }
            $colKkPnd = $this->cariKolomPertama($kolomPend, ['nomor_kk', 'no_kk']);
            if ($colKkPnd !== null) {
                $selects[] = "p.{$colKkPnd} AS pnd_kk";
            }
            if (in_array('alamat', $kolomPend, true)) {
                $selects[] = 'p.alamat AS pnd_alamat';
            }
            $colHubPnd = $this->cariKolomPertama($kolomPend, ['status_hubungan_keluarga', 'hubungan_keluarga', 'shdk']);
            if ($colHubPnd !== null) {
                $selects[] = "p.{$colHubPnd} AS pnd_hubungan";
            }
        }

        $fkDusunFinal = $fkDusunPen !== null
            ? "pen.{$fkDusunPen}"
            : ($adaPenduduk && $fkPenduduk !== null && $fkDusunPnd !== null ? "p.{$fkDusunPnd}" : null);
        if ($tabelDusun !== null && $fkDusunFinal !== null) {
            $builder->join($tabelDusun . ' d', "d.id = {$fkDusunFinal}", 'left');
            $selects[] = 'd.nama_dusun AS ref_nama_dusun';
        }

        $fkProgram = $this->cariKolomPertama($kolomPen, [
            'id_program',
            'program_id',
            'id_program_bansos',
            'program_bansos_id',
            'id_jenis_bansos',
            'jenis_bansos_id',
            'id_bansos',
            'bansos_id',
        ]);
        if ($tabelMaster !== null && $fkProgram !== null) {
            $kolomMaster = $this->db->getFieldNames($tabelMaster);
            $colNamaProg = $this->cariKolomPertama($kolomMaster, [
                'nama_program',
                'nama_bansos',
                'program',
                'jenis_bansos',
                'nama_bantuan',
                'judul',
                'nama',
            ]);
            $colKodeProg = $this->cariKolomPertama($kolomMaster, ['kode_program', 'singkatan', 'kode', 'akronim']);

            $builder->join($tabelMaster . ' prog', "prog.id = pen.{$fkProgram}", 'left');
            if ($colNamaProg !== null) {
                $selects[] = "prog.{$colNamaProg} AS master_nama_program";
            }
            if ($colKodeProg !== null) {
                $selects[] = "prog.{$colKodeProg} AS master_kode_program";
            }
        }

        $builder->select(implode(', ', $selects), false);

        $colNikPen  = $this->cariKolomPertama($kolomPen, ['nik', 'nik_penerima']);
        $colKkPen   = $this->cariKolomPertama($kolomPen, ['nomor_kk', 'no_kk']);
        $colNamaPen = $this->cariKolomPertama($kolomPen, ['nama_lengkap', 'nama_penerima', 'nama']);

        $builder->groupStart();
        if ($is16Digit) {
            $adaKondisi = false;
            if ($colNikPen !== null) {
                $builder->where("pen.{$colNikPen}", $digitSaja);
                $adaKondisi = true;
            }
            if ($colKkPen !== null) {
                $adaKondisi ? $builder->orWhere("pen.{$colKkPen}", $digitSaja) : $builder->where("pen.{$colKkPen}", $digitSaja);
                $adaKondisi = true;
            }
            if ($adaPenduduk && $fkPenduduk !== null && in_array('nik', $kolomPend, true)) {
                $adaKondisi ? $builder->orWhere('p.nik', $digitSaja) : $builder->where('p.nik', $digitSaja);
                $adaKondisi = true;
            }
            if ($adaPenduduk && $fkPenduduk !== null) {
                $colKkP = $this->cariKolomPertama($kolomPend, ['nomor_kk', 'no_kk']);
                if ($colKkP !== null) {
                    $adaKondisi ? $builder->orWhere("p.{$colKkP}", $digitSaja) : $builder->where("p.{$colKkP}", $digitSaja);
                    $adaKondisi = true;
                }
            }
            if ($fkPenduduk !== null && ! empty($idKeluargaDariKk)) {
                $adaKondisi
                    ? $builder->orWhereIn("pen.{$fkPenduduk}", array_unique($idKeluargaDariKk))
                    : $builder->whereIn("pen.{$fkPenduduk}", array_unique($idKeluargaDariKk));
                $adaKondisi = true;
            }
            if ($colNikPen !== null && ! empty($nikKeluargaDariKk)) {
                $adaKondisi
                    ? $builder->orWhereIn("pen.{$colNikPen}", array_unique($nikKeluargaDariKk))
                    : $builder->whereIn("pen.{$colNikPen}", array_unique($nikKeluargaDariKk));
            }
        } else {
            $adaKondisi = false;
            if ($colNamaPen !== null) {
                $builder->like("pen.{$colNamaPen}", $kataKunci);
                $adaKondisi = true;
            }
            if ($adaPenduduk && $fkPenduduk !== null && in_array('nama_lengkap', $kolomPend, true)) {
                $adaKondisi ? $builder->orLike('p.nama_lengkap', $kataKunci) : $builder->like('p.nama_lengkap', $kataKunci);
            }
        }
        $builder->groupEnd();

        $rows = $builder->orderBy('pen.id', 'DESC')->limit(50)->get()->getResultArray();

        if (empty($rows)) {
            return [
                'ditemukan' => false,
                'tipe_cari' => $is16Digit ? ($terdeteksiKk ? 'KK' : 'NIK') : 'NAMA',
                'pesan'     => $terdeteksiKk
                    ? 'Tidak ada anggota keluarga dalam Nomor KK tersebut yang terdaftar sebagai penerima bantuan sosial.'
                    : 'Data tidak terdaftar sebagai penerima bantuan sosial pada kriteria pencarian tersebut.',
                'penerima'  => [],
                'total'     => 0,
            ];
        }

        $kelompokPenerima = [];
        foreach ($rows as $r) {
            $nikAsli  = trim((string) ($r['pnd_nik'] ?? ($colNikPen !== null ? ($r[$colNikPen] ?? '') : '')));
            $kkAsli   = trim((string) ($r['pnd_kk'] ?? ($colKkPen !== null ? ($r[$colKkPen] ?? '') : '')));
            $namaAsli = trim((string) ($r['pnd_nama'] ?? ($colNamaPen !== null ? ($r[$colNamaPen] ?? '') : 'Warga Penerima')));
            $hubungan = trim((string) ($r['pnd_hubungan'] ?? ''));

            $kunciUnik = $nikAsli !== ''
                ? 'nik_' . $nikAsli
                : ($kkAsli !== '' ? 'kk_' . $kkAsli . '_' . strtolower($namaAsli) : 'nama_' . strtolower($namaAsli) . '_' . ($r['id'] ?? uniqid()));

            $dusun  = trim((string) ($r['ref_nama_dusun'] ?? $r['nama_dusun'] ?? $r['dusun'] ?? ''));
            $alamat = trim((string) ($r['pnd_alamat'] ?? $r['alamat'] ?? ''));
            if ($dusun !== '' && stripos($dusun, 'dusun') === false) {
                $dusun = 'Dusun ' . $dusun;
            }
            $alamatLengkap = trim($alamat . ($alamat !== '' && $dusun !== '' ? ' - ' : '') . $dusun);

            if (! isset($kelompokPenerima[$kunciUnik])) {
                $kelompokPenerima[$kunciUnik] = [
                    'nama_lengkap'      => $namaAsli !== '' ? $namaAsli : 'Warga Penerima',
                    'hubungan_keluarga' => $hubungan,
                    'nik_sensor'        => $this->sensorNomorIdentitas($nikAsli),
                    'kk_sensor'         => $this->sensorNomorIdentitas($kkAsli),
                    'alamat_lengkap'    => $alamatLengkap !== '' ? $alamatLengkap : '-',
                    'program_list'      => [],
                ];
            }

            $namaProg  = trim((string) (
                $r['master_nama_program']
                ?? $r['nama_program']
                ?? $r['program_bansos']
                ?? $r['program']
                ?? $r['jenis_bansos']
                ?? $r['nama_bantuan']
                ?? 'Bantuan Sosial'
            ));
            $kodeProg  = trim((string) ($r['master_kode_program'] ?? $r['kode_program'] ?? ''));
            $tahun     = trim((string) ($r['tahun'] ?? $r['tahun_anggaran'] ?? $r['periode'] ?? ''));
            $statusRaw = strtolower(trim((string) ($r['status'] ?? $r['status_penerima'] ?? 'aktif')));
            $isAktif   = ! in_array($statusRaw, ['nonaktif', 'tidak_aktif', 'ditolak', 'batal', 'dihapus', '0'], true);

            $kelompokPenerima[$kunciUnik]['program_list'][] = [
                'nama_program' => $namaProg,
                'kode_program' => $kodeProg,
                'tahun'        => $tahun,
                'status_aktif' => $isAktif,
                'status_label' => $isAktif ? 'Terdaftar Aktif' : ucwords(str_replace('_', ' ', $statusRaw)),
                'keterangan'   => trim((string) ($r['keterangan'] ?? '')),
            ];
        }

        $daftarHasil = array_values($kelompokPenerima);
        $pesanInfo   = $terdeteksiKk
            ? 'Terdeteksi ' . count($daftarHasil) . ' anggota keluarga terdaftar sebagai penerima bantuan sosial pada Nomor KK tersebut.'
            : 'Ditemukan ' . count($daftarHasil) . ' data penerima bantuan sosial terdaftar.';

        return [
            'ditemukan' => true,
            'tipe_cari' => $is16Digit ? ($terdeteksiKk ? 'KK' : 'NIK') : 'NAMA',
            'pesan'     => $pesanInfo,
            'penerima'  => $daftarHasil,
            'total'     => count($daftarHasil),
        ];
    }

    /* =========================================================================
       LOGIKA VERIFIKASI KEASLIAN SURAT / DOKUMEN RESMI (SELARAS STRUKTUR SURAT)
       ========================================================================= */
    private function prosesVerifikasiSurat(string $kodeCari, string $desaLengkap): array
    {
        $kandidatPrioritas = [
            'surat_terbit',
            'surat_keluar',
            'surat_warga',
            'surat_penduduk',
            'permohonan_surat',
            'pengajuan_surat',
            'arsip_surat',
            'surat',
            'layanan_surat',
            'pelayanan_surat',
            'surat_keterangan',
            'surat_pelayanan',
            'dokumen_surat',
            'riwayat_surat',
        ];

        // Tambahkan otomatis seluruh tabel di database yang mengandung kata "surat"
        $semuaTabelDb = [];
        try {
            $semuaTabelDb = $this->db->listTables();
        } catch (\Throwable $e) {
            $semuaTabelDb = [];
        }

        $daftarTabelCek = $kandidatPrioritas;
        foreach ($semuaTabelDb as $tbl) {
            if (stripos($tbl, 'surat') !== false && ! in_array($tbl, $daftarTabelCek, true)) {
                $daftarTabelCek[] = $tbl;
            }
        }

        $adaPenduduk  = $this->db->tableExists('penduduk');
        $kolomPend    = $adaPenduduk ? $this->db->getFieldNames('penduduk') : [];
        $tabelJenis   = $this->cariTabelPertama(['jenis_surat', 'surat_jenis', 'template_surat', 'master_surat']);
        $kolomJenis   = $tabelJenis !== null ? $this->db->getFieldNames($tabelJenis) : [];
        $kodeLower    = mb_strtolower(trim($kodeCari));
        $kodeTanpaSp  = str_replace(' ', '', $kodeLower);

        foreach ($daftarTabelCek as $namaTabel) {
            if (! $this->db->tableExists($namaTabel)) {
                continue;
            }

            $kolom = $this->db->getFieldNames($namaTabel);

            // Deteksi seluruh kolom kode verifikasi/QR/token & nomor surat secara dinamis
            $kolomKodeList  = [];
            $kolomNomorList = [];
            foreach ($kolom as $col) {
                $cLow = strtolower($col);
                if (in_array($cLow, ['nomor_surat', 'no_surat', 'nomor'], true)) {
                    $kolomNomorList[] = $col;
                    continue;
                }
                if (in_array($cLow, [
                    'kode_verifikasi',
                    'token_verifikasi',
                    'token',
                    'kode_qr',
                    'qr_token',
                    'qr_code',
                    'kode_unik',
                    'uuid',
                    'hash_verifikasi',
                    'hash',
                    'kode_validasi',
                    'kode_cek',
                    'kode_surat',
                    'kode',
                    'slug',
                ], true)) {
                    $kolomKodeList[] = $col;
                    continue;
                }
                if (
                    (str_contains($cLow, 'verif') || str_contains($cLow, 'token') || str_contains($cLow, 'qr') || str_contains($cLow, 'uuid') || str_contains($cLow, 'validasi'))
                    && ! str_contains($cLow, 'tanggal')
                    && ! str_contains($cLow, 'waktu')
                    && ! str_contains($cLow, 'oleh')
                    && ! str_contains($cLow, 'status')
                ) {
                    $kolomKodeList[] = $col;
                }
            }

            if (empty($kolomKodeList) && empty($kolomNomorList)) {
                continue;
            }

            try {
                $builder = $this->db->table($namaTabel . ' s')->select('s.*');

                // Join ke tabel penduduk bila berelasi
                $fkPend = $this->cariKolomPertama($kolom, ['id_penduduk', 'penduduk_id']);
                if ($adaPenduduk && $fkPend !== null) {
                    $builder->join('penduduk p', "p.id = s.{$fkPend}", 'left');
                    if (in_array('nama_lengkap', $kolomPend, true)) {
                        $builder->select('p.nama_lengkap AS pnd_nama');
                    }
                    if (in_array('nik', $kolomPend, true)) {
                        $builder->select('p.nik AS pnd_nik');
                    }
                }

                // Join ke tabel jenis/template surat bila berelasi untuk mengambil judul_cetak / nama_surat
                $fkJenis = $this->cariKolomPertama($kolom, [
                    'id_jenis_surat',
                    'jenis_surat_id',
                    'id_template_surat',
                    'template_surat_id',
                    'id_surat_jenis',
                    'surat_jenis_id',
                    'id_master_surat',
                ]);
                if ($tabelJenis !== null && $fkJenis !== null) {
                    $builder->join($tabelJenis . ' js', "js.id = s.{$fkJenis}", 'left');
                    if (in_array('judul_cetak', $kolomJenis, true)) {
                        $builder->select('js.judul_cetak AS ref_judul_cetak');
                    }
                    if (in_array('nama_surat', $kolomJenis, true)) {
                        $builder->select('js.nama_surat AS ref_nama_surat');
                    }
                    if (in_array('nama', $kolomJenis, true)) {
                        $builder->select('js.nama AS ref_nama_jenis');
                    }
                }

                $builder->groupStart();
                $adaWhere = false;
                foreach ($kolomKodeList as $cKode) {
                    $cond = "LOWER(TRIM(s.{$cKode})) = " . $this->db->escape($kodeLower);
                    $adaWhere ? $builder->orWhere($cond, null, false) : $builder->where($cond, null, false);
                    $adaWhere = true;
                }
                foreach ($kolomNomorList as $cNo) {
                    $condExact = "LOWER(TRIM(s.{$cNo})) = " . $this->db->escape($kodeLower);
                    $adaWhere ? $builder->orWhere($condExact, null, false) : $builder->where($condExact, null, false);
                    $adaWhere = true;

                    $condNoSpace = "REPLACE(LOWER(s.{$cNo}), ' ', '') = " . $this->db->escape($kodeTanpaSp);
                    $builder->orWhere($condNoSpace, null, false);
                }
                $builder->groupEnd();

                $row = $builder->get()->getRowArray();
            } catch (\Throwable $e) {
                log_message('error', "LayananPublikController::prosesVerifikasiSurat ({$namaTabel}): " . $e->getMessage());
                continue;
            }

            if (! empty($row)) {
                $nomorSurat = trim((string) ($row['nomor_surat'] ?? $row['no_surat'] ?? $row['nomor'] ?? '-'));
                $kodeVerif  = '';
                foreach ($kolomKodeList as $ck) {
                    if (! empty($row[$ck])) {
                        $kodeVerif = trim((string) $row[$ck]);
                        break;
                    }
                }

                $jenisSurat = trim((string) (
                    $row['judul_cetak']
                    ?? $row['nama_surat']
                    ?? $row['ref_judul_cetak']
                    ?? $row['ref_nama_surat']
                    ?? $row['ref_nama_jenis']
                    ?? $row['jenis_surat']
                    ?? $row['perihal']
                    ?? $row['judul_surat']
                    ?? $row['judul']
                    ?? 'Surat Keterangan Resmi'
                ));

                $namaPemohon = trim((string) (
                    $row['nama_lengkap']
                    ?? $row['pnd_nama']
                    ?? $row['nama_pemohon']
                    ?? $row['nama_penduduk']
                    ?? $row['nama_warga']
                    ?? $row['nama']
                    ?? '-'
                ));

                $nikPemohon = trim((string) (
                    $row['nik']
                    ?? $row['pnd_nik']
                    ?? $row['nik_pemohon']
                    ?? $row['nik_penduduk']
                    ?? $row['nik_warga']
                    ?? ''
                ));

                $keperluan = trim((string) (
                    $row['keperluan']
                    ?? $row['tujuan']
                    ?? $row['keterangan']
                    ?? ''
                ));

                $tglRaw = trim((string) (
                    $row['tanggal_surat']
                    ?? $row['tanggal_terbit']
                    ?? $row['tgl_surat']
                    ?? $row['tanggal_disetujui']
                    ?? $row['tanggal']
                    ?? $row['created_at']
                    ?? ''
                ));

                $penandatangan = trim((string) (
                    $row['penanda_tangan_nama']
                    ?? $row['nama_penandatangan']
                    ?? $row['penandatangan']
                    ?? $row['pejabat_penandatangan']
                    ?? $row['ditandatangani_oleh']
                    ?? 'Pimpinan ' . $desaLengkap
                ));

                $jabatanTtd = trim((string) (
                    $row['penanda_tangan_jabatan']
                    ?? $row['jabatan_penandatangan']
                    ?? $row['jabatan']
                    ?? 'Kepala Pemerintahan ' . $desaLengkap
                ));

                $statusRaw = strtoupper(trim((string) ($row['status_surat'] ?? $row['status'] ?? 'TERBIT')));
                $isDitolak = in_array($statusRaw, ['DIBATALKAN', 'BATAL', 'DICABUT', 'DITOLAK', 'TIDAK_SAH', 'EXPIRED'], true);

                return [
                    'valid'         => ! $isDitolak,
                    'pesan'         => $isDitolak
                        ? 'Surat dengan nomor ' . ($nomorSurat !== '' ? $nomorSurat : '-') . ' telah dinyatakan tidak berlaku atau dibatalkan oleh pihak penerbit.'
                        : 'Dokumen asli, sah, dan tercatat resmi pada sistem administrasi ' . $desaLengkap . '.',
                    'nomor_surat'   => $nomorSurat !== '' ? $nomorSurat : '-',
                    'kode_verif'    => $kodeVerif !== '' ? $kodeVerif : $kodeCari,
                    'jenis_surat'   => $jenisSurat !== '' ? $jenisSurat : 'Surat Keterangan Resmi',
                    'nama_pemohon'  => $namaPemohon !== '' ? $namaPemohon : '-',
                    'nik_sensor'    => $this->sensorNomorIdentitas($nikPemohon),
                    'keperluan'     => $keperluan,
                    'tanggal_surat' => $this->formatTanggalDdmmyyyy($tglRaw, '-'),
                    'penandatangan' => $penandatangan !== '' ? $penandatangan : '-',
                    'jabatan_ttd'   => $jabatanTtd !== '' ? $jabatanTtd : '-',
                    'penerbit'      => 'Pemerintah ' . $desaLengkap,
                    'status_label'  => $isDitolak ? 'Dokumen Telah Dibatalkan' : 'Dokumen Sah & Terdaftar',
                ];
            }
        }

        return [
            'valid'         => false,
            'pesan'         => 'Kode verifikasi tidak ditemukan pada basis data resmi ' . $desaLengkap . '. Pastikan kode QR dipindai dari dokumen asli atau nomor surat sesuai.',
            'nomor_surat'   => '-',
            'kode_verif'    => $kodeCari,
            'jenis_surat'   => 'Dokumen Tidak Terdaftar',
            'nama_pemohon'  => '-',
            'nik_sensor'    => '-',
            'keperluan'     => '',
            'tanggal_surat' => '-',
            'penandatangan' => '-',
            'jabatan_ttd'   => '-',
            'penerbit'      => 'Pemerintah ' . $desaLengkap,
            'status_label'  => 'Dokumen Tidak Terdaftar',
        ];
    }

    /* =========================================================================
       FUNGSI BANTU UMUM & SENSOR DATA PRIBADI
       ========================================================================= */
    private function siapkanDataDasarPublik(): array
    {
        $identitasDesa = function_exists('ambil_identitas_pengaturan_desa')
            ? ambil_identitas_pengaturan_desa()
            : [];
        $pengaturan = function_exists('semua_pengaturan_publik')
            ? semua_pengaturan_publik()
            : [];

        $sebutanDesa = trim((string) ($pengaturan['sebutan_desa'] ?? ($identitasDesa['sebutan_desa'] ?? 'Gampong'))) ?: 'Gampong';
        $namaDesa    = trim((string) ($pengaturan['nama_desa'] ?? ($identitasDesa['nama_desa'] ?? '')));
        $desaLengkap = trim($sebutanDesa . ' ' . $namaDesa);

        $pengaturan['sebutan_desa'] = $sebutanDesa;
        $pengaturan['nama_desa']    = $namaDesa;

        $logoDesaUrl    = (string) ($pengaturan['logo_desa_url'] ?? $identitasDesa['resolved_logo_url'] ?? '');
        $faviconDesaUrl = (string) ($pengaturan['favicon_desa_url'] ?? $identitasDesa['resolved_favicon_url'] ?? $logoDesaUrl);

        $petaData = function_exists('konversi_url_google_maps')
            ? konversi_url_google_maps(
                (string) ($pengaturan['peta_embed_url'] ?? ''),
                (string) ($pengaturan['peta_koordinat'] ?? '')
            )
            : ['embed_url' => '', 'share_url' => '', 'koordinat' => ''];

        $menuData = function_exists('menu_publik_terstruktur')
            ? menu_publik_terstruktur($sebutanDesa)
            : ['induk' => [], 'submenu_map' => [], 'status_modul' => []];

        $metadataSistem = function_exists('metadata_pembuatan_desa')
            ? metadata_pembuatan_desa($pengaturan)
            : trim($sebutanDesa . ' ' . $namaDesa) . ' , ' . date('Y');

        return [
            'identitasDesa'  => $identitasDesa,
            'pengaturan'     => $pengaturan,
            'sebutanDesa'    => $sebutanDesa,
            'namaDesa'       => $namaDesa,
            'desaLengkap'    => $desaLengkap,
            'logoDesaUrl'    => $logoDesaUrl,
            'faviconDesaUrl' => $faviconDesaUrl,
            'petaData'       => $petaData,
            'menuData'       => $menuData,
            'metadataSistem' => $metadataSistem,
        ];
    }

    private function cekModePemeliharaan()
    {
        if (function_exists('pengaturan_desa') && (int) pengaturan_desa('mode_pemeliharaan', 0) === 1) {
            return redirect()->to('/pemeliharaan');
        }
        return null;
    }

    private function cekModulAktif(array $menuData, string $kodeModul): bool
    {
        $statusModul = is_array($menuData['status_modul'] ?? null) ? $menuData['status_modul'] : [];
        if (! isset($statusModul[$kodeModul])) {
            return true;
        }
        return (bool) ($statusModul[$kodeModul]['aktif'] ?? true);
    }

    private function ambilParameterInput(array $kandidatKunci): string
    {
        $jsonBody    = [];
        $contentType = (string) $this->request->getHeaderLine('Content-Type');
        if (stripos($contentType, 'application/json') !== false) {
            try {
                $parsed = $this->request->getJSON(true);
                if (is_array($parsed)) {
                    $jsonBody = $parsed;
                }
            } catch (\Throwable $e) {
                $jsonBody = [];
            }
        }

        foreach ($kandidatKunci as $kunci) {
            if (isset($jsonBody[$kunci]) && trim((string) $jsonBody[$kunci]) !== '') {
                return trim((string) $jsonBody[$kunci]);
            }
            $valPost = $this->request->getPost($kunci);
            if ($valPost !== null && trim((string) $valPost) !== '') {
                return trim((string) $valPost);
            }
            $valGet = $this->request->getGet($kunci);
            if ($valGet !== null && trim((string) $valGet) !== '') {
                return trim((string) $valGet);
            }
        }

        return '';
    }

    private function inginJson(): bool
    {
        $accept = (string) $this->request->getHeaderLine('Accept');
        return stripos($accept, 'application/json') !== false;
    }

    private function sensorNomorIdentitas(?string $nomor): string
    {
        $bersih = preg_replace('/\D/', '', (string) $nomor);
        if ($bersih === '') {
            return '-';
        }
        $panjang = strlen($bersih);
        if ($panjang === 16) {
            return substr($bersih, 0, 6) . '********' . substr($bersih, -2);
        }
        if ($panjang <= 6) {
            return str_repeat('*', $panjang);
        }
        if ($panjang <= 10) {
            return substr($bersih, 0, 3) . str_repeat('*', $panjang - 5) . substr($bersih, -2);
        }
        return substr($bersih, 0, 6) . str_repeat('*', $panjang - 10) . substr($bersih, -4);
    }

    private function ekstraktanggalDariString(string $tanggal): ?int
    {
        $tgl = trim($tanggal);
        if ($tgl === '' || $tgl === '0000-00-00' || $tgl === '0000-00-00 00:00:00') {
            return null;
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})/', $tgl, $m)) {
            $ts = strtotime($m[3] . '-' . $m[2] . '-' . $m[1]);
            return $ts !== false ? $ts : null;
        }
        $ts = strtotime($tgl);
        return $ts !== false ? $ts : null;
    }

    private function formatTanggalDdmmyyyy(?string $tanggal, string $fallback = '-'): string
    {
        if (function_exists('format_tanggal_ddmmyyyy')) {
            return format_tanggal_ddmmyyyy($tanggal, $fallback);
        }
        $ts = $this->ekstraktanggalDariString((string) $tanggal);
        return $ts !== null ? date('d/m/Y', $ts) : $fallback;
    }

    private function ekstrakKodeVerifikasi(string $input): string
    {
        $bersih = trim($input);
        if ($bersih === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $bersih)) {
            $parts = parse_url($bersih);
            if (! empty($parts['query'])) {
                parse_str($parts['query'], $qs);
                foreach (['kode', 'token', 'nomor', 'q', 'id', 'code'] as $k) {
                    if (! empty($qs[$k])) {
                        return trim((string) $qs[$k]);
                    }
                }
            }
            if (! empty($parts['path'])) {
                $pathTrim = trim((string) $parts['path'], '/');
                $segmen   = trim((string) basename($pathTrim));
                if ($segmen !== '' && ! in_array(strtolower($segmen), ['verifikasi-surat', 'cek-surat', 'verifikasi'], true)) {
                    return urldecode($segmen);
                }
            }
        }

        return $bersih;
    }

    private function cariTabelPertama(array $kandidat): ?string
    {
        foreach ($kandidat as $tabel) {
            if ($this->db->tableExists($tabel)) {
                return $tabel;
            }
        }
        return null;
    }

    private function cariKolomPertama(array $kolomAda, array $kandidat): ?string
    {
        foreach ($kandidat as $kol) {
            if (in_array($kol, $kolomAda, true)) {
                return $kol;
            }
        }
        return null;
    }
}
