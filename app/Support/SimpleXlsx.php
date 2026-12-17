<?php

namespace App\Support;

use ZipArchive;

/**
 * Pembuat berkas .xlsx OOXML standar sebagai fallback bila PhpSpreadsheet belum terpasang.
 */
class SimpleXlsx
{
    /**
     * @param array<int,array<int,mixed>> $rows
     * @param array<int,int> $boldRows indeks baris (0-based) yang dicetak tebal / header
     * @param string|null $logoPath path absolut PNG logo (opsional)
     */
    public static function build(string $sheetName, array $rows, array $boldRows = [0], ?string $logoPath = null): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP "zip" belum aktif.');
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tmpBase === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara.');
        }
        $xlsxPath = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuka arsip .xlsx.');
        }

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-package.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-package.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-package.spreadsheetml.styles+xml"/>'
            . '</Types>'
        );

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>'
        );

        $cleanedTitle = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName) ?? 'Sheet1';
        $safeSheetName = htmlspecialchars(
            mb_substr(trim($cleanedTitle) !== '' ? trim($cleanedTitle) : 'Sheet1', 0, 31),
            ENT_XML1 | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $safeSheetName . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>'
        );

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>'
        );

        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="11"/><name val="Calibri"/><color rgb="FF1E293B"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/><color rgb="FF14532D"/></font>'
            . '<font><i/><sz val="10"/><name val="Calibri"/><color rgb="FF475569"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'
            . '<font><i/><sz val="10"/><name val="Calibri"/><color rgb="FF14532D"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF14532D"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>'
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
            . '<cellXfs count="9">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>'
        );

        $normalized = array_values($rows);
        $headerIdx = null;
        $colCount = 4;

        foreach ($normalized as $ri => $r) {
            $vals = array_values($r);
            $colCount = max($colCount, count($vals));
            if ($headerIdx === null && in_array($ri, $boldRows, true) && $ri >= 1) {
                $headerIdx = $ri;
            }
        }

        $widths = [1 => 10, 2 => 32, 3 => 24, 4 => 22];
        foreach ($normalized as $ri => $r) {
            if ($ri <= 1) {
                continue;
            }
            foreach (array_values($r) as $ci => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                $cNum = $ci + 1;
                $len = mb_strlen((string) $v) + 6;
                $widths[$cNum] = min(44, max($widths[$cNum] ?? 12, $len));
            }
        }
        ksort($widths);

        $colsXml = '<cols>';
        foreach ($widths as $cNum => $w) {
            $colsXml .= '<col min="' . $cNum . '" max="' . $cNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>';

        foreach ($normalized as $ri => $r) {
            $rowNum = $ri + 1;
            $vals = array_values($r);
            $ht = $ri === 0 ? 28 : (($headerIdx !== null && $ri === $headerIdx) ? 24 : 20);

            $sheetXml .= '<row r="' . $rowNum . '" ht="' . $ht . '" customHeight="1">';

            if ($ri === 0 || $ri === 1) {
                $txt = (string) ($vals[0] ?? '');
                if ($txt !== '') {
                    $st = $ri === 0 ? 1 : 2;
                    $sheetXml .= '<c r="A' . $rowNum . '" s="' . $st . '" t="inlineStr"><is><t>'
                        . htmlspecialchars($txt, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
                }
                $sheetXml .= '</row>';
                continue;
            }

            $isHdr = ($headerIdx !== null && $ri === $headerIdx);
            $isData = ($headerIdx !== null && $ri > $headerIdx);
            $lineText = strtolower(implode(' ', array_map(fn ($v) => (string) ($v ?? ''), $vals)));
            $isEx = $isData && str_contains($lineText, 'contoh:');

            for ($ci = 0; $ci < $colCount; $ci++) {
                $cellRef = self::col($ci) . $rowNum;
                $val = $vals[$ci] ?? null;
                $centered = in_array($ci, [0, 2, 3], true);

                if ($isHdr) {
                    $st = $centered ? 4 : 3;
                } elseif ($isEx) {
                    $st = $centered ? 8 : 7;
                } elseif ($isData) {
                    $st = $centered ? 6 : 5;
                } else {
                    $st = 0;
                }

                if ($val === null || $val === '') {
                    if ($isHdr || $isData) {
                        $sheetXml .= '<c r="' . $cellRef . '" s="' . $st . '"/>';
                    }
                    continue;
                }

                $sheetXml .= '<c r="' . $cellRef . '" s="' . $st . '" t="inlineStr"><is><t>'
                    . htmlspecialchars((string) $val, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
            }

            $sheetXml .= '</row>';
        }

        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        if (!$zip->close()) {
            throw new \RuntimeException('Gagal menyimpan berkas .xlsx.');
        }

        return $xlsxPath;
    }

    protected static function col(int $i): string
    {
        $s = '';
        $i++;
        while ($i > 0) {
            $m = ($i - 1) % 26;
            $s = chr(65 + $m) . $s;
            $i = intdiv($i - 1, 26);
        }

        return $s;
    }
}