<?php

namespace App\Services;

/**
 * Penulis file Excel (.xlsx) native — TANPA dependency eksternal.
 *
 * Dibuat khusus untuk kebutuhan export dokumen CRM (lihat sample arsip DBK):
 * multi-sheet, string/angka, merge cell, lebar kolom, tinggi baris, tebal,
 * fill, border, format angka #,##0, wrap & alignment. Cukup ringan untuk
 * diunggah ke hosting bersama tanpa composer.
 *
 * Contoh:
 *   $x = new XlsxWriter();
 *   $s = $x->sheet('REKAP');
 *   $s->width('C', 52);
 *   $s->cell('B8', 'REKAPITULASI HARGA', 'title');
 *   $s->merge('B8:D8');
 *   $s->cell('D15', 130425000, 'moneyBold');
 *   $x->buffer();  // -> string berisi file .xlsx
 */
class XlsxWriter
{
    /** @var array<string, XlsxSheet> urutan pembuatan = urutan sheet */
    private array $sheets = [];

    /** @var array<string, array> registry gaya bernama => definisi */
    private array $styles = [];

    public function __construct()
    {
        // Gaya bawaan — cukup untuk seluruh layout dokumen DBK
        $this->style('normal', []);
        $this->style('title', ['bold' => true, 'size' => 13, 'alignH' => 'center', 'alignV' => 'center']);
        $this->style('subtitle', ['bold' => true, 'alignH' => 'center']);
        $this->style('bold', ['bold' => true]);
        $this->style('italic', ['italic' => true]);
        $this->style('label', ['bold' => true, 'color' => '334155']);
        $this->style('small', ['size' => 9, 'color' => '64748b']);
        $this->style('wrap', ['wrap' => true, 'alignV' => 'top']);
        $this->style('header', [
            'bold' => true, 'fill' => 'E8EDFB', 'border' => true,
            'alignH' => 'center', 'alignV' => 'center', 'wrap' => true, 'size' => 10,
        ]);
        $this->style('bord', ['border' => true]);
        $this->style('bordWrap', ['border' => true, 'wrap' => true, 'alignV' => 'top']);
        $this->style('bordCenter', ['border' => true, 'alignH' => 'center', 'alignV' => 'center']);
        $this->style('money', ['numFmt' => '#,##0', 'border' => true, 'alignH' => 'right']);
        $this->style('moneyBold', ['numFmt' => '#,##0', 'border' => true, 'alignH' => 'right', 'bold' => true]);
        $this->style('num', ['numFmt' => '#,##0', 'border' => true, 'alignH' => 'center']);
    }

    /** Daftarkan/perbarui gaya bernama. Properti: bold, italic, size, color, fill, alignH, alignV, wrap, border, numFmt */
    public function style(string $name, array $props): static
    {
        $this->styles[$name] = $props + [
            'bold' => false, 'italic' => false, 'size' => 11, 'color' => null, 'fill' => null,
            'alignH' => null, 'alignV' => null, 'wrap' => false, 'border' => false, 'numFmt' => null,
        ];

        return $this;
    }

    public function sheet(string $name): XlsxSheet
    {
        $name = mb_substr(preg_replace('/[\\[\\]:*?\/\\\\]/', ' ', $name) ?? $name, 0, 31);
        if (isset($this->sheets[$name])) {
            return $this->sheets[$name];
        }

        return $this->sheets[$name] = new XlsxSheet($this, $name);
    }

    /** @return array<string, array> */
    public function styles(): array
    {
        return $this->styles;
    }

    /** Hasil akhir berupa string isi file .xlsx */
    public function buffer(): string
    {
        return $this->zip([
            '[Content_Types].xml' => $this->xmlContentTypes(),
            '_rels/.rels' => $this->xmlRels(),
            'xl/workbook.xml' => $this->xmlWorkbook(),
            'xl/_rels/workbook.xml.rels' => $this->xmlWorkbookRels(),
            'xl/styles.xml' => $this->xmlStyles(),
        ], array_map(fn (XlsxSheet $s) => $s->xml(), array_values($this->sheets)));
    }

