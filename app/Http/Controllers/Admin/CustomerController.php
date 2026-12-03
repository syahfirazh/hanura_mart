<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConsentRecord;
use App\Models\Customer;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Pelanggan umum. NIK hanya tampil tersamar (4 digit terakhir). */
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = Customer::withCount(['orders as paid_orders' => fn ($o) => $o->where('payment_status', 'paid')])
            ->withSum(['orders as paid_total' => fn ($o) => $o->where('payment_status', 'paid')], 'grand_total')
            ->latest('id');

        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }
        if ($request->query('consent') === '1') {
            $q->where('wa_consent', true);
        }

        return view('admin.customers', [
            'customers' => $q->paginate($perPage)->withQueryString(),
        ]);
    }

    public function revokeConsent(Request $request, Customer $customer)
    {
        $customer->update(['wa_consent' => false, 'wa_consent_at' => null]);
        ConsentRecord::create([
            'customer_id'  => $customer->id,
            'channel'      => 'whatsapp',
            'granted'      => false,
            'consent_text' => 'Persetujuan dicabut oleh admin atas permintaan pelanggan (opt-out).',
            'ip_address'   => $request->ip(),
        ]);
        Audit::record('CONSENT_REVOKE', "Opt-out promosi {$customer->name}.", 'customer', $customer->id);

        return back()->with('success', 'Persetujuan promosi dicabut. Pelanggan tidak akan menerima pesan promo.');
    }
}