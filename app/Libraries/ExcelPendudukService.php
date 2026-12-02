<?php

namespace App\Libraries;

class ExcelPendudukService
{
    private const KAMUS_GELAR = [
        'dr' => 'Dr.', 'drs' => 'Drs.', 'dra' => 'Dra.', 'ir' => 'Ir.', 'prof' => 'Prof.',
        'h' => 'H.', 'hj' => 'Hj.', 'tgk' => 'Tgk.', 't' => 'T.', 'cut' => 'Cut', 'pocut' => 'Pocut',
        'ust' => 'Ust.', 'kh' => 'K.H.', 'ns' => 'Ns.', 'apt' => 'Apt.',
        'sh' => 'S.H.', 'se' => 'S.E.', 'st' => 'S.T.', 'si' => 'S.I.', 'ss' => 'S.S.',
        'spd' => 'S.Pd.', 'spdi' => 'S.Pd.I.', 'skom' => 'S.Kom.', 'ssos' => 'S.Sos.',
        'skep' => 'S.Kep.', 'skm' => 'S.K.M.', 'sag' => 'S.Ag.', 'sip' => 'S.I.P.',
        'sikom' => 'S.I.Kom.', 'sp' => 'S.P.', 'spi' => 'S.Pi.', 'spt' => 'S.Pt.',
        'sfarm' => 'S.Farm.', 'spsi' => 'S.Psi.', 'sgz' => 'S.Gz.', 'sei' => 'S.E.I.',
        'ssy' => 'S.Sy.', 'shi' => 'S.H.I.', 'sak' => 'S.Ak.', 'sm' => 'S.M.',
        'sstat' => 'S.Stat.', 'smat' => 'S.Mat.', 'ssi' => 'S.Si.', 'sked' => 'S.Ked.', 'skeb' => 'S.Keb.',
        'mh' => 'M.H.', 'mm' => 'M.M.', 'mt' => 'M.T.', 'msi' => 'M.Si.', 'mpd' => 'M.Pd.', 'mpdi' => 'M.Pd.I.',
        'mkom' => 'M.Kom.', 'mkes' => 'M.Kes.', 'mag' => 'M.Ag.', 'map' => 'M.A.P.', 'mak' => 'M.Ak.',
        'me' => 'M.E.', 'mei' => 'M.E.I.', 'msy' => 'M.Sy.', 'mhi' => 'M.H.I.', 'msos' => 'M.Sos.',
        'mikom' => 'M.I.Kom.', 'mkn' => 'M.Kn.', 'mpsi' => 'M.Psi.', 'mfarm' => 'M.Farm.',
        'mhum' => 'M.Hum.', 'mhan' => 'M.Han.', 'phd' => 'Ph.D.', 'msc' => 'M.Sc.', 'mba' => 'M.B.A.',
        'amd' => 'A.Md.', 'amdkeb' => 'A.Md.Keb.', 'amdkep' => 'A.Md.Kep.', 'amdpd' => 'A.Md.Pd.',
        'amdkom' => 'A.Md.Kom.', 'amdak' => 'A.Md.Ak.', 'amdfarm' => 'A.Md.Farm.', 'amdgz' => 'A.Md.Gz.',
        'ama' => 'A.Ma.', 'amapd' => 'A.Ma.Pd.', 'ners' => 'Ners',
    ];

    public function formatTitleCase(string $teks): string
    {
        $bersih = trim((string) preg_replace('/\s+/u', ' ', $teks));
        if ($bersih === '') {
            return '';
        }

        $lower = mb_strtolower($bersih, 'UTF-8');
        $hasil = preg_replace_callback(
            '/(^|[\s\-\/(\.])([a-z\x{00C0}-\x{017F}])/u',
            static fn ($m) => $m[1] . mb_strtoupper($m[2], 'UTF-8'),
            $lower
        );

        return (string) preg_replace_callback(
            '/(^|[\s\/])(Rt|Rw)(?=[\s\/0-9]|$)/u',
            static fn ($m) => $m[1] . strtoupper($m[2]),
            (string) $hasil
        );
    }

