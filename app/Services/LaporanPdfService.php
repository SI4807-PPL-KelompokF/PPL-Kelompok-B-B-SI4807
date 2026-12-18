<?php

namespace App\Services;

use App\Models\TiketPengujian;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * LaporanPdfService
 *
 * Generator dokumen PDF (ISO 32000-1 / PDF-1.4) multi-halaman untuk
 * Laporan Riwayat Pengujian Laboratorium Telyuji (SPK-18), tanpa ketergantungan
 * library PDF eksternal sehingga kompatibel penuh dengan PHP 8.x, SQLite CI, dan Heroku.
 */
class LaporanPdfService
{
    /**
     * Hasilkan stream biner PDF valid untuk koleksi tiket pengujian terfilter.
     *
     * @param  Collection<int, TiketPengujian>  $tikets
     * @param  array{start_date?: string, end_date?: string, status?: string}  $filters
     */
    public function generate(Collection $tikets, array $filters = []): string
    {
        $pdf = new MultiPagePdfBuilder(841.89, 595.28); // A4 Landscape (pt)

        $red = [237 / 255, 30 / 255, 40 / 255];      // Racing Red #ED1E28
        $flame = [242 / 255, 106 / 255, 45 / 255];   // Tiger Flame #F26A2D
        $ink = [17 / 255, 24 / 255, 39 / 255];       // Gray 900 #111827
        $body = [55 / 255, 65 / 255, 81 / 255];      // Gray 700 #374151
        $muted = [107 / 255, 114 / 255, 128 / 255];  // Gray 500 #6B7280
        $line = [229 / 255, 231 / 255, 235 / 255];   // Gray 200 #E5E7EB
        $zebra = [249 / 255, 250 / 255, 251 / 255];  // Gray 50 #F9FAFB
        $white = [1.0, 1.0, 1.0];

        $margin = 36.0;
        $pageWidth = 841.89;
        $pageHeight = 595.28;
        $contentWidth = $pageWidth - ($margin * 2); // 769.89 pt
        $bottomLimit = 46.0;

        $columns = [
            ['label' => 'No', 'width' => 28.0, 'maxChars' => 4],
            ['label' => 'Nomor Tiket', 'width' => 98.0, 'maxChars' => 17],
            ['label' => 'Nama Pemohon', 'width' => 112.0, 'maxChars' => 20],
            ['label' => 'NIM/NIP', 'width' => 84.0, 'maxChars' => 15],
            ['label' => 'Fakultas', 'width' => 106.0, 'maxChars' => 19],
            ['label' => 'Nama Sampel', 'width' => 112.0, 'maxChars' => 20],
            ['label' => 'Instrumen', 'width' => 106.0, 'maxChars' => 19],
            ['label' => 'Status', 'width' => 62.0, 'maxChars' => 11],
            ['label' => 'Tgl Pengajuan', 'width' => 61.89, 'maxChars' => 11],
        ];

        $periodeLabel = $this->formatPeriode($filters);
        $statusLabel = !empty($filters['status']) ? (string) $filters['status'] : 'Semua Status';
        $printedAt = now()->format('d M Y, H:i') . ' WIB';
        $totalData = $tikets->count();

        $pdf->newPage();
        $y = $this->drawHeader($pdf, $margin, $pageWidth, $pageHeight, $contentWidth, $red, $flame, $ink, $body, $muted, $line, $zebra, [
            'periode' => $periodeLabel,
            'status' => $statusLabel,
            'printedAt' => $printedAt,
            'totalData' => $totalData,
        ]);

        $y = $this->drawTableHeader($pdf, $margin, $y, $contentWidth, $columns, $red, $white);

                $startContinuationPage = function () use (
            $pdf,
            $pageWidth,
            $pageHeight,
            $margin,
            $contentWidth,
            $columns,
            $red,
            $flame,
            $ink,
            $muted,
            $periodeLabel,
            $statusLabel,
            $white
        ): float {
            $pdf->newPage();

            $pdf->drawRect(
                0,
                $pageHeight - 4.0,
                650.0,
                4.0,
                $red,
                true
            );

            $pdf->drawRect(
                650.0,
                $pageHeight - 4.0,
                $pageWidth - 650.0,
                4.0,
                $flame,
                true
            );

            $pdf->addText(
                $margin,
                $pageHeight - 26.0,
                'Telyuji - Laporan Riwayat Pengujian Laboratorium (Lanjutan)',
                'Helvetica-Bold',
                10,
                $ink
            );

            $pdf->addTextRight(
                $margin + $contentWidth,
                $pageHeight - 26.0,
                "Periode: {$periodeLabel}  |  Status: {$statusLabel}",
                'Helvetica',
                7.5,
                $muted
            );

            return $this->drawTableHeader(
                $pdf,
                $margin,
                $pageHeight - 40.0,
                $contentWidth,
                $columns,
                $red,
                $white
            );
        };

        if ($tikets->isEmpty()) {
            $rowHeight = 28.0;

            $pdf->drawRect(
                $margin,
                $y - $rowHeight,
                $contentWidth,
                $rowHeight,
                $zebra,
                true
            );

            $pdf->drawRect(
                $margin,
                $y - $rowHeight,
                $contentWidth,
                $rowHeight,
                $line,
                false,
                0.5
            );

            $pdf->addTextCentered(
                $margin,
                $contentWidth,
                $y - 17.5,
                'Tidak ada data riwayat pengujian yang sesuai dengan filter yang dipilih.',
                'Helvetica',
                8.5,
                $muted
            );
        } else {
            $fontSize = 7.2;
            $lineHeight = 8.5;
            $verticalPadding = 8.0;

            $maxContinuationHeight =
                ($pageHeight - 40.0 - 22.0) - $bottomLimit;

            foreach ($tikets as $idx => $tiket) {
                $submittedAt = $tiket->submitted_at ?? $tiket->created_at;

                $submittedStr = $submittedAt
                    ? $submittedAt->format('d/m/y H:i')
                    : '-';

                $namaPemohon = $tiket->nama_pemohon ?: '-';
                $nimNip = $tiket->nim_nip ?: '-';
                $fakultas = $tiket->fakultas ?: '-';

                $instrumen = $tiket->instrumen
                    ?: ($tiket->mesinLab
                        ? $tiket->mesinLab->nama_mesin
                        : '-');

                $values = [
                    (string) ($idx + 1),
                    (string) ($tiket->nomor_tiket ?? '-'),
                    (string) $namaPemohon,
                    (string) $nimNip,
                    (string) $fakultas,
                    (string) ($tiket->nama_sampel ?: '-'),
                    (string) $instrumen,
                    (string) ($tiket->status ?: '-'),
                    $submittedStr,
                ];

                // Bungkus teks sesuai lebar masing-masing kolom.
                $cellLines = [];
                $maxLines = 1;

                foreach ($columns as $colIdx => $col) {
                    $font = $colIdx === 1
                        ? 'Courier-Bold'
                        : 'Helvetica';

                    $cellLines[$colIdx] = $pdf->wrapText(
                        $values[$colIdx],
                        $font,
                        $fontSize,
                        $col['width'] - 8.0
                    );

                    $maxLines = max(
                        $maxLines,
                        count($cellLines[$colIdx])
                    );
                }

                // Tinggi baris menyesuaikan isi terpanjang.
                $rowHeight = max(
                    22.0,
                    ($maxLines * $lineHeight) + $verticalPadding
                );

                // Jika baris masih muat di satu halaman,
                // tetapi tidak muat di sisa halaman sekarang,
                // pindahkan seluruh baris ke halaman berikutnya.
                if (
                    $rowHeight > ($y - $bottomLimit)
                    && $rowHeight <= $maxContinuationHeight
                ) {
                    $y = $startContinuationPage();
                }

                // Jika satu baris sangat panjang,
                // mulai dari halaman baru dan lanjutkan secara bertahap.
                if (
                    $rowHeight > $maxContinuationHeight
                    && $y < ($pageHeight - 40.0 - 22.0)
                ) {
                    $y = $startContinuationPage();
                }

                $bg = ($idx % 2 === 1) ? $zebra : $white;

                // Baris yang masih muat dalam satu halaman.
                if ($rowHeight <= ($y - $bottomLimit)) {
                    $pdf->drawRect(
                        $margin,
                        $y - $rowHeight,
                        $contentWidth,
                        $rowHeight,
                        $bg,
                        true
                    );

                    $pdf->drawRect(
                        $margin,
                        $y - $rowHeight,
                        $contentWidth,
                        $rowHeight,
                        $line,
                        false,
                        0.4
                    );

                    $textBlockHeight =
                        (($maxLines - 1) * $lineHeight) + $fontSize;

                    $topPadding = max(
                        0.0,
                        ($rowHeight - $textBlockHeight) / 2
                    );

                    $firstBaseline = $y - $topPadding - $fontSize;

                    $cellX = $margin;

                    foreach ($columns as $colIdx => $col) {
                        $font = $colIdx === 1
                            ? 'Courier-Bold'
                            : 'Helvetica';

                        $color = $colIdx === 1
                            ? $red
                            : $body;

                        foreach ($cellLines[$colIdx] as $lineIdx => $text) {
                            $pdf->addText(
                                $cellX + 4.0,
                                $firstBaseline - ($lineIdx * $lineHeight),
                                $text,
                                $font,
                                $fontSize,
                                $color
                            );
                        }

                        $cellX += $col['width'];
                    }

                    $y -= $rowHeight;

                    continue;
                }

                // Baris yang terlalu panjang dibagi ke beberapa halaman.
                // Tidak ada teks yang dibuang.
                $lineOffset = 0;

                while ($lineOffset < $maxLines) {
                    $availableHeight = $y - $bottomLimit;

                    $linesFit = (int) floor(
                        ($availableHeight - $verticalPadding) / $lineHeight
                    );

                    if ($linesFit < 1) {
                        $y = $startContinuationPage();

                        $availableHeight = $y - $bottomLimit;

                        $linesFit = (int) floor(
                            ($availableHeight - $verticalPadding) / $lineHeight
                        );
                    }

                    $take = min(
                        $maxLines - $lineOffset,
                        $linesFit
                    );

                    $segmentHeight =
                        ($take * $lineHeight) + $verticalPadding;

                    $pdf->drawRect(
                        $margin,
                        $y - $segmentHeight,
                        $contentWidth,
                        $segmentHeight,
                        $bg,
                        true
                    );

                    $pdf->drawRect(
                        $margin,
                        $y - $segmentHeight,
                        $contentWidth,
                        $segmentHeight,
                        $line,
                        false,
                        0.4
                    );

                    $textBlockHeight =
                        (($take - 1) * $lineHeight) + $fontSize;

                    $topPadding = max(
                        0.0,
                        ($segmentHeight - $textBlockHeight) / 2
                    );

                    $cellX = $margin;

                    foreach ($columns as $colIdx => $col) {
                        $font = $colIdx === 1
                            ? 'Courier-Bold'
                            : 'Helvetica';

                        $color = $colIdx === 1
                            ? $red
                            : $body;

                        $endLine = min(
                            count($cellLines[$colIdx]),
                            $lineOffset + $take
                        );

                        for (
                            $lineIdx = $lineOffset;
                            $lineIdx < $endLine;
                            $lineIdx++
                        ) {
                            $lineInSegment = $lineIdx - $lineOffset;

                            $baseline = $y
                                - $topPadding
                                - $fontSize
                                - ($lineInSegment * $lineHeight);

                            $pdf->addText(
                                $cellX + 4.0,
                                $baseline,
                                $cellLines[$colIdx][$lineIdx],
                                $font,
                                $fontSize,
                                $color
                            );
                        }

                        $cellX += $col['width'];
                    }

                    $y -= $segmentHeight;
                    $lineOffset += $take;

                    if ($lineOffset < $maxLines) {
                        $y = $startContinuationPage();
                    }
                }
            }
        }

        // Tambahkan footer nomor halaman pada setiap halaman
        $totalPages = $pdf->pageCount();
        for ($p = 0; $p < $totalPages; $p++) {
            $pdf->setActivePage($p);
            $pdf->drawHLine($margin, 32.0, $contentWidth, $line, 0.5);
            $pdf->addText($margin, 20.0, 'Telyuji - Sistem Informasi Manajemen Layanan Pengujian Laboratorium Terintegrasi', 'Helvetica', 7.0, $muted);
            $pdf->addTextRight($margin + $contentWidth, 20.0, 'Halaman ' . ($p + 1) . ' dari ' . $totalPages, 'Helvetica-Bold', 7.0, $ink);
        }

        return $pdf->output();
    }

