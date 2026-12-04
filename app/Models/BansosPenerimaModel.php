<?php

namespace App\Models;

use CodeIgniter\Model;

class BansosPenerimaModel extends Model
{
    protected $table            = 'bansos_penerima';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'id_program',
        'id_penduduk',
        'id_keluarga',
        'id_dusun',
        'tahun_penerima',
        'tahap_penyaluran',
        'nomor_rekening_kks',
        'status_penerima',
        'tanggal_penetapan',
        'keterangan',
        'dibuat_oleh',
    ];

    /**
     * Memeriksa apakah penduduk (NIK sama) atau anggota lain dalam satu KK
     * (jika program bersasaran KK) sudah terdaftar pada program & tahun yang sama.
     */
    public function cekDuplikatPenerima(int $idProgram, int $idPenduduk, int $tahunPenerima, ?int $kecualiId = null): array
    {
        if ($idProgram <= 0 || $idPenduduk <= 0) {
            return ['duplikat' => false];
        }

        $db      = $this->db;
        $program = $db->table('bansos_program')->where('id', $idProgram)->get()->getRowArray();
        if (! $program) {
            return ['duplikat' => false];
        }

        $kolomPenduduk = $db->tableExists('penduduk') ? $db->getFieldNames('penduduk') : [];
        $tabelKk       = null;
        foreach (['keluarga', 'kartu_keluarga', 'kk', 'data_keluarga'] as $kandidatKk) {
            if ($db->tableExists($kandidatKk)) {
                $tabelKk = $kandidatKk;
                break;
            }
        }

        $kolomNoKkTbl = null;
        if ($tabelKk !== null) {
            $kolomKk      = $db->getFieldNames($tabelKk);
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

        // Ambil profil lengkap penduduk yang akan didaftarkan
        $bPend = $db->table('penduduk p')
            ->select('p.id, p.nik, p.nama_lengkap')
            ->where('p.id', $idPenduduk);

        if ($fkKkPenduduk !== null) {
            $bPend->select("p.{$fkKkPenduduk} AS id_keluarga_penduduk", false);
        }

        if ($tabelKk !== null && $kolomNoKkTbl !== null && $fkKkPenduduk !== null) {
            $bPend->join($tabelKk . ' k', "k.id = p.{$fkKkPenduduk}", 'left', false);
            if (in_array('nomor_kk', $kolomPenduduk, true)) {
                $bPend->select("COALESCE(k.{$kolomNoKkTbl}, p.nomor_kk) AS nomor_kk_penduduk", false);
            } elseif (in_array('no_kk', $kolomPenduduk, true)) {
                $bPend->select("COALESCE(k.{$kolomNoKkTbl}, p.no_kk) AS nomor_kk_penduduk", false);
            } else {
                $bPend->select("k.{$kolomNoKkTbl} AS nomor_kk_penduduk", false);
            }
        } elseif (in_array('nomor_kk', $kolomPenduduk, true)) {
            $bPend->select('p.nomor_kk AS nomor_kk_penduduk');
        } elseif (in_array('no_kk', $kolomPenduduk, true)) {
            $bPend->select('p.no_kk AS nomor_kk_penduduk');
        }

        $penduduk = $bPend->get()->getRowArray();
        if (! $penduduk) {
            return ['duplikat' => false];
        }

        $nikTarget        = trim((string) ($penduduk['nik'] ?? ''));
        $idKeluargaTarget = (int) ($penduduk['id_keluarga_penduduk'] ?? 0);
        $nomorKkTarget    = trim((string) ($penduduk['nomor_kk_penduduk'] ?? ''));

        if ($idKeluargaTarget <= 0 && $nomorKkTarget !== '' && $tabelKk !== null && $kolomNoKkTbl !== null) {
            $rowKk = $db->table($tabelKk)->select('id')->where($kolomNoKkTbl, $nomorKkTarget)->get()->getRowArray();
            if ($rowKk) {
                $idKeluargaTarget = (int) $rowKk['id'];
            }
        }

        // 1. Cek duplikat NIK / penduduk yang sama pada program & tahun yang sama
        $bCekNik = $db->table('bansos_penerima bp')
            ->select('bp.id, bp.status_penerima, bp.tahun_penerima, p.nik, p.nama_lengkap')
            ->join('penduduk p', 'p.id = bp.id_penduduk', 'left')
            ->where('bp.id_program', $idProgram)
            ->where('bp.tahun_penerima', $tahunPenerima);

        if ($kecualiId !== null && $kecualiId > 0) {
            $bCekNik->where('bp.id !=', $kecualiId);
        }

        $bCekNik->groupStart()
            ->where('bp.id_penduduk', $idPenduduk);
        if ($nikTarget !== '') {
            $bCekNik->orWhere('p.nik', $nikTarget);
        }
        $bCekNik->groupEnd();

        $sudahAdaNik = $bCekNik->get()->getRowArray();
        if ($sudahAdaNik) {
            $namaProg = (string) ($program['nama_program'] ?? 'program ini');
            $nikTeks  = $nikTarget !== '' ? $nikTarget : (string) ($sudahAdaNik['nik'] ?? '-');
            $namaTeks = (string) ($sudahAdaNik['nama_lengkap'] ?? $penduduk['nama_lengkap'] ?? '-');
            $stTeks   = strtoupper((string) ($sudahAdaNik['status_penerima'] ?? 'aktif'));

            return [
                'duplikat'    => true,
                'tipe'        => 'NIK',
                'id_keluarga' => $idKeluargaTarget,
                'nomor_kk'    => $nomorKkTarget,
                'pesan'       => "NIK {$nikTeks} ({$namaTeks}) sudah pernah terdaftar pada program {$namaProg} tahun {$tahunPenerima} (Status: {$stTeks}). Tidak boleh menerima program bansos yang sama.",
            ];
        }

        // 2. Jika sasaran program adalah Keluarga (KK), cek apakah ada anggota lain dalam 1 KK yang sudah terdaftar
        $sasaranTarget = strtoupper(trim((string) ($program['sasaran_target'] ?? 'KK')));
        if ($sasaranTarget === 'KK' && ($idKeluargaTarget > 0 || $nomorKkTarget !== '')) {
            $bCekKk = $db->table('bansos_penerima bp')
                ->select('bp.id, bp.status_penerima, bp.tahun_penerima, p.nik, p.nama_lengkap')
                ->join('penduduk p', 'p.id = bp.id_penduduk', 'left')
                ->where('bp.id_program', $idProgram)
                ->where('bp.tahun_penerima', $tahunPenerima);

            if ($kecualiId !== null && $kecualiId > 0) {
                $bCekKk->where('bp.id !=', $kecualiId);
            }

            $ekspresiNoKk = null;
            if ($tabelKk !== null && $kolomNoKkTbl !== null) {
                $joinKk = $fkKkPenduduk !== null
                    ? "k.id = COALESCE(bp.id_keluarga, p.{$fkKkPenduduk})"
                    : 'k.id = bp.id_keluarga';
                $bCekKk->join($tabelKk . ' k', $joinKk, 'left', false);

                if (in_array('nomor_kk', $kolomPenduduk, true)) {
                    $ekspresiNoKk = "COALESCE(k.{$kolomNoKkTbl}, p.nomor_kk)";
                } elseif (in_array('no_kk', $kolomPenduduk, true)) {
                    $ekspresiNoKk = "COALESCE(k.{$kolomNoKkTbl}, p.no_kk)";
                } else {
                    $ekspresiNoKk = "k.{$kolomNoKkTbl}";
                }
            } elseif (in_array('nomor_kk', $kolomPenduduk, true)) {
                $ekspresiNoKk = 'p.nomor_kk';
            } elseif (in_array('no_kk', $kolomPenduduk, true)) {
                $ekspresiNoKk = 'p.no_kk';
            }

            $bCekKk->groupStart();
            $adaKondisi = false;

            if ($idKeluargaTarget > 0) {
                $bCekKk->where('bp.id_keluarga', $idKeluargaTarget);
                $adaKondisi = true;

                if ($fkKkPenduduk !== null) {
                    $bCekKk->orWhere("p.{$fkKkPenduduk}", $idKeluargaTarget);
                }
            }

            if ($nomorKkTarget !== '' && $ekspresiNoKk !== null) {
                $kkEsc = $db->escape($nomorKkTarget);
                if ($adaKondisi) {
                    $bCekKk->orWhere("{$ekspresiNoKk} = {$kkEsc}", null, false);
                } else {
                    $bCekKk->where("{$ekspresiNoKk} = {$kkEsc}", null, false);
                    $adaKondisi = true;
                }
            }
            $bCekKk->groupEnd();

            if ($adaKondisi) {
                $sudahAdaKk = $bCekKk->get()->getRowArray();
                if ($sudahAdaKk) {
                    $namaProg = (string) ($program['nama_program'] ?? 'program ini');
                    $labelKk  = $nomorKkTarget !== '' ? "Nomor KK {$nomorKkTarget}" : 'Kartu Keluarga yang sama';
                    $namaAngg = (string) ($sudahAdaKk['nama_lengkap'] ?? '-');
                    $nikAngg  = (string) ($sudahAdaKk['nik'] ?? '-');
                    $stAngg   = strtoupper((string) ($sudahAdaKk['status_penerima'] ?? 'aktif'));

                    return [
                        'duplikat'    => true,
                        'tipe'        => 'KK',
                        'id_keluarga' => $idKeluargaTarget,
                        'nomor_kk'    => $nomorKkTarget,
                        'pesan'       => "Tidak boleh double penerima pada program bansos ini! {$labelKk} sudah terdaftar atas nama {$namaAngg} (NIK: {$nikAngg}, Status: {$stAngg}) pada program {$namaProg} tahun {$tahunPenerima}.",
                    ];
                }
            }
        }

        return [
            'duplikat'    => false,
            'id_keluarga' => $idKeluargaTarget,
            'nomor_kk'    => $nomorKkTarget,
        ];
    }

    /**
     * Memetakan pengaturan periode_salur pada Program Bansos menjadi konfigurasi
     * checklist yang konsisten di Form Warga, Tabel, Modal Salurkan, dan Cetak.
     */
    public static function getKonfigurasiPeriodeProgram(?string $periodeSalur): array
    {
        $teks = strtolower(trim((string) $periodeSalur));

        // 1. Cek Triwulan lebih dulu (karena "Triwulan (3 Bulan)" mengandung kata "bulan")
        if (
            str_contains($teks, 'triwulan')
            || str_contains($teks, '3 bulan')
            || str_contains($teks, '3bulan')
            || str_contains($teks, 'kuartal')
        ) {
            return [
                'jenis'          => 'TRIWULAN',
                'nama_jenis'     => 'Triwulan (3 Bulan)',
                'satuan'         => 'Triwulan',
                'satuan_singkat' => 'TW',
                'total_target'   => 4,
                'items'          => [
                    ['ke' => 1, 'label' => 'Triwulan I', 'label_pendek' => 'Triwulan I', 'keterangan' => 'Jan – Mar'],
                    ['ke' => 2, 'label' => 'Triwulan II', 'label_pendek' => 'Triwulan II', 'keterangan' => 'Apr – Jun'],
                    ['ke' => 3, 'label' => 'Triwulan III', 'label_pendek' => 'Triwulan III', 'keterangan' => 'Jul – Sep'],
                    ['ke' => 4, 'label' => 'Triwulan IV', 'label_pendek' => 'Triwulan IV', 'keterangan' => 'Okt – Des'],
                ],
            ];
        }

        // 2. Cek Semester lebih dulu (karena "Semester (6 Bulan)" juga mengandung kata "bulan")
        if (
            str_contains($teks, 'semester')
            || str_contains($teks, '6 bulan')
            || str_contains($teks, '6bulan')
        ) {
            return [
                'jenis'          => 'SEMESTER',
                'nama_jenis'     => 'Semester (6 Bulan)',
                'satuan'         => 'Semester',
                'satuan_singkat' => 'Sem',
                'total_target'   => 2,
                'items'          => [
                    ['ke' => 1, 'label' => 'Semester I', 'label_pendek' => 'Semester I', 'keterangan' => 'Jan – Jun'],
                    ['ke' => 2, 'label' => 'Semester II', 'label_pendek' => 'Semester II', 'keterangan' => 'Jul – Des'],
                ],
            ];
        }

        // 3. Cek Insidentil / Sekali Salur
        if (
            str_contains($teks, 'insidentil')
            || str_contains($teks, 'sekali')
            || str_contains($teks, '1x salur')
        ) {
            return [
                'jenis'          => 'INSIDENTIL',
                'nama_jenis'     => 'Insidentil / Sekali Salur',
                'satuan'         => 'Tahap',
                'satuan_singkat' => 'Thp',
                'total_target'   => 1,
                'items'          => [
                    [
                        'ke'           => 1,
                        'label'        => 'Sekali Salur',
                        'label_pendek' => 'Sekali Salur',
                        'keterangan'   => '1x Penyaluran (Insidentil)',
                    ],
                ],
            ];
        }

        // 4. Cek Tahunan
        if (str_contains($teks, 'tahun')) {
            return [
                'jenis'          => 'TAHUNAN',
                'nama_jenis'     => 'Tahunan',
                'satuan'         => 'Tahap',
                'satuan_singkat' => 'Thp',
                'total_target'   => 1,
                'items'          => [
                    [
                        'ke'           => 1,
                        'label'        => 'Tahap Tahunan',
                        'label_pendek' => 'Tahunan (1x)',
                        'keterangan'   => '1x Penyaluran per Tahun',
                    ],
                ],
            ];
        }

        // 5. Cek Bulanan
        if (str_contains($teks, 'bulan')) {
            $namaBulan = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $items = [];
            foreach ($namaBulan as $ke => $nm) {
                $items[] = [
                    'ke'           => $ke,
                    'label'        => 'Bulan ' . $nm,
                    'label_pendek' => $nm,
                    'keterangan'   => 'Bulan ke-' . $ke,
                ];
            }

            return [
                'jenis'          => 'BULANAN',
                'nama_jenis'     => 'Bulanan',
                'satuan'         => 'Bulan',
                'satuan_singkat' => 'Bln',
                'total_target'   => 12,
                'items'          => $items,
            ];
        }

        // Default fallback: Triwulan
        return [
            'jenis'          => 'TRIWULAN',
            'nama_jenis'     => 'Triwulan (3 Bulan)',
            'satuan'         => 'Triwulan',
            'satuan_singkat' => 'TW',
            'total_target'   => 4,
            'items'          => [
                ['ke' => 1, 'label' => 'Triwulan I', 'label_pendek' => 'Triwulan I', 'keterangan' => 'Jan – Mar'],
                ['ke' => 2, 'label' => 'Triwulan II', 'label_pendek' => 'Triwulan II', 'keterangan' => 'Apr – Jun'],
                ['ke' => 3, 'label' => 'Triwulan III', 'label_pendek' => 'Triwulan III', 'keterangan' => 'Jul – Sep'],
                ['ke' => 4, 'label' => 'Triwulan IV', 'label_pendek' => 'Triwulan IV', 'keterangan' => 'Okt – Des'],
            ],
        ];
    }

    /**
     * Mengelompokkan periode tersalurkan yang berurutan menjadi rentang rapi.
     */
    public static function formatRentangPeriodeTersalurkan(array $riwayatSalur, array $konfig): array
    {
        if (empty($riwayatSalur)) {
            return [];
        }

        $jenisTarget = strtoupper((string) ($konfig['jenis'] ?? ''));
        $sesuai      = array_values(array_filter(
            $riwayatSalur,
            static fn ($rw) => strtoupper((string) ($rw['jenis_periode'] ?? '')) === $jenisTarget
        ));
        $sumber = ! empty($sesuai) ? $sesuai : $riwayatSalur;

        $petaNama = [];
        foreach (($konfig['items'] ?? []) as $it) {
            $petaNama[(int) $it['ke']] = (string) ($it['label_pendek'] ?? $it['label']);
        }

        $perKe = [];
        foreach ($sumber as $rw) {
            $ke = (int) ($rw['periode_ke'] ?? 0);
            if ($ke > 0 && ! isset($perKe[$ke])) {
                $perKe[$ke] = $rw;
            }
        }
        ksort($perKe, SORT_NUMERIC);

        $daftarKe = array_keys($perKe);
        if (empty($daftarKe)) {
            return [];
        }

        $kelompok = [];
        $awal     = $daftarKe[0];
        $akhir    = $daftarKe[0];
        $isiRun   = [$perKe[$awal]];

        $jumlahKe = count($daftarKe);
        for ($i = 1; $i < $jumlahKe; $i++) {
            $keSaatIni = $daftarKe[$i];
            if ($keSaatIni === $akhir + 1) {
                $akhir    = $keSaatIni;
                $isiRun[] = $perKe[$keSaatIni];
            } else {
                $kelompok[] = ['awal' => $awal, 'akhir' => $akhir, 'rows' => $isiRun];
                $awal       = $keSaatIni;
                $akhir      = $keSaatIni;
                $isiRun     = [$perKe[$keSaatIni]];
            }
        }
        $kelompok[] = ['awal' => $awal, 'akhir' => $akhir, 'rows' => $isiRun];

        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
        $hasil  = [];

        foreach ($kelompok as $grp) {
            $a   = $grp['awal'];
            $b   = $grp['akhir'];
            $jml = ($b - $a) + 1;

            $namaAwal  = $petaNama[$a] ?? str_replace('Bulan ', '', (string) ($grp['rows'][0]['label_periode'] ?? 'Ke-' . $a));
            $namaAkhir = $petaNama[$b] ?? str_replace('Bulan ', '', (string) ($grp['rows'][count($grp['rows']) - 1]['label_periode'] ?? 'Ke-' . $b));

            if ($a === $b) {
                $labelRentang = $namaAwal;
            } elseif ($jenisTarget === 'TRIWULAN' && isset($romawi[$a], $romawi[$b])) {
                $labelRentang = 'Triwulan ' . $romawi[$a] . ' – ' . $romawi[$b];
            } elseif ($jenisTarget === 'SEMESTER' && isset($romawi[$a], $romawi[$b])) {
                $labelRentang = 'Semester ' . $romawi[$a] . ' – ' . $romawi[$b];
            } else {
                $labelRentang = $namaAwal . ' – ' . $namaAkhir;
            }

            $detailTooltip = [];
            foreach ($grp['rows'] as $r) {
                $tgl             = ! empty($r['tanggal_salur']) ? date('d/m/Y', strtotime((string) $r['tanggal_salur'])) : '-';
                $nom             = number_format((float) ($r['nominal_salur'] ?? 0), 0, ',', '.');
                $detailTooltip[] = str_replace('Bulan ', '', (string) $r['label_periode']) . " ({$tgl} · Rp {$nom})";
            }

            $hasil[] = [
                'label'   => $labelRentang,
                'jumlah'  => $jml,
                'satuan'  => (string) ($konfig['satuan_singkat'] ?? 'Thp'),
                'tooltip' => implode(', ', $detailTooltip),
            ];
        }

        return $hasil;
    }

    public function buildQueryLengkap(array $filter = [], ?int $terkunciDusun = null)
    {
        $db            = $this->db;
        $kolomPenduduk = $db->tableExists('penduduk') ? $db->getFieldNames('penduduk') : [];
        $tabelDusun    = $db->tableExists('wilayah_dusun') ? 'wilayah_dusun' : ($db->tableExists('dusun') ? 'dusun' : null);

        $tabelKk = null;
        foreach (['keluarga', 'kartu_keluarga', 'kk', 'data_keluarga'] as $kandidatKk) {
            if ($db->tableExists($kandidatKk)) {
                $tabelKk = $kandidatKk;
                break;
            }
        }

        $kolomNoKkTbl = null;
        if ($tabelKk !== null) {
            $kolomKk      = $db->getFieldNames($tabelKk);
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

        $fkDusunPenduduk = in_array('id_dusun', $kolomPenduduk, true) ? 'id_dusun'
            : (in_array('dusun_id', $kolomPenduduk, true) ? 'dusun_id' : null);

        $builder = $this->builder('bansos_penerima bp');
        $builder->select('bp.*, prog.nama_program, prog.kode_program, prog.sumber_dana, prog.jenis_bantuan, prog.sasaran_target, prog.nominal_bantuan, prog.periode_salur')
            ->select('p.nik, p.nama_lengkap, p.jenis_kelamin')
            ->join('bansos_program prog', 'prog.id = bp.id_program', 'left')
            ->join('penduduk p', 'p.id = bp.id_penduduk', 'left');

        if (in_array('tempat_lahir', $kolomPenduduk, true)) {
            $builder->select('p.tempat_lahir');
        }
        if (in_array('tanggal_lahir', $kolomPenduduk, true)) {
            $builder->select('p.tanggal_lahir');
        }
        if (in_array('alamat', $kolomPenduduk, true)) {
            $builder->select('p.alamat');
        }

        $ekspresiNoKk = null;
        if ($tabelKk !== null && $kolomNoKkTbl !== null) {
            $joinKk = $fkKkPenduduk !== null
                ? "k.id = COALESCE(bp.id_keluarga, p.{$fkKkPenduduk})"
                : 'k.id = bp.id_keluarga';
            $builder->join($tabelKk . ' k', $joinKk, 'left', false);

            if (in_array('nomor_kk', $kolomPenduduk, true)) {
                $ekspresiNoKk = "COALESCE(k.{$kolomNoKkTbl}, p.nomor_kk)";
            } elseif (in_array('no_kk', $kolomPenduduk, true)) {
                $ekspresiNoKk = "COALESCE(k.{$kolomNoKkTbl}, p.no_kk)";
            } else {
                $ekspresiNoKk = "k.{$kolomNoKkTbl}";
            }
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

        $ekspresiDusun = $fkDusunPenduduk !== null
            ? "COALESCE(bp.id_dusun, p.{$fkDusunPenduduk})"
            : 'bp.id_dusun';

        if ($tabelDusun !== null) {
            $builder->select('d.nama_dusun')
                ->join($tabelDusun . ' d', "d.id = {$ekspresiDusun}", 'left', false);
        }

        $kondisiPeriode = '';
        if (! empty($filter['periode'])) {
            $periodeEsc     = $db->escape($filter['periode']);
            $kondisiPeriode = " AND bs.label_periode = {$periodeEsc}";
        }

        $builder->select("(SELECT COUNT(*) FROM bansos_penyaluran bs WHERE bs.id_penerima = bp.id{$kondisiPeriode}) AS jumlah_salur", false);
        $builder->select("(SELECT COALESCE(SUM(bs.nominal_salur), 0) FROM bansos_penyaluran bs WHERE bs.id_penerima = bp.id{$kondisiPeriode}) AS total_nominal_salur", false);

        $dusunAktif = $terkunciDusun ?: (! empty($filter['dusun']) ? (int) $filter['dusun'] : null);
        if ($dusunAktif !== null) {
            $builder->where($ekspresiDusun, $dusunAktif, false);
        }

        if (! empty($filter['tahun'])) {
            $builder->where('bp.tahun_penerima', (int) $filter['tahun']);
        }
        if (! empty($filter['id_program'])) {
            $builder->where('bp.id_program', (int) $filter['id_program']);
        }
        if (! empty($filter['status_penerima'])) {
            $builder->where('bp.status_penerima', $filter['status_penerima']);
        }

        $statusSalur = (string) ($filter['status_salur'] ?? '');
        if ($statusSalur === 'sudah') {
            $builder->where("EXISTS (SELECT 1 FROM bansos_penyaluran bs WHERE bs.id_penerima = bp.id{$kondisiPeriode})", null, false);
        } elseif ($statusSalur === 'belum') {
            $builder->where("NOT EXISTS (SELECT 1 FROM bansos_penyaluran bs WHERE bs.id_penerima = bp.id{$kondisiPeriode})", null, false);
        }

        if (! empty($filter['q'])) {
            $qEsc = $db->escapeLikeString($filter['q']);
            $builder->groupStart()
                ->like('p.nik', $filter['q'])
                ->orLike('p.nama_lengkap', $filter['q'])
                ->orLike('prog.nama_program', $filter['q'])
                ->orLike('bp.nomor_rekening_kks', $filter['q']);

            if ($ekspresiNoKk !== null) {
                $builder->orWhere("{$ekspresiNoKk} LIKE '%{$qEsc}%' ESCAPE '!'", null, false);
            }
            $builder->groupEnd();
        }

        return $builder
            ->orderBy('bp.tahun_penerima', 'DESC')
            ->orderBy('bp.id', 'DESC');
    }

    public function lampirkanRiwayatSalur(array $daftarPenerima): array
    {
        if (empty($daftarPenerima)) {
            return [];
        }

        $ids  = array_values(array_unique(array_map(static fn ($r) => (int) $r['id'], $daftarPenerima)));
        $rows = $this->db->table('bansos_penyaluran')
            ->whereIn('id_penerima', $ids)
            ->orderBy('periode_ke', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $petaRiwayat = [];
        foreach ($rows as $r) {
            $petaRiwayat[(int) $r['id_penerima']][] = $r;
        }

        foreach ($daftarPenerima as &$item) {
            $konfig      = self::getKonfigurasiPeriodeProgram($item['periode_salur'] ?? 'Triwulan');
            $riwayat     = $petaRiwayat[(int) $item['id']] ?? [];
            $totalTarget = (int) $konfig['total_target'];

            $riwayatSesuai = array_values(array_filter(
                $riwayat,
                static fn ($rw) => strtoupper((string) ($rw['jenis_periode'] ?? '')) === $konfig['jenis']
            ));

            $jumlahSudah = ! empty($riwayatSesuai) ? count($riwayatSesuai) : count($riwayat);
            $sisaPeriode = max(0, $totalTarget - $jumlahSudah);

            $item['riwayat_salur']     = $riwayat;
            $item['rentang_salur']     = self::formatRentangPeriodeTersalurkan($riwayat, $konfig);
            $item['konfig_periode']    = $konfig;
            $item['target_periode']    = $totalTarget;
            $item['jumlah_sudah_unit'] = $jumlahSudah;
            $item['sisa_periode']      = $sisaPeriode;
            $item['tersalur_semua']    = $jumlahSudah >= $totalTarget && $totalTarget > 0;
        }
        unset($item);

        return $daftarPenerima;
    }

    public function getDaftarTabProgram(?string $tahun = null, ?int $terkunciDusun = null): array
    {
        $db            = $this->db;
        $kolomPenduduk = $db->tableExists('penduduk') ? $db->getFieldNames('penduduk') : [];
        $fkDusun       = in_array('id_dusun', $kolomPenduduk, true) ? 'id_dusun'
            : (in_array('dusun_id', $kolomPenduduk, true) ? 'dusun_id' : null);
        $ekspresiDusun = $fkDusun !== null ? "COALESCE(bp.id_dusun, p.{$fkDusun})" : 'bp.id_dusun';

        $semuaProgram = $db->table('bansos_program')
            ->orderBy('status', 'ASC')
            ->orderBy('tahun_anggaran', 'DESC')
            ->orderBy('nama_program', 'ASC')
            ->get()
            ->getResultArray();

        $bHitung = $db->table('bansos_penerima bp')
            ->select('bp.id_program, COUNT(bp.id) AS total_penerima', false)
            ->join('penduduk p', 'p.id = bp.id_penduduk', 'left');

        if ($terkunciDusun !== null) {
            $bHitung->where($ekspresiDusun, $terkunciDusun, false);
        }
        if ($tahun !== null && $tahun !== '' && $tahun !== 'semua') {
            $bHitung->where('bp.tahun_penerima', (int) $tahun);
        }

        $rowsHitung = $bHitung->groupBy('bp.id_program')->get()->getResultArray();
        $petaJumlah = [];
        foreach ($rowsHitung as $rh) {
            $petaJumlah[(int) $rh['id_program']] = (int) ($rh['total_penerima'] ?? 0);
        }

        $hasil = [];
        foreach ($semuaProgram as $prog) {
            $pid          = (int) $prog['id'];
            $jmlPenerima  = $petaJumlah[$pid] ?? 0;
            $tahunProg    = (string) ($prog['tahun_anggaran'] ?? '');
            $tampilkanTab = ($tahun === null || $tahun === '' || $tahun === 'semua')
                || ($tahunProg === (string) $tahun)
                || ($jmlPenerima > 0);

            if (! $tampilkanTab) {
                continue;
            }

            $prog['jumlah_penerima'] = $jmlPenerima;
            $prog['konfig_periode']  = self::getKonfigurasiPeriodeProgram($prog['periode_salur'] ?? 'Triwulan');
            $hasil[]                 = $prog;
        }

        return $hasil;
    }

    public function getStatistikPenyaluran(array $filter = [], ?int $terkunciDusun = null): array
    {
        $db            = $this->db;
        $kolomPenduduk = $db->tableExists('penduduk') ? $db->getFieldNames('penduduk') : [];
        $fkDusun       = in_array('id_dusun', $kolomPenduduk, true) ? 'id_dusun'
            : (in_array('dusun_id', $kolomPenduduk, true) ? 'dusun_id' : null);
        $ekspresiDusun = $fkDusun !== null ? "COALESCE(bp.id_dusun, p.{$fkDusun})" : 'bp.id_dusun';
        $dusunAktif    = $terkunciDusun ?: (! empty($filter['dusun']) ? (int) $filter['dusun'] : null);

        $kondisiPeriode = '';
        if (! empty($filter['periode'])) {
            $periodeEsc     = $db->escape($filter['periode']);
            $kondisiPeriode = " AND bs.label_periode = {$periodeEsc}";
        }

        $terapkanFilterDasar = static function ($b) use ($filter, $dusunAktif, $ekspresiDusun) {
            $b->join('penduduk p', 'p.id = bp.id_penduduk', 'left');
            if ($dusunAktif !== null) {
                $b->where($ekspresiDusun, $dusunAktif, false);
            }
            if (! empty($filter['tahun'])) {
                $b->where('bp.tahun_penerima', (int) $filter['tahun']);
            }
            if (! empty($filter['id_program'])) {
                $b->where('bp.id_program', (int) $filter['id_program']);
            }
        };

        $bAktif = $db->table('bansos_penerima bp')->where('bp.status_penerima', 'aktif');
        $terapkanFilterDasar($bAktif);
        $totalAktif = (int) $bAktif->countAllResults();

        $bSudah = $db->table('bansos_penerima bp')
            ->where('bp.status_penerima', 'aktif')
            ->where("EXISTS (SELECT 1 FROM bansos_penyaluran bs WHERE bs.id_penerima = bp.id{$kondisiPeriode})", null, false);
        $terapkanFilterDasar($bSudah);
        $sudahSalur = (int) $bSudah->countAllResults();

        $bBelum = $db->table('bansos_penerima bp')
            ->where('bp.status_penerima', 'aktif')
            ->where("NOT EXISTS (SELECT 1 FROM bansos_penyaluran bs WHERE bs.id_penerima = bp.id{$kondisiPeriode})", null, false);
        $terapkanFilterDasar($bBelum);
        $belumSalur = (int) $bBelum->countAllResults();

        $bDana = $db->table('bansos_penyaluran bs')
            ->select('COALESCE(SUM(bs.nominal_salur), 0) AS total_dana', false)
            ->join('bansos_penerima bp', 'bp.id = bs.id_penerima', 'inner');
        $terapkanFilterDasar($bDana);
        if (! empty($filter['periode'])) {
            $bDana->where('bs.label_periode', $filter['periode']);
        }
        $rowDana = $bDana->get()->getRowArray();

        return [
            'total_aktif'            => $totalAktif,
            'sudah_salur'            => $sudahSalur,
            'belum_salur'            => $belumSalur,
            'total_dana_tersalurkan' => (float) ($rowDana['total_dana'] ?? 0),
        ];
    }

    public function getRekapAkumulasiPerKategori(?string $tahunRekap = null, ?int $terkunciDusun = null): array
    {
        $db            = $this->db;
        $kolomPenduduk = $db->tableExists('penduduk') ? $db->getFieldNames('penduduk') : [];
        $fkDusun       = in_array('id_dusun', $kolomPenduduk, true) ? 'id_dusun'
            : (in_array('dusun_id', $kolomPenduduk, true) ? 'dusun_id' : null);
        $ekspresiDusun = $fkDusun !== null ? "COALESCE(bp.id_dusun, p.{$fkDusun})" : 'bp.id_dusun';

        $bProg = $db->table('bansos_penerima bp')
            ->select('prog.id AS id_program, prog.kode_program, prog.nama_program, prog.sumber_dana, prog.jenis_bantuan, prog.periode_salur, prog.nominal_bantuan')
            ->select('COUNT(DISTINCT bp.id) AS total_penerima', false)
            ->join('bansos_program prog', 'prog.id = bp.id_program', 'inner')
            ->join('penduduk p', 'p.id = bp.id_penduduk', 'left')
            ->where('bp.status_penerima', 'aktif');

        if ($terkunciDusun !== null) {
            $bProg->where($ekspresiDusun, $terkunciDusun, false);
        }
        if ($tahunRekap !== null && $tahunRekap !== '' && $tahunRekap !== 'semua') {
            $bProg->where('bp.tahun_penerima', (int) $tahunRekap);
        }

        $daftarKategori = $bProg
            ->groupBy([
                'prog.id',
                'prog.kode_program',
                'prog.nama_program',
                'prog.sumber_dana',
                'prog.jenis_bantuan',
                'prog.periode_salur',
                'prog.nominal_bantuan',
            ])
            ->orderBy('prog.nama_program', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($daftarKategori)) {
            return [];
        }

        $bSalur = $db->table('bansos_penyaluran bs')
            ->select('bp.id_program')
            ->select('COUNT(DISTINCT bs.id_penerima) AS sudah_salur', false)
            ->select('COALESCE(SUM(bs.nominal_salur), 0) AS total_dana', false)
            ->join('bansos_penerima bp', 'bp.id = bs.id_penerima', 'inner')
            ->join('penduduk p', 'p.id = bp.id_penduduk', 'left')
            ->where('bp.status_penerima', 'aktif');

        if ($terkunciDusun !== null) {
            $bSalur->where($ekspresiDusun, $terkunciDusun, false);
        }
        if ($tahunRekap !== null && $tahunRekap !== '' && $tahunRekap !== 'semua') {
            $bSalur->where('bp.tahun_penerima', (int) $tahunRekap);
        }

        $rowsSalur = $bSalur->groupBy('bp.id_program')->get()->getResultArray();
        $petaSalur = [];
        foreach ($rowsSalur as $rs) {
            $petaSalur[(int) $rs['id_program']] = [
                'sudah_salur' => (int) ($rs['sudah_salur'] ?? 0),
                'total_dana'  => (float) ($rs['total_dana'] ?? 0),
            ];
        }

        $bPeriode = $db->table('bansos_penyaluran bs')
            ->select('bp.id_program, bs.jenis_periode, bs.periode_ke, bs.label_periode, bs.tanggal_salur, bs.nominal_salur')
            ->join('bansos_penerima bp', 'bp.id = bs.id_penerima', 'inner')
            ->join('penduduk p', 'p.id = bp.id_penduduk', 'left')
            ->where('bp.status_penerima', 'aktif');

        if ($terkunciDusun !== null) {
            $bPeriode->where($ekspresiDusun, $terkunciDusun, false);
        }
        if ($tahunRekap !== null && $tahunRekap !== '' && $tahunRekap !== 'semua') {
            $bPeriode->where('bp.tahun_penerima', (int) $tahunRekap);
        }

        $rowsPeriode = $bPeriode
            ->groupBy(['bp.id_program', 'bs.jenis_periode', 'bs.periode_ke', 'bs.label_periode'])
            ->orderBy('bs.periode_ke', 'ASC')
            ->get()
            ->getResultArray();

        $petaRiwayatKat = [];
        foreach ($rowsPeriode as $rp) {
            $pid                    = (int) $rp['id_program'];
            $petaRiwayatKat[$pid][] = $rp;
        }

        foreach ($daftarKategori as &$kat) {
            $pid           = (int) $kat['id_program'];
            $totalPenerima = (int) ($kat['total_penerima'] ?? 0);
            $sudahSalur    = $petaSalur[$pid]['sudah_salur'] ?? 0;
            $totalDana     = $petaSalur[$pid]['total_dana'] ?? 0.0;
            $konfig        = self::getKonfigurasiPeriodeProgram($kat['periode_salur'] ?? 'Triwulan');
            $rentangList   = self::formatRentangPeriodeTersalurkan($petaRiwayatKat[$pid] ?? [], $konfig);

            $kat['konfig_periode'] = $konfig;
            $kat['sudah_salur']    = $sudahSalur;
            $kat['belum_salur']    = max(0, $totalPenerima - $sudahSalur);
            $kat['total_dana']     = $totalDana;
            $kat['daftar_periode'] = array_column($rentangList, 'label');
        }
        unset($kat);

        return $daftarKategori;
    }
}
