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

/**
 * Unggah daftar warga (Excel / Word / CSV): baca -> deteksi kolom -> validasi ->
 * preview & koreksi oleh PAC -> konfirmasi -> simpan ke database warga.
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
                $import->rows()->create([
                    'row_no'    => $n,
                    'name'      => $name,
                    'nik'       => $nik !== '' ? $nik : null,
                    'nik_hash'  => $nik !== '' ? Customer::hashNik($nik) : null,
                    'nik_last4' => $nik !== '' ? substr($nik, -4) : null,
                    'phone'     => $phone,
                    'status'    => 'valid',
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
        foreach (array_slice($rows, 0, 6, true) as $ri => $row) {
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

    /**
     * Validasi ulang seluruh baris:
     * - Format nama, NIK (16 digit), nomor telepon
     * - Duplikat di dalam file yang sama tetap ditandai invalid agar tidak ganda dalam 1 dokumen
     * - NIK yang sudah ada di database warga tetap VALID untuk dikonfirmasi, namun ditandai berulang/sudah terdaftar
     */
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

            if (mb_strlen(trim((string) $row->name)) < 3) {
                $err = 'Nama minimal 3 karakter.';
            } elseif (!Fmt::validNik($nik)) {
                $err = 'NIK harus 16 digit angka.';
            } elseif (!Fmt::validPhone($row->phone)) {
                $err = 'Nomor telepon tidak valid (contoh 081234567890).';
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

    public function updateRow(WargaImport $import, WargaImportRow $row, array $d): void
    {
        $nik = preg_replace('/\D+/', '', (string) ($d['nik'] ?? ''));
        $row->update([
            'name'      => trim((string) ($d['name'] ?? '')),
            'nik'       => $nik !== '' ? $nik : null,
            'nik_hash'  => $nik !== '' ? Customer::hashNik($nik) : null,
            'nik_last4' => $nik !== '' ? substr($nik, -4) : null,
            'phone'     => trim((string) ($d['phone'] ?? '')),
        ]);
        $this->revalidate($import);
    }

    public function deleteRow(WargaImport $import, WargaImportRow $row): void
    {
        $row->delete();
        $this->revalidate($import);
    }

    public function addRow(WargaImport $import, array $d): WargaImportRow
    {
        $nik = preg_replace('/\D+/', '', (string) ($d['nik'] ?? ''));
        $row = $import->rows()->create([
            'row_no'    => (int) $import->rows()->max('row_no') + 1,
            'name'      => trim((string) ($d['name'] ?? '')),
            'nik'       => $nik !== '' ? $nik : null,
            'nik_hash'  => $nik !== '' ? Customer::hashNik($nik) : null,
            'nik_last4' => $nik !== '' ? substr($nik, -4) : null,
            'phone'     => trim((string) ($d['phone'] ?? '')),
            'status'    => 'valid',
        ]);
        $this->revalidate($import);
        return $row;
    }

    /** Simpan seluruh baris valid ke database warga (termasuk warga berulang per transaksi/dokumen). */
    public function confirm(WargaImport $import): int
    {
        if ($import->status === 'confirmed') {
            return (int) $import->valid_rows;
        }
        $this->revalidate($import);
        $import->refresh();
        if ($import->valid_rows < 1) {
            throw new \DomainException('Belum ada data valid yang bisa disimpan. Perbaiki atau hapus baris bermasalah.');
        }
        return DB::transaction(function () use ($import) {
            $saved = 0;
            foreach ($import->rows()->where('status', 'valid')->get() as $r) {
                $existingCount = Warga::where('nik_hash', $r->nik_hash)->count();
                $isRepeat = $existingCount > 0;
                $repeatCount = $existingCount + 1;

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
                    'is_repeat'         => $isRepeat,
                    'repeat_count'      => $repeatCount,
                ]);
                $saved++;
            }
            $import->update(['status' => 'confirmed', 'confirmed_at' => now()]);
            return $saved;
        });
    }

    /** Template Excel rapi berbentuk tabel untuk diunduh PAC. */
    public function template(): string
    {
        return SimpleXlsx::build('Daftar Warga', [
            ['No', 'Nama', 'NIK', 'Nomor Telepon'],
            [1, 'Contoh: Siti Aminah', '3202000000000001', '081234567890'],
            [2, 'Contoh: Budi Santoso', '3202000000000002', '085612345678'],
        ], [0, 2]);
    }
}