    /**
     * @param  array{periode: string, status: string, printedAt: string, totalData: int}  $meta
     */
    private function drawHeader(
        MultiPagePdfBuilder $pdf,
        float $margin,
        float $pageWidth,
        float $pageHeight,
        float $contentWidth,
        array $red,
        array $flame,
        array $ink,
        array $body,
        array $muted,
        array $line,
        array $zebra,
        array $meta
    ): float {
        $rightEdge = $margin + $contentWidth;

        // Garis aksen atas Racing Red & Tiger Flame
        $pdf->drawRect(0, $pageHeight - 4.0, 650.0, 4.0, $red, true);
        $pdf->drawRect(650.0, $pageHeight - 4.0, $pageWidth - 650.0, 4.0, $flame, true);

        // Logo & Identitas
        $logoPath = public_path('images/logo-telyuji.png');
        $logoDrawn = $pdf->drawPngImage($logoPath, $margin, $pageHeight - 52.0, 34.0, 34.0);
        $brandX = $logoDrawn ? $margin + 44.0 : $margin;

        $pdf->addText($brandX, $pageHeight - 31.0, 'Telyuji', 'Helvetica-Bold', 16, $ink);
        $pdf->addText($brandX, $pageHeight - 42.0, 'Teliti dan Teruji  |  Laboratorium Riset Terpadu - Telkom University', 'Helvetica', 8.0, $muted);

        // Judul Laporan di Kanan
        $pdf->addTextRight($rightEdge, $pageHeight - 30.0, 'LAPORAN RIWAYAT PENGUJIAN LABORATORIUM', 'Helvetica-Bold', 11.5, $ink);
        $pdf->addTextRight($rightEdge, $pageHeight - 42.0, 'Dokumen Rekapitulasi Periodik Resmi Administrator', 'Helvetica', 7.8, $muted);

        // Box Ringkasan Filter
        $boxY = $pageHeight - 92.0;
        $boxH = 28.0;
        $pdf->drawRect($margin, $boxY, $contentWidth, $boxH, $zebra, true);
        $pdf->drawRect($margin, $boxY, $contentWidth, $boxH, $line, false, 0.6);
        $pdf->drawRect($margin, $boxY, 3.0, $boxH, $red, true);

        $colW = $contentWidth / 4;
        $labels = [
            ['Periode Tanggal', $meta['periode']],
            ['Filter Status', $meta['status']],
            ['Tanggal Cetak', $meta['printedAt']],
            ['Total Data', $meta['totalData'] . ' tiket'],
        ];
        foreach ($labels as $i => $pair) {
            $cx = $margin + 12.0 + ($i * $colW);
            $pdf->addText($cx, $boxY + 17.5, strtoupper($pair[0]), 'Helvetica', 6.5, $muted);
            $pdf->addText($cx, $boxY + 7.0, $this->truncate($pair[1], 32), 'Helvetica-Bold', 8.0, $body);
        }

        return $boxY - 12.0;
    }

