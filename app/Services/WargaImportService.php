<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use App\Models\Warga;
use App\Models\WargaImport;
use App\Models\WargaImportRow;
use App\Support\DocReader;
use App\Support\Fmt;
use App\Support\SimpleXlsx;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Unggah daftar warga (Excel / Word / CSV): baca -> deteksi kolom -> validasi ->
 * lengkapi & koreksi foto KTP per baris oleh PAC -> konfirmasi -> simpan ke database warga.
 */
class WargaImportService
{
    public function process(User $pac, UploadedFile $file): WargaImport
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->store('warga', 'local');
        $full = Storage::disk('local')->path($path);

        try {
            $rows = DocReader::read($full, $ext);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw new \DomainException($e->getMessage());
        }
        if (count($rows) < 1) {
            Storage::disk('local')->delete($path);
            throw new \DomainException('File kosong. Isi daftar warga (Nama, NIK, Nomor Telepon) lalu unggah kembali, atau unduh template yang tersedia.');
        }

        [$map, $startAt] = $this->detectColumns($rows);
        if ($map['nik'] === null || $map['name'] === null) {
            Storage::disk('local')->delete($path);
            throw new \DomainException('Kolom Nama dan NIK tidak ditemukan. Pastikan baris judul memuat "Nama", "NIK" dan "Nomor Telepon", atau gunakan template yang tersedia.');
        }

        $dataRows = array_slice($rows, $startAt);
        $max = (int) config('hanura.import.max_rows', 2000);
        if (count($dataRows) > $max) {
            Storage::disk('local')->delete($path);
            throw new \DomainException("Jumlah baris melebihi batas {$max}. Pecah menjadi beberapa file.");
        }
        if (count($dataRows) === 0) {
            Storage::disk('local')->delete($path);
            throw new \DomainException('Tidak ada baris data di bawah baris judul.');
        }

