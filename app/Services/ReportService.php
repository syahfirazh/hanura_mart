<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DistributionOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh angka laporan dihitung dari database (pesanan berstatus LUNAS).
 * Tidak ada data modal/laba: owner hanya melihat penjualan & performa operasional.
 */
class ReportService
{
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    // ------------------------------------------------------------------
    //  Rentang tanggal & filter dari request
    // ------------------------------------------------------------------
    public static function resolveFilters(Request $r): array
    {
        $preset = $r->input('preset', 'month');
        $now = now();
        switch ($preset) {
            case 'today':
                $from = $now->copy()->startOfDay();
                $to   = $now->copy()->endOfDay();
                break;
            case 'week':
                $from = $now->copy()->startOfWeek();
                $to   = $now->copy()->endOfWeek();
                break;
            case 'year':
                $from = $now->copy()->startOfYear();
                $to   = $now->copy()->endOfYear();
                break;
            case 'custom':
                try {
                    $from = Carbon::parse($r->input('from'))->startOfDay();
                    $to   = Carbon::parse($r->input('to'))->endOfDay();
                } catch (\Throwable $e) {
                    $from = $now->copy()->startOfMonth();
                    $to   = $now->copy()->endOfMonth();
                    $preset = 'month';
                }
                if ($to->lt($from)) {
                    [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
                }
                break;
            default:
                $preset = 'month';
                $from = $now->copy()->startOfMonth();
                $to   = $now->copy()->endOfMonth();
        }
        $method  = in_array($r->input('method'), ['cash', 'qris'], true) ? $r->input('method') : null;
        $channel = in_array($r->input('channel'), ['online', 'pos', 'pac'], true) ? $r->input('channel') : null;
        $dapil     = $r->filled('dapil_id') ? (int) $r->input('dapil_id') : null;
        $district  = $r->filled('district_id') ? (int) $r->input('district_id') : null;
        $pac       = $r->filled('pac_id') ? (int) $r->input('pac_id') : null;
        $warehouse = $r->filled('warehouse_id') ? (int) $r->input('warehouse_id') : null;
        return compact('preset', 'from', 'to', 'method', 'channel', 'dapil', 'district', 'pac', 'warehouse');
    }

    // ------------------------------------------------------------------
    //  Grafik penjualan per periode + perbandingan periode sebelumnya
    // ------------------------------------------------------------------
    public function series(string $period, ?string $channel = null): array
    {
        [$unit, $count, $title] = match ($period) {
            'weekly'  => ['week', 12, '12 minggu terakhir'],
            'monthly' => ['month', 12, '12 bulan terakhir'],
            'yearly'  => ['year', 5, '5 tahun terakhir'],
            default   => ['day', 14, '14 hari terakhir'],
        };

        $now   = now();
        $first = $this->shift($this->startOf($now, $unit), $unit, -($count - 1));
        $prevFirst = $this->shift($first->copy(), $unit, -$count);
        $end   = $this->endOf($now, $unit);

        // siapkan bucket
        $buckets = [];
        $cursor = $first->copy();
        for ($i = 0; $i < $count; $i++) {
            $buckets[$this->key($cursor, $unit)] = [
                'label'   => $this->label($cursor, $unit),
                'revenue' => 0,
                'tx'      => 0,
                'items'   => 0,
            ];
            $cursor = $this->shift($cursor, $unit, 1);
        }

        $orders = Order::query()
            ->where('payment_status', 'paid')
            ->where('channel', '!=', 'program')
            ->when($channel, fn ($q) => $q->where('channel', $channel))
            ->whereBetween('paid_at', [$prevFirst, $end])
            ->select('id', 'paid_at', 'grand_total')
            ->withSum('items as items_qty', 'qty')
            ->get();

        $prev = ['revenue' => 0, 'tx' => 0, 'items' => 0];
        foreach ($orders as $o) {
            if ($o->paid_at->lt($first)) {
                $prev['revenue'] += $o->grand_total;
                $prev['tx']++;
                $prev['items'] += (int) $o->items_qty;
                continue;
            }
            $k = $this->key($o->paid_at, $unit);
            if (isset($buckets[$k])) {
                $buckets[$k]['revenue'] += $o->grand_total;
                $buckets[$k]['tx']++;
                $buckets[$k]['items'] += (int) $o->items_qty;
            }
        }

        $rows = array_values($buckets);
        $cur = [
            'revenue' => array_sum(array_column($rows, 'revenue')),
            'tx'      => array_sum(array_column($rows, 'tx')),
            'items'   => array_sum(array_column($rows, 'items')),
        ];

        return [
            'period'       => $period,
            'title'        => $title,
            'labels'       => array_column($rows, 'label'),
            'revenue'      => array_column($rows, 'revenue'),
            'transactions' => array_column($rows, 'tx'),
            'items'        => array_column($rows, 'items'),
            'current'      => $cur,
            'previous'     => $prev,
            'change'       => [
                'revenue' => Fmt::pct($cur['revenue'], $prev['revenue']),
                'tx'      => Fmt::pct($cur['tx'], $prev['tx']),
                'items'   => Fmt::pct($cur['items'], $prev['items']),
            ],
        ];
    }

    // ------------------------------------------------------------------
    //  Ringkasan laporan berdasarkan filter
    // ------------------------------------------------------------------
    public function summary(array $f): array
    {
        $orders  = $this->orderQuery($f);
        $revenue = (int) (clone $orders)->sum('grand_total');
        $tx      = (int) (clone $orders)->count();

        $items = $this->itemQuery($f)
            ->selectRaw('oi.product_id, oi.product_name, SUM(oi.qty) as qty, SUM(oi.subtotal) as revenue')
            ->groupBy('oi.product_id', 'oi.product_name')
            ->get();
        $soldQty = (int) $items->sum('qty');
        $soldMap = $items->pluck('qty', 'product_id');

        $leastSold = Product::active()->with('category')->get()
            ->map(function ($p) use ($soldMap) {
                $p->sold_qty = (int) ($soldMap[$p->id] ?? 0);
                return $p;
            })
            ->sortBy('sold_qty')->take(5)->values();

        $categories = $this->itemQuery($f)
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->join('categories as c', 'c.id', '=', 'p.category_id')
            ->selectRaw('c.name as category, SUM(oi.subtotal) as revenue, SUM(oi.qty) as qty')
            ->groupBy('c.id', 'c.name')
            ->orderByDesc('revenue')
            ->get();

        $byChannel = (clone $orders)->selectRaw('orders.channel as channel, COUNT(*) as tx, SUM(orders.grand_total) as revenue')
            ->groupBy('orders.channel')->get()->keyBy('channel');

        return [
            'revenue'      => $revenue,
            'transactions' => $tx,
            'items_sold'   => $soldQty,
            'avg'          => $tx > 0 ? (int) round($revenue / $tx) : 0,
            'by_channel'   => [
                'online' => ['tx' => (int) ($byChannel['online']->tx ?? 0), 'revenue' => (int) ($byChannel['online']->revenue ?? 0)],
                'pos'    => ['tx' => (int) ($byChannel['pos']->tx ?? 0),    'revenue' => (int) ($byChannel['pos']->revenue ?? 0)],
                'pac'    => ['tx' => (int) ($byChannel['pac']->tx ?? 0),    'revenue' => (int) ($byChannel['pac']->revenue ?? 0)],
            ],
            'top_qty'      => $items->sortByDesc('qty')->take(5)->values(),
            'top_revenue'  => $items->sortByDesc('revenue')->take(5)->values(),
            'least_sold'   => $leastSold,
            'categories'   => $categories,
            'by_dapil'     => $this->byRegion($f, 'dapil'),
            'by_district'  => $this->byRegion($f, 'district'),
        ];
    }

    /** Penjualan borongan PAC per dapil / kecamatan. */
    public function byRegion(array $f, string $by)
    {
        $q = $this->orderQuery($f)->where('orders.channel', 'pac')
            ->join('pac_profiles as pp', 'pp.user_id', '=', 'orders.user_id');
        if ($by === 'dapil') {
            return $q->join('dapils as d', 'd.id', '=', 'pp.dapil_id')
                ->selectRaw('d.id, d.name as label, COUNT(*) as tx, SUM(orders.grand_total) as revenue')
                ->groupBy('d.id', 'd.name')->orderByDesc('revenue')->get();
        }
        return $q->join('districts as ds', 'ds.id', '=', 'pp.district_id')
            ->selectRaw('ds.id, ds.name as label, COUNT(*) as tx, SUM(orders.grand_total) as revenue')
            ->groupBy('ds.id', 'ds.name')->orderByDesc('revenue')->get();
    }

    /**
     * Ranking PAC paling aktif.
     * @param string $by total | tx | qty
     */
    public function pacRanking(array $f, string $by = 'total', int $limit = 10)
    {
        $rows = $this->orderQuery($f)->where('orders.channel', 'pac')
            ->selectRaw('orders.user_id, COUNT(*) as tx, SUM(orders.grand_total) as total')
            ->groupBy('orders.user_id')->get()->keyBy('user_id');

        $qty = $this->itemQuery($f)->where('o.channel', 'pac')
            ->selectRaw('o.user_id, SUM(oi.qty) as qty')->groupBy('o.user_id')->pluck('qty', 'user_id');

        $profiles = \App\Models\PacProfile::with(['district', 'dapil'])->whereIn('user_id', $rows->keys())->get()->keyBy('user_id');

        $list = $rows->map(function ($r) use ($qty, $profiles) {
            $p = $profiles[$r->user_id] ?? null;
            return (object) [
                'user_id'     => $r->user_id,
                'pac_name'    => $p?->pac_name ?? '-',
                'coordinator' => $p?->coordinator_name ?? '-',
                'district'    => $p?->district?->name ?? '-',
                'dapil'       => $p?->dapil?->name ?? '-',
                'tx'          => (int) $r->tx,
                'total'       => (int) $r->total,
                'qty'         => (int) ($qty[$r->user_id] ?? 0),
            ];
        });
        $key = in_array($by, ['total', 'tx', 'qty'], true) ? $by : 'total';
        return $list->sortByDesc($key)->take($limit)->values()->each(function ($r, $i) {
            $r->rank = $i + 1;
        });
    }

    /** Performa stokis: pesanan ditangani, selesai, dan rata-rata waktu kirim. */
    public function stokisPerformance(array $f)
    {
        $dist = DistributionOrder::with(['warehouse.user', 'order'])
            ->whereHas('order', fn ($o) => $o->where('payment_status', 'paid')->whereBetween('paid_at', [$f['from'], $f['to']]))
            ->get()->groupBy('warehouse_id');

        return $dist->map(function ($rows) {
            $w = $rows->first()->warehouse;
            $delivered = $rows->where('status', 'delivered');
            $hours = $delivered->filter(fn ($d) => $d->sent_at && $d->delivered_at)
                ->map(fn ($d) => $d->sent_at->diffInMinutes($d->delivered_at) / 60);
            return (object) [
                'warehouse' => $w?->name ?? '-',
                'stokis'    => $w?->user?->name ?? '-',
                'total'     => $rows->count(),
                'delivered' => $delivered->count(),
                'active'    => $rows->whereIn('status', ['pending_confirmation', 'received', 'processing', 'shipping'])->count(),
                'value'     => (int) $rows->sum(fn ($d) => $d->order?->grand_total ?? 0),
                'avg_hours' => $hours->count() ? round($hours->avg(), 1) : null,
            ];
        })->sortByDesc('delivered')->values();
    }

    /** Performa admin: penjualan POS & pesanan borongan yang didistribusikan. */
    public function adminPerformance(array $f)
    {
        $pos = Order::paid()->where('channel', 'pos')->whereBetween('paid_at', [$f['from'], $f['to']])
            ->selectRaw('cashier_id, COUNT(*) as tx, SUM(grand_total) as revenue')->groupBy('cashier_id')->get()->keyBy('cashier_id');
        $sent = DistributionOrder::whereBetween('sent_at', [$f['from'], $f['to']])
            ->selectRaw('sent_by, COUNT(*) as total')->groupBy('sent_by')->pluck('total', 'sent_by');
        $ids = $pos->keys()->merge($sent->keys())->filter()->unique();
        return User::whereIn('id', $ids)->get()->map(fn ($u) => (object) [
            'name'        => $u->name,
            'pos_tx'      => (int) ($pos[$u->id]->tx ?? 0),
            'pos_revenue' => (int) ($pos[$u->id]->revenue ?? 0),
            'dist_sent'   => (int) ($sent[$u->id] ?? 0),
        ])->sortByDesc('pos_revenue')->values();
    }

    /** Daftar pesanan lunas sesuai filter (untuk tabel & ekspor). */
    public function orderRows(array $f)
    {
        return $this->orderQuery($f)
            ->select('orders.*')
            ->with(['paymentMethod', 'customer', 'transaction', 'invoice', 'user.pacProfile.district', 'user.pacProfile.dapil', 'distribution.warehouse'])
            ->withSum('items as items_qty', 'qty')
            ->orderBy('paid_at')
            ->get();
    }

    /** Kartu ringkas dashboard (seluruh waktu). */
    public function dashboardStats(): array
    {
        $paid    = Order::where('payment_status', 'paid')->where('channel', '!=', 'program');
        $revenue = (int) (clone $paid)->sum('grand_total');
        $tx      = (int) (clone $paid)->count();
        $byCh    = (clone $paid)->selectRaw('channel, COUNT(*) as tx, SUM(grand_total) as revenue')->groupBy('channel')->get()->keyBy('channel');
        $items = (int) DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.payment_status', 'paid')
            ->where('o.channel', '!=', 'program')
            ->sum('oi.qty');

        return [
            'revenue'    => $revenue,
            'tx'         => $tx,
            'items'      => $items,
            'customers'  => Customer::count(),
            'pacs'       => User::whereHas('role', fn ($r) => $r->where('name', 'pac'))->count(),
            'avg'        => $tx > 0 ? (int) round($revenue / $tx) : 0,
            'online_tx'  => (int) ($byCh['online']->tx ?? 0),
            'pos_tx'     => (int) ($byCh['pos']->tx ?? 0),
            'pac_tx'     => (int) ($byCh['pac']->tx ?? 0),
            'online_rev' => (int) ($byCh['online']->revenue ?? 0),
            'pos_rev'    => (int) ($byCh['pos']->revenue ?? 0),
            'pac_rev'    => (int) ($byCh['pac']->revenue ?? 0),
        ];
    }

    // ------------------------------------------------------------------
    //  Internal
    // ------------------------------------------------------------------
    protected function applyRegion($q, array $f, string $ordersAlias): void
    {
        $needsPac = !empty($f['dapil']) || !empty($f['district']) || !empty($f['pac']);
        if ($needsPac) {
            $q->join('pac_profiles as pf', 'pf.user_id', '=', $ordersAlias . '.user_id');
            if (!empty($f['dapil']))    { $q->where('pf.dapil_id', $f['dapil']); }
            if (!empty($f['district'])) { $q->where('pf.district_id', $f['district']); }
            if (!empty($f['pac']))      { $q->where($ordersAlias . '.user_id', $f['pac']); }
        }
        if (!empty($f['warehouse'])) {
            $q->join('distribution_orders as dx', 'dx.order_id', '=', $ordersAlias . '.id')
              ->where('dx.warehouse_id', $f['warehouse']);
        }
    }

    protected function orderQuery(array $f)
    {
        $q = Order::query()
            ->where('orders.payment_status', 'paid')
            ->where('orders.channel', '!=', 'program')
            ->whereBetween('orders.paid_at', [$f['from'], $f['to']]);
        if (!empty($f['channel'])) {
            $q->where('orders.channel', $f['channel']);
        }
        if (!empty($f['method'])) {
            $q->whereHas('paymentMethod', fn ($m) => $m->where('code', $f['method']));
        }
        $this->applyRegion($q, $f, 'orders');
        return $q;
    }

    protected function itemQuery(array $f)
    {
        $q = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.payment_status', 'paid')
            ->where('o.channel', '!=', 'program')
            ->whereBetween('o.paid_at', [$f['from'], $f['to']]);
        if (!empty($f['channel'])) {
            $q->where('o.channel', $f['channel']);
        }
        if (!empty($f['method'])) {
            $q->join('payment_methods as pm', 'pm.id', '=', 'o.payment_method_id')
              ->where('pm.code', $f['method']);
        }
        $this->applyRegion($q, $f, 'o');
        return $q;
    }

    protected function startOf(Carbon $d, string $unit): Carbon
    {
        return match ($unit) {
            'week'  => $d->copy()->startOfWeek(),
            'month' => $d->copy()->startOfMonth(),
            'year'  => $d->copy()->startOfYear(),
            default => $d->copy()->startOfDay(),
        };
    }

    protected function endOf(Carbon $d, string $unit): Carbon
    {
        return match ($unit) {
            'week'  => $d->copy()->endOfWeek(),
            'month' => $d->copy()->endOfMonth(),
            'year'  => $d->copy()->endOfYear(),
            default => $d->copy()->endOfDay(),
        };
    }

    protected function shift(Carbon $d, string $unit, int $n): Carbon
    {
        $d = $d->copy();

        return match ($unit) {
            'week'  => $d->addWeeks($n),
            'month' => $d->addMonthsNoOverflow($n),
            'year'  => $d->addYears($n),
            default => $d->addDays($n),
        };
    }

    protected function key(Carbon $d, string $unit): string
    {
        return match ($unit) {
            'week'  => $d->copy()->startOfWeek()->format('Y-m-d'),
            'month' => $d->format('Y-m'),
            'year'  => $d->format('Y'),
            default => $d->format('Y-m-d'),
        };
    }

    protected function label(Carbon $d, string $unit): string
    {
        return match ($unit) {
            'week'  => $d->format('d') . ' ' . self::MONTHS[$d->month - 1],
            'month' => self::MONTHS[$d->month - 1] . ' ' . $d->format('y'),
            'year'  => $d->format('Y'),
            default => $d->format('d') . ' ' . self::MONTHS[$d->month - 1],
        };
    }
}
