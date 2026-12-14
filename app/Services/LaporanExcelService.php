<?php

namespace App\Services;

use App\Models\TiketPengujian;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use RuntimeException;
use ZipArchive;

/**
 * LaporanExcelService
 *
 * Menghasilkan berkas Microsoft Excel (.xlsx) berbasis OpenXML (ECMA-376)
 * menggunakan ekstensi ZipArchive bawaan PHP tanpa ketergantungan library eksternal.
 */
class LaporanExcelService
{
    /**
     * Hasilkan stream biner file .xlsx untuk koleksi tiket pengujian terfilter.
     *
     * @param  Collection<int, TiketPengujian>  $tikets
     * @param  array{start_date?: string, end_date?: string, status?: string}  $filters
     */
    public function generate(Collection $tikets, array $filters = []): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk ekspor Excel (.xlsx).');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'tly_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal membuka arsip XLSX.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
            $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->buildWorksheetXml($tikets, $filters));
            $zip->close();

            $binary = file_get_contents($tempPath);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca hasil berkas XLSX.');
            }

            return $binary;
        } finally {
            if (file_exists($tempPath)) {
                @unlink($tempPath);
            }
        }
    }

    /**
     * Bangun XML worksheet utama berisi judul, metadata filter, header tabel, dan baris data.
     *
     * @param  Collection<int, TiketPengujian>  $tikets
     * @param  array{start_date?: string, end_date?: string, status?: string}  $filters
     */
    private function buildWorksheetXml(Collection $tikets, array $filters): string
    {
        $periodeLabel = $this->formatPeriode($filters);
        $statusLabel = !empty($filters['status']) ? (string) $filters['status'] : 'Semua Status';
        $printedAt = now()->format('d M Y, H:i') . ' WIB';
        $totalData = $tikets->count();

        $rowsXml = '';

        // Baris 1: Judul Utama
        $rowsXml .= $this->buildRowXml(1, [
            ['col' => 'A', 'value' => 'TELYUJI - LAPORAN RIWAYAT PENGUJIAN LABORATORIUM', 'style' => 1],
        ], 26);

        // Baris 2: Metadata Filter & Ringkasan
        $metaText = sprintf(
            'Periode: %s | Status: %s | Tanggal Cetak: %s | Total Data: %d',
            $periodeLabel,
            $statusLabel,
            $printedAt,
            $totalData
        );
        $rowsXml .= $this->buildRowXml(2, [
            ['col' => 'A', 'value' => $metaText, 'style' => 2],
        ], 20);

        // Baris 3: Pemisah kosong
        $rowsXml .= '<row r="3" ht="10" customHeight="1"/>';

        // Baris 4: Header Kolom
        $headers = [
            'A' => 'No',
            'B' => 'Nomor Tiket',
            'C' => 'Nama Pemohon',
            'D' => 'NIM/NIP',
            'E' => 'Fakultas',
            'F' => 'Nama Sampel',
            'G' => 'Instrumen / Mesin',
            'H' => 'Status Pengujian',
            'I' => 'Tanggal Pengajuan',
        ];
        $headerCells = [];
        foreach ($headers as $col => $label) {
            $headerCells[] = ['col' => $col, 'value' => $label, 'style' => 3];
        }
        $rowsXml .= $this->buildRowXml(4, $headerCells, 24);

        // Baris 5+: Data Tiket
        $rowIndex = 5;
        if ($tikets->isEmpty()) {
            $rowsXml .= $this->buildRowXml($rowIndex, [
                ['col' => 'A', 'value' => 'Tidak ada data riwayat pengujian yang sesuai dengan filter.', 'style' => 6],
            ], 22);
        } else {
            foreach ($tikets as $idx => $tiket) {
                $styleId = ($idx % 2 === 1) ? 5 : 4;
                $submittedDate = $this->resolveSubmittedAt($tiket);
                $namaPemohon = $tiket->nama_pemohon ?: ($tiket->pemohon ? $tiket->pemohon->displayName() : '-');
                $nimNip = $tiket->nim_nip ?: ($tiket->pemohon ? $tiket->pemohon->nim_nip : '-');
                $fakultas = $tiket->fakultas ?: ($tiket->pemohon ? $tiket->pemohon->fakultas : '-');
                $instrumen = $tiket->instrumen ?: ($tiket->mesinLab ? $tiket->mesinLab->nama_mesin : '-');

                $cells = [
                    ['col' => 'A', 'value' => (string) ($idx + 1), 'style' => $styleId, 'numeric' => true],
                    ['col' => 'B', 'value' => (string) ($tiket->nomor_tiket ?? '-'), 'style' => $styleId],
                    ['col' => 'C', 'value' => (string) ($namaPemohon ?: '-'), 'style' => $styleId],
                    ['col' => 'D', 'value' => (string) ($nimNip ?: '-'), 'style' => $styleId],
                    ['col' => 'E', 'value' => (string) ($fakultas ?: '-'), 'style' => $styleId],
                    ['col' => 'F', 'value' => (string) ($tiket->nama_sampel ?: '-'), 'style' => $styleId],
                    ['col' => 'G', 'value' => (string) ($instrumen ?: '-'), 'style' => $styleId],
                    ['col' => 'H', 'value' => (string) ($tiket->status ?: '-'), 'style' => $styleId],
                    ['col' => 'I', 'value' => $submittedDate, 'style' => $styleId],
                ];

                $rowsXml .= $this->buildRowXml($rowIndex, $cells, 20);
                $rowIndex++;
            }
        }

        $mergeCellsXml = '<mergeCells count="2">'
            . '<mergeCell ref="A1:I1"/>'
            . '<mergeCell ref="A2:I2"/>'
            . '</mergeCells>';

        if ($tikets->isEmpty()) {
            $mergeCellsXml = '<mergeCells count="3">'
                . '<mergeCell ref="A1:I1"/>'
                . '<mergeCell ref="A2:I2"/>'
                . '<mergeCell ref="A5:I5"/>'
                . '</mergeCells>';
        }

        $colsXml = '<cols>'
            . '<col min="1" max="1" width="6" customWidth="1"/>'
            . '<col min="2" max="2" width="22" customWidth="1"/>'
            . '<col min="3" max="3" width="26" customWidth="1"/>'
            . '<col min="4" max="4" width="18" customWidth="1"/>'
            . '<col min="5" max="5" width="30" customWidth="1"/>'
            . '<col min="6" max="6" width="28" customWidth="1"/>'
            . '<col min="7" max="7" width="30" customWidth="1"/>'
            . '<col min="8" max="8" width="22" customWidth="1"/>'
            . '<col min="9" max="9" width="22" customWidth="1"/>'
            . '</cols>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergeCellsXml
            . '</worksheet>';
    }

    /**
     * @param  array<int, array{col: string, value: string, style: int, numeric?: bool}>  $cells
     */
    private function buildRowXml(int $rowNumber, array $cells, int $height): string
    {
        $xml = '<row r="' . $rowNumber . '" ht="' . $height . '" customHeight="1">';
        foreach ($cells as $cell) {
            $ref = $cell['col'] . $rowNumber;
            $style = $cell['style'];
            $value = $cell['value'];

            if (!empty($cell['numeric']) && is_numeric($value)) {
                $xml .= '<c r="' . $ref . '" s="' . $style . '" t="n"><v>' . $value . '</v></c>';
            } else {
                $escaped = $this->escapeXml($value);
                $xml .= '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
            }
        }
        $xml .= '</row>';

        return $xml;
    }

    private function resolveSubmittedAt(TiketPengujian $tiket): string
    {
        $date = $tiket->submitted_at ?? $tiket->created_at;

        return $date ? $date->format('d M Y, H:i') : '-';
    }

    /**
     * @param  array{start_date?: string, end_date?: string, status?: string}  $filters
     */
    private function formatPeriode(array $filters): string
    {
        $start = trim((string) ($filters['start_date'] ?? ''));
        $end = trim((string) ($filters['end_date'] ?? ''));

        if ($start !== '' && $end !== '') {
            return Carbon::createFromFormat('Y-m-d', $start)->format('d M Y')
                . ' s/d '
                . Carbon::createFromFormat('Y-m-d', $end)->format('d M Y');
        }

        if ($start !== '') {
            return 'Mulai ' . Carbon::createFromFormat('Y-m-d', $start)->format('d M Y');
        }

        if ($end !== '') {
            return 'Sampai ' . Carbon::createFromFormat('Y-m-d', $end)->format('d M Y');
        }

        return 'Semua Tanggal';
    }

    private function escapeXml(string $value): string
    {
        // Hapus karakter kontrol ilegal pada XML 1.0 kecuali tab, LF, CR
        $cleaned = preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', '', $value) ?? $value;

        return htmlspecialchars($cleaned, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Laporan Pengujian" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="10"/><color rgb="FF111827"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FFED1E28"/><name val="Calibri"/></font>'
            . '<font><sz val="10"/><color rgb="FF4B5563"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFED1E28"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF9FAFB"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFE5E7EB"/></left>'
            . '<right style="thin"><color rgb="FFE5E7EB"/></right>'
            . '<top style="thin"><color rgb="FFE5E7EB"/></top>'
            . '<bottom style="thin"><color rgb="FFE5E7EB"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }
}
