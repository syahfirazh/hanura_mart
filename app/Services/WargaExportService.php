<?php

namespace App\Services;

use App\Models\Dapil;
use App\Models\District;
use App\Models\User;
use App\Models\Warga;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WargaExportService
{
    public function query(Request $request): Builder
    {
        $q = Warga::with(['pac.pacProfile.dapil', 'pac.pacProfile.district', 'import', 'verifier'])->latest('id');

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

        if ($ktpStatus = $request->query('ktp_status')) {
            if (in_array($ktpStatus, ['pending', 'verified', 'rejected'], true)) {
                $q->where('ktp_status', $ktpStatus);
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

    public function uniqueCount(Request $request): int
    {
        $base = $this->query($request)->reorder();
        $withHash = (clone $base)->whereNotNull('nik_hash')->where('nik_hash', '!=', '')->distinct()->count('nik_hash');
        $withoutHash = (clone $base)->where(function ($w) {
            $w->whereNull('nik_hash')->orWhere('nik_hash', '');
        })->count();

        return (int) $withHash + (int) $withoutHash;
    }

    public function uniqueQuery(Request $request): Builder
    {
        $ids = $this->query($request)
            ->reorder()
            ->selectRaw('MAX(id) as max_id')
            ->groupByRaw("COALESCE(NULLIF(nik_hash, ''), CONCAT('row_', id))")
            ->pluck('max_id');

        return Warga::with(['pac.pacProfile.dapil', 'pac.pacProfile.district', 'import', 'verifier'])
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

    public function buildCatatanWarga(Warga $w): string
    {
        $parts = [];
        $times = max(1, (int) ($w->repeat_count ?: 1));

        if ($w->is_repeat || $times > 1) {
            $parts[] = "Warga sudah membeli/terdaftar sebanyak {$times} kali";
        }

        $note = trim((string) ($w->ktp_note ?? ''));
        if ($note !== '' && stripos($note, 'gambar ') !== 0 && !preg_match('/^\d+x\d+px$/i', $note)) {
            $parts[] = $note;
        }

        return $parts ? implode(' · ', $parts) : '-';
    }

    protected function resolveKtpLocalPath(?string $ktpPath): ?string
    {
        if (!$ktpPath || !Storage::disk('local')->exists($ktpPath)) {
            return null;
        }
        $full = Storage::disk('local')->path($ktpPath);
        return is_file($full) ? $full : null;
    }

    protected function makeResizedTempImage(string $sourcePath, int $maxWidth = 240, int $maxHeight = 160): ?string
    {
        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor')) {
            return null;
        }

        $raw = @file_get_contents($sourcePath);
        if (!$raw) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW < 1 || $origH < 1) {
            imagedestroy($src);
            return null;
        }

        $ratio = min($maxWidth / $origW, $maxHeight / $origH, 1.0);
        $newW = max(1, (int) round($origW * $ratio));
        $newH = max(1, (int) round($origH * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        $tmp = tempnam(sys_get_temp_dir(), 'ktp_thumb_') . '.jpg';
        imagejpeg($dst, $tmp, 85);

        imagedestroy($dst);
        imagedestroy($src);

        return is_file($tmp) ? $tmp : null;
    }

    public function buildKtpBase64(?string $ktpPath): ?string
    {
        $full = $this->resolveKtpLocalPath($ktpPath);
        if (!$full) {
            return null;
        }

        $resized = $this->makeResizedTempImage($full, 240, 160);
        $target = $resized ?: $full;
        $bytes = @file_get_contents($target);

        if ($resized && $resized !== $full) {
            @unlink($resized);
        }

        if (!$bytes) {
            return null;
        }

        $mime = function_exists('mime_content_type') ? (@mime_content_type($target) ?: 'image/jpeg') : 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }

    public function downloadPdf(Request $request)
    {
        $isUniqueMode = $request->query('mode') === 'unique';
        $rows = ($isUniqueMode ? $this->uniqueQuery($request) : $this->query($request))->get();

        $items = $rows->map(function (Warga $w) {
            return [
                'warga'   => $w,
                'ktp_src' => $this->buildKtpBase64($w->ktp_path),
                'catatan' => $this->buildCatatanWarga($w),
            ];
        });

        $filename = ($isUniqueMode ? 'rekap-warga-unik-ktp-' : 'data-warga-ktp-') . now()->format('Y-m-d-His') . '.pdf';
        $title = $isUniqueMode ? 'Rekap Data Warga Unik & Foto KTP' : 'Laporan Data Warga & Foto KTP';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.warga', [
                'items'     => $items,
                'title'     => $title,
                'generated' => now()->format('d/m/Y H:i'),
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return response()->view('pdf.warga', [
            'items'     => $items,
            'title'     => $title,
            'generated' => now()->format('d/m/Y H:i'),
            'printMode' => true,
        ]);
    }

    public function downloadExcel(Request $request)
    {
        $isUniqueMode = $request->query('mode') === 'unique';
        $rows = ($isUniqueMode ? $this->uniqueQuery($request) : $this->query($request))->get();

        $headers = [
            'No',
            'Foto KTP',
            'Nama Warga',
            'NIK',
            'No. Telepon',
            'Status Warga',
            'Ke- Berapa',
            'Validasi KTP',
            'Catatan',
            'Asal PAC',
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
                $w->ktp_path ? 'Ada Foto KTP' : 'Belum Ada',
                (string) $w->name,
                (string) ($w->nik ?: '-'),
                (string) ($w->phone ?: '-'),
                (string) ($w->is_repeat ? 'Sudah Terdaftar (Berulang)' : 'Warga Baru'),
                (int) max(1, (int) ($w->repeat_count ?: 1)),
                (string) $w->ktp_status_label,
                $this->buildCatatanWarga($w),
                (string) ($profile?->pac_name ?? $w->pac?->name ?? '-'),
                (string) ($profile?->district?->name ?? '-'),
                (string) $dapilName,
                (string) ($w->source ?: '-'),
                (string) ($w->created_at?->format('d/m/Y H:i') ?? '-'),
            ];
        }

        if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data Warga');

            $sheet->fromArray($headers, null, 'A1');
            $headerStyle = $sheet->getStyle('A1:N1');
            $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $headerStyle->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB('FF143326');
            $headerStyle->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER)
                ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
            $headerStyle->getBorders()->getAllBorders()
                ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                ->getColor()->setARGB('FF0F261C');
            $sheet->getRowDimension(1)->setRowHeight(28);
            $sheet->freezePane('A2');

            $tempThumbs = [];
            if (!empty($dataRows)) {
                $sheet->fromArray($dataRows, null, 'A2');
                $lastRow = count($dataRows) + 1;

                $sheet->getStyle("A2:N{$lastRow}")->getBorders()->getAllBorders()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                    ->getColor()->setARGB('FFCBD5E1');
                $sheet->getStyle("A2:N{$lastRow}")->getAlignment()
                    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);

                foreach ($rows as $i => $w) {
                    $excelRow = $i + 2;
                    $sheet->setCellValueExplicit(
                        "D{$excelRow}",
                        (string) ($w->nik ?: '-'),
                        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                    );
                    $sheet->setCellValueExplicit(
                        "E{$excelRow}",
                        (string) ($w->phone ?: '-'),
                        \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                    );

                    $localKtp = $this->resolveKtpLocalPath($w->ktp_path);
                    $thumb = $localKtp ? $this->makeResizedTempImage($localKtp, 240, 160) : null;

                    if ($thumb && is_file($thumb)) {
                        $tempThumbs[] = $thumb;
                        $sheet->setCellValueExplicit("B{$excelRow}", '', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                        $sheet->getRowDimension($excelRow)->setRowHeight(125);

                        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                        $drawing->setName('KTP_' . $w->id);
                        $drawing->setDescription('Foto KTP ' . $w->name);
                        $drawing->setPath($thumb);
                        $drawing->setHeight(112);
                        $drawing->setCoordinates("B{$excelRow}");
                        $drawing->setOffsetX(10);
                        $drawing->setOffsetY(6);
                        $drawing->setWorksheet($sheet);
                    } else {
                        $sheet->getRowDimension($excelRow)->setRowHeight(26);
                    }

                    if ($excelRow % 2 === 1) {
                        $sheet->getStyle("A{$excelRow}:N{$excelRow}")->getFill()
                            ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                            ->getStartColor()->setARGB('FFF8FAFC');
                    }
                }

                $sheet->getStyle("A2:A{$lastRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B2:B{$lastRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D2:E{$lastRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G2:H{$lastRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("N2:N{$lastRow}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            }

            $widths = [
                'A' => 6,
                'B' => 28,
                'C' => 26,
                'D' => 20,
                'E' => 17,
                'F' => 24,
                'G' => 12,
                'H' => 16,
                'I' => 36,
                'J' => 22,
                'K' => 20,
                'L' => 18,
                'M' => 24,
                'N' => 18,
            ];
            foreach ($widths as $col => $width) {
                $sheet->getColumnDimension($col)->setAutoSize(false)->setWidth($width);
            }

            $baseTmp = tempnam(sys_get_temp_dir(), 'warga_xlsx_');
            $tmpFile = $baseTmp . '.xlsx';
            @unlink($baseTmp);

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save($tmpFile);

            foreach ($tempThumbs as $tmpImg) {
                @unlink($tmpImg);
            }

            while (ob_get_level() > 0) {
                @ob_end_clean();
            }

            $filename = ($isUniqueMode ? 'rekap-warga-unik-' : 'data-warga-') . now()->format('Y-m-d-His') . '.xlsx';

            return response()->download($tmpFile, $filename, [
                'Content-Type'           => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'X-Content-Type-Options' => 'nosniff',
            ])->deleteFileAfterSend(true);
        }

        $escape = function ($val): string {
            $str = (string) $val;
            $str = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $str) ?? '';
            return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        };

        $colWidths = [42, 140, 185, 135, 120, 165, 72, 115, 245, 155, 140, 125, 175, 125];
        $colsXml = '';
        foreach ($colWidths as $width) {
            $colsXml .= '<Column ss:Width="' . $width . '"/>';
        }

        $headerCells = '';
        foreach ($headers as $h) {
            $headerCells .= '<Cell ss:StyleID="HeaderStyle"><Data ss:Type="String">' . $escape($h) . '</Data></Cell>';
        }
        $rowsXml = '<Row ss:AutoFitHeight="0" ss:Height="28">' . $headerCells . '</Row>';

        foreach ($dataRows as $rIdx => $row) {
            $isEven = ($rIdx % 2) === 1;
            $bodyRowsXml = '';
            $maxLines = 1;

            foreach (array_values($row) as $cIdx => $val) {
                $strVal = (string) $val;
                $lines = max(1, (int) ceil(mb_strlen($strVal) / max(10, (int) ($colWidths[$cIdx] / 7.5))));
                if ($lines > $maxLines) {
                    $maxLines = $lines;
                }

                $isNumber = in_array($cIdx, [0, 6], true) && is_numeric($val);
                $isCenter = in_array($cIdx, [0, 1, 3, 4, 6, 7, 13], true);

                if ($isNumber) {
                    $styleId = $isEven ? 'NumEven' : 'NumOdd';
                    $bodyRowsXml .= '<Cell ss:StyleID="' . $styleId . '"><Data ss:Type="Number">' . (int) $val . '</Data></Cell>';
                } else {
                    $styleId = $isCenter
                        ? ($isEven ? 'CenterEven' : 'CenterOdd')
                        : ($isEven ? 'TextEven' : 'TextOdd');
                    $bodyRowsXml .= '<Cell ss:StyleID="' . $styleId . '"><Data ss:Type="String">' . $escape($strVal) . '</Data></Cell>';
                }
            }

            $rowHeight = max(24, $maxLines * 16 + 6);
            $rowsXml .= '<Row ss:AutoFitHeight="1" ss:Height="' . $rowHeight . '">' . $bodyRowsXml . '</Row>';
        }

        $titleText = $isUniqueMode ? 'Rekap Data Warga Unik' : 'Laporan Data Warga';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<?mso-application progid="Excel.Sheet"?>'
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:o="urn:schemas-microsoft-com:office:office"'
            . ' xmlns:x="urn:schemas-microsoft-com:office:excel"'
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:html="http://www.w3.org/TR/REC-html40">'
            . '<DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">'
            . '<Title>' . $escape($titleText) . '</Title>'
            . '</DocumentProperties>'
            . '<Styles>'
            . '<Style ss:ID="Default" ss:Name="Normal"><Alignment ss:Vertical="Center"/><Font ss:FontName="Calibri" ss:Size="11" ss:Color="#1F2937"/></Style>'
            . '<Style ss:ID="HeaderStyle"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="2" ss:Color="#0F261C"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#244C3B"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#244C3B"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#244C3B"/></Borders><Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/><Interior ss:Color="#143326" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="TextOdd"><Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders><Font ss:FontName="Calibri" ss:Size="10.5" ss:Color="#111827"/><Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="TextEven"><Alignment ss:Horizontal="Left" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders><Font ss:FontName="Calibri" ss:Size="10.5" ss:Color="#111827"/><Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="CenterOdd"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders><Font ss:FontName="Calibri" ss:Size="10.5" ss:Color="#111827"/><Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="CenterEven"><Alignment ss:Horizontal="Center" ss:Vertical="Center" ss:WrapText="1"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders><Font ss:FontName="Calibri" ss:Size="10.5" ss:Color="#111827"/><Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="NumOdd"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders><Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#111827"/><Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/></Style>'
            . '<Style ss:ID="NumEven"><Alignment ss:Horizontal="Center" ss:Vertical="Center"/><Borders><Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/><Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/></Borders><Font ss:FontName="Calibri" ss:Size="10.5" ss:Bold="1" ss:Color="#111827"/><Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/></Style>'
            . '</Styles>'
            . '<Worksheet ss:Name="Data Warga">'
            . '<Table ss:ExpandedColumnCount="' . count($headers) . '" ss:ExpandedRowCount="' . (count($dataRows) + 1) . '" x:FullColumns="1" x:FullRows="1">'
            . $colsXml
            . $rowsXml
            . '</Table>'
            . '<WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel"><FreezePanes/><FrozenNoSplit/><SplitHorizontal>1</SplitHorizontal><TopRowBottomPane>1</TopRowBottomPane><ActivePane>2</ActivePane></WorksheetOptions>'
            . '</Worksheet>'
            . '</Workbook>';

        $filename = ($isUniqueMode ? 'rekap-warga-unik-' : 'data-warga-') . now()->format('Y-m-d-His') . '.xls';

        return response()->streamDownload(function () use ($xml) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            echo $xml;
        }, $filename, [
            'Content-Type'           => 'application/vnd.ms-excel; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}