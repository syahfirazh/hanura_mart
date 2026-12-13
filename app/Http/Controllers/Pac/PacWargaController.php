<?php

namespace App\Http\Controllers\Pac;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Warga;
use App\Models\WargaImport;
use App\Models\WargaImportRow;
use App\Services\CartService;
use App\Services\WargaImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Dokumen daftar warga milik PAC: unggah, preview, koreksi, konfirmasi. */
class PacWargaController extends Controller
{
    public function __construct(protected WargaImportService $svc)
    {
    }

    protected function own(WargaImport $import): WargaImport
    {
        abort_unless($import->user_id === auth()->id(), 404);
        return $import;
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $imports = WargaImport::where('user_id', auth()->id())
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $count = Warga::where('pac_user_id', auth()->id())->count();

        return view('pac.warga', compact('imports', 'count'));
    }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:' . config('hanura.import.max_kb'), 'extensions:xlsx,xls,docx,csv'],
        ], [
            'file.required'   => 'Pilih berkas Excel / Word terlebih dahulu.',
            'file.extensions' => 'Format harus .xlsx, .xls, .docx, atau .csv.',
            'file.max'        => 'Ukuran berkas maksimal 4 MB.',
        ]);

        try {
            $import = $this->svc->process(auth()->user(), $request->file('file'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('pac.warga.preview', $import)
            ->with('success', 'Berkas terbaca. Lengkapi foto KTP tiap warga lalu periksa hasilnya.');
    }

    public function preview(WargaImport $import)
    {
        $this->own($import);
        return view('pac.warga-preview', [
            'import' => $import,
            'rows'   => $import->rows()->get(),
        ]);
    }

    public function updateRow(Request $request, WargaImport $import, WargaImportRow $row)
    {
        $this->own($import);
        abort_unless($row->warga_import_id === $import->id && $import->status === 'draft', 404);

        $validated = $request->validate([
            'name'      => ['nullable', 'string', 'max:150'],
            'nik'       => ['nullable', 'string', 'max:30'],
            'phone'     => ['nullable', 'string', 'max:25'],
            'ktp_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'ktp_photo.image' => 'Berkas foto KTP harus berupa gambar.',
            'ktp_photo.mimes' => 'Format foto KTP harus JPG, JPEG, PNG, atau WEBP.',
            'ktp_photo.max'   => 'Ukuran foto KTP maksimal 3 MB.',
        ]);

        try {
            $this->svc->updateRow($import, $row, $validated, $request->file('ktp_photo'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Baris & foto KTP diperbarui serta divalidasi ulang.');
    }

    public function deleteRow(WargaImport $import, WargaImportRow $row)
    {
        $this->own($import);
        abort_unless($row->warga_import_id === $import->id && $import->status === 'draft', 404);
        $this->svc->deleteRow($import, $row);

        return back()->with('success', 'Baris dihapus.');
    }

    public function addRow(Request $request, WargaImport $import)
    {
        $this->own($import);
        abort_unless($import->status === 'draft', 404);

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:150'],
            'nik'       => ['required', 'string', 'max:30'],
            'phone'     => ['required', 'string', 'max:25'],
            'ktp_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'ktp_photo.required' => 'Foto KTP wajib diunggah saat menambah baris warga.',
            'ktp_photo.image'    => 'Berkas foto KTP harus berupa gambar.',
            'ktp_photo.mimes'    => 'Format foto KTP harus JPG, JPEG, PNG, atau WEBP.',
            'ktp_photo.max'      => 'Ukuran foto KTP maksimal 3 MB.',
        ]);

        try {
            $this->svc->addRow($import, $validated, $request->file('ktp_photo'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Baris & foto KTP ditambahkan.');
    }

    public function rowKtp(WargaImport $import, WargaImportRow $row)
    {
        $this->own($import);
        abort_unless($row->warga_import_id === $import->id && filled($row->ktp_path), 404);
        abort_unless(Storage::disk('local')->exists($row->ktp_path), 404);

        $fullPath = Storage::disk('local')->path($row->ktp_path);
        $bytes = @file_get_contents($fullPath);
        abort_unless($bytes !== false && $bytes !== '', 404);

        $mime = function_exists('mime_content_type')
            ? (@mime_content_type($fullPath) ?: 'image/jpeg')
            : 'image/jpeg';

        return response($bytes, 200, [
            'Content-Type'  => $mime,
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function confirm(WargaImport $import)
    {
        $this->own($import);

        try {
            $n = $this->svc->confirm($import);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $skipped = $import->fresh()->invalid_rows;
        $message = "{$n} data warga tersimpan"
            . ($skipped ? ", {$skipped} baris bermasalah dilewati." : '.')
            . ' Silakan lanjutkan proses pembayaran.';

        $pendingOrder = Order::where('user_id', auth()->id())
            ->where('channel', 'pac')
            ->whereIn('payment_status', ['pending', 'waiting_approval', 'rejected'])
            ->latest('id')
            ->first();

        if ($pendingOrder) {
            return redirect()
                ->route('pay.show', [$pendingOrder->order_number, $pendingOrder->access_token])
                ->with('success', $message);
        }

        $cart = app(CartService::class)->payload();
        if (($cart['count'] ?? 0) > 0) {
            return redirect()->route('pac.checkout')->with('success', $message);
        }

        return redirect()->route('pac.warga')->with('success', $message);
    }

    public function destroy(WargaImport $import)
    {
        $this->own($import);
        abort_unless($import->status === 'draft', 403, 'Dokumen yang sudah dikonfirmasi tidak dapat dihapus.');

        foreach ($import->rows()->whereNotNull('ktp_path')->get() as $row) {
            if (Storage::disk('local')->exists($row->ktp_path)) {
                Storage::disk('local')->delete($row->ktp_path);
            }
        }

        if ($import->stored_path && Storage::disk('local')->exists($import->stored_path)) {
            Storage::disk('local')->delete($import->stored_path);
        }

        $import->delete();

        return redirect()->route('pac.warga')->with('success', 'Draft dokumen dihapus.');
    }

    public function template()
    {
        $path = $this->svc->template();

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        return response()->download($path, 'template-daftar-warga.xlsx', [
            'Content-Type'           => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend(true);
    }
}