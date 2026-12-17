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

        if ($category = $request->query('category')) {
            if (in_array($category, ['personal', 'pac', 'membership'], true)) {
                $q->where('category', $category);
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

    protected function makeResizedTempImage(string $sourcePath, int $maxWidth = 220, int $maxHeight = 140): ?string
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
        imagejpeg($dst, $tmp, 82);

        imagedestroy($dst);
        imagedestroy($src);

        return is_file($tmp) ? $tmp : null;
    }

    public function buildKtpBase64(?string $ktpPath, int $maxWidth = 220, int $maxHeight = 140): ?string
    {
        $full = $this->resolveKtpLocalPath($ktpPath);
        if (!$full) {
            return null;
        }

        $resized = $this->makeResizedTempImage($full, $maxWidth, $maxHeight);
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

    public function brandLogosBase64(): array
    {
        $encode = function (string $relative): ?string {
            $path = public_path($relative);
            if (!is_file($path)) {
                return null;
            }
            $bytes = @file_get_contents($path);
            if (!$bytes) {
                return null;
            }
            $mime = function_exists('mime_content_type') ? (@mime_content_type($path) ?: 'image/png') : 'image/png';
            return 'data:' . $mime . ';base64,' . base64_encode($bytes);
        };

        return [
            'hanura' => $encode('img/brand/hanura.png'),
            'gph'    => $encode('img/brand/gph.png'),
            'gpn'    => $encode('img/brand/gpn.png'),
        ];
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

        $logos = $this->brandLogosBase64();
        $filename = ($isUniqueMode ? 'rekap-warga-unik-ktp-' : 'data-warga-ktp-') . now()->format('Y-m-d-His') . '.pdf';
        $title = $isUniqueMode ? 'Rekap Data Warga Unik & Foto KTP' : 'Laporan Data Warga & Foto KTP';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.warga', [
                'items'     => $items,
                'title'     => $title,
                'generated' => now()->format('d/m/Y H:i'),
                'logos'     => $logos,
            ])->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return response()->view('pdf.warga', [
            'items'     => $items,
            'title'     => $title,
            'generated' => now()->format('d/m/Y H:i'),
            'logos'     => $logos,
            'printMode' => true,
        ]);
    }

    public function downloadExcel(Request $request)
    {
        $isUniqueMode = $request->query('mode') === 'unique';
        $rows = ($isUniqueMode ? $this->uniqueQuery($request) : $this->query($request))->get();
        $logos = $this->brandLogosBase64();

        $headers = [
            'No',
            'Foto KTP',
            'Nama Warga',
            'NIK',
            'No. Telepon',
            'Kelompok',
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

        if (class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data Warga');

            $sheet->mergeCells('A1:O1');
            $sheet->setCellValue('A1', ($isUniqueMode ? 'REKAP DATA WARGA UNIK & FOTO KTP' : 'LAPORAN DATA WARGA & FOTO KTP') . ' — GERAI PANGAN NURANI');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF143326');
            $sheet->getStyle('A1')->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(46);

            $logoOffsetX = 620;
            foreach (['hanura', 'gph', 'gpn'] as $logoKey) {
                $logoPath = public_path("img/brand/{$logoKey}.png");
                if (is_file($logoPath)) {
                    $logoDraw = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                    $logoDraw->setName('Logo_' . $logoKey);
                    $logoDraw->setPath($logoPath);
                    $logoDraw->setHeight(36);
                    $logoDraw->setCoordinates('J1');
                    $logoDraw->setOffsetX($logoOffsetX - 610);
                    $logoDraw->setOffsetY(5);
                    $logoDraw->setWorksheet($sheet);
                    $logoOffsetX += 46;
                }
            }

            $sheet->fromArray($headers, null, 'A2');
            $headerStyle = $sheet->getStyle('A2:O2');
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
            $sheet->getRowDimension(2)->setRowHeight(28);
            $sheet->freezePane('A3');

            $tempThumbs = [];
            foreach ($rows as $i => $w) {
                $excelRow = $i + 3;
                $profile = $w->pac?->pacProfile;
                $dapilName = $profile?->dapil?->name
                    ?? ($profile?->dapil?->number ? 'Dapil ' . $profile->dapil->number : '-');

                $sheet->fromArray([
                    $i + 1,
                    $w->ktp_path ? '' : 'Belum Ada',
                    (string) $w->name,
                    (string) ($w->nik ?: '-'),
                    (string) ($w->phone ?: '-'),
                    (string) $w->category_label,
                    (string) ($w->is_repeat ? 'Sudah Terdaftar (Berulang)' : 'Warga Baru'),
                    (int) max(1, (int) ($w->repeat_count ?: 1)),
                    (string) $w->ktp_status_label,
                    $this->buildCatatanWarga($w),
                    (string) ($profile?->pac_name ?? $w->pac?->name ?? ($w->category === 'pac' ? '-' : $w->category_label)),
                    (string) ($profile?->district?->name ?? '-'),
                    (string) $dapilName,
                    (string) ($w->source ?: '-'),
                    (string) ($w->created_at?->format('d/m/Y H:i') ?? '-'),
                ], null, "A{$excelRow}");

                $sheet->setCellValueExplicit("D{$excelRow}", (string) ($w->nik ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$excelRow}", (string) ($w->phone ?: '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

                $localKtp = $this->resolveKtpLocalPath($w->ktp_path);
                $thumb = $localKtp ? $this->makeResizedTempImage($localKtp, 220, 140) : null;

                if ($thumb && is_file($thumb)) {
                    $tempThumbs[] = $thumb;
                    $sheet->getRowDimension($excelRow)->setRowHeight(115);

                    $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                    $drawing->setName('KTP_' . $w->id);
                    $drawing->setDescription('Foto KTP ' . $w->name);
                    $drawing->setPath($thumb);
                    $drawing->setHeight(102);
                    $drawing->setCoordinates("B{$excelRow}");
                    $drawing->setOffsetX(10);
                    $drawing->setOffsetY(6);
                    $drawing->setWorksheet($sheet);
                } else {
                    $sheet->getRowDimension($excelRow)->setRowHeight(26);
                }

                if ($excelRow % 2 === 0) {
                    $sheet->getStyle("A{$excelRow}:O{$excelRow}")->getFill()
                        ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                        ->getStartColor()->setARGB('FFF8FAFC');
                }
            }

            if ($rows->count() > 0) {
                $lastRow = $rows->count() + 2;
                $sheet->getStyle("A3:O{$lastRow}")->getBorders()->getAllBorders()
                    ->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)
                    ->getColor()->setARGB('FFCBD5E1');
                $sheet->getStyle("A3:O{$lastRow}")->getAlignment()
                    ->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
            }

            $widths = ['A' => 6, 'B' => 28, 'C' => 26, 'D' => 20, 'E' => 17, 'F' => 20, 'G' => 24, 'H' => 12, 'I' => 16, 'J' => 36, 'K' => 22, 'L' => 20, 'M' => 18, 'N' => 24, 'O' => 18];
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

        // Fallback HTML-Excel (.xls) dengan gambar Base64 Foto KTP + Logo Singa, GPH, GPN
        $e = fn ($val) => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
        $titleText = $isUniqueMode ? 'Rekap Data Warga Unik & Foto KTP' : 'Laporan Data Warga & Foto KTP';
        $generated = now()->format('d/m/Y H:i');

        $logoHtml = '';
        if (!empty($logos['hanura'])) {
            $logoHtml .= '<img src="' . $logos['hanura'] . '" width="44" height="44" style="vertical-align:middle;margin-right:6px;">';
        }
        if (!empty($logos['gph'])) {
            $logoHtml .= '<img src="' . $logos['gph'] . '" width="42" height="42" style="vertical-align:middle;margin-right:6px;">';
        }
        if (!empty($logos['gpn'])) {
            $logoHtml .= '<img src="' . $logos['gpn'] . '" width="42" height="42" style="vertical-align:middle;">';
        }

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8">'
            . '<style>'
            . 'body{font-family:Calibri,Arial,sans-serif;font-size:11pt;color:#111827;}'
            . 'table{border-collapse:collapse;width:100%;}'
            . 'th{background:#143326;color:#ffffff;font-weight:bold;border:1px solid #0F261C;padding:8px;text-align:center;}'
            . 'td{border:1px solid #CBD5E1;padding:6px 8px;vertical-align:middle;mso-number-format:"\@";}'
            . '.num{text-align:center;mso-number-format:"0";}'
            . '.center{text-align:center;}'
            . '.even{background:#F8FAFC;}'
            . '</style></head><body>'
            . '<table>'
            . '<tr>'
            . '<td colspan="11" style="border:none;padding:10px 4px;vertical-align:middle;">'
            . '<strong style="font-size:15pt;color:#143326;">' . $e($titleText) . '</strong><br>'
            . '<span style="font-size:10pt;color:#475569;">Dicetak pada: ' . $e($generated) . ' · Total: ' . $rows->count() . ' Warga</span>'
            . '</td>'
            . '<td colspan="4" style="border:none;text-align:right;padding:10px 4px;vertical-align:middle;">' . $logoHtml . '</td>'
            . '</tr>'
            . '<tr>';

        foreach ($headers as $h) {
            $html .= '<th>' . $e($h) . '</th>';
        }
        $html .= '</tr>';

        foreach ($rows as $idx => $w) {
            $profile = $w->pac?->pacProfile;
            $dapilName = $profile?->dapil?->name
                ?? ($profile?->dapil?->number ? 'Dapil ' . $profile->dapil->number : '-');
            $ktpBase64 = $this->buildKtpBase64($w->ktp_path, 150, 95);
            $rowClass = ($idx % 2 === 1) ? ' class="even"' : '';
            $rowHeight = $ktpBase64 ? ' style="height:82pt;"' : ' style="height:24pt;"';

            $ktpCell = $ktpBase64
                ? '<img src="' . $ktpBase64 . '" width="135" height="85" alt="KTP">'
                : '<span style="color:#94A3B8;font-style:italic;">Belum ada foto</span>';

            $html .= '<tr' . $rowClass . $rowHeight . '>'
                . '<td class="num">' . ($idx + 1) . '</td>'
                . '<td class="center" style="width:150px;">' . $ktpCell . '</td>'
                . '<td><strong>' . $e($w->name) . '</strong></td>'
                . '<td class="center">' . $e($w->nik ?: '-') . '</td>'
                . '<td class="center">' . $e($w->phone ?: '-') . '</td>'
                . '<td>' . $e($w->category_label) . '</td>'
                . '<td>' . $e($w->is_repeat ? 'Sudah Terdaftar (Berulang)' : 'Warga Baru') . '</td>'
                . '<td class="num">' . max(1, (int) ($w->repeat_count ?: 1)) . '</td>'
                . '<td class="center">' . $e($w->ktp_status_label) . '</td>'
                . '<td>' . $e($this->buildCatatanWarga($w)) . '</td>'
                . '<td>' . $e($profile?->pac_name ?? $w->pac?->name ?? ($w->category === 'pac' ? '-' : $w->category_label)) . '</td>'
                . '<td>' . $e($profile?->district?->name ?? '-') . '</td>'
                . '<td>' . $e($dapilName) . '</td>'
                . '<td>' . $e($w->source ?: '-') . '</td>'
                . '<td class="center">' . $e($w->created_at?->format('d/m/Y H:i') ?? '-') . '</td>'
                . '</tr>';
        }

        $html .= '</table></body></html>';

        $filename = ($isUniqueMode ? 'rekap-warga-unik-' : 'data-warga-') . now()->format('Y-m-d-His') . '.xls';

        return response()->streamDownload(function () use ($html) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            echo "\xEF\xBB\xBF" . $html;
        }, $filename, [
            'Content-Type'           => 'application/vnd.ms-excel; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}