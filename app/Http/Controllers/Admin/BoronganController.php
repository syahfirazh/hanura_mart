<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dapil;
use App\Models\DistributionOrder;
use App\Models\District;
use App\Models\Order;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\DistributionService;
use Illuminate\Http\Request;

/** Admin: invoice PAC -> kirim ke stokis -> pantau status & bukti. */
class BoronganController extends Controller
{
    public function __construct(protected DistributionService $dist)
    {
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = Order::paid()->where('channel', 'pac')
            ->with(['user.pacProfile.district', 'user.pacProfile.dapil', 'distribution.warehouse', 'invoice'])
            ->withSum('items as items_qty', 'qty')
            ->latest('id');

        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('order_number', 'like', "%{$s}%")
                ->orWhereHas('invoice', fn ($i) => $i->where('invoice_number', 'like', "%{$s}%"))
                ->orWhereHas('user.pacProfile', fn ($p) => $p->where('pac_name', 'like', "%{$s}%")->orWhere('coordinator_name', 'like', "%{$s}%")));
        }
        if ($d = $request->query('dapil_id')) {
            $q->whereHas('user.pacProfile', fn ($p) => $p->where('dapil_id', $d));
        }
        if ($k = $request->query('district_id')) {
            $q->whereHas('user.pacProfile', fn ($p) => $p->where('district_id', $k));
        }
        if ($st = $request->query('status')) {
            if ($st === 'unsent') {
                $q->where(fn ($w) => $w->whereDoesntHave('distribution')->orWhereHas('distribution', fn ($d) => $d->where('status', 'cancelled')));
            } else {
                $q->whereHas('distribution', fn ($d) => $d->where('status', $st));
            }
        }

        return view('admin.borongan.index', [
            'orders'    => $q->paginate($perPage)->withQueryString(),
            'dapils'    => Dapil::orderBy('number')->get(),
            'districts' => District::orderBy('name')->get(),
        ]);
    }

    public function show(Order $order)
    {
        abort_unless($order->channel === 'pac', 404);
        $order->load(['items', 'user.pacProfile.district', 'user.pacProfile.dapil', 'invoice', 'wargaImport',
            'distribution.warehouse', 'distribution.histories.user', 'distribution.proofs.user']);
        $dapilId = $order->user?->pacProfile?->dapil_id;
        $warehouses = Warehouse::with(['user', 'district', 'dapil'])->whereHas('user', fn ($u) => $u->where('is_active', true))->get()
            ->sortBy(fn ($w) => ($w->dapil_id === $dapilId ? '0' : '1') . $w->name)->values();
        // Kecukupan stok per gudang untuk item pesanan
        $stocks = WarehouseStock::whereIn('warehouse_id', $warehouses->pluck('id'))
            ->whereIn('product_id', $order->items->pluck('product_id'))->get()
            ->groupBy('warehouse_id')->map(fn ($g) => $g->pluck('qty', 'product_id'));

        return view('admin.borongan.show', compact('order', 'warehouses', 'stocks', 'dapilId'));
    }

    public function send(Request $request, Order $order)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'note'         => ['nullable', 'string', 'max:300'],
        ], ['warehouse_id.required' => 'Pilih stokis tujuan.']);
        try {
            $this->dist->send($order, Warehouse::with('user')->findOrFail($data['warehouse_id']), $request->user(), $data['note'] ?? null);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Invoice berhasil dikirim ke stokis. Menunggu konfirmasi stokis.');
    }

    public function cancel(Request $request, DistributionOrder $distribution)
    {
        try {
            $this->dist->cancel($distribution, $request->input('note'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Distribusi dibatalkan. Anda dapat mengirim ulang ke stokis lain.');
    }
}