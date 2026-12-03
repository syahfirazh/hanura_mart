<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Program;
use Illuminate\Support\Facades\DB;

/**
 * Laporan penjualan per Program (event). Seluruh angka dihitung dari pesanan
 * berstatus LUNAS dengan program_id terkait. Hanya ringkasan angka & tabel (tanpa grafik).
 */
class ProgramReportService
{
    public function summary(Program $p): array
    {
        $base = fn () => Order::query()->where('program_id', $p->id);
        $paid = fn () => $base()->where('payment_status', 'paid');

        $revenue = (int) $paid()->sum('grand_total');
        $tx = (int) $paid()->count();

        $items = DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.program_id', $p->id)->where('o.payment_status', 'paid')
            ->selectRaw('oi.program_item_id, oi.product_name, oi.unit, SUM(oi.qty) as qty, SUM(oi.subtotal) as revenue, SUM(oi.discount_total) as discount')
            ->groupBy('oi.program_item_id', 'oi.product_name', 'oi.unit')
            ->orderByDesc('qty')->get();

        $methods = $paid()->join('payment_methods as pm', 'pm.id', '=', 'orders.payment_method_id')
            ->selectRaw('pm.code as code, pm.name as name, COUNT(*) as tx, SUM(orders.grand_total) as revenue')
            ->groupBy('pm.code', 'pm.name')->get()->keyBy('code');

        $cashiers = $paid()->leftJoin('users as u', 'u.id', '=', 'orders.cashier_id')
            ->selectRaw('u.name as name, COUNT(*) as tx, SUM(orders.grand_total) as revenue')
            ->groupBy('u.id', 'u.name')->orderByDesc('revenue')->get();

        $promoRows = \App\Models\ProgramPromo::with('item')->where('program_id', $p->id)->orderByDesc('is_active')->get();
        $byProduct = $items->keyBy('program_item_id');
        $promos = $promoRows->map(fn ($r) => (object) [
            'product'   => $r->item?->name ?? '-',
            'label'     => $r->value_label,
            'is_active' => $r->is_active,
            'note'      => $r->note,
            'price'     => (int) ($r->item?->price ?? 0),
            'promo_price' => (int) $r->applyTo((int) ($r->item?->price ?? 0)),
            'qty'       => (int) ($byProduct[$r->program_item_id]->qty ?? 0),
            'discount'  => (int) ($byProduct[$r->program_item_id]->discount ?? 0),
        ]);

        $stock = \App\Models\ProgramItem::withTrashed()->where('program_id', $p->id)->orderBy('name')->get()->map(fn ($i) => (object) [
            'name' => $i->name, 'unit' => $i->unit, 'price' => (int) $i->price, 'brought' => (int) $i->brought,
            'sold' => (int) ($byProduct[$i->id]->qty ?? 0), 'left' => (int) $i->stock, 'active' => $i->is_active && !$i->trashed(),
        ]);

        $times = $paid()->selectRaw('MIN(paid_at) as first_at, MAX(paid_at) as last_at')->first();

        return [
            'revenue'     => $revenue,
            'transactions' => $tx,
            'items_sold'  => (int) $items->sum('qty'),
            'product_kinds' => $items->count(),
            'avg'         => $tx > 0 ? (int) round($revenue / $tx) : 0,
            'discount'    => (int) $items->sum('discount'),
            'cash'        => ['tx' => (int) ($methods['cash']->tx ?? 0), 'revenue' => (int) ($methods['cash']->revenue ?? 0)],
            'qris'        => ['tx' => (int) ($methods['qris']->tx ?? 0), 'revenue' => (int) ($methods['qris']->revenue ?? 0)],
            'pending'     => (int) $base()->where('payment_status', 'pending')->count(),
            'failed'      => (int) $base()->whereIn('payment_status', ['failed', 'expired', 'cancelled', 'refunded'])->count(),
            'products'    => $items,
            'promos'      => $promos,
            'stock'       => $stock,
            'cashiers'    => $cashiers,
            'first_at'    => $times?->first_at ? \Carbon\Carbon::parse($times->first_at) : null,
            'last_at'     => $times?->last_at ? \Carbon\Carbon::parse($times->last_at) : null,
        ];
    }

    /** Daftar transaksi lunas program (dipaginasi). */
    public function orders(Program $p, int $perPage = 15)
    {
        return Order::with(['paymentMethod', 'cashier', 'invoice'])->withSum('items as items_qty', 'qty')
            ->where('program_id', $p->id)->where('payment_status', 'paid')->latest('paid_at')->paginate($perPage);
    }

    /** Total pendapatan / transaksi / qty per program untuk daftar (satu query per metrik). */
    public function totalsFor($programIds): array
    {
        $ids = collect($programIds)->all();
        $rev = Order::query()->whereIn('program_id', $ids)->where('payment_status', 'paid')
            ->selectRaw('program_id, COUNT(*) as tx, SUM(grand_total) as revenue')->groupBy('program_id')->get()->keyBy('program_id');
        $qty = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->whereIn('o.program_id', $ids)->where('o.payment_status', 'paid')
            ->selectRaw('o.program_id, SUM(oi.qty) as qty')->groupBy('o.program_id')->pluck('qty', 'program_id');
        $out = [];
        foreach ($ids as $id) {
            $out[$id] = ['tx' => (int) ($rev[$id]->tx ?? 0), 'revenue' => (int) ($rev[$id]->revenue ?? 0), 'qty' => (int) ($qty[$id] ?? 0)];
        }
        return $out;
    }
}
