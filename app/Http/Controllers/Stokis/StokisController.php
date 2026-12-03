<?php

namespace App\Http\Controllers\Stokis;

use App\Http\Controllers\Controller;
use App\Models\DistributionOrder;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use App\Services\DistributionService;
use App\Support\Fmt;
use App\Support\Geo;
use Illuminate\Http\Request;

/** Area stokis: hanya melihat/menangani pesanan & stok GUDANG MILIKNYA sendiri. */
class StokisController extends Controller
{
    public function __construct(protected DistributionService $dist)
    {
    }

    protected function warehouse(): Warehouse
    {
        $w = auth()->user()->warehouse;
        abort_unless($w, 403, 'Akun belum terhubung ke gudang.');
        return $w;
    }

    protected function own(DistributionOrder $d): DistributionOrder
    {
        abort_unless($d->warehouse_id === $this->warehouse()->id, 404);
        return $d;
    }

    public function dashboard()
    {
        $w = $this->warehouse();
        $base = DistributionOrder::where('warehouse_id', $w->id);
        $stats = [
            'total'      => (clone $base)->count(),
            'new'        => (clone $base)->where('status', 'pending_confirmation')->count(),
            'received'   => (clone $base)->where('status', 'received')->count(),
            'processing' => (clone $base)->where('status', 'processing')->count(),
            'shipping'   => (clone $base)->where('status', 'shipping')->count(),
            'delivered'  => (clone $base)->where('status', 'delivered')->count(),
        ];
        $recent = DistributionOrder::with(['order.user.pacProfile'])->where('warehouse_id', $w->id)->latest('id')->take(6)->get();
        $stocks = WarehouseStock::with('product')->where('warehouse_id', $w->id)->orderBy('qty')->take(6)->get();
        $activity = \App\Models\DistributionStatusHistory::with('user')
            ->whereIn('distribution_order_id', DistributionOrder::where('warehouse_id', $w->id)->pluck('id'))
            ->latest('id')->take(6)->get();
        return view('stokis.dashboard', compact('w', 'stats', 'recent', 'stocks', 'activity'));
    }

    public function orders(Request $request)
    {
        $w = $this->warehouse();
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = DistributionOrder::with(['order.user.pacProfile.district', 'order.invoice'])
            ->where('warehouse_id', $w->id)
            ->latest('id');

        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('stokis.orders', [
            'dists' => $q->paginate($perPage)->withQueryString(),
        ]);
    }

    public function history(Request $request)
    {
        $w = $this->warehouse();
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $dists = DistributionOrder::with(['order.user.pacProfile', 'proofs'])
            ->where('warehouse_id', $w->id)
            ->whereIn('status', ['delivered', 'cancelled'])
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('stokis.history', compact('dists'));
    }

    public function show(DistributionOrder $distribution)
    {
        $this->own($distribution)->load([
            'order.user.pacProfile.district',
            'order.user.pacProfile.dapil',
            'order.invoice',
            'items',
            'histories.user',
            'proofs',
            'warehouse',
        ]);
        $stocks = WarehouseStock::where('warehouse_id', $distribution->warehouse_id)
            ->whereIn('product_id', $distribution->items->pluck('product_id'))->pluck('qty', 'product_id');
        $prep = app(\App\Services\WarehouseService::class)->remaining($distribution);
        $docs = \App\Models\WarehouseTransaction::where('distribution_order_id', $distribution->id)->latest('id')->get();
        $pac = $distribution->order->user?->pacProfile;
        $wa = $pac ? 'https://wa.me/' . Fmt::normalizePhone($pac->phone) . '?text=' . rawurlencode('Halo, kami dari gudang ' . $distribution->warehouse->name . ' terkait pesanan borongan ' . $distribution->order->invoice_no . '.') : null;

        return view('stokis.show', [
            'd'      => $distribution,
            'pac'    => $pac,
            'stocks' => $stocks,
            'prep'   => $prep,
            'docs'   => $docs,
            'waLink' => $wa,
            'embed'  => $pac ? Geo::embed($pac->latitude, $pac->longitude, $pac->address) : null,
        ]);
    }

    public function advance(Request $request, DistributionOrder $distribution)
    {
        $this->own($distribution);
        $request->validate([
            'proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'note'  => ['nullable', 'string', 'max:250'],
        ], ['proof.image' => 'Bukti harus berupa foto (JPG/PNG/WEBP).', 'proof.max' => 'Ukuran foto maksimal 5 MB.']);

        try {
            $d = $this->dist->advance($distribution, $request->user(), $request->file('proof'), $request->input('note'));
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = match ($d->status) {
            'received'   => 'Stokis Konfirmasi & Menyiapkan Barang',
            'processing' => 'Stokis Menyiapkan Barang',
            'shipping'   => 'Stokis Dalam Perjalanan',
            'delivered'  => 'Kiriman Selesai',
            default      => $d->status_label,
        };

        return back()->with('success', 'Status distribusi diperbarui: ' . $label . '.');
    }

    public function profile()
    {
        $w = $this->warehouse()->load('district', 'dapil');
        return view('stokis.profile', ['w' => $w, 'sp' => auth()->user()->stokisProfile]);
    }

    public function updateProfile(Request $request)
    {
        $request->merge(['phone' => preg_replace('/[\s\-]+/', '', (string) $request->input('phone'))]);
        $d = $request->validate([
            'name'      => ['required', 'string', 'min:3', 'max:120'],
            'phone'     => ['required', 'regex:' . Fmt::PHONE_REGEX],
            'address'   => ['required', 'string', 'min:10', 'max:500'],
            'maps_url'  => ['nullable', 'url', 'max:500'],
            'latitude'  => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], ['phone.regex' => 'Format nomor telepon tidak valid.']);

        [$lat, $lng] = [$d['latitude'] ?? null, $d['longitude'] ?? null];
        if ($lat === null || $lng === null) {
            [$lat, $lng] = Geo::parseUrl($d['maps_url'] ?? null);
        }

        $this->warehouse()->update([
            'name'      => $d['name'],
            'phone'     => Fmt::normalizePhone($d['phone']),
            'address'   => $d['address'],
            'maps_url'  => $d['maps_url'] ?? null,
            'latitude'  => $lat,
            'longitude' => $lng,
        ]);

        auth()->user()->stokisProfile?->update(['phone' => Fmt::normalizePhone($d['phone'])]);
        return back()->with('success', 'Profil gudang diperbarui.');
    }
}