    /** Kirim sebagai unduhan dan hentikan eksekusi */
    public function download(string $filename): never
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
        header('Content-Length: ' . strlen($this->buffer()));
        header('Cache-Control: max-age=0');
        exit($this->buffer());
    }

    // ---------- bagian internal ----------

    /** @param array<string,string> $entries path => konten xml
     *  @param array<int,string>    $sheets  xml worksheet urut */
    private function zip(array $entries, array $sheets): string
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new \ZipArchive();
        $zip->open($file, \ZipArchive::OVERWRITE);

        foreach ($entries as $path => $xml) {
            $zip->addFromString($path, $xml);
        }
        foreach ($sheets as $i => $xml) {
            $zip->addFromString("xl/worksheets/sheet" . ($i + 1) . ".xml", $xml);
        }
        $zip->close();

        $content = file_get_contents($file) ?: '';
        unlink($file);

        return $content;
    }

    private function xmlContentTypes(): string
    {
        $sheets = '';
        $i = 0;
        foreach ($this->sheets as $_) {
            $sheets .= '<Override PartName="/xl/worksheets/sheet' . (++$i) . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $sheets
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function xmlRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function xmlWorkbook(): string
    {
        $rows = '';
        $i = 0;
        foreach ($this->sheets as $name => $_) {
            $rows .= '<sheet name="' . self::esc($name) . '" sheetId="' . (++$i) . '" r:id="rId' . $i . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $rows . '</sheets></workbook>';
    }

    private function xmlWorkbookRels(): string
    {
        $rows = '';
        $i = 0;
        foreach ($this->sheets as $_) {
            $rows .= '<Relationship Id="rId' . (++$i) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $rows .= '<Relationship Id="rId' . (++$i) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rows . '</Relationships>';
    }

    private function xmlStyles(): string
    {
        // Dedup font/fill/border/xf — index xf per gaya bernama
        $fonts = $fills = $borders = $xfs = [];
        $fontIdx = function (array $s) use (&$fonts) {
            $key = $s['bold'] . '|' . $s['italic'] . '|' . $s['size'] . '|' . $s['color'];
            if (!isset($fonts[$key])) {
                $fonts[$key] = count($fonts);
            }

            return $fonts[$key];
        };
        $fillIdx = function (array $s) use (&$fills) {
            $key = (string) $s['fill'];
            if ($key === '') {
                return 0; // none (index 0 bawaan)
            }
            if (!isset($fills[$key])) {
                $fills[$key] = count($fills) + 2; // lewati 2 default (none, gray125)
            }

            return $fills[$key];
        };
        $borderIdx = function (array $s) use (&$borders) {
            if (!$s['border']) {
                return 0;
            }
            $key = 'thin';
            if (!isset($borders[$key])) {
                $borders[$key] = count($borders) + 1; // lewati default (none)
            }

            return $borders[$key];
        };

        foreach ($this->styles as $s) {
            $xf = '<xf numFmtId="' . ($s['numFmt'] ? 3 : 0) . '" fontId="' . $fontIdx($s) . '" fillId="' . $fillIdx($s) . '" borderId="' . $borderIdx($s) . '" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">';
            $align = '';
            if ($s['alignH']) {
                $align .= ' horizontal="' . $s['alignH'] . '"';
            }
            if ($s['alignV']) {
                $align .= ' vertical="' . $s['alignV'] . '"';
            }
            if ($s['wrap']) {
                $align .= ' wrapText="1"';
            }
            $xf .= $align ? '<alignment' . $align . '/>' : '';
            $xf .= '</xf>';
            $xfs[] = $xf;
        }

        $fontsXml = '';
        foreach ($fonts as $key => $_) {
            [$bold, $italic, $size, $color] = explode('|', $key);
            $fontsXml .= '<font>' . ($bold === '1' ? '<b/>' : '') . ($italic === '1' ? '<i/>' : '')
                . '<sz val="' . (float) $size . '"/><color rgb="FF' . ($color !== '' ? strtoupper($color) : '0F172A') . '"/><name val="Arial"/><family val="2"/></font>';
        }

        $fillsXml = '<fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>';
        foreach ($fills as $hex => $_) {
            $fillsXml .= '<fill><patternFill patternType="solid"><fgColor rgb="FF' . strtoupper($hex) . '"/><bgColor indexed="64"/></patternFill></fill>';
        }

        $bordersXml = '<border><left/><right/><top/><bottom/><diagonal/></border>';
        foreach ($borders as $_) {
            $e = '<left style="thin"><color rgb="FF334155"/></left><right style="thin"><color rgb="FF334155"/></right><top style="thin"><color rgb="FF334155"/></top><bottom style="thin"><color rgb="FF334155"/></bottom>';
            $bordersXml .= '<border>' . $e . '<diagonal/></border>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="' . max(1, count($fonts)) . '">' . ($fontsXml ?: '<font><sz val="11"/><name val="Arial"/><family val="2"/></font>') . '</fonts>'
            . '<fills count="' . (2 + count($fills)) . '">' . $fillsXml . '</fills>'
            . '<borders count="' . (1 + count($borders)) . '">' . $bordersXml . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="' . max(1, count($xfs)) . '">' . implode($xfs) . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    public static function esc(string $v): string
    {
        return htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Satu worksheet. API dipanggil lewat XlsxWriter::sheet().
 */
class XlsxSheet
{
    /** @var array<int, array<int, array{0:mixed,1:?string}>> baris => kolom(idx0) => [nilai, gaya] */
    private array $cells = [];

    /** @var array<int, float|int> */
    private array $heights = [];

    /** @var array<int, array{min:int,max:int,width:float}> */
    private array $cols = [];

    /** @var array<string,bool> ref merge "A1:B2" => true */
    private array $merges = [];

    public function __construct(private readonly XlsxWriter $writer, public readonly string $name)
    {
    }

    /** Lebar kolom (huruf atau index 1-based) dalam unit karakter Excel */
    public function width(int|string $col, float $width): static
    {
        $idx = is_int($col) ? $col : self::colIndex($col);
        $this->cols[$idx] = ['min' => $idx, 'max' => $idx, 'width' => $width];

        return $this;
    }

    /** Tinggi baris (point) */
    public function height(int $row, float $pt): static
    {
        $this->heights[$row] = $pt;

        return $this;
    }

    /** Isi sel. $style = nama gaya (lihat XlsxWriter::__construct) */
    public function cell(string $ref, mixed $value, ?string $style = null): static
    {
        [$r, $c] = self::parseRef($ref);
        $this->cells[$r][$c] = [$value, $style];

        return $this;
    }

    /** Merge rentang sel "A1:D1" */
    public function merge(string $range): static
    {
        $this->merges[$range] = true;

        return $this;
    }

    public function xml(): string
    {
        $maxRow = 0;
        $maxCol = 0;
        $rowsXml = '';
        ksort($this->cells);

        foreach ($this->cells as $r => $rowCells) {
            ksort($rowCells);
            $inner = '';
            foreach ($rowCells as $c => [$value, $style]) {
                $ref = self::colLetter($c) . $r;
                $sIdx = $this->styleIndex($style);
                $maxCol = max($maxCol, $c);
                if ($value === null || $value === '') {
                    $inner .= $sIdx > 0 ? '<c r="' . $ref . '" s="' . $sIdx . '"/>' : '';
                    continue;
                }
                if (is_int($value) || is_float($value)) {
                    $inner .= '<c r="' . $ref . '" s="' . $sIdx . '"><v>' . ($value == (int) $value ? (int) $value : rtrim(rtrim(number_format((float) $value, 10, '.', ''), '0'), '.')) . '</v></c>';
                } else {
                    $t = XlsxWriter::esc((string) $value);
                    $inner .= '<c r="' . $ref . '" s="' . $sIdx . '" t="inlineStr"><is><t xml:space="preserve">' . $t . '</t></is></c>';
                }
            }
            $maxRow = max($maxRow, $r);
            $attr = isset($this->heights[$r]) ? ' ht="' . $this->heights[$r] . '" customHeight="1"' : '';
            $rowsXml .= '<row r="' . $r . '"' . $attr . '>' . $inner . '</row>';
        }

        $colsXml = '';
        if ($this->cols) {
            ksort($this->cols);
            $colsXml = '<cols>' . implode('', array_map(
                fn ($c) => '<col min="' . $c['min'] . '" max="' . $c['max'] . '" width="' . $c['width'] . '" customWidth="1"/>',
                $this->cols
            )) . '</cols>';
        }

        $mergesXml = '';
        if ($this->merges) {
            $mergesXml = '<mergeCells count="' . count($this->merges) . '">'
                . implode('', array_map(fn ($ref) => '<mergeCell ref="' . $ref . '"/>', array_keys($this->merges)))
                . '</mergeCells>';
        }

        $dim = 'A1:' . self::colLetter(max(1, $maxCol)) . max(1, $maxRow);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="' . $dim . '"/>'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergesXml
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            . '</worksheet>';
    }

    private function styleIndex(?string $name): int
    {
        if ($name === null) {
            return 0;
        }
        $names = array_keys($this->writer->styles());
        $i = array_search($name, $names, true);

        return $i === false ? 0 : (int) $i;
    }

    /** "B12" => [12, 2] */
    public static function parseRef(string $ref): array
    {
        preg_match('/^([A-Z]+)(\d+)$/', strtoupper($ref), $m);

        return [(int) $m[2], self::colIndex($m[1])];
    }

    /** "AB" => 28 (1-based) */
    public static function colIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n;
    }

    /** 28 => "AB" */
    public static function colLetter(int $index): string
    {
        $s = '';
        while ($index > 0) {
            $m = ($index - 1) % 26;
            $s = chr(65 + $m) . $s;
            $index = intdiv($index - 1 - $m, 26);
        }

        return $s;
    }
}
