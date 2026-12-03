<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseTransaction;
use App\Models\WarehouseTransactionItem;
use App\Services\WarehouseDocPdf;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Verifikasi, pengelolaan akun stokis/gudang, & pengiriman barang dari DPC ke Stokis. */
class StokisController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = User::whereHas('role', fn ($r) => $r->where('name', 'stokis'))
            ->with(['stokisProfile', 'warehouse.district', 'warehouse.dapil'])
            ->latest('id');

        if ($request->query('status') === 'pending') {
            $q->where('is_active', false);
        }

        $stokis = $q->paginate($perPage)->withQueryString();
        $active = \App\Models\DistributionOrder::whereIn('status', ['pending_confirmation', 'received', 'processing', 'shipping'])
            ->selectRaw('warehouse_id, COUNT(*) as c')->groupBy('warehouse_id')->pluck('c', 'warehouse_id');

        return view('admin.stokis.index', compact('stokis', 'active'));
    }

    public function show(User $user)
    {
        abort_unless($user->isStokis(), 404);
        $user->load(['stokisProfile', 'warehouse.district', 'warehouse.dapil', 'warehouse.stocks.product']);
        $docs = $user->warehouse
            ? WarehouseTransaction::with('pac.pacProfile')->where('warehouse_id', $user->warehouse->id)->latest('id')->take(10)->get()
            : collect();

        return view('admin.stokis.show', ['stokis' => $user, 'w' => $user->warehouse, 'docs' => $docs]);
    }

    public function verify(Request $request, User $user)
    {
        abort_unless($user->isStokis(), 404);
        $activate = !$user->is_active;
        $user->update(['is_active' => $activate]);
        if ($activate) {
            $user->stokisProfile?->update(['verified_at' => now(), 'verified_by' => $request->user()->id]);
        }
        Audit::record('STOKIS_VERIFY', "Akun stokis {$user->name} " . ($activate ? 'diverifikasi & diaktifkan' : 'dinonaktifkan'), 'user', $user->id);

        return back()->with('success', $activate ? 'Akun stokis diverifikasi dan aktif.' : 'Akun stokis dinonaktifkan.');
    }

    public function shipForm(Request $request)
    {
        $warehouses = Warehouse::with(['user', 'district', 'dapil'])->orderBy('name')->get();
        $products = Product::active()->with('category')->orderBy('name')->get();
        $recentShipments = WarehouseTransaction::with(['warehouse', 'user', 'items'])
            ->where('type', 'in')
            ->where('number', 'like', 'INV-DPC-%')
            ->latest('id')
            ->take(15)
            ->get();

        return view('admin.stokis.ship', [
            'warehouses'        => $warehouses,
            'products'          => $products,
            'recentShipments'   => $recentShipments,
            'selectedWarehouse' => (int) $request->query('warehouse_id', 0),
        ]);
    }

    /**
     * Mengirim barang dari DPC ke Stokis tanpa pembayaran & menerbitkan nomor invoice INV-DPC-...
     * Stok gudang stokis bertambah saat kasir stokis menarik/memasukkan kiriman DPC di Kasir Gudang.
     */
    public function shipStore(Request $request)
    {
        $data = $request->validate([
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'note'         => ['nullable', 'string', 'max:500'],
            'items'        => ['required', 'array', 'min:1'],
            'items.*.id'   => ['nullable', 'integer', 'exists:products,id'],
            'items.*.qty'  => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], [
            'warehouse_id.required' => 'Pilih stokis/gudang tujuan pengiriman.',
            'items.required'        => 'Tambahkan minimal satu barang yang dikirim ke stokis.',
        ]);

        $qtyMap = [];
        foreach ($data['items'] as $row) {
            $pid = (int) ($row['id'] ?? 0);
            $q = (int) ($row['qty'] ?? 0);
            if ($pid > 0 && $q > 0) {
                $qtyMap[$pid] = ($qtyMap[$pid] ?? 0) + $q;
            }
        }

        if (empty($qtyMap)) {
            return back()->withInput()->with('error', 'Isi minimal satu barang dengan jumlah lebih dari 0.');
        }

        ksort($qtyMap);

        try {
            $tx = DB::transaction(function () use ($request, $data, $qtyMap) {
                $warehouse = Warehouse::lockForUpdate()->findOrFail((int) $data['warehouse_id']);
                $products = Product::withTrashed()->whereIn('id', array_keys($qtyMap))->orderBy('id')->get()->keyBy('id');

                $invoiceNumber = $this->generateDpcInvoiceNumber();
                $sourceLabel = 'Kiriman DPC (' . $invoiceNumber . ')';

                $tx = WarehouseTransaction::create([
                    'number'           => $invoiceNumber,
                    'warehouse_id'     => $warehouse->id,
                    'user_id'          => $request->user()->id,
                    'type'             => 'in',
                    'destination_type' => null,
                    'pac_user_id'      => null,
                    'source_note'      => $sourceLabel,
                    'note'             => isset($data['note']) ? Str::limit(trim((string) $data['note']), 500, '') : 'Pengiriman dari DPC ke Stokis (tanpa pembayaran, siap ditarik ke stok gudang stokis).',
                    'total_qty'        => array_sum($qtyMap),
                ]);

                foreach ($qtyMap as $pid => $q) {
                    $p = $products[$pid];
                    WarehouseTransactionItem::create([
                        'warehouse_transaction_id' => $tx->id,
                        'product_id'               => $p->id,
                        'product_name'             => $p->name,
                        'unit'                     => $p->unit,
                        'qty'                      => $q,
                    ]);
                }

                Audit::record(
                    'DPC_TO_STOKIS_SHIP',
                    "Pengiriman DPC ke {$warehouse->name} terbit invoice {$invoiceNumber} ({$tx->total_qty} item, tanpa pembayaran).",
                    'warehouse_tx',
                    $tx->id
                );

                return $tx;
            });
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.stokis.ship', ['warehouse_id' => $tx->warehouse_id])
            ->with('success', "Pengiriman ke stokis berhasil. Invoice {$tx->number} telah diterbitkan (tanpa pembayaran) dan siap ditarik di Kasir Gudang Stokis.");
    }

    public function invoice(WarehouseTransaction $transaction, WarehouseDocPdf $docPdf)
    {
        abort_unless($transaction->type === 'in', 404);
        $pdf = $docPdf->pdf($transaction);

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $transaction->number . '.pdf"',
        ]);
    }

    protected function generateDpcInvoiceNumber(): string
    {
        do {
            $num = 'INV-DPC-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));
        } while (WarehouseTransaction::where('number', $num)->exists());

        return $num;
    }
}