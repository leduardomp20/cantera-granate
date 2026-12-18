<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Motor OOXML (.xlsx) puro en PHP (usa zlib/gzdeflate + SimpleXML, sin requerir ext-zip).
 * Compatible con Excel, LibreOffice Calc y HostingSSI (cPanel).
 */
class SimpleXlsx
{
    /**
     * Genera el binario .xlsx a partir de un arreglo de hojas:
     * [
     *   [
     *     'name' => 'Hoja1',
     *     'rows' => [ ['Col A', 'Col B'], ['Val 1', 10.50] ],
     *     'headerRows' => [0],       // indices de fila con estilo cabecera granate
     *     'totalRows' => [5],        // indices de fila con estilo totales
     *     'numericCols' => [2, 3],   // indices de columna numerica (formato 0.00)
     *   ]
     * ]
     */
    public static function buildWorkbook(array $sheets): string
    {
        if (empty($sheets)) {
            throw new RuntimeException('El libro Excel debe contener al menos una hoja.');
        }

        $entries = [];
        $sheetMeta = [];

        foreach ($sheets as $idx => $sheet) {
            $num = $idx + 1;
            $rawName = (string) ($sheet['name'] ?? ('Hoja' . $num));
            $safeName = self::sanitizeSheetName($rawName, $num);
            $sheetMeta[] = [
                'num' => $num,
                'name' => $safeName,
                'path' => "xl/worksheets/sheet{$num}.xml",
            ];
            $entries["xl/worksheets/sheet{$num}.xml"] = self::buildSheetXml($sheet);
        }

        $entries['[Content_Types].xml'] = self::buildContentTypesXml($sheetMeta);
        $entries['_rels/.rels'] = self::buildRootRelsXml();
        $entries['xl/workbook.xml'] = self::buildWorkbookXml($sheetMeta);
        $entries['xl/_rels/workbook.xml.rels'] = self::buildWorkbookRelsXml($sheetMeta);
        $entries['xl/styles.xml'] = self::buildStylesXml();

        return self::assembleZip($entries);
    }

    /**
     * Extrae la matriz de filas (2D array) de la primera hoja de un archivo .xlsx.
     */
    public static function parseRows(string $filePath): array
    {
        $binary = @file_get_contents($filePath);
        if ($binary === false || strlen($binary) < 22) {
            throw new RuntimeException('No se pudo leer el archivo Excel.');
        }

        $zipFiles = self::extractZipEntries($binary);

        $sharedStrings = [];
        if (isset($zipFiles['xl/sharedStrings.xml'])) {
            $sstXml = @simplexml_load_string($zipFiles['xl/sharedStrings.xml']);
            if ($sstXml !== false) {
                foreach ($sstXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $buf = '';
                        foreach ($si->r as $run) {
                            $buf .= (string) $run->t;
                        }
                        $sharedStrings[] = $buf;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXmlContent = $zipFiles['xl/worksheets/sheet1.xml'] ?? null;
        if ($sheetXmlContent === null) {
            foreach ($zipFiles as $name => $content) {
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                    $sheetXmlContent = $content;
                    break;
                }
            }
        }

        if ($sheetXmlContent === null) {
            throw new RuntimeException('El archivo .xlsx no contiene una hoja de cálculo válida.');
        }

        $sheetXml = @simplexml_load_string($sheetXmlContent);
        if ($sheetXml === false || !isset($sheetXml->sheetData)) {
            throw new RuntimeException('Estructura XML inválida en la hoja de cálculo.');
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $rowNode) {
            $rowArray = [];
            $maxCol = -1;
            $fallbackCol = 0;

            foreach ($rowNode->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                if ($ref !== '' && preg_match('/^([A-Z]+)\d+$/i', $ref, $m)) {
                    $colIdx = self::columnLettersToIndex($m[1]);
                } else {
                    $colIdx = $fallbackCol;
                }
                $fallbackCol = $colIdx + 1;
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = (string) ($cell['t'] ?? '');
                $value = '';
                if ($type === 's') {
                    $sIdx = (int) ($cell->v ?? -1);
                    $value = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $value = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $value .= (string) $run->t;
                        }
                    }
                } elseif (isset($cell->v)) {
                    $value = (string) $cell->v;
                }

                $rowArray[$colIdx] = trim($value);
            }

            if ($maxCol >= 0) {
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[] = $rowArray[$c] ?? '';
                }
                if (implode('', $normalized) !== '') {
                    $rows[] = $normalized;
                }
            }
        }

