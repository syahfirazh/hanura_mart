<?php

namespace App\Http\Controllers\Pac;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Warga;
use App\Support\Fmt;
use App\Support\Geo;
use Illuminate\Http\Request;

/** Area PAC: dashboard, profil koordinator, riwayat transaksi. */
class PacController extends Controller
{
    public function dashboard()
    {
        $u = auth()->user()->load('pacProfile.district', 'pacProfile.dapil');
        $paid = Order::where('user_id', $u->id)->paid();
        $stats = [
            'tx'      => (clone $paid)->count(),
            'total'   => (int) (clone $paid)->sum('grand_total'),
            'pending' => Order::where('user_id', $u->id)->where('payment_status', 'pending')->count(),
            'warga'   => Warga::where('pac_user_id', $u->id)->count(),
        ];
        $recent = Order::with(['distribution', 'invoice'])->where('user_id', $u->id)->latest('id')->take(6)->get();
        return view('pac.dashboard', ['pac' => $u->pacProfile, 'stats' => $stats, 'recent' => $recent]);
    }

    public function orders(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = Order::with(['distribution.warehouse', 'invoice'])
            ->withSum('items as items_qty', 'qty')
            ->where('user_id', auth()->id())
            ->latest('id');

        if ($s = $request->query('status')) {
            $q->where('payment_status', $s);
        }

        return view('pac.orders', [
            'orders' => $q->paginate($perPage)->withQueryString(),
        ]);
    }

    public function show(Order $order)
    {
        abort_unless($order->user_id === auth()->id(), 404);
        $order->load(['items', 'distribution.warehouse', 'distribution.histories.user', 'invoice', 'wargaImport']);
        return view('pac.order-show', compact('order'));
    }

    public function profile()
    {
        $pac = auth()->user()->load('pacProfile.district.dapil')->pacProfile;
        return view('pac.profile', compact('pac'));
    }

    public function updateProfile(Request $request)
    {
        $request->merge(['phone' => preg_replace('/[\s\-]+/', '', (string) $request->input('phone'))]);
        $d = $request->validate([
            'coordinator_name' => ['required', 'string', 'min:3', 'max:120'],
            'phone'            => ['required', 'regex:' . Fmt::PHONE_REGEX],
            'address'          => ['required', 'string', 'min:10', 'max:500'],
            'maps_url'         => ['nullable', 'url', 'max:500'],
            'latitude'         => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'        => ['nullable', 'numeric', 'between:-180,180'],
            'wa_consent'       => ['nullable', 'boolean'],
        ], ['phone.regex' => 'Format nomor WhatsApp tidak valid.']);
        [$lat, $lng] = [$d['latitude'] ?? null, $d['longitude'] ?? null];
        if ($lat === null || $lng === null) {
            [$lat, $lng] = Geo::parseUrl($d['maps_url'] ?? null);
        }
        $pac = auth()->user()->pacProfile;
        $pac->update([
            'coordinator_name' => $d['coordinator_name'],
            'phone'            => Fmt::normalizePhone($d['phone']),
            'address'          => $d['address'],
            'maps_url'         => $d['maps_url'] ?? null,
            'latitude'         => $lat,
            'longitude'        => $lng,
            'wa_consent'       => $request->boolean('wa_consent'),
        ]);
        auth()->user()->update(['name' => $d['coordinator_name'], 'phone' => Fmt::normalizePhone($d['phone'])]);
        return back()->with('success', 'Profil koordinator diperbarui.');
    }
}