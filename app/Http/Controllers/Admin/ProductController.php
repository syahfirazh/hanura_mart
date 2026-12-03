<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $audience = in_array($request->query('audience'), ['pac', 'general'], true)
            ? $request->query('audience')
            : 'all';

        $query = Product::with('category')->latest('id');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%"));
        }
        if ($cat = $request->query('category')) {
            $query->where('category_id', $cat);
        }
        match ($audience) {
            'pac'     => $query->where('sell_pac', true),
            'general' => $query->where('sell_pac', false),
            default   => null,
        };
        match ($request->query('stock')) {
            'low'   => $query->where('stock', '>', 0)->whereColumn('stock', '<=', 'min_stock'),
            'out'   => $query->where('stock', 0),
            'ok'    => $query->whereColumn('stock', '>', 'min_stock'),
            default => null,
        };
        match ($request->query('status')) {
            'active'   => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default    => null,
        };

        return view('admin.products.index', [
            'products'     => $query->paginate($perPage)->withQueryString(),
            'categories'   => Category::orderBy('name')->get(),
            'lowCount'     => Product::active()->lowStock()->count(),
            'pacCount'     => Product::where('sell_pac', true)->count(),
            'generalCount' => Product::where('sell_pac', false)->count(),
            'audience'     => $audience,
        ]);
    }

    public function create(Request $request)
    {
        $isPac = $request->boolean('pac');

        return view('admin.products.form', [
            'product'    => new Product([
                'unit'         => 'pcs',
                'min_stock'    => 10,
                'is_active'    => true,
                'sell_online'  => !$isPac,
                'sell_offline' => !$isPac,
                'sell_pac'     => $isPac,
            ]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $sellPac = $request->boolean('sell_pac');
        $this->ensurePacPhoto($request, $sellPac, null);

        $product = DB::transaction(function () use ($request, $data, $sellPac) {
            $stock = (int) $data['stock'];
            $product = Product::create([
                'category_id'    => $data['category_id'],
                'sku'            => ($data['sku'] ?? null) ?: null,
                'name'           => $data['name'],
                'slug'           => $this->uniqueSlug($data['name']),
                'description'    => $data['description'] ?? null,
                'unit'           => $data['unit'],
                'price'          => $data['price'],
                'discount_price' => $data['discount_price'] ?? null,
                'stock'          => 0,
                'min_stock'      => $data['min_stock'],
                'is_active'      => $request->boolean('is_active'),
                'is_featured'    => $request->boolean('is_featured'),
                'sell_online'    => $sellPac ? false : $request->boolean('sell_online'),
                'sell_offline'   => $request->boolean('sell_offline'),
                'sell_pac'       => $sellPac,
                'barcode'        => ($data['barcode'] ?? null) ?: null,
                'image'          => $request->hasFile('image') ? $this->storeImage($request->file('image')) : null,
            ]);

            if (!$product->sku) {
                $product->update(['sku' => 'HN-' . str_pad((string) $product->id, 4, '0', STR_PAD_LEFT)]);
            }
            if ($stock > 0) {
                StockService::move($product, $stock, 'initial', 'Stok awal produk');
            }

            return $product;
        });

        Audit::record('PRODUCT_CREATE', "Produk {$product->name} ditambahkan.", 'product', $product->id);

        return redirect()->route('admin.products.index')->with('success', "Produk \"{$product->name}\" berhasil ditambahkan.");
    }

    public function show(Product $product)
    {
        $product->load(['category', 'promotions']);
        $movements = $product->stockMovements()->with('user')->latest('id')->paginate(10);

        return view('admin.products.show', compact('product', 'movements'));
    }

    public function edit(Product $product)
    {
        return view('admin.products.form', [
            'product'    => $product,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate($this->rules($product));
        $sellPac = $request->boolean('sell_pac');
        $this->ensurePacPhoto($request, $sellPac, $product);

        DB::transaction(function () use ($request, $data, $product, $sellPac) {
            $p = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            $payload = [
                'category_id'    => $data['category_id'],
                'sku'            => ($data['sku'] ?? null) ?: $p->sku,
                'name'           => $data['name'],
                'description'    => $data['description'] ?? null,
                'unit'           => $data['unit'],
                'price'          => $data['price'],
                'discount_price' => $data['discount_price'] ?? null,
                'min_stock'      => $data['min_stock'],
                'is_active'      => $request->boolean('is_active'),
                'is_featured'    => $request->boolean('is_featured'),
                'sell_online'    => $sellPac ? false : $request->boolean('sell_online'),
                'sell_offline'   => $request->boolean('sell_offline'),
                'sell_pac'       => $sellPac,
                'barcode'        => ($data['barcode'] ?? null) ?: null,
            ];

            if ($request->hasFile('image')) {
                $this->deleteImage($p->image);
                $payload['image'] = $this->storeImage($request->file('image'));
            }

            $p->fill($payload)->save();

            $delta = (int) $data['stock'] - (int) $p->stock;
            if ($delta !== 0) {
                StockService::move($p, $delta, 'adjustment', 'Penyesuaian lewat edit produk');
            }
        });

        Audit::record('PRODUCT_UPDATE', "Produk {$product->name} diperbarui.", 'product', $product->id);

        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil diperbarui.');
    }

    public function toggle(Product $product)
    {
        $product->update(['is_active' => !$product->is_active]);
        Audit::record('PRODUCT_TOGGLE', "Produk {$product->name} " . ($product->is_active ? 'diaktifkan' : 'dinonaktifkan'), 'product', $product->id);

        return back()->with('success', 'Produk ' . ($product->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(Product $product)
    {
        if ($product->orderItems()->exists()) {
            $product->update(['is_active' => false]);
            $product->delete();
            Audit::record('PRODUCT_ARCHIVE', "Produk {$product->name} diarsipkan (soft delete, punya riwayat transaksi).", 'product', $product->id);

            return redirect()->route('admin.products.index')->with('success', 'Produk memiliki riwayat transaksi sehingga diarsipkan (soft delete), bukan dihapus permanen.');
        }

        $name = $product->name;
        $this->deleteImage($product->image);
        $product->forceDelete();
        Audit::record('PRODUCT_DELETE', "Produk {$name} dihapus.", 'product', null);

        return redirect()->route('admin.products.index')->with('success', "Produk \"{$name}\" berhasil dihapus.");
    }

    public function adjustStock(Request $request, Product $product)
    {
        $data = $request->validate([
            'type'     => ['required', Rule::in(['in', 'out', 'set'])],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note'     => ['nullable', 'string', 'max:200'],
        ]);

        try {
            DB::transaction(function () use ($data, $product) {
                $p = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
                $qty = (int) $data['quantity'];

                if ($data['type'] === 'in') {
                    if ($qty < 1) {
                        throw new \DomainException('Jumlah barang masuk minimal 1.');
                    }
                    StockService::move($p, $qty, 'in', $data['note'] ?? 'Barang masuk');
                } elseif ($data['type'] === 'out') {
                    if ($qty < 1) {
                        throw new \DomainException('Jumlah barang keluar minimal 1.');
                    }
                    if ($qty > $p->stock) {
                        throw new \DomainException("Stok tidak cukup. Stok saat ini {$p->stock} {$p->unit}.");
                    }
                    StockService::move($p, -$qty, 'out', $data['note'] ?? 'Barang keluar / rusak');
                } else {
                    StockService::move($p, $qty - $p->stock, 'adjustment', $data['note'] ?? 'Stok opname');
                }
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        Audit::record('STOCK_ADJUST', "Stok {$product->name} disesuaikan ({$data['type']} {$data['quantity']}).", 'product', $product->id);

        return back()->with('success', 'Stok berhasil diperbarui.');
    }

    protected function ensurePacPhoto(Request $request, bool $sellPac, ?Product $existing): void
    {
        if (!$sellPac) {
            return;
        }
        $hasExistingPhoto = !empty($existing?->image);
        if (!$request->hasFile('image') && !$hasExistingPhoto) {
            throw ValidationException::withMessages([
                'image' => 'Foto produk wajib diunggah untuk produk khusus PAC.',
            ]);
        }
    }

    protected function rules(?Product $product = null): array
    {
        return [
            'category_id'    => ['required', 'exists:categories,id'],
            'barcode'        => ['nullable', 'string', 'max:40'],
            'sku'            => ['nullable', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($product?->id)],
            'name'           => ['required', 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:3000'],
            'unit'           => ['required', 'string', 'max:30'],
            'price'          => ['required', 'integer', 'min:0', 'max:2000000000'],
            'discount_price' => ['nullable', 'integer', 'min:0', 'lt:price'],
            'stock'          => ['required', 'integer', 'min:0', 'max:1000000'],
            'min_stock'      => ['required', 'integer', 'min:0', 'max:100000'],
            'image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    protected function storeImage($file): string
    {
        File::ensureDirectoryExists(public_path('uploads/products'));
        $name = Str::random(40) . '.' . $file->extension();
        $file->move(public_path('uploads/products'), $name);

        return 'uploads/products/' . $name;
    }

    protected function deleteImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/')) {
            $full = public_path($path);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }
}