        return $rows;
    }

    private static function buildSheetXml(array $sheet): string
    {
        $rows = $sheet['rows'] ?? [];
        $headerRows = array_flip($sheet['headerRows'] ?? [0]);
        $totalRows = array_flip($sheet['totalRows'] ?? []);
        $numericCols = array_flip($sheet['numericCols'] ?? []);

        $colWidths = [];
        foreach ($rows as $r) {
            foreach ($r as $cIdx => $val) {
                $len = mb_strlen((string) $val, 'UTF-8');
                $colWidths[$cIdx] = max($colWidths[$cIdx] ?? 10, min(48, $len + 4));
            }
        }

        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml = '<cols>';
            foreach ($colWidths as $cIdx => $width) {
                $colNum = $cIdx + 1;
                $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $isHeader = isset($headerRows[$rIdx]);
            $isTotal = isset($totalRows[$rIdx]);
            $htAttr = $isHeader ? ' ht="24" customHeight="1"' : ($isTotal ? ' ht="20" customHeight="1"' : '');

            $rowsXml .= '<row r="' . $rowNum . '"' . $htAttr . '>';
            foreach ($row as $cIdx => $val) {
                $cellRef = self::indexToColumnLetters((int) $cIdx) . $rowNum;
                $isNum = !$isHeader && (is_int($val) || is_float($val) || (isset($numericCols[$cIdx]) && is_numeric($val)));

                if ($isHeader) {
                    $style = 1;
                } elseif ($isTotal && $isNum) {
                    $style = 4;
                } elseif ($isTotal) {
                    $style = 2;
                } elseif ($isNum) {
                    $style = is_int($val) ? 0 : 3;
                } else {
                    $style = 0;
                }

                if ($isNum) {
                    $numVal = is_int($val) ? (string) $val : number_format((float) $val, 2, '.', '');
                    $rowsXml .= '<c r="' . $cellRef . '" t="n" s="' . $style . '"><v>' . $numVal . '</v></c>';
                } else {
                    $escaped = self::xmlEscape((string) $val);
                    $rowsXml .= '<c r="' . $cellRef . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    private static function buildContentTypesXml(array $sheetMeta): string
    {
        $overrides = '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';

        foreach ($sheetMeta as $s) {
            $overrides .= '<Override PartName="/' . $s['path'] . '" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . $overrides
            . '</Types>';
    }

    private static function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function buildWorkbookXml(array $sheetMeta): string
    {
        $sheetsXml = '';
        foreach ($sheetMeta as $s) {
            $sheetsXml .= '<sheet name="' . self::xmlEscape($s['name']) . '" sheetId="' . $s['num'] . '" r:id="rId' . $s['num'] . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    private static function buildWorkbookRelsXml(array $sheetMeta): string
    {
        $rels = '';
        $nextId = 1;
        foreach ($sheetMeta as $s) {
            $rels .= '<Relationship Id="rId' . $nextId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $s['num'] . '.xml"/>';
            $nextId++;
        }
        $rels .= '<Relationship Id="rId' . $nextId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private static function buildStylesXml(): string
    {
        // Estilos:
        // 0: Normal
        // 1: Cabecera Granate (#7A1C24), texto blanco negrita
        // 2: Fila Total texto negrita, fondo gris suave
        // 3: Numero 2 decimales (#,##0.00)
        // 4: Fila Total numero 2 decimales negrita
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="3">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF111111"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF7A1C24"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF3F4F6"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFD1D5DB"/></left><right style="thin"><color rgb="FFD1D5DB"/></right><top style="thin"><color rgb="FFD1D5DB"/></top><bottom style="thin"><color rgb="FFD1D5DB"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1"/>'
            . '<xf numFmtId="4" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="4" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private static function assembleZip(array $entries): string
    {
        $data = '';
        $centralDir = '';
        $count = 0;

        foreach ($entries as $filename => $content) {
            $name = str_replace('\\', '/', $filename);
            $uncompSize = strlen($content);
            $crc = crc32($content);
            $compressed = gzdeflate($content, 6);
            if ($compressed === false) {
                $compressed = $content;
                $method = 0;
            } else {
                $method = 8;
            }
            $compSize = strlen($compressed);
            $offset = strlen($data);

            // Local file header (flag 0x0800 = UTF-8)
            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0x0800,
                $method,
                0,
                0x5421,
                $crc,
                $compSize,
                $uncompSize,
                strlen($name),
                0
            ) . $name;

            $data .= $localHeader . $compressed;

            // Central directory header
            $centralDir .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0x0800,
                $method,
                0,
                0x5421,
                $crc,
                $compSize,
                $uncompSize,
                strlen($name),
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $name;

            $count++;
        }

        $cdOffset = strlen($data);
        $cdSize = strlen($centralDir);
        $eocd = pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, $cdSize, $cdOffset, 0);

        return $data . $centralDir . $eocd;
    }

    private static function extractZipEntries(string $binary): array
    {
        $eocdPos = strrpos($binary, "\x50\x4B\x05\x06");
        if ($eocdPos === false) {
            throw new RuntimeException('El archivo no tiene formato ZIP/.xlsx válido.');
        }

        $eocd = unpack('vtotalEntries/VcdSize/VcdOffset', substr($binary, $eocdPos + 10, 10));
        if (!$eocd) {
            throw new RuntimeException('Cabecera central del archivo .xlsx inválida.');
        }

        $offset = (int) $eocd['cdOffset'];
        $total = (int) $eocd['totalEntries'];
        $files = [];

        for ($i = 0; $i < $total; $i++) {
            if (substr($binary, $offset, 4) !== "\x50\x4B\x01\x02") {
                break;
            }
            $hdr = unpack('vmethod/vmodTime/vmodDate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen', substr($binary, $offset + 10, 24));
            $localOffsetData = unpack('VlocalOffset', substr($binary, $offset + 42, 4));
            $name = substr($binary, $offset + 46, (int) $hdr['nameLen']);
            $offset += 46 + (int) $hdr['nameLen'] + (int) $hdr['extraLen'] + (int) $hdr['commentLen'];

            $localOffset = (int) $localOffsetData['localOffset'];
            if (substr($binary, $localOffset, 4) !== "\x50\x4B\x03\x04") {
                continue;
            }
            $localMeta = unpack('vnameLen/vextraLen', substr($binary, $localOffset + 26, 4));
            $dataStart = $localOffset + 30 + (int) $localMeta['nameLen'] + (int) $localMeta['extraLen'];
            $raw = substr($binary, $dataStart, (int) $hdr['compSize']);

            if ((int) $hdr['method'] === 8) {
                $inflated = @gzinflate($raw);
                if ($inflated !== false) {
                    $files[$name] = $inflated;
                }
            } elseif ((int) $hdr['method'] === 0) {
                $files[$name] = $raw;
            }
        }

        return $files;
    }

    private static function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $idx = $index;
        while ($idx >= 0) {
            $letters = chr(($idx % 26) + 65) . $letters;
            $idx = intdiv($idx, 26) - 1;
        }
        return $letters;
    }

    private static function columnLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }
        return $index - 1;
    }

    private static function sanitizeSheetName(string $name, int $fallbackIndex): string
    {
        $clean = str_replace(['\\', '/', '?', '*', ':', '[', ']'], '', trim($name));
        if ($clean === '') {
            $clean = 'Hoja' . $fallbackIndex;
        }
        return mb_substr($clean, 0, 31, 'UTF-8');
    }

    private static function xmlEscape(string $value): string
    {
        // Elimina caracteres de control invalidos en XML 1.0
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
