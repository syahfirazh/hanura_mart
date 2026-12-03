<?php

namespace App\Services;

use App\Models\Dapil;
use App\Models\District;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class WargaExportService
{
    public function query(Request $request): Builder
    {
        $q = Warga::with(['pac.pacProfile.dapil', 'pac.pacProfile.district', 'import'])->latest('id');

        if ($pacId = $request->query('pac_id')) {
            $q->where('pac_user_id', $pacId);
        }

        if ($importId = $request->query('import_id')) {
            $q->where('warga_import_id', $importId);
        }

        if ($dapilId = $request->query('dapil_id')) {
            $q->whereHas('pac.pacProfile', fn ($p) => $p->where('dapil_id', $dapilId));
        }

        if ($districtId = $request->query('district_id')) {
            $q->whereHas('pac.pacProfile', fn ($p) => $p->where('district_id', $districtId));
        }

        if ($repeatStatus = $request->query('repeat_status')) {
            if ($repeatStatus === 'repeat') {
                $q->where('is_repeat', true);
            } elseif ($repeatStatus === 'new') {
                $q->where('is_repeat', false);
            }
        }

        if ($source = trim((string) $request->query('source'))) {
            $q->where('source', $source);
        }

        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")
                ->orWhere('phone', 'like', "%{$s}%"));
        }

        return $q;
    }

    /**
     * Menghitung total warga unik (tidak double counting meskipun membeli berkali-kali).
     */
    public function uniqueCount(Request $request): int
    {
        $base = $this->query($request)->reorder();
        $withHash = (clone $base)->whereNotNull('nik_hash')->where('nik_hash', '!=', '')->distinct()->count('nik_hash');
        $withoutHash = (clone $base)->where(function ($w) {
            $w->whereNull('nik_hash')->orWhere('nik_hash', '');
        })->count();

        return (int) $withHash + (int) $withoutHash;
    }

    /**
     * Query rekap warga unik (1 baris per warga unik berdasarkan nik_hash).
     */
    public function uniqueQuery(Request $request): Builder
    {
        $ids = $this->query($request)
            ->reorder()
            ->selectRaw('MAX(id) as max_id')
            ->groupByRaw("COALESCE(NULLIF(nik_hash, ''), CONCAT('row_', id))")
            ->pluck('max_id');

        return Warga::with(['pac.pacProfile.dapil', 'pac.pacProfile.district', 'import'])
            ->whereIn('id', $ids)
            ->latest('id');
    }

    public function filterOptions(): array
    {
        return [
            'pacs'      => User::whereHas('role', fn ($r) => $r->where('name', 'pac'))
                ->with('pacProfile.dapil')
                ->get()
                ->sortBy(fn ($u) => $u->pacProfile?->pac_name ?? $u->name)
                ->values(),
            'dapils'    => Dapil::orderBy('number')->get(),
            'districts' => District::orderBy('name')->get(),
            'sources'   => Warga::query()
                ->whereNotNull('source')
                ->where('source', '!=', '')
                ->distinct()
                ->orderBy('source')
                ->pluck('source'),
        ];
    }

    public function downloadExcel(Request $request): StreamedResponse
    {
        $isUniqueMode = $request->query('mode') === 'unique';
        $rows = ($isUniqueMode ? $this->uniqueQuery($request) : $this->query($request))->get();

        $headers = [
            'No',
            'Nama Warga',
            'NIK (Tersamar)',
            'No. Telepon',
            'Status Warga',
            'Ke- Berapa',
            'Asal PAC',
            'Koordinator PAC',
            'Kecamatan PAC',
            'Dapil PAC',
            'Sumber Data',
            'Tanggal Input',
        ];

        $dataRows = [];
        foreach ($rows as $idx => $w) {
            $profile = $w->pac?->pacProfile;
            $dapilName = $profile?->dapil?->name
                ?? ($profile?->dapil?->number ? 'Dapil ' . $profile->dapil->number : '-');

            $dataRows[] = [
                $idx + 1,
                (string) $w->name,
                (string) ($w->nik_masked ?: '-'),
                (string) ($w->phone ?: '-'),
                (string) ($w->is_repeat ? 'Sudah Terdaftar (Berulang)' : 'Warga Baru'),
                (int) max(1, (int) ($w->repeat_count ?: 1)),
                (string) ($profile?->pac_name ?? $w->pac?->name ?? '-'),
                (string) ($profile?->coordinator_name ?? '-'),
                (string) ($profile?->district?->name ?? '-'),
                (string) $dapilName,
                (string) ($w->source ?: '-'),
                (string) ($w->created_at?->format('d/m/Y H:i') ?? '-'),
            ];
        }

        $filename = ($isUniqueMode ? 'rekap-warga-unik-' : 'data-warga-') . now()->format('Y-m-d-His') . '.xlsx';

        if (class_exists(Spreadsheet::class)) {
            return response()->streamDownload(function () use ($headers, $dataRows) {
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle('Data Warga');

                $sheet->fromArray($headers, null, 'A1');
                $headerStyle = $sheet->getStyle('A1:L1');
                $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
                $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF143326');
                $headerStyle->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)
                    ->getColor()->setARGB('FF0F261C');
                $sheet->getRowDimension(1)->setRowHeight(26);
                $sheet->freezePane('A2');

                if (!empty($dataRows)) {
                    $sheet->fromArray($dataRows, null, 'A2');
                    $lastRow = count($dataRows) + 1;
                    $bodyRange = "A2:L{$lastRow}";
                    $sheet->getStyle($bodyRange)->getBorders()->getAllBorders()
                        ->setBorderStyle(Border::BORDER_THIN)
                        ->getColor()->setARGB('FFD1D5DB');
                    $sheet->getStyle($bodyRange)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

                    for ($r = 2; $r <= $lastRow; $r++) {
                        $sheet->getRowDimension($r)->setRowHeight(21);
                        if ($r % 2 === 1) {
                            $sheet->getStyle("A{$r}:L{$r}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setARGB('FFF9FAFB');
                        }
                    }

                    $sheet->getStyle("A2:A{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("C2:C{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F2:F{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("L2:L{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                foreach (range('A', 'L') as $col) {
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }

                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        return response()->streamDownload(function () use ($headers, $dataRows) {
            echo $this->buildOpenXmlXlsx($headers, $dataRows);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    protected function buildOpenXmlXlsx(array $headers, array $dataRows): string
    {
        $colLetter = function (int $index): string {
            $letters = '';
            while ($index >= 0) {
                $letters = chr(($index % 26) + 65) . $letters;
                $index = intdiv($index, 26) - 1;
            }
            return $letters;
        };

        $escape = fn ($val): string => htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $sheetRowsXml = '';
        $allRows = array_merge([$headers], $dataRows);

        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $styleAttr = $rIdx === 0 ? ' s="1"' : ($rIdx % 2 === 0 ? ' s="3"' : ' s="2"');
            $cellsXml = '';

            foreach (array_values($row) as $cIdx => $val) {
                $ref = $colLetter($cIdx) . $rowNum;
                $cellStyle = $styleAttr;
                if ($rIdx > 0 && in_array($cIdx, [0, 2, 5, 11], true)) {
                    $cellStyle = $rIdx % 2 === 0 ? ' s="5"' : ' s="4"';
                }
                if ($rIdx > 0 && in_array($cIdx, [0, 5], true) && is_numeric($val)) {
                    $cellsXml .= '<c r="' . $ref . '"' . $cellStyle . '><v>' . (int) $val . '</v></c>';
                } else {
                    $cellsXml .= '<c r="' . $ref . '" t="inlineStr"' . $cellStyle . '><is><t xml:space="preserve">' . $escape($val) . '</t></is></c>';
                }
            }

            $sheetRowsXml .= '<row r="' . $rowNum . '" ht="' . ($rIdx === 0 ? '26' : '21') . '" customHeight="1">' . $cellsXml . '</row>';
        }

        $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetData>' . $sheetRowsXml . '</sheetData>'
            . '</worksheet>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF143326"/><bgColor indexed="64"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF9FAFB"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD1D5DB"/></left>'
            . '<right style="thin"><color rgb="FFD1D5DB"/></right>'
            . '<top style="thin"><color rgb="FFD1D5DB"/></top>'
            . '<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" applyFill="1" applyBorder="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Data Warga" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $contentTypesXml = str_replace(
            'xmlns="http://schemas.openxmlformats.org/package/2006/relationships"',
            'xmlns="http://schemas.openxmlformats.org/package/2006/content-types"',
            $contentTypesXml
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'warga_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $rootRelsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $relsXml);
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $worksheetXml);
        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }
}