    /**
     * @param  array<int, array{label: string, width: float, maxChars: int}>  $columns
     */
    private function drawTableHeader(
        MultiPagePdfBuilder $pdf,
        float $margin,
        float $y,
        float $contentWidth,
        array $columns,
        array $red,
        array $white
    ): float {
        $headerH = 22.0;
        $pdf->drawRect($margin, $y - $headerH, $contentWidth, $headerH, $red, true);

        $cellX = $margin;
        foreach ($columns as $col) {
            $pdf->addText($cellX + 4.0, $y - 14.0, $col['label'], 'Helvetica-Bold', 7.5, $white);
            $cellX += $col['width'];
        }

        return $y - $headerH;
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

    private function truncate(string $text, int $maxChars): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', $text) ?? $text);
        if (strlen($clean) <= $maxChars) {
            return $clean;
        }

        return rtrim(substr($clean, 0, max(1, $maxChars - 3))) . '...';
    }
}

/**
 * MultiPagePdfBuilder
 *
 * Engine pembangun PDF-1.4 murni dengan dukungan multi-halaman, vektor,
 * tipografi standar PDF, dan penyematan logo PNG RGB.
 */
class MultiPagePdfBuilder
{
    private float $width;
    private float $height;

    /** @var array<int, string> */
    private array $pages = [];