    public function formatNamaGelar(string $teks): string
    {
        $bersih = trim((string) preg_replace('/\s+/u', ' ', $teks));
        if ($bersih === '') {
            return '';
        }

        $bagianList = preg_split('/(\s+|,)/u', $bersih, -1, PREG_SPLIT_DELIM_CAPTURE);
        $hasil      = [];

        foreach ($bagianList as $bagian) {
            if ($bagian === '' || preg_match('/^(\s+|,)+$/u', $bagian)) {
                $hasil[] = $bagian;
                continue;
            }

            $kunci = strtolower(str_replace('.', '', $bagian));
            if (isset(self::KAMUS_GELAR[$kunci])) {
                $hasil[] = self::KAMUS_GELAR[$kunci];
            } else {
                $hasil[] = $this->formatTitleCase($bagian);
            }
        }

        return implode('', $hasil);
    }

    /**
     * Menghasilkan file .xlsx biner asli (Office Open XML) secara langsung di memori
     * tanpa bergantung pada ekstensi PHP ZipArchive.
     *
     * @param array<int, array{nama: string, judul?: string, subjudul?: string, header: array<int, string>, baris: array<int, array<int, string|int>>}> $sheets
     */
    public function buatBinaryXlsx(array $sheets): string
    {
        $arsipFile          = [];
        $contentTypesSheets = '';
        $workbookSheets     = '';
        $workbookRels       = '';

        foreach ($sheets as $index => $sheet) {
            $sheetNo   = $index + 1;
            $namaSheet = mb_substr((string) preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheet['nama']), 0, 31, 'UTF-8') ?: 'Sheet' . $sheetNo;

            $contentTypesSheets .= '<Override ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml" PartName="/xl/worksheets/sheet' . $sheetNo . '.xml"/>';
            $workbookSheets     .= '<sheet name="' . $this->xmlEscape($namaSheet) . '" sheetId="' . $sheetNo . '" r:id="rId' . $sheetNo . '"/>';
            $workbookRels       .= '<Relationship Id="rId' . $sheetNo . '" Target="worksheets/sheet' . $sheetNo . '.xml" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"/>';

            $arsipFile['xl/worksheets/sheet' . $sheetNo . '.xml'] = $this->bangunWorksheetXml(
                $sheet['header'],
                $sheet['baris'],
                $sheet['judul'] ?? '',
                $sheet['subjudul'] ?? ''
            );
        }

        $idStyles     = count($sheets) + 1;
        $workbookRels .= '<Relationship Id="rId' . $idStyles . '" Target="styles.xml" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"/>';

