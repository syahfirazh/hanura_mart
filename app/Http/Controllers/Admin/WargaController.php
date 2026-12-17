<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Warga;
use App\Models\WargaImport;
use App\Services\WargaExportService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Data warga (NIK tersamar). Admin dapat menambah warga + KTP, memvalidasi KTP & export Excel/PDF. */
class WargaController extends Controller
{
    public function __construct(protected WargaExportService $exportService)
    {
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = $this->exportService->query($request);

        $imports = WargaImport::with('user.pacProfile')
            ->where('status', 'confirmed')
            ->latest('id')
            ->take(8)
            ->get();

        $allImports = WargaImport::with('user.pacProfile')
            ->where('status', 'confirmed')
            ->latest('id')
            ->take(30)
            ->get();

        return view('admin.warga', [
            'warga'        => $q->paginate($perPage)->withQueryString(),
            'imports'      => $imports,
            'allImports'   => $allImports,
            'total'        => $this->exportService->uniqueCount(new Request()),
            'uniqueTotal'  => $this->exportService->uniqueCount($request),
            'recordsCount' => (clone $q)->reorder()->count(),
        ] + $this->exportService->filterOptions());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category'    => ['required', 'in:personal,pac,membership'],
            'pac_user_id' => ['nullable', 'integer', 'exists:users,id'],
            'name'        => ['required', 'string', 'min:2', 'max:150'],
            'nik'         => ['required', 'digits:16'],
            'phone'       => ['nullable', 'string', 'min:7', 'max:25'],
            'ktp_photo'   => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'category.required'    => 'Pilih pengelompokan data warga terlebih dahulu.',
            'category.in'          => 'Pengelompokan data warga tidak valid.',
            'pac_user_id.exists'   => 'PAC tujuan tidak ditemukan.',
            'name.required'        => 'Nama warga wajib diisi.',
            'nik.required'         => 'NIK wajib diisi.',
            'nik.digits'           => 'NIK harus terdiri dari 16 digit angka.',
            'ktp_photo.required'   => 'Foto KTP wajib diunggah.',
            'ktp_photo.image'      => 'Berkas KTP harus berupa gambar.',
            'ktp_photo.mimes'      => 'Format foto KTP harus JPG, JPEG, PNG, atau WEBP.',
            'ktp_photo.max'        => 'Ukuran foto KTP maksimal 4 MB.',
        ]);

        if ($data['category'] === 'pac' && empty($data['pac_user_id'])) {
            return back()
                ->withErrors(['pac_user_id' => 'Pilih PAC tujuan jika kelompok warga dimasukkan ke PAC.'])
                ->withInput();
        }

        $nikClean = preg_replace('/\D+/', '', (string) $data['nik']);
        $nikHash  = hash('sha256', $nikClean);
        $nikLast4 = substr($nikClean, -4);
        $phone    = trim((string) ($data['phone'] ?? ''));

        $pacUserId = $data['category'] === 'pac' ? (int) $data['pac_user_id'] : null;

        $existing = Warga::where('nik_hash', $nikHash)
            ->when($pacUserId !== null, fn ($q) => $q->where('pac_user_id', $pacUserId))
            ->when($pacUserId === null, fn ($q) => $q->whereNull('pac_user_id')->where('category', $data['category']))
            ->first();

        if ($existing) {
            return back()
                ->with('error', "Warga dengan NIK berakhiran {$nikLast4} sudah terdaftar pada kelompok/tujuan yang sama.")
                ->withInput();
        }

        $ktpPath = $request->file('ktp_photo')->store('ktp', 'local');

        $sourceLabel = match ($data['category']) {
            'personal'   => 'Input Admin (Personal / Pribadi)',
            'membership' => 'Input Admin (Keanggotaan)',
            default      => 'Input Admin (PAC)',
        };

        $warga = Warga::create([
            'pac_user_id'       => $pacUserId,
            'warga_import_id'   => null,
            'name'              => trim($data['name']),
            'nik'               => $nikClean,
            'nik_hash'          => $nikHash,
            'nik_last4'         => $nikLast4,
            'phone'             => $phone !== '' ? $phone : null,
            'category'          => $data['category'],
            'source'            => $sourceLabel,
            'validation_status' => 'valid',
            'ktp_path'          => $ktpPath,
            'ktp_status'        => 'verified',
            'ktp_note'          => 'Diinput & diverifikasi langsung oleh Admin.',
            'ktp_verified_by'   => auth()->id(),
            'ktp_verified_at'   => now(),
            'is_repeat'         => false,
            'repeat_count'      => 1,
        ]);

        Audit::record(
            'WARGA_CREATE',
            "Admin menambah data warga #{$warga->id} ({$warga->name}) pada kelompok {$warga->category_label}.",
            'warga',
            $warga->id
        );

        return back()->with('success', "Data warga \"{$warga->name}\" berhasil ditambahkan ke kelompok {$warga->category_label}.");
    }

    public function ktp(Warga $warga)
    {
        abort_unless(filled($warga->ktp_path) && Storage::disk('local')->exists($warga->ktp_path), 404);
        Audit::record('WARGA_VIEW_KTP', "Lihat foto KTP warga #{$warga->id} ({$warga->name}).", 'warga', $warga->id);

        return Storage::disk('local')->response($warga->ktp_path);
    }

    public function verifyKtp(Request $request, Warga $warga)
    {
        $data = $request->validate([
            'ktp_status' => ['required', 'in:verified,rejected,pending'],
            'ktp_note'   => ['nullable', 'string', 'max:255'],
        ], [
            'ktp_status.required' => 'Pilih status validasi KTP terlebih dahulu.',
            'ktp_status.in'       => 'Status validasi KTP tidak dikenal.',
            'ktp_note.max'        => 'Catatan validasi maksimal 255 karakter.',
        ]);

        if ($data['ktp_status'] === 'rejected' && blank($data['ktp_note'] ?? null)) {
            return back()->with('error', 'Isi alasan penolakan KTP agar PAC/tim mengetahui perbaikan yang diperlukan.');
        }

        $note = trim((string) ($data['ktp_note'] ?? ''));
        if ($note === '' && $data['ktp_status'] === 'verified') {
            $note = 'Sesuai & terverifikasi oleh Admin.';
        }

        $warga->update([
            'ktp_status'      => $data['ktp_status'],
            'ktp_note'        => $note !== '' ? $note : null,
            'ktp_verified_by' => auth()->id(),
            'ktp_verified_at' => $data['ktp_status'] === 'pending' ? null : now(),
        ]);

        Audit::record(
            'WARGA_VERIFY_KTP',
            "Validasi KTP warga #{$warga->id} ({$warga->name}) menjadi {$data['ktp_status']}.",
            'warga',
            $warga->id
        );

        return back()->with('success', 'Status validasi KTP warga berhasil diperbarui.');
    }

    public function exportExcel(Request $request)
    {
        Audit::record('WARGA_EXPORT_EXCEL', 'Export data warga ke Excel oleh admin.', 'warga', null);
        return $this->exportService->downloadExcel($request);
    }

    public function exportPdf(Request $request)
    {
        Audit::record('WARGA_EXPORT_PDF', 'Export data warga (dengan foto KTP) ke PDF oleh admin.', 'warga', null);
        return $this->exportService->downloadPdf($request);
    }

    public function file(WargaImport $import)
    {
        Audit::record('WARGA_FILE', "Unduh dokumen warga {$import->original_name}", 'warga_import', $import->id);
        return app(\App\Http\Controllers\FileController::class)->wargaFile($import);
    }
}