    private int $activePage = -1;

    /** @var array<string, array{width:int,height:int,data:string}> */
    private array $images = [];

    public function __construct(float $width = 841.89, float $height = 595.28)
    {
        $this->width = $width;
        $this->height = $height;
    }

    public function newPage(): void
    {
        $this->pages[] = '';
        $this->activePage = count($this->pages) - 1;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    public function setActivePage(int $index): void
    {
        $this->activePage = $index;
    }

    private function appendStream(string $chunk): void
    {
        if ($this->activePage < 0) {
            $this->newPage();
        }
        $this->pages[$this->activePage] .= $chunk;
    }

    public function drawRect(
        float $x,
        float $y,
        float $w,
        float $h,
        array $rgb,
        bool $fill = true,
        float $lineWidth = 0.5
    ): void {
        $colorCmd = sprintf('%.3F %.3F %.3F', $rgb[0], $rgb[1], $rgb[2]);
        $rectCmd = sprintf('%.2F %.2F %.2F %.2F re', $x, $y, $w, $h);
        if ($fill) {
            $this->appendStream("q {$colorCmd} rg {$rectCmd} f Q\n");
        } else {
            $this->appendStream(sprintf("q %.2F w %s RG %s S Q\n", $lineWidth, $colorCmd, $rectCmd));
        }
    }

    public function drawHLine(float $x, float $y, float $w, array $rgb, float $lineWidth = 0.5): void
    {
        $this->appendStream(sprintf(
            "q %.2F w %.3F %.3F %.3F RG %.2F %.2F m %.2F %.2F l S Q\n",
            $lineWidth,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $x + $w,
            $y
        ));
    }

    public function addText(
        float $x,
        float $y,
        string $text,
        string $font = 'Helvetica',
        float $size = 9.0,
        array $rgb = [0, 0, 0]
    ): void {
        $fontKey = $this->resolveFontKey($font);
        $escaped = $this->escapePdfText($text);
        $this->appendStream(sprintf(
            "q BT /%s %.2F Tf %.3F %.3F %.3F rg 1 0 0 1 %.2F %.2F Tm (%s) Tj ET Q\n",
            $fontKey,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $escaped
        ));
    }

    public function addTextRight(
        float $rightX,
        float $y,
        string $text,
        string $font = 'Helvetica',
        float $size = 9.0,
        array $rgb = [0, 0, 0]
    ): void {
        // Berikan ruang ekstra agar teks tidak melewati batas kanan halaman.
        $approxWidth = $this->estimateTextWidth(
            $text,
            $font,
            $size
        ) * 1.12;

        $this->addText(
            $rightX - $approxWidth,
            $y,
            $text,
            $font,
            $size,
            $rgb
        );
    }

    public function addTextCentered(
        float $boxX,
        float $boxWidth,
        float $y,
        string $text,
        string $font = 'Helvetica',
        float $size = 9.0,
        array $rgb = [0, 0, 0]
    ): void {
        $approxWidth = $this->estimateTextWidth($text, $font, $size);
        $x = $boxX + max(0.0, ($boxWidth - $approxWidth) / 2);
        $this->addText($x, $y, $text, $font, $size, $rgb);
    }

    public function drawPngImage(string $path, float $x, float $y, float $w, float $h): bool
    {
        if (!is_file($path) || !is_readable($path)) {
            return false;
        }

        $key = 'ImLogo';
        if (!isset($this->images[$key])) {
            $parsed = $this->parsePngToRgbData(file_get_contents($path) ?: '');
            if ($parsed === null) {
                return false;
            }
            $this->images[$key] = $parsed;
        }

        $this->appendStream(sprintf(
            "q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n",
            $w,
            $h,
            $x,
            $y,
            $key
        ));

        return true;
    }

    public function output(): string
    {
        if (empty($this->pages)) {
            $this->newPage();
        }

        $objects = [];

        // 1: Catalog, 2: Pages, 3..6: Fonts
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>";
        $objects[6] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>";

        $nextId = 7;
        $xObjectEntries = [];
        foreach ($this->images as $name => $img) {
            $compressed = gzcompress($img['data'], 6);
            $imgObjId = $nextId++;
            $objects[$imgObjId] = "<< /Type /XObject /Subtype /Image /Width {$img['width']} /Height {$img['height']} "
                . "/ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /FlateDecode /Length " . strlen($compressed) . " >>\n"
                . "stream\n" . $compressed . "\nendstream";
            $xObjectEntries[] = "/{$name} {$imgObjId} 0 R";
        }

        $xObjectDict = empty($xObjectEntries) ? '' : ' /XObject << ' . implode(' ', $xObjectEntries) . ' >>';
        $resources = "<< /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >>{$xObjectDict} >>";

        $pageKids = [];
        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources %s /Contents %d 0 R >>",
                $this->width,
                $this->height,
                $resources,
                $contentId
            );
            $pageKids[] = "{$pageId} 0 R";
        }

        $objects[2] = "<< /Type /Pages /Kids [ " . implode(' ', $pageKids) . " ] /Count " . count($pageKids) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        $maxId = max(array_keys($objects));
        for ($i = 1; $i <= $maxId; $i++) {
            $offsets[$i] = strlen($pdf);
            $pdf .= "{$i} 0 obj\n{$objects[$i]}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function resolveFontKey(string $font): string
    {
        return match ($font) {
            'Helvetica-Bold' => 'F2',
            'Courier' => 'F3',
            'Courier-Bold' => 'F4',
            default => 'F1',
        };
    }

        public function wrapText(
        string $text,
        string $font,
        float $size,
        float $maxWidth
    ): array {
        $safeText = $this->sanitizeAscii($text);

        $normalized = trim(
            preg_replace('/\s+/', ' ', $safeText) ?? $safeText
        );

        if ($normalized === '') {
            return [''];
        }

        $words = explode(' ', $normalized);
        $lines = [];
        $currentLine = '';

        $fits = function (string $value) use ($font, $size, $maxWidth): bool {
            return $this->estimateTextWidth($value, $font, $size)
                <= ($maxWidth * 0.90);
        };

        foreach ($words as $word) {
            $candidate = $currentLine === ''
                ? $word
                : $currentLine . ' ' . $word;

            if ($fits($candidate)) {
                $currentLine = $candidate;
                continue;
            }

            if ($currentLine !== '') {
                $lines[] = $currentLine;
                $currentLine = '';
            }

            if ($fits($word)) {
                $currentLine = $word;
                continue;
            }

            // Pecah kata yang sangat panjang tanpa menghilangkan karakter.
            $chunks = [];
            $chunk = '';

            foreach (str_split($word) as $character) {
                $candidateChunk = $chunk . $character;

                if ($chunk !== '' && !$fits($candidateChunk)) {
                    $chunks[] = $chunk;
                    $chunk = $character;
                } else {
                    $chunk = $candidateChunk;
                }
            }

            if ($chunk !== '') {
                $chunks[] = $chunk;
            }

            $currentLine = (string) array_pop($chunks);

            foreach ($chunks as $completedChunk) {
                $lines[] = $completedChunk;
            }
        }

        if ($currentLine !== '') {
            $lines[] = $currentLine;
        }

        return $lines ?: [''];
    }

    private function estimateTextWidth(string $text, string $font, float $size): float
    {
        $factor = str_starts_with($font, 'Courier') ? 0.60 : (str_contains($font, 'Bold') ? 0.54 : 0.50);

        return strlen($this->sanitizeAscii($text)) * $size * $factor;
    }

    private function escapePdfText(string $text): string
    {
        $ascii = $this->sanitizeAscii($text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    private function sanitizeAscii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $base = $converted !== false ? $converted : $text;

        return preg_replace('/[^\x20-\x7E]/', ' ', $base) ?? '';
    }

    /**
     * @return array{width:int,height:int,data:string}|null
     */
    private function parsePngToRgbData(string $bytes): ?array
    {
        if (strlen($bytes) < 33 || substr($bytes, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return null;
        }

        $pos = 8;
        $len = strlen($bytes);
        $width = 0;
        $height = 0;
        $bitDepth = 0;
        $colorType = 0;
        $idat = '';

        while ($pos + 8 <= $len) {
            $chunkLen = unpack('N', substr($bytes, $pos, 4))[1];
            $chunkType = substr($bytes, $pos + 4, 4);
            $chunkData = substr($bytes, $pos + 8, $chunkLen);
            $pos += 12 + $chunkLen;

            if ($chunkType === 'IHDR') {
                $hdr = unpack('Nwidth/Nheight/Cbit/Ccolor/Ccomp/Cfilt/Cinter', $chunkData);
                $width = $hdr['width'];
                $height = $hdr['height'];
                $bitDepth = $hdr['bit'];
                $colorType = $hdr['color'];
            } elseif ($chunkType === 'IDAT') {
                $idat .= $chunkData;
            } elseif ($chunkType === 'IEND') {
                break;
            }
        }

        if ($width <= 0 || $height <= 0 || $bitDepth !== 8 || !in_array($colorType, [2, 6], true)) {
            return null;
        }

        $raw = @gzuncompress($idat);
        if ($raw === false) {
            return null;
        }

        $bpp = $colorType === 6 ? 4 : 3;
        $stride = $width * $bpp;
        $expected = ($stride + 1) * $height;
        if (strlen($raw) < $expected) {
            return null;
        }

        $rgbOut = '';
        $prevRow = str_repeat("\x00", $stride);

        for ($y = 0; $y < $height; $y++) {
            $rowStart = $y * ($stride + 1);
            $filter = ord($raw[$rowStart]);
            $row = substr($raw, $rowStart + 1, $stride);
            $decoded = '';

            for ($x = 0; $x < $stride; $x++) {
                $val = ord($row[$x]);
                $left = $x >= $bpp ? ord($decoded[$x - $bpp]) : 0;
                $up = ord($prevRow[$x]);
                $upLeft = $x >= $bpp ? ord($prevRow[$x - $bpp]) : 0;

                $recon = match ($filter) {
                    1 => ($val + $left) & 0xFF,
                    2 => ($val + $up) & 0xFF,
                    3 => ($val + intdiv($left + $up, 2)) & 0xFF,
                    4 => ($val + $this->paethPredictor($left, $up, $upLeft)) & 0xFF,
                    default => $val,
                };
                $decoded .= chr($recon);
            }

            $prevRow = $decoded;
            if ($bpp === 3) {
                $rgbOut .= $decoded;
            } else {
                for ($px = 0; $px < $width; $px++) {
                    $off = $px * 4;
                    $a = ord($decoded[$off + 3]) / 255.0;
                    $r = (int) round(ord($decoded[$off]) * $a + 255 * (1.0 - $a));
                    $g = (int) round(ord($decoded[$off + 1]) * $a + 255 * (1.0 - $a));
                    $b = (int) round(ord($decoded[$off + 2]) * $a + 255 * (1.0 - $a));
                    $rgbOut .= chr($r) . chr($g) . chr($b);
                }
            }
        }

        return ['width' => $width, 'height' => $height, 'data' => $rgbOut];
    }

    private function paethPredictor(int $a, int $b, int $c): int
    {
        $p = $a + $b - $c;
        $pa = abs($p - $a);
        $pb = abs($p - $b);
        $pc = abs($p - $c);

        if ($pa <= $pb && $pa <= $pc) {
            return $a;
        }

        return $pb <= $pc ? $b : $c;
    }
}
