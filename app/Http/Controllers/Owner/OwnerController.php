<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Concerns\HandlesReports;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DistributionOrder;
use App\Models\Order;
use App\Models\Warga;
use App\Models\WargaImport;
use App\Services\ReportService;
use App\Services\WargaExportService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Owner: HANYA monitoring & laporan (read-only). Tidak ada aksi ubah data. */
class OwnerController extends Controller
{
    use HandlesReports;

    protected string $prefix = 'owner';

    public function __construct(protected ReportService $reports)
    {
    }

    public function dashboard(Request $request)
    {
        $f = ReportService::resolveFilters($request->duplicate(['preset' => 'month']));
        return view('owner.dashboard', [
            'stats'   => $this->reports->dashboardStats(),
            'month'   => $this->reports->summary($f),
            'ranking' => $this->reports->pacRanking($f + [], 'total', 5),
            'stokis'  => $this->reports->stokisPerformance($f),
            'admins'  => $this->reports->adminPerformance($f),
            'recent'  => Order::with('paymentMethod', 'invoice')->latest('id')->take(6)->get(),
        ]);
    }

    public function sales(Request $request)
    {
        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly', 'yearly'], true) ? $request->query('period') : 'daily';
        $ch = in_array($request->query('channel'), ['online', 'pos', 'pac'], true) ? $request->query('channel') : null;
        return response()->json($this->reports->series($period, $ch));
    }

    public function ranking(Request $request)
    {
        $f = ReportService::resolveFilters($request);
        $by = in_array($request->query('by'), ['total', 'tx', 'qty'], true) ? $request->query('by') : 'total';
        return view('owner.ranking', ['f' => $f, 'by' => $by, 'ranking' => $this->reports->pacRanking($f, $by, 20)]);
    }

    public function performance(Request $request)
    {
        $f = ReportService::resolveFilters($request);
        return view('owner.performance', [
            'f'       => $f,
            'stokis'  => $this->reports->stokisPerformance($f),
            'admins'  => $this->reports->adminPerformance($f),
            'ranking' => $this->reports->pacRanking($f, 'total', 10),
            'dists'   => DistributionOrder::with(['order.invoice', 'order.user.pacProfile', 'warehouse', 'proofs'])->latest('id')->take(15)->get(),
        ]);
    }

    public function transactions(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = Order::with(['paymentMethod', 'invoice', 'user.pacProfile'])
            ->withSum('items as items_qty', 'qty')
            ->latest('id');

        if ($ch = $request->query('channel')) { $q->where('channel', $ch); }
        if ($s = $request->query('payment')) { $q->where('payment_status', $s); }
        if ($t = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('order_number', 'like', "%{$t}%")->orWhere('customer_name', 'like', "%{$t}%"));
        }

        return view('owner.transactions', [
            'orders' => $q->paginate($perPage)->withQueryString(),
        ]);
    }

    public function activity(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $logs = AuditLog::with('user')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('owner.activity', ['logs' => $logs]);
    }

    public function warga(Request $request, WargaExportService $exportService)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = $exportService->query($request);

        $allImports = WargaImport::with('user.pacProfile')
            ->where('status', 'confirmed')
            ->latest('id')
            ->take(30)
            ->get();

        return view('owner.warga', [
            'warga'        => $q->paginate($perPage)->withQueryString(),
            'allImports'   => $allImports,
            'total'        => $exportService->uniqueCount(new Request()),
            'uniqueTotal'  => $exportService->uniqueCount($request),
            'recordsCount' => (clone $q)->reorder()->count(),
        ] + $exportService->filterOptions());
    }

    public function wargaExcel(Request $request, WargaExportService $exportService)
    {
        Audit::record('WARGA_EXPORT_EXCEL', 'Export data warga ke Excel oleh owner.', 'warga', null);
        return $exportService->downloadExcel($request);
    }

    public function wargaPdf(Request $request, WargaExportService $exportService)
    {
        Audit::record('WARGA_EXPORT_PDF', 'Export data warga (dengan foto KTP) ke PDF oleh owner.', 'warga', null);
        return $exportService->downloadPdf($request);
    }

    public function wargaKtp(Warga $warga)
    {
        abort_unless(filled($warga->ktp_path) && Storage::disk('local')->exists($warga->ktp_path), 404);
        Audit::record('WARGA_VIEW_KTP', "Owner melihat foto KTP warga #{$warga->id} ({$warga->name}).", 'warga', $warga->id);

        return Storage::disk('local')->response($warga->ktp_path);
    }

    public function index(Request $r)  { return $this->reportIndex($r); }
    public function print(Request $r)  { return $this->reportPrint($r); }
    public function pdf(Request $r)    { return $this->reportPdf($r); }
    public function excel(Request $r)  { return $this->reportExcel($r); }
}