        $arsipFile['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default ContentType="application/vnd.openxmlformats-package.relationships+xml" Extension="rels"/>'
            . '<Default ContentType="application/xml" Extension="xml"/>'
            . '<Override ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml" PartName="/xl/workbook.xml"/>'
            . '<Override ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml" PartName="/xl/styles.xml"/>'
            . $contentTypesSheets
            . '</Types>';

        $arsipFile['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Target="xl/workbook.xml" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument"/>'
            . '</Relationships>';

        $arsipFile['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheets . '</sheets>'
            . '</workbook>';

        $arsipFile['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $workbookRels
            . '</Relationships>';

        $arsipFile['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="@"/></numFmts>'
            . '<fonts count="4">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="164" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyNumberFormat="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';

        return $this->bangunArsipZipMurni($arsipFile);
    }

    /**
     * Menyusun kontainer biner PKZIP (metode STORE) murni tanpa ekstensi tambahan.
     *
     * @param array<string, string> $daftarFile
     */
    private function bangunArsipZipMurni(array $daftarFile): string
    {
        $bagianLokal      = '';
        $centralDirectory = '';
        $offsetLokal      = 0;
        $jumlahEntri      = 0;

        $dosTime = 0;
        $dosDate = ((2026 - 1980) << 9) | (1 << 5) | 1;

        foreach ($daftarFile as $namaPath => $konten) {
            $namaLen = strlen($namaPath);
            $dataLen = strlen($konten);
            $crc     = crc32($konten);

            $headerLokal = "\x50\x4b\x03\x04"
                . pack('v', 10)
                . pack('v', 2048)
                . pack('v', 0)
                . pack('v', $dosTime)
                . pack('v', $dosDate)
                . pack('V', $crc)
                . pack('V', $dataLen)
                . pack('V', $dataLen)
                . pack('v', $namaLen)
                . pack('v', 0)
                . $namaPath
                . $konten;

            $bagianLokal .= $headerLokal;

            $centralDirectory .= "\x50\x4b\x01\x02"
                . pack('v', 20)
                . pack('v', 10)
                . pack('v', 2048)
                . pack('v', 0)
                . pack('v', $dosTime)
                . pack('v', $dosDate)
                . pack('V', $crc)
                . pack('V', $dataLen)
                . pack('V', $dataLen)
                . pack('v', $namaLen)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('V', 0)
                . pack('V', $offsetLokal)
                . $namaPath;

            $offsetLokal += strlen($headerLokal);
            $jumlahEntri++;
        }

        $eocd = "\x50\x4b\x05\x06"
            . pack('v', 0)
            . pack('v', 0)
            . pack('v', $jumlahEntri)
            . pack('v', $jumlahEntri)
            . pack('V', strlen($centralDirectory))
            . pack('V', $offsetLokal)
            . pack('v', 0);

        return $bagianLokal . $centralDirectory . $eocd;
    }

    private function bangunWorksheetXml(array $header, array $baris, string $judul = '', string $subjudul = ''): string
    {
        $lebarKolom = [];
        foreach ($header as $idx => $h) {
            $lebarKolom[$idx] = max(14, mb_strlen((string) $h, 'UTF-8') + 4);
        }
        foreach ($baris as $row) {
            foreach ($row as $idx => $val) {
                $panjang = mb_strlen((string) $val, 'UTF-8') + 3;
                if (! isset($lebarKolom[$idx]) || $panjang > $lebarKolom[$idx]) {
                    $lebarKolom[$idx] = min(45, $panjang);
                }
            }
        }

        $colsXml = '<cols>';
        foreach ($lebarKolom as $idx => $width) {
            $colNum   = $idx + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $rowsXml  = '';
        $rowIndex = 1;

        if ($judul !== '') {
            $rowsXml .= '<row r="' . $rowIndex . '" ht="22" customHeight="1">'
                . '<c r="A' . $rowIndex . '" s="3" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlEscape($judul) . '</t></is></c>'
                . '</row>';
            $rowIndex++;
        }

        if ($subjudul !== '') {
            $rowsXml .= '<row r="' . $rowIndex . '" ht="18" customHeight="1">'
                . '<c r="A' . $rowIndex . '" s="4" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlEscape($subjudul) . '</t></is></c>'
                . '</row>';
            $rowIndex++;
        }

        if ($judul !== '' || $subjudul !== '') {
            $rowIndex++;
        }

        $rowsXml .= '<row r="' . $rowIndex . '" ht="26" customHeight="1">';
        foreach ($header as $colIdx => $namaKolom) {
            $ref      = $this->indeksKeKolomExcel($colIdx) . $rowIndex;
            $rowsXml .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlEscape((string) $namaKolom) . '</t></is></c>';
        }
        $rowsXml .= '</row>';
        $rowIndex++;

        foreach ($baris as $row) {
            $rowsXml .= '<row r="' . $rowIndex . '" ht="20" customHeight="1">';
            foreach ($header as $colIdx => $_) {
                $nilai    = isset($row[$colIdx]) ? (string) $row[$colIdx] : '';
                $ref      = $this->indeksKeKolomExcel($colIdx) . $rowIndex;
                $rowsXml .= '<c r="' . $ref . '" s="2" t="inlineStr"><is><t xml:space="preserve">' . $this->xmlEscape($nilai) . '</t></is></c>';
            }
            $rowsXml .= '</row>';
            $rowIndex++;
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    private function indeksKeKolomExcel(int $index): string
    {
        $kolom = '';
        $num   = $index + 1;
        while ($num > 0) {
            $sisa  = ($num - 1) % 26;
            $kolom = chr(65 + $sisa) . $kolom;
            $num   = intdiv($num - 1, 26);
        }
        return $kolom;
    }

    private function xmlEscape(string $teks): string
    {
        $bersih = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $teks);
        return htmlspecialchars($bersih, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Membaca file unggahan .xlsx atau .csv menjadi array 2 dimensi.
     *
     * @return array<int, array<int, string>>
     */
    public function bacaFileTabel(string $pathFile, string $ekstensi): array
    {
        $eks = strtolower(trim($ekstensi));
        if ($eks === 'csv') {
            return $this->bacaCsv($pathFile);
        }
        if ($eks === 'xlsx') {
            return $this->bacaXlsx($pathFile);
        }

        throw new \RuntimeException('Format berkas tidak didukung. Gunakan file template .xlsx atau .csv.');
    }

    private function bacaCsv(string $pathFile): array
    {
        $isi          = (string) preg_replace('/^\xEF\xBB\xBF/', '', (string) file_get_contents($pathFile));
        $barisPertama = strtok($isi, "\r\n") ?: '';
        $delimiter    = substr_count($barisPertama, ';') >= substr_count($barisPertama, ',') ? ';' : ',';

        $hasil  = [];
        $handle = fopen($pathFile, 'rb');
        if (! $handle) {
            return [];
        }

        $barisKe = 0;
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($barisKe === 0 && isset($data[0])) {
                $data[0] = (string) preg_replace('/^\xEF\xBB\xBF/', '', $data[0]);
            }
            $hasil[] = array_map(static fn ($v) => trim((string) $v), $data);
            $barisKe++;
        }
        fclose($handle);

        return $hasil;
    }

    private function bacaXlsx(string $pathFile): array
    {
        $xmlShared = false;
        $xmlSheet  = false;

        if (class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($pathFile) !== true) {
                throw new \RuntimeException('Berkas .xlsx tidak dapat dibuka atau rusak.');
            }
            $xmlShared = $zip->getFromName('xl/sharedStrings.xml');
            $xmlSheet  = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
        } else {
            $entriZip  = $this->ekstrakEntryZipMurni($pathFile, ['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml']);
            $xmlShared = $entriZip['xl/sharedStrings.xml'] ?? false;
            $xmlSheet  = $entriZip['xl/worksheets/sheet1.xml'] ?? false;
        }

        if ($xmlSheet === false || $xmlSheet === '') {
            throw new \RuntimeException('Lembar kerja utama (sheet1) tidak ditemukan di dalam file .xlsx.');
        }

        $sharedStrings = [];
        if ($xmlShared !== false && $xmlShared !== '') {
            $sxShared = @simplexml_load_string($xmlShared);
            if ($sxShared && isset($sxShared->si)) {
                foreach ($sxShared->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $gabung = '';
                        foreach ($si->r as $run) {
                            $gabung .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $gabung;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sxSheet = @simplexml_load_string($xmlSheet);
        if (! $sxSheet || ! isset($sxSheet->sheetData->row)) {
            return [];
        }

        $hasil = [];
        foreach ($sxSheet->sheetData->row as $row) {
            $barisData = [];
            $maxKolom  = -1;

            foreach ($row->c as $cell) {
                $ref      = (string) ($cell['r'] ?? '');
                $hurufCol = (string) preg_replace('/[0-9]/', '', $ref);
                $idxKolom = $hurufCol !== '' ? $this->kolomExcelKeIndeks($hurufCol) : ($maxKolom + 1);
                $maxKolom = max($maxKolom, $idxKolom);

                $tipe  = (string) ($cell['t'] ?? '');
                $nilai = '';

                if ($tipe === 's') {
                    $idxStr = (int) ($cell->v ?? -1);
                    $nilai  = $sharedStrings[$idxStr] ?? '';
                } elseif ($tipe === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $nilai = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $nilai .= (string) ($run->t ?? '');
                        }
                    }
                } else {
                    $nilai = isset($cell->v) ? (string) $cell->v : '';
                }

                $barisData[$idxKolom] = trim($nilai);
            }

            if ($maxKolom >= 0) {
                $barisLengkap = [];
                for ($i = 0; $i <= $maxKolom; $i++) {
                    $barisLengkap[] = $barisData[$i] ?? '';
                }
                $hasil[] = $barisLengkap;
            }
        }

        return $hasil;
    }

    /**
     * Membaca entri tertentu dari arsip ZIP (.xlsx) tanpa ekstensi ZipArchive.
     *
     * @param array<int, string> $targetNama
     * @return array<string, string>
     */
    private function ekstrakEntryZipMurni(string $pathFile, array $targetNama): array
    {
        $blob = (string) file_get_contents($pathFile);
        if ($blob === '') {
            throw new \RuntimeException('Berkas unggahan kosong atau tidak dapat dibaca.');
        }

        $eocdPos = strrpos($blob, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new \RuntimeException('Struktur arsip .xlsx tidak valid.');
        }

        $jumlahEntri = unpack('v', substr($blob, $eocdPos + 10, 2))[1] ?? 0;
        $cdOffset    = unpack('V', substr($blob, $eocdPos + 16, 4))[1] ?? 0;

        $hasil = [];
        $pos   = $cdOffset;

        for ($i = 0; $i < $jumlahEntri; $i++) {
            if (substr($blob, $pos, 4) !== "\x50\x4b\x01\x02") {
                break;
            }

            $metode      = unpack('v', substr($blob, $pos + 10, 2))[1] ?? 0;
            $ukuranKomp  = unpack('V', substr($blob, $pos + 20, 4))[1] ?? 0;
            $panjangNama = unpack('v', substr($blob, $pos + 28, 2))[1] ?? 0;
            $panjangEkst = unpack('v', substr($blob, $pos + 30, 2))[1] ?? 0;
            $panjangKom  = unpack('v', substr($blob, $pos + 32, 2))[1] ?? 0;
            $offsetLokal = unpack('V', substr($blob, $pos + 42, 4))[1] ?? 0;
            $namaEntri   = substr($blob, $pos + 46, $panjangNama);

            $pos += 46 + $panjangNama + $panjangEkst + $panjangKom;

            if (! in_array($namaEntri, $targetNama, true)) {
                continue;
            }

            $lokalNamaLen = unpack('v', substr($blob, $offsetLokal + 26, 2))[1] ?? 0;
            $lokalEkstLen = unpack('v', substr($blob, $offsetLokal + 28, 2))[1] ?? 0;
            $awalData     = $offsetLokal + 30 + $lokalNamaLen + $lokalEkstLen;
            $dataMentah   = substr($blob, $awalData, $ukuranKomp);

            if ($metode === 0) {
                $hasil[$namaEntri] = $dataMentah;
            } elseif ($metode === 8 && function_exists('gzinflate')) {
                $dekompres = @gzinflate($dataMentah);
                if ($dekompres !== false) {
                    $hasil[$namaEntri] = $dekompres;
                }
            }
        }

        return $hasil;
    }

    private function kolomExcelKeIndeks(string $huruf): int
    {
        $huruf = strtoupper($huruf);
        $hasil = 0;
        $len   = strlen($huruf);
        for ($i = 0; $i < $len; $i++) {
            $hasil = ($hasil * 26) + (ord($huruf[$i]) - 64);
        }
        return max(0, $hasil - 1);
    }

    public function parseTanggalKeDb(string $input): ?string
    {
        $bersih = trim($input);
        if ($bersih === '' || $bersih === '-') {
            return null;
        }

        if (is_numeric($bersih) && (float) $bersih > 1000 && (float) $bersih < 100000) {
            $unix = ((int) round((float) $bersih) - 25569) * 86400;
            if ($unix > -2208988800 && $unix < 4102444800) {
                return gmdate('Y-m-d', $unix);
            }
        }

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

    public function cocokkanReferensi(string $nilai, array $daftarReferensi, array $aliasMap = []): ?string
    {
        $kunci = $this->normalisasiKunci($nilai);
        if ($kunci === '') {
            return null;
        }

        if (isset($aliasMap[$kunci])) {
            $kunci = $this->normalisasiKunci($aliasMap[$kunci]);
        }

        foreach ($daftarReferensi as $opsi) {
            if ($this->normalisasiKunci((string) $opsi) === $kunci) {
                return (string) $opsi;
            }
        }

        return null;
    }

    public function normalisasiKunci(string $teks): string
    {
        $upper = mb_strtoupper(trim($teks), 'UTF-8');
        $upper = str_replace(['.', ',', '-', '_', '/', '(', ')'], ' ', $upper);
        return trim((string) preg_replace('/\s+/u', ' ', $upper));
    }
}
