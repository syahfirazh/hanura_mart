<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

/** Ringkasan stok toko & stok gudang. Penyesuaian memakai ProductController@adjustStock. */
class StockController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $q = Product::with('category')
            ->withSum('warehouseStocks as warehouse_qty', 'qty')
            ->latest('id');

        if ($s = trim((string) $request->query('q'))) {
            $q->where('name', 'like', "%{$s}%");
        }
        if ($request->query('low')) {
            $q->lowStock();
        }

        $movements = StockMovement::with(['product', 'user', 'warehouse'])->latest('id')->take(25)->get();

        return view('admin.stock', [
            'products'  => $q->paginate($perPage)->withQueryString(),
            'movements' => $movements,
        ]);
    }
}