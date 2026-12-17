<?php

namespace App\Support;

use ZipArchive;

/**
 * Pembuat berkas .xlsx dengan tata letak bersih, header penuh, perataan jelas, dan logo kop.
 */
class SimpleXlsx
{
    /**
     * @param array<int,array<int,mixed>> $rows
     * @param array<int,int> $boldRows indeks baris (0-based) yang dicetak tebal / header
     * @param string|null $logoPath path absolut PNG logo untuk disisipkan di kiri atas
     */
    public static function build(string $sheetName, array $rows, array $boldRows = [0], ?string $logoPath = null): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('Ekstensi PHP "zip" belum aktif. Aktifkan extension=zip di php.ini.');
        }

        $hasLogo = $logoPath !== null && is_file($logoPath);
        $path = tempnam(sys_get_temp_dir(), 'fmx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);

        // 1. [Content_Types].xml
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>';
        if ($hasLogo) {
            $contentTypes .= '<Default Extension="png" ContentType="image/png"/>';
        }
        $contentTypes .= '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-package.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-package.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-package.spreadsheetml.styles+xml"/>';
        if ($hasLogo) {
            $contentTypes .= '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-package.drawing+xml"/>';
        }
        $contentTypes .= '</Types>';
        $zip->addFromString('[Content_Types].xml', $contentTypes);

        // 2. _rels/.rels
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        // 3. xl/workbook.xml & rels
        $safeName = htmlspecialchars(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $sheetName), 0, 31), ENT_XML1);
        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $safeName . '" sheetId="1" r:id="rId1"/></sheets></workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $normalizedRows = array_values($rows);
        $sectionTitleRows = [];
        $tableHeaderSpan = [];
        $summaryValueRows = [];
        $exampleRows = [];
        $firstDataRows = [];
        $zebraDataRows = [];

        $inSummary = false;
        $dataCounter = 0;

        foreach ($normalizedRows as $ri => $row) {
            $isBold = in_array($ri, $boldRows, true);
            $nonEmpty = array_filter($row, fn ($v) => $v !== null && $v !== '');
            $countNonEmpty = count($nonEmpty);

            if ($ri >= 2 && $countNonEmpty === 1 && isset($row[0]) && strtoupper(trim((string) $row[0])) === 'RINGKASAN') {
                $sectionTitleRows[] = $ri;
                $inSummary = true;
                continue;
            }

            if ($countNonEmpty === 0) {
                $inSummary = false;
                $dataCounter = 0;
                continue;
            }

            if ($inSummary && !$isBold && $ri > 2) {
                $summaryValueRows[] = $ri;
                continue;
            }

            if ($isBold && $ri >= 2) {
                $lastNonEmptyIdx = 0;
                foreach ($row as $ci => $val) {
                    if ($val !== null && $val !== '') {
                        $lastNonEmptyIdx = $ci;
                    }
                }
                if ($lastNonEmptyIdx >= 1) {
                    $tableHeaderSpan[$ri] = $lastNonEmptyIdx + 1;
                } else {
                    $sectionTitleRows[] = $ri;
                }
                $dataCounter = 0;
                continue;
            }

            if (!$isBold && $ri >= 2) {
                $joined = strtolower(implode(' ', array_map('strval', $row)));
                if ($dataCounter === 0) {
                    $firstDataRows[] = $ri;
                } elseif (str_contains($joined, 'contoh:')) {
                    $exampleRows[] = $ri;
                } elseif ($dataCounter % 2 === 1) {
                    $zebraDataRows[] = $ri;
                }
                $dataCounter++;
            }
        }

        // 4. xl/styles.xml
        // Fonts:
        //   0 = Calibri 11 normal (#1E293B)
        //   1 = Calibri 11 bold (#0F172A)
        //   2 = Calibri 15 bold (#14532D) -> Judul
        //   3 = Calibri 11 bold putih (#FFFFFF) -> Header Tabel
        //   4 = Calibri 11 bold (#14532D) -> Subjudul
        //   5 = Calibri 10.5 italic (#374151) -> Baris Contoh
        //   6 = Calibri 11 bold (#78350F) -> Baris Urutan ke-1 (kontras & tidak sama dengan warna tabel)
        // Fills:
        //   0 = none
        //   1 = gray125
        //   2 = hijau tua (#14532D) -> Header Tabel
        //   3 = hijau lembut (#ECFDF5) -> Baris Contoh / Subjudul
        //   4 = zebra sangat lembut (#F8FAFC)
        //   5 = krem keemasan lembut (#FEF3C7) -> Baris Urutan ke-1
        // Borders:
        //   0 = none
        //   1 = thin #CBD5E1
        //   2 = header border #14532D
        // CellXfs:
        //   0  = Teks biasa rata kiri (border tipis)
        //   1  = Judul utama 15pt bold
        //   2  = Header tabel rata kiri (hijau tua, putih bold)
        //   3  = Header tabel rata tengah/kanan (hijau tua, putih bold)
        //   4  = Subjudul bagian (hijau lembut, bold)
        //   5  = Angka rata tengah (border tipis)
        //   6  = Angka bold rata tengah (border tipis)
        //   7  = Label/catatan rata kiri (tanpa border atas/2 baris awal)
        //   8  = Teks biasa rata kiri zebra (#F8FAFC)
        //   9  = Angka rata tengah zebra (#F8FAFC)
        //   10 = Contoh teks rata kiri (#ECFDF5, italic)
        //   11 = Contoh rata tengah (#ECFDF5, italic)
        //   12 = Teks rata tengah biasa (border tipis)
        //   13 = Teks rata tengah zebra (#F8FAFC, border tipis)
        //   14 = Urutan ke-1 teks rata kiri (#FEF3C7, bold cokelat tua)
        //   15 = Urutan ke-1 rata tengah (#FEF3C7, bold cokelat tua)
        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="7">'
            . '<font><sz val="11"/><name val="Calibri"/><color rgb="FF1E293B"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FF0F172A"/></font>'
            . '<font><b/><sz val="15"/><name val="Calibri"/><color rgb="FF14532D"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FFFFFFFF"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FF14532D"/></font>'
            . '<font><i/><sz val="10.5"/><name val="Calibri"/><color rgb="FF374151"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/><color rgb="FF78350F"/></font>'
            . '</fonts>'
            . '<fills count="6">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF14532D"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '<border>'
            . '<left style="thin"><color rgb="FF166534"/></left>'
            . '<right style="thin"><color rgb="FF166534"/></right>'
            . '<top style="thin"><color rgb="FF14532D"/></top>'
            . '<bottom style="medium"><color rgb="FF14532D"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="16">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="5" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="6" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" indent="1"/></xf>'
            . '<xf numFmtId="0" fontId="6" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs></styleSheet>');

        $colWidths = [];
        foreach ($normalizedRows as $ri => $row) {
            foreach (array_values($row) as $ci => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                if ($ri <= 1 && $ci === 0) {
                    continue;
                }
                $targetCol = ($hasLogo && $ri <= 2) ? $ci + 1 : $ci;
                $len = mb_strlen((string) $val) + 8;
                if (!isset($colWidths[$targetCol]) || $len > $colWidths[$targetCol]) {
                    $colWidths[$targetCol] = min(42, max(12, $len));
                }
            }
        }
        if (isset($colWidths[0])) {
            $colWidths[0] = max($colWidths[0], 9);
        }
        if ($hasLogo) {
            $colWidths[0] = max($colWidths[0] ?? 14, 15);
        }

        $colsXml = '';
        if (!empty($colWidths)) {
            ksort($colWidths);
            $colsXml .= '<cols>';
            foreach ($colWidths as $ci => $w) {
                $colIdx = $ci + 1;
                $colsXml .= '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $w . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        // 5. Bangun sheetData XML
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0" showGridLines="1"/></sheetViews>'
            . $colsXml
            . '<sheetData>';

        foreach ($normalizedRows as $ri => $row) {
            $r = $ri + 1;
            $isSectionTitle = in_array($ri, $sectionTitleRows, true);
            $isTableHeader = isset($tableHeaderSpan[$ri]);
            $isSummaryVal = in_array($ri, $summaryValueRows, true);
            $isFirstData = in_array($ri, $firstDataRows, true);
            $isExample = in_array($ri, $exampleRows, true);
            $isZebra = in_array($ri, $zebraDataRows, true);
            $nonEmptyCount = count(array_filter($row, fn ($v) => $v !== null && $v !== ''));

            $ht = 22;
            if ($ri === 0) {
                $ht = 30;
            } elseif ($isTableHeader) {
                $ht = 26;
            } elseif ($isSectionTitle) {
                $ht = 25;
            } elseif ($nonEmptyCount === 0) {
                $ht = 12;
            }

            $xml .= '<row r="' . $r . '" ht="' . $ht . '" customHeight="1">';

            if ($isTableHeader) {
                $spanCols = $tableHeaderSpan[$ri];
                for ($ci = 0; $ci < $spanCols; $ci++) {
                    $ref = self::col($ci) . $r;
                    $val = $row[$ci] ?? '';
                    $isCenterCol = in_array($ci, [0, 2, 3], true);
                    $styleId = $isCenterCol ? 3 : 2;

                    if ($val === null || $val === '') {
                        $xml .= '<c r="' . $ref . '" s="' . $styleId . '"/>';
                    } else {
                        $xml .= '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t xml:space="preserve">'
                            . htmlspecialchars((string) $val, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
                    }
                }
                $xml .= '</row>';
                continue;
            }

            foreach (array_values($row) as $ci => $val) {
                $targetCol = ($hasLogo && $ri <= 2) ? $ci + 1 : $ci;
                $ref = self::col($targetCol) . $r;
                $isCenterCol = in_array($targetCol, [0, 2, 3], true);

                if ($val === null || $val === '') {
                    if ($ri >= 3 && $nonEmptyCount > 0) {
                        $emptyStyle = $isFirstData
                            ? ($isCenterCol ? 15 : 14)
                            : ($isExample
                                ? ($isCenterCol ? 11 : 10)
                                : ($isZebra ? ($isCenterCol ? 13 : 8) : ($isCenterCol ? 12 : 0)));
                        $xml .= '<c r="' . $ref . '" s="' . $emptyStyle . '"/>';
                    }
                    continue;
                }

                if (is_int($val) || is_float($val)) {
                    if ($isFirstData) {
                        $numStyle = 15;
                    } elseif ($isExample) {
                        $numStyle = 11;
                    } elseif ($isSummaryVal) {
                        $numStyle = 6;
                    } elseif ($isZebra) {
                        $numStyle = 9;
                    } else {
                        $numStyle = 5;
                    }
                    $xml .= '<c r="' . $ref . '" s="' . $numStyle . '"><v>' . $val . '</v></c>';
                } else {
                    if ($ri === 0) {
                        $styleId = 1;
                    } elseif ($ri === 1 || $ri === 2) {
                        $styleId = 7;
                    } elseif ($isSectionTitle) {
                        $styleId = 4;
                    } elseif ($isSummaryVal && $ci === 0) {
                        $styleId = 7;
                    } elseif ($isFirstData) {
                        $styleId = $isCenterCol ? 15 : 14;
                    } elseif ($isExample) {
                        $styleId = $isCenterCol ? 11 : 10;
                    } elseif ($isZebra) {
                        $styleId = $isCenterCol ? 13 : 8;
                    } else {
                        $styleId = $isCenterCol ? 12 : 0;
                    }

                    $xml .= '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t xml:space="preserve">'
                        . htmlspecialchars((string) $val, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        $xml .= '</sheetData>';
        if ($hasLogo) {
            $xml .= '<drawing r:id="rId1"/>';
        }
        $xml .= '</worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $xml);

        // 6. Embed Logo di Kiri Atas (A1:A3)
        if ($hasLogo) {
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>'
                . '</Relationships>');

            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/logo.png"/>'
                . '</Relationships>');

            $zip->addFromString('xl/drawings/drawing1.xml',
                '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
                . '<xdr:oneCellAnchor>'
                . '<xdr:from><xdr:col>0</xdr:col><xdr:colOff>180000</xdr:colOff><xdr:row>0</xdr:row><xdr:rowOff>50000</xdr:rowOff></xdr:from>'
                . '<xdr:ext cx="620000" cy="620000"/>'
                . '<xdr:pic>'
                . '<xdr:nvPicPr><xdr:cNvPr id="2" name="Logo GPN"/><xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
                . '<xdr:blipFill><a:blip xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId1"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="620000" cy="620000"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr>'
                . '</xdr:pic>'
                . '<xdr:clientData/>'
                . '</xdr:oneCellAnchor>'
                . '</xdr:wsDr>');

            $zip->addFile($logoPath, 'xl/media/logo.png');
        }

        $zip->close();
        return $path;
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