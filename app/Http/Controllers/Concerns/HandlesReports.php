<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Dapil;
use App\Models\District;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ReportPdf;
use App\Services\ReportService;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;

/**
- Laporan penjualan bersama untuk Admin & Owner (prefix rute berbeda: admin.reports / owner.reports).
- Owner hanya melihat; tidak ada data modal/laba.
 */
trait HandlesReports
{
    protected function reportData(Request $request): array
    {
        $f = ReportService::resolveFilters($request);
        $svc = app(ReportService::class);
        return [
            'f'       => $f,
            'summary' => $svc->summary($f),
            'rows'    => $svc->orderRows($f),
            'ranking' => $svc->pacRanking($f, 'total', 10),
            'stokis'  => $svc->stokisPerformance($f),
            'admins'  => $svc->adminPerformance($f),
        ];
    }

    protected function reportLists(): array
    {
        return [
            'dapils'     => Dapil::orderBy('number')->get(),
            'districts'  => District::orderBy('name')->get(),
            'warehouses' => Warehouse::orderBy('name')->get(),
            'pacs'       => User::whereHas('role', fn ($r) => $r->where('name', 'pac'))->with('pacProfile')->get(),
        ];
    }

    public function reportIndex(Request $request)
    {
        return view('reports.index', $this->reportData($request) + $this->reportLists() + ['prefix' => $this->prefix]);
    }

    public function reportPrint(Request $request)
    {
        return view('reports.print', $this->reportData($request) + ['prefix' => $this->prefix]);
    }

    public function reportPdf(Request $request)
    {
        $d = $this->reportData($request);
        $bin = app(ReportPdf::class)->build($d['f'], $d['summary'], $d['rows'], $d['ranking']);
        return response($bin, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="laporan-penjualan-' . now()->format('Ymd-His') . '.pdf"',
        ]);
    }

    public function reportExcel(Request $request)
    {
        $d = $this->reportData($request);
        $f = $d['f'];
        $s = $d['summary'];
        $rows = [];
        $bold = [];
        $add = function (array $row, bool $b = false) use (&$rows, &$bold) {
            if ($b) { $bold[] = count($rows); }
            $rows[] = $row;
        };
        $add(['LAPORAN PENJUALAN ' . strtoupper(config('hanura.name'))], true);
        $add(['Periode', $f['from']->format('d/m/Y') . ' - ' . $f['to']->format('d/m/Y')]);
        $add(['Dicetak', now()->format('d/m/Y H:i')]);
        $add([]);
        $add(['RINGKASAN'], true);
        $add(['Total penjualan', (int) $s['revenue']]);
        $add(['Jumlah transaksi', (int) $s['transactions']]);
        $add(['Produk terjual', (int) $s['items_sold']]);
        $add(['Rata-rata transaksi', (int) $s['avg']]);
        foreach (['online' => 'Online', 'pos' => 'POS', 'pac' => 'Borongan PAC'] as $k => $l) {
            $add(['Transaksi ' . $l, (int) $s['by_channel'][$k]['tx'], (int) $s['by_channel'][$k]['revenue']]);
        }
        $add([]);
        $add(['PRODUK TERLARIS', 'Jumlah', 'Omzet'], true);
        foreach ($s['top_qty'] as $p) {
            $add([$p->product_name, (int) $p->qty, (int) $p->revenue]);
        }
        $add([]);
        $add(['RANKING PAC', 'Koordinator', 'Dapil', 'Kecamatan', 'Transaksi', 'Total Pembelian', 'Jumlah Barang'], true);
        foreach ($d['ranking'] as $r) {
            $add(['#' . $r->rank . ' ' . $r->pac_name, $r->coordinator, $r->dapil, $r->district, $r->tx, $r->total, $r->qty]);
        }
        $add([]);
        $add(['No. Invoice', 'Tanggal', 'Jenis', 'Pembeli', 'Dapil', 'Kecamatan', 'Stokis', 'Metode', 'Item', 'Total (Rp)'], true);
        foreach ($d['rows'] as $o) {
            $pp = $o->user?->pacProfile;
            $add([
                $o->invoice_no, $o->paid_at?->format('d/m/Y H:i'), $o->channel_label,
                $o->channel === 'pac' ? ($pp?->pac_name ?? '-') : ($o->customer_name ?: 'Walk-in'),
                $pp?->dapil?->name ?? '-', $pp?->district?->name ?? '-', $o->distribution?->warehouse?->name ?? '-',
                strtoupper($o->paymentMethod?->code ?? '-'), (int) $o->items_qty, (int) $o->grand_total,
            ]);
        }

        $logoPath = public_path('img/brand/hanura.png');
        $path = SimpleXlsx::build('Laporan Penjualan', $rows, $bold, file_exists($logoPath) ? $logoPath : null);
        return response()->download($path, 'laporan-penjualan-' . now()->format('Ymd-His') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}