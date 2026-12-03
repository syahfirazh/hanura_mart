<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DistributionOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ReportService;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(OrderService $orders, ReportService $reports)
    {
        $orders->expireStale();
        $paid = Order::paid()->where('channel', '!=', 'program');
        $role = fn ($n) => User::whereHas('role', fn ($r) => $r->where('name', $n));

        $waitingApprovalOrders = Order::with(['payment', 'customer', 'user.pacProfile'])
            ->where('payment_status', 'waiting_approval')
            ->latest('id')
            ->take(5)
            ->get();

        $waitingApprovalCount = Order::where('payment_status', 'waiting_approval')->count();

        $stats = [
            'revenue'          => (int) (clone $paid)->sum('grand_total'),
            'tx'               => (clone $paid)->count(),
            'products'         => Product::count(),
            'customers'        => Customer::count(),
            'pacs'             => $role('pac')->count(),
            'stokis'           => $role('stokis')->count(),
            'stokis_pending'   => $role('stokis')->where('is_active', false)->count(),
            'pending'          => Order::where('payment_status', 'pending')->where('channel', '!=', 'program')->count(),
            'waiting_approval' => $waitingApprovalCount,
            'paid_today'       => Order::paid()->where('channel', '!=', 'program')->whereBetween('paid_at', [now()->startOfDay(), now()->endOfDay()])->count(),
            'bulk'             => Order::paid()->where('channel', 'pac')->count(),
            'bulk_unsent'      => Order::paid()->where('channel', 'pac')->where('fulfillment_status', '!=', 'cancelled')
                                    ->whereDoesntHave('distribution', fn ($d) => $d->where('status', '!=', 'cancelled'))->count(),
            'low_stock'        => Product::active()->lowStock()->count(),
            'programs'         => \App\Models\Program::where('status', 'active')->count(),
        ];

        $top = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.payment_status', 'paid')->selectRaw('oi.product_name, SUM(oi.qty) as qty')
            ->groupBy('oi.product_name')->orderByDesc('qty')->take(5)->get();

        $recent = Order::with('paymentMethod', 'invoice')->where('channel', '!=', 'program')->latest('id')->take(8)->get();
        $lowStock = Product::active()->lowStock()->with('category')->orderBy('stock')->take(6)->get();

        return view('admin.dashboard', compact('stats', 'top', 'recent', 'lowStock', 'waitingApprovalOrders'));
    }

    public function sales(\Illuminate\Http\Request $request, ReportService $reports)
    {
        $period = in_array($request->query('period'), ['daily', 'weekly', 'monthly', 'yearly'], true) ? $request->query('period') : 'daily';
        return response()->json($reports->series($period));
    }
}