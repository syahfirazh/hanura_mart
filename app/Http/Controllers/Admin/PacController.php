<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dapil;
use App\Models\District;
use App\Models\Order;
use App\Models\User;
use App\Models\Warga;
use App\Support\Audit;
use Illuminate\Http\Request;

/** Manajemen akun & data PAC. */
class PacController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = User::whereHas('role', fn ($r) => $r->where('name', 'pac'))
            ->with('pacProfile.district', 'pacProfile.dapil')
            ->withCount(['orders as paid_orders' => fn ($o) => $o->where('payment_status', 'paid')])
            ->withSum(['orders as paid_total' => fn ($o) => $o->where('payment_status', 'paid')], 'grand_total')
            ->latest('id');

        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")
                ->orWhereHas('pacProfile', fn ($p) => $p->where('pac_name', 'like', "%{$s}%")));
        }
        if ($d = $request->query('dapil_id')) {
            $q->whereHas('pacProfile', fn ($p) => $p->where('dapil_id', $d));
        }
        if ($k = $request->query('district_id')) {
            $q->whereHas('pacProfile', fn ($p) => $p->where('district_id', $k));
        }

        $wargaCounts = Warga::selectRaw('pac_user_id, COUNT(*) as c')->groupBy('pac_user_id')->pluck('c', 'pac_user_id');

        return view('admin.pacs.index', [
            'pacs'        => $q->paginate($perPage)->withQueryString(),
            'wargaCounts' => $wargaCounts,
            'dapils'      => Dapil::orderBy('number')->get(),
            'districts'   => District::orderBy('name')->get(),
        ]);
    }

    public function show(User $user)
    {
        abort_unless($user->isPac(), 404);
        $user->load('pacProfile.district', 'pacProfile.dapil');
        $orders = Order::with(['distribution.warehouse', 'invoice'])->where('user_id', $user->id)->latest('id')->take(15)->get();

        return view('admin.pacs.show', ['pac' => $user, 'orders' => $orders, 'wargaCount' => Warga::where('pac_user_id', $user->id)->count()]);
    }

    public function toggle(User $user)
    {
        abort_unless($user->isPac(), 404);
        $user->update(['is_active' => !$user->is_active]);
        Audit::record('PAC_TOGGLE', "Akun PAC {$user->name} " . ($user->is_active ? 'diaktifkan' : 'dinonaktifkan'), 'user', $user->id);

        return back()->with('success', 'Status akun PAC diperbarui.');
    }
}