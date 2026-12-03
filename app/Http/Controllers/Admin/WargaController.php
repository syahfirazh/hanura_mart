<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WargaImport;
use App\Services\WargaExportService;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Data warga (NIK tersamar). Hanya admin & owner (read-only); tidak pernah publik. */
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

    public function exportExcel(Request $request)
    {
        Audit::record('WARGA_EXPORT_EXCEL', 'Export data warga ke Excel oleh admin.', 'warga', null);
        return $this->exportService->downloadExcel($request);
    }

    public function file(WargaImport $import)
    {
        Audit::record('WARGA_FILE', "Unduh dokumen warga {$import->original_name}", 'warga_import', $import->id);
        return app(\App\Http\Controllers\FileController::class)->wargaFile($import);
    }
}