        return DB::transaction(function () use ($pac, $file, $ext, $path, $dataRows, $map) {
            $import = WargaImport::create([
                'user_id'       => $pac->id,
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 180),
                'stored_path'   => $path,
                'file_type'     => $ext === 'xls' ? 'xlsx' : $ext,
                'status'        => 'draft',
            ]);
            $n = 0;
            foreach ($dataRows as $r) {
                $n++;
                $name  = trim((string) ($r[$map['name']] ?? ''));
                $nik   = preg_replace('/\D+/', '', (string) ($r[$map['nik']] ?? ''));
                $phone = $map['phone'] !== null ? trim((string) ($r[$map['phone']] ?? '')) : '';

                // Lewati baris kosong atau baris catatan/petunjuk di template
                $lowerName = strtolower($name);
                if (
                    $name === '' && $nik === '' && $phone === ''
                ) {
                    continue;
                }
                if (
                    str_starts_with($lowerName, 'template import') ||
                    str_starts_with($lowerName, 'isi mulai baris') ||
                    str_starts_with($lowerName, 'catatan:')
                ) {
                    continue;
                }

                $import->rows()->create([
                    'row_no'    => $n,
                    'name'      => $name,
                    'nik'       => $nik !== '' ? $nik : null,
                    'nik_hash'  => $nik !== '' ? Customer::hashNik($nik) : null,
                    'nik_last4' => $nik !== '' ? substr($nik, -4) : null,
                    'phone'     => $phone,
                    'status'    => 'invalid',
                    'error'     => 'Foto KTP wajib diunggah.',
                ]);
            }
            $this->revalidate($import);
            return $import->fresh();
        });
    }

    protected function detectColumns(array $rows): array
    {
        $map = ['name' => null, 'nik' => null, 'phone' => null];
        $headerAt = null;
        foreach (array_slice($rows, 0, 8, true) as $ri => $row) {
            $found = ['name' => null, 'nik' => null, 'phone' => null];
            foreach ($row as $ci => $cell) {
                $c = strtolower(trim((string) $cell));
                if ($c === '') {
                    continue;
                }
                if ($found['nik'] === null && preg_match('/\b(nik|ktp|no\.?\s*identitas|nomor\s*induk)/', $c)) {
                    $found['nik'] = $ci;
                } elseif ($found['phone'] === null && preg_match('/(telp|telepon|tlp|hp|handphone|whatsapp|\bwa\b|phone|ponsel|kontak)/', $c)) {
                    $found['phone'] = $ci;
                } elseif ($found['name'] === null && preg_match('/\bnama\b|name|warga/', $c)) {
                    $found['name'] = $ci;
                }
            }
            if ($found['nik'] !== null && $found['name'] !== null) {
                $map = $found;
                $headerAt = $ri;
                break;
            }
        }
        if ($headerAt !== null) {
            return [$map, $headerAt + 1];
        }

        $sample = array_slice($rows, 0, 15);
        $cols = max(array_map('count', $sample));
        $score = [];
        for ($c = 0; $c < $cols; $c++) {
            $nik = $phone = $text = 0;
            foreach ($sample as $r) {
                $v = trim((string) ($r[$c] ?? ''));
                $digits = preg_replace('/\D+/', '', $v);
                if (strlen($digits) === 16) {
                    $nik++;
                } elseif (preg_match('/^(\+?62|0)8\d{7,12}$/', preg_replace('/[\s\-]/', '', $v))) {
                    $phone++;
                } elseif (preg_match('/[A-Za-z]{3,}/', $v)) {
                    $text++;
                }
            }
            $score[$c] = compact('nik', 'phone', 'text');
        }
        $pick = fn (string $k) => collect($score)->sortByDesc($k)->filter(fn ($s) => $s[$k] > 0)->keys()->first();
        $map = ['nik' => $pick('nik'), 'phone' => $pick('phone'), 'name' => $pick('text')];
        return [$map, 0];
    }

    public function storeKtpFile(UploadedFile $file, string $folder): string
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        $filename = Str::uuid()->toString() . '.' . $ext;
        $stored = $file->storeAs($folder, $filename, 'local');
        if (!$stored) {
            throw new \DomainException('Gagal menyimpan berkas foto KTP ke penyimpanan.');
        }

        $fullPath = Storage::disk('local')->path($stored);
        $info = @getimagesize($fullPath);
        if ($info === false || ($info[0] ?? 0) < 200 || ($info[1] ?? 0) < 120) {
            Storage::disk('local')->delete($stored);
            throw new \DomainException('Resolusi foto KTP terlalu kecil atau berkas gambar tidak terbaca.');
        }

        return $stored;
    }

    public function inspectKtp(?string $ktpPath, ?string $nik, ?string $name): ?string
    {
        if (!$ktpPath || !Storage::disk('local')->exists($ktpPath)) {
            return null;
        }

        $fullPath = Storage::disk('local')->path($ktpPath);
        $tesseract = trim((string) @shell_exec('command -v tesseract 2>/dev/null'));
        if ($tesseract !== '' && is_executable($tesseract)) {
            $tmpBase = sys_get_temp_dir() . '/ktp_ocr_' . Str::random(10);
            @shell_exec(escapeshellarg($tesseract) . ' ' . escapeshellarg($fullPath) . ' ' . escapeshellarg($tmpBase) . ' --psm 6 2>/dev/null');
            $txtFile = $tmpBase . '.txt';
            if (is_file($txtFile)) {
                $ocrText = (string) @file_get_contents($txtFile);
                @unlink($txtFile);

                $notes = [];
                $ocrDigits = preg_replace('/\D+/', '', $ocrText);
                if ($nik && strlen($nik) === 16) {
                    $notes[] = str_contains($ocrDigits, $nik)
                        ? 'NIK cocok di OCR'
                        : 'NIK belum terbaca OCR';
                }

                $firstToken = preg_split('/\s+/', trim((string) $name))[0] ?? '';
                if (mb_strlen($firstToken) >= 3) {
                    $notes[] = stripos($ocrText, $firstToken) !== false
                        ? 'Nama cocok di OCR'
                        : 'Nama perlu cek admin';
                }

                if ($notes) {
                    return implode(' · ', $notes);
                }
            }
        }

        return null;
    }

    public function revalidate(WargaImport $import): void
    {
        $existingCounts = Warga::query()
            ->whereNotNull('nik_hash')
            ->selectRaw('nik_hash, COUNT(*) as total')
            ->groupBy('nik_hash')
            ->pluck('total', 'nik_hash');

        $seenInFile = [];
        foreach ($import->rows()->get() as $row) {
            $err = null;
            $status = 'valid';
            $nik = $row->nik;
            $hasKtp = filled($row->ktp_path) && Storage::disk('local')->exists($row->ktp_path);

            if (mb_strlen(trim((string) $row->name)) < 3) {
                $err = 'Nama minimal 3 karakter.';
            } elseif (!Fmt::validNik($nik)) {
                $err = 'NIK harus 16 digit angka.';
            } elseif (!Fmt::validPhone($row->phone)) {
                $err = 'Nomor telepon tidak valid (contoh 081234567890).';
            } elseif (!$hasKtp) {
                $err = 'Foto KTP wajib diunggah.';
            }

            if ($err) {
                $status = 'invalid';
            } elseif (isset($seenInFile[$row->nik_hash])) {
                $status = 'invalid';
                $err = 'NIK ganda di dalam file yang sama (baris ' . $seenInFile[$row->nik_hash] . ').';
            } else {
                $seenInFile[$row->nik_hash] = $row->row_no;
                $prevCount = (int) ($existingCounts[$row->nik_hash] ?? 0);
                if ($prevCount > 0) {
                    $status = 'valid';
                    $err = "Data warga sudah ada di database ({$prevCount}x tercatat sebelumnya) — tetap bisa dikonfirmasi.";
                }
            }

            if ($row->status !== $status || $row->error !== $err) {
                $row->update(['status' => $status, 'error' => $err]);
            }
        }

        $import->update([
            'total_rows'   => $import->rows()->count(),
            'valid_rows'   => $import->rows()->where('status', 'valid')->count(),
            'invalid_rows' => $import->rows()->where('status', '!=', 'valid')->count(),
        ]);
    }

    public function updateRow(WargaImport $import, WargaImportRow $row, array $d, ?UploadedFile $ktpFile = null): void
    {
        $nik = preg_replace('/\D+/', '', (string) ($d['nik'] ?? ''));
        $name = trim((string) ($d['name'] ?? ''));
        $ktpPath = $row->ktp_path;

        if ($ktpFile) {
            if ($ktpPath && Storage::disk('local')->exists($ktpPath)) {
                Storage::disk('local')->delete($ktpPath);
            }
            $ktpPath = $this->storeKtpFile($ktpFile, "warga-ktp/draft/{$import->id}");
        }

        $checkNote = $this->inspectKtp($ktpPath, $nik !== '' ? $nik : null, $name);

        $row->update([
            'name'           => $name,
            'nik'            => $nik !== '' ? $nik : null,
            'nik_hash'       => $nik !== '' ? Customer::hashNik($nik) : null,
            'nik_last4'      => $nik !== '' ? substr($nik, -4) : null,
            'phone'          => trim((string) ($d['phone'] ?? '')),
            'ktp_path'       => $ktpPath,
            'ktp_check_note' => $checkNote,
        ]);
        $this->revalidate($import);
    }

    public function deleteRow(WargaImport $import, WargaImportRow $row): void
    {
        if ($row->ktp_path && Storage::disk('local')->exists($row->ktp_path)) {
            Storage::disk('local')->delete($row->ktp_path);
        }
        $row->delete();
        $this->revalidate($import);
    }

    public function addRow(WargaImport $import, array $d, ?UploadedFile $ktpFile = null): WargaImportRow
    {
        $nik = preg_replace('/\D+/', '', (string) ($d['nik'] ?? ''));
        $name = trim((string) ($d['name'] ?? ''));
        $ktpPath = null;

        if ($ktpFile) {
            $ktpPath = $this->storeKtpFile($ktpFile, "warga-ktp/draft/{$import->id}");
        }

        $checkNote = $this->inspectKtp($ktpPath, $nik !== '' ? $nik : null, $name);

        $row = $import->rows()->create([
            'row_no'         => (int) $import->rows()->max('row_no') + 1,
            'name'           => $name,
            'nik'            => $nik !== '' ? $nik : null,
            'nik_hash'       => $nik !== '' ? Customer::hashNik($nik) : null,
            'nik_last4'      => $nik !== '' ? substr($nik, -4) : null,
            'phone'          => trim((string) ($d['phone'] ?? '')),
            'ktp_path'       => $ktpPath,
            'ktp_check_note' => $checkNote,
            'status'         => 'invalid',
        ]);
        $this->revalidate($import);
        return $row;
    }

    public function confirm(WargaImport $import): int
    {
        if ($import->status === 'confirmed') {
            return (int) $import->valid_rows;
        }
        $this->revalidate($import);
        $import->refresh();
        if ($import->valid_rows < 1) {
            throw new \DomainException('Belum ada data valid (lengkap Nama, NIK, No. Telepon, dan Foto KTP) yang bisa disimpan.');
        }

        return DB::transaction(function () use ($import) {
            $saved = 0;
            foreach ($import->rows()->where('status', 'valid')->get() as $r) {
                $existingCount = Warga::where('nik_hash', $r->nik_hash)->count();
                $isRepeat = $existingCount > 0;
                $repeatCount = $existingCount + 1;

                $finalKtpPath = $r->ktp_path;
                if ($r->ktp_path && Storage::disk('local')->exists($r->ktp_path)) {
                    $ext = pathinfo($r->ktp_path, PATHINFO_EXTENSION) ?: 'jpg';
                    $targetPath = "warga-ktp/confirmed/{$import->id}/" . Str::uuid()->toString() . ".{$ext}";
                    if (Storage::disk('local')->copy($r->ktp_path, $targetPath)) {
                        Storage::disk('local')->delete($r->ktp_path);
                        $finalKtpPath = $targetPath;
                    }
                }

                Warga::create([
                    'pac_user_id'       => $import->user_id,
                    'warga_import_id'   => $import->id,
                    'name'              => $r->name,
                    'nik'               => $r->nik,
                    'nik_hash'          => $r->nik_hash,
                    'nik_last4'         => $r->nik_last4,
                    'phone'             => Fmt::normalizePhone((string) $r->phone),
                    'source'            => $import->original_name,
                    'validation_status' => 'valid',
                    'ktp_path'          => $finalKtpPath,
                    'ktp_status'        => 'pending',
                    'ktp_note'          => $r->ktp_check_note,
                    'is_repeat'         => $isRepeat,
                    'repeat_count'      => $repeatCount,
                ]);
                $saved++;
            }
            $import->update(['status' => 'confirmed', 'confirmed_at' => now()]);
            return $saved;
        });
    }

    public function template(): string
    {
        $sheetRows = [
            ['TEMPLATE IMPORT DATA WARGA - GERAI PANGAN', '', '', ''],
            ['Catatan: Isi mulai baris setelah header (No, Nama, NIK, Nomor Telepon). NIK 16 digit & Nomor Telepon ditulis sebagai teks.', '', '', ''],
            ['No', 'Nama', 'NIK', 'Nomor Telepon'],
            [1, 'Contoh: Siti Aminah', '3202000000000001', '081234567890'],
            [2, 'Contoh: Budi Santoso', '3202000000000002', '085612345678'],
        ];

        for ($i = 3; $i <= 20; $i++) {
            $sheetRows[] = [$i, '', '', ''];
        }

        if (class_exists(Spreadsheet::class)) {
            return $this->buildTemplateWithPhpSpreadsheet('Daftar Warga', $sheetRows);
        }

        return SimpleXlsx::build('Daftar Warga', $sheetRows, [0, 2]);
    }

    protected function buildTemplateWithPhpSpreadsheet(string $sheetTitle, array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($sheetTitle, 0, 31));
        $sheet->setShowGridlines(true);

        $headerRowIndex = 3;

        foreach ($rows as $idx => $row) {
            $excelRow = $idx + 1;
            $vals = array_values($row);

            if ($idx === 0) {
                $sheet->mergeCells("A{$excelRow}:D{$excelRow}");
                $sheet->setCellValue("A{$excelRow}", (string) ($vals[0] ?? ''));
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'font' => [
                        'name'  => 'Calibri',
                        'size'  => 14,
                        'bold'  => true,
                        'color' => ['rgb' => '14532D'],
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'ECFDF5'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension($excelRow)->setRowHeight(28);
                continue;
            }

            if ($idx === 1) {
                $sheet->mergeCells("A{$excelRow}:D{$excelRow}");
                $sheet->setCellValue("A{$excelRow}", (string) ($vals[0] ?? ''));
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'font' => [
                        'name'   => 'Calibri',
                        'size'   => 10,
                        'italic' => true,
                        'color'  => ['rgb' => '334155'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension($excelRow)->setRowHeight(21);
                continue;
            }

            $isHeader = ($excelRow === $headerRowIndex);
            $joined = strtolower(implode(' ', array_map(fn ($v) => (string) ($v ?? ''), $vals)));
            $isExample = (!$isHeader && str_contains($joined, 'contoh:'));
            $isOddData = (!$isHeader && !$isExample && (($excelRow - $headerRowIndex) % 2 === 0));

            $colLetters = ['A', 'B', 'C', 'D'];
            foreach ($colLetters as $cIdx => $col) {
                $cellRef = "{$col}{$excelRow}";
                $val = $vals[$cIdx] ?? '';

                if ($isHeader || $cIdx === 2 || $cIdx === 3 || ($cIdx === 0 && $val !== '' && is_numeric($val))) {
                    $sheet->setCellValueExplicit($cellRef, (string) $val, DataType::TYPE_STRING);
                    if (!$isHeader) {
                        $sheet->getStyle($cellRef)->getNumberFormat()->setFormatCode('@');
                    }
                } else {
                    $sheet->setCellValue($cellRef, $val);
                }
            }

            if ($isHeader) {
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'font' => [
                        'name'  => 'Calibri',
                        'size'  => 11,
                        'bold'  => true,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '14532D'],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => '14532D'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getStyle("A{$excelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$excelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C{$excelRow}:D{$excelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($excelRow)->setRowHeight(25);
            } else {
                $fillColor = $isExample ? 'ECFDF5' : ($isOddData ? 'F8FAFC' : 'FFFFFF');
                $sheet->getStyle("A{$excelRow}:D{$excelRow}")->applyFromArray([
                    'font' => [
                        'name'   => 'Calibri',
                        'size'   => $isExample ? 10 : 11,
                        'italic' => $isExample,
                        'color'  => ['rgb' => $isExample ? '14532D' : '1E293B'],
                    ],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $fillColor],
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getStyle("A{$excelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$excelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("C{$excelRow}:D{$excelRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($excelRow)->setRowHeight(21);
            }
        }

        $sheet->getStyle('C4:D200')->getNumberFormat()->setFormatCode('@');

        $sheet->getColumnDimension('A')->setWidth(10);
        $sheet->getColumnDimension('B')->setWidth(32);
        $sheet->getColumnDimension('C')->setWidth(24);
        $sheet->getColumnDimension('D')->setWidth(22);

        $tmpBase = tempnam(sys_get_temp_dir(), 'gpn_tpl_');
        if ($tmpBase === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara untuk template.');
        }
        $xlsxPath = $tmpBase . '.xlsx';
        @unlink($tmpBase);

        $writer = new Xlsx($spreadsheet);
        $writer->save($xlsxPath);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $xlsxPath;
    }
}