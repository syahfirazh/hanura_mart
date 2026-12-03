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
        return redirect()->route('pac.warga.preview', $import)->with('success', 'Berkas terbaca. Periksa hasilnya di bawah ini.');
    }

    public function preview(WargaImport $import)
    {
        $this->own($import);
        return view('pac.warga-preview', ['import' => $import, 'rows' => $import->rows()->get()]);
    }

    public function updateRow(Request $request, WargaImport $import, WargaImportRow $row)
    {
        $this->own($import);
        abort_unless($row->warga_import_id === $import->id && $import->status === 'draft', 404);
        $this->svc->updateRow($import, $row, $request->validate([
            'name' => ['nullable', 'string', 'max:150'], 'nik' => ['nullable', 'string', 'max:30'], 'phone' => ['nullable', 'string', 'max:25'],
        ]));
        return back()->with('success', 'Baris diperbarui & divalidasi ulang.');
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
        $this->svc->addRow($import, $request->validate([
            'name' => ['required', 'string', 'max:150'], 'nik' => ['required', 'string', 'max:30'], 'phone' => ['required', 'string', 'max:25'],
        ]));
        return back()->with('success', 'Baris ditambahkan.');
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
        \Illuminate\Support\Facades\Storage::disk('local')->delete($import->stored_path);
        $import->delete();
        return redirect()->route('pac.warga')->with('success', 'Draft dokumen dihapus.');
    }

    public function template()
    {
        $path = $this->svc->template();
        return response()->download($path, 'template-daftar-warga.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}