<?php

namespace App\Http\Controllers\Stokis;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DistributionOrder;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Models\WarehouseTransaction;
use App\Services\WarehouseService;
use Illuminate\Http\Request;

/** Kasir Gudang + riwayat dokumen gudang. Selalu dibatasi ke gudang milik stokis yang login. */
class WarehouseController extends Controller
{
    public function __construct(protected WarehouseService $svc)
    {
    }

    protected function warehouse(): Warehouse
    {
        $w = auth()->user()->warehouse;
        abort_unless($w, 403, 'Akun belum terhubung ke gudang.');
        return $w;
    }

    protected function pulledDpcNumbers(int $warehouseId)
    {
        return WarehouseTransaction::where('warehouse_id', $warehouseId)
            ->where('type', 'in')
            ->where('number', 'like', 'GD-IN-%')
            ->whereNotNull('source_note')
            ->pluck('source_note');
    }

    protected function pendingDpcShipments(int $warehouseId)
    {
        $pulledNumbers = $this->pulledDpcNumbers($warehouseId);

        return WarehouseTransaction::with(['user', 'items'])
            ->where('warehouse_id', $warehouseId)
            ->where('type', 'in')
            ->where('number', 'like', 'INV-DPC-%')
            ->latest('id')
            ->take(25)
            ->get()
            ->reject(fn ($tx) => $pulledNumbers->contains(fn ($src) => str_contains((string) $src, $tx->number)))
            ->values();
    }

    public function kasir(Request $request)
    {
        $w = $this->warehouse()->load('district', 'dapil');
        $stocks = WarehouseStock::where('warehouse_id', $w->id)->pluck('qty', 'product_id');

        $products = Product::active()->orderBy('name')->get()->map(fn ($p) => [
            'id'          => $p->id,
            'name'        => $p->name,
            'sku'         => $p->sku,
            'barcode'     => $p->barcode,
            'unit'        => $p->unit,
            'image'       => $p->image_url,
            'category_id' => $p->category_id,
            'stock'       => (int) ($stocks[$p->id] ?? 0),
        ])->values();

        $orders = DistributionOrder::with(['items', 'order.user.pacProfile', 'order.invoice'])
            ->where('warehouse_id', $w->id)->whereIn('status', ['received', 'processing'])->latest('id')->get()
            ->map(function ($d) {
                $rem = $this->svc->remaining($d);
                return [
                    'id'          => $d->id,
                    'invoice'     => $d->order->invoice_no,
                    'status'      => $d->status_label,
                    'pac_user_id' => $d->order->user_id,
                    'pac_name'    => $d->order->user?->pacProfile?->pac_name,
                    'items'       => collect($rem)->map(fn ($r, $pid) => ['id' => $pid] + $r)->values()->all(),
                    'done'        => collect($rem)->every(fn ($r) => $r['remaining'] === 0),
                ];
            })->values();

        $pacs = User::whereHas('role', fn ($r) => $r->where('name', 'pac'))->where('is_active', true)->with('pacProfile.district', 'pacProfile.dapil')->get()
            ->map(fn ($u) => [
                'id'          => $u->id,
                'name'        => $u->pacProfile?->pac_name ?? $u->name,
                'coordinator' => $u->pacProfile?->coordinator_name,
                'district'    => $u->pacProfile?->district?->name,
                'dapil'       => $u->pacProfile?->dapil?->name,
                'same'        => $u->pacProfile?->dapil_id === $w->dapil_id,
            ])->sortBy([['same', 'desc'], ['name', 'asc']])->values();

        $pendingShipments = $this->pendingDpcShipments($w->id);

        $dpcShipmentsForPull = $pendingShipments->map(fn ($tx) => [
            'id'          => $tx->id,
            'number'      => $tx->number,
            'created_at'  => $tx->created_at?->format('d/m/Y H:i'),
            'source_note' => $tx->source_note ?: ('Kiriman DPC (' . $tx->number . ')'),
            'note'        => $tx->note,
            'total_qty'   => (int) $tx->total_qty,
            'items'       => $tx->items->map(fn ($it) => [
                'id'  => (int) $it->product_id,
                'qty' => (int) $it->qty,
            ])->values()->all(),
        ])->values();

        return view('stokis.gudang.kasir', [
            'w'                   => $w,
            'products'            => $products,
            'categories'          => Category::orderBy('name')->get(['id', 'name']),
            'orders'              => $orders,
            'pacs'                => $pacs,
            'preOrder'            => (int) $request->query('order', 0),
            'dpcShipments'        => $pendingShipments->take(5)->values(),
            'dpcShipmentsForPull' => $dpcShipmentsForPull,
        ]);
    }

    public function store(Request $request)
    {
        $w = $this->warehouse();
        $data = $request->validate([
            'mode'                  => ['required', 'in:in,out'],
            'items'                 => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id'            => ['required', 'integer'],
            'items.*.qty'           => ['required', 'integer', 'min:1', 'max:1000000'],
            'destination_type'      => ['nullable', 'in:pac'],
            'pac_user_id'           => ['nullable', 'integer'],
            'distribution_order_id' => ['nullable', 'integer'],
            'dpc_shipment_id'       => ['nullable', 'integer'],
            'note'                  => ['nullable', 'string', 'max:500'],
            'source_note'           => ['nullable', 'string', 'max:150'],
        ], ['items.required' => 'Tambahkan minimal satu barang.']);

        $data['destination_type'] = $data['mode'] === 'out' ? 'pac' : null;
        if ($data['mode'] !== 'in') {
            $data['dpc_shipment_id'] = null;
        }

        try {
            $tx = $this->svc->issue($w, $request->user(), $data);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $redirectUrl = $tx->distribution_order_id
            ? route('stokis.orders.show', $tx->distribution_order_id)
            : route('stokis.orders');

        return response()->json([
            'message'      => $tx->type_label . ' ' . $tx->number . ' tersimpan.',
            'number'       => $tx->number,
            'redirect_url' => $redirectUrl,
            'print_url'    => route('stokis.gudang.doc', $tx),
        ]);
    }

    public function history(Request $request)
    {
        $w = $this->warehouse();
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = WarehouseTransaction::with(['pac.pacProfile', 'distribution.order.invoice', 'user'])
            ->withCount('items')
            ->where('warehouse_id', $w->id)
            ->latest('id');

        if (in_array($request->query('type'), ['in', 'out'], true)) {
            $q->where('type', $request->query('type'));
        }
        if ($request->query('dest') === 'pac') {
            $q->where('destination_type', 'pac');
        }
        if ($request->query('from_dpc') === '1') {
            $q->where('type', 'in')->where('number', 'like', 'INV-DPC-%');
        }
        if ($t = trim((string) $request->query('q'))) {
            $q->where(fn ($x) => $x->where('number', 'like', "%{$t}%")
                ->orWhereHas('pac.pacProfile', fn ($p) => $p->where('pac_name', 'like', "%{$t}%")));
        }
        if ($f = $request->query('from')) {
            $q->whereDate('created_at', '>=', $f);
        }
        if ($to = $request->query('to')) {
            $q->whereDate('created_at', '<=', $to);
        }

        return view('stokis.gudang.riwayat', [
            'docs'         => $q->paginate($perPage)->withQueryString(),
            'dpcShipments' => $this->pendingDpcShipments($w->id)->take(5)->values(),
        ]);
    }
}