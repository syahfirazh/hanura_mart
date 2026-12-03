<?php

namespace App\Http\Controllers\Stokis;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\WarehouseStock;
use App\Services\StockService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Stok gudang stokis. Selalu dibatasi ke gudang milik stokis yang login. */
class StokisStockController extends Controller
{
    protected function wid(): int
    {
        $w = auth()->user()->warehouse;
        abort_unless($w, 403);
        return $w->id;
    }

    public function index(Request $request)
    {
        $wid = $this->wid();
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $stocks = WarehouseStock::where('warehouse_id', $wid)->pluck('qty', 'product_id');

        $q = Product::active()->with('category')->latest('id');
        if ($s = trim((string) $request->query('q'))) {
            $q->where('name', 'like', "%{$s}%");
        }

        $movements = StockMovement::with(['product', 'user'])
            ->where('warehouse_id', $wid)
            ->latest('id')
            ->paginate($perPage, ['*'], 'm')
            ->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('stokis.stock', [
            'products'   => $q->paginate($perPage)->withQueryString(),
            'stocks'     => $stocks,
            'movements'  => $movements,
            'categories' => $categories,
        ]);
    }

    public function storeProduct(Request $request)
    {
        $wid = $this->wid();
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:150'],
            'category_id'    => ['required', 'integer', 'exists:categories,id'],
            'unit'           => ['required', 'string', 'max:40'],
            'price'          => ['nullable', 'integer', 'min:0'],
            'discount_price' => ['nullable', 'integer', 'min:0'],
            'min_stock'      => ['nullable', 'integer', 'min:0'],
            'sku'            => ['nullable', 'string', 'max:80'],
            'barcode'        => ['nullable', 'string', 'max:80'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'initial_qty'    => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'note'           => ['nullable', 'string', 'max:200'],
            'image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $imagePath = $this->uploadProductImage($request);
        $initialQty = (int) ($data['initial_qty'] ?? 0);

        $product = DB::transaction(function () use ($data, $imagePath, $initialQty, $wid) {
            $baseSlug = Str::slug($data['name']) ?: 'produk';
            $slug = $baseSlug . '-' . Str::lower(Str::random(5));
            while (Product::withTrashed()->where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . Str::lower(Str::random(6));
            }

            $payload = [
                'category_id'    => (int) $data['category_id'],
                'sku'            => $data['sku'] ?? null,
                'barcode'        => $data['barcode'] ?? null,
                'name'           => $data['name'],
                'slug'           => $slug,
                'description'    => $data['description'] ?? null,
                'unit'           => $data['unit'],
                'price'          => (int) ($data['price'] ?? 0),
                'discount_price' => isset($data['discount_price']) && $data['discount_price'] !== '' ? (int) $data['discount_price'] : null,
                'stock'          => 0,
                'min_stock'      => (int) ($data['min_stock'] ?? 0),
                'is_active'      => true,
                'sell_online'    => true,
                'sell_offline'   => true,
                'is_featured'    => false,
            ];

            if ($imagePath) {
                $payload['image'] = $imagePath;
            }

            $product = Product::create($payload);

            if ($initialQty > 0) {
                StockService::moveWarehouse(
                    $wid,
                    $product,
                    $initialQty,
                    'in',
                    $data['note'] ?: 'Stok awal barang baru'
                );
            }

            return $product;
        });

        Audit::record('WPRODUCT_CREATE', "Barang {$product->name} ditambahkan oleh stokis.", 'product', $product->id);
        return back()->with('success', "Barang \"{$product->name}\" berhasil ditambahkan.");
    }

    public function updateProduct(Request $request, Product $product)
    {
        $this->wid();
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:150'],
            'category_id'    => ['required', 'integer', 'exists:categories,id'],
            'unit'           => ['required', 'string', 'max:40'],
            'price'          => ['nullable', 'integer', 'min:0'],
            'discount_price' => ['nullable', 'integer', 'min:0'],
            'min_stock'      => ['nullable', 'integer', 'min:0'],
            'sku'            => ['nullable', 'string', 'max:80'],
            'barcode'        => ['nullable', 'string', 'max:80'],
            'description'    => ['nullable', 'string', 'max:1000'],
            'image'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $imagePath = $this->uploadProductImage($request);

        DB::transaction(function () use ($data, $imagePath, $product) {
            $payload = [
                'category_id'    => (int) $data['category_id'],
                'name'           => $data['name'],
                'unit'           => $data['unit'],
                'price'          => isset($data['price']) ? (int) $data['price'] : (int) $product->price,
                'discount_price' => isset($data['discount_price']) && $data['discount_price'] !== '' ? (int) $data['discount_price'] : null,
                'min_stock'      => isset($data['min_stock']) ? (int) $data['min_stock'] : (int) $product->min_stock,
                'sku'            => $data['sku'] ?? $product->sku,
                'barcode'        => $data['barcode'] ?? $product->barcode,
                'description'    => $data['description'] ?? $product->description,
            ];

            if ($imagePath) {
                $this->deleteOldUploadedImage($product->image);
                $payload['image'] = $imagePath;
            }

            $product->update($payload);
        });

        Audit::record('WPRODUCT_UPDATE', "Barang {$product->name} diperbarui oleh stokis.", 'product', $product->id);
        return back()->with('success', "Barang \"{$product->name}\" berhasil diperbarui.");
    }

    public function destroyProduct(Product $product)
    {
        $wid = $this->wid();
        $productName = $product->name;
        $productId = $product->id;
        $image = $product->image;

        DB::transaction(function () use ($product, $wid) {
            WarehouseStock::where('warehouse_id', $wid)->where('product_id', $product->id)->delete();
            $product->delete();
        });

        $this->deleteOldUploadedImage($image);
        Audit::record('WPRODUCT_DELETE', "Barang {$productName} dihapus oleh stokis.", 'product', $productId);
        return back()->with('success', "Barang \"{$productName}\" berhasil dihapus.");
    }

    public function adjust(Request $request, Product $product)
    {
        $wid = $this->wid();
        $data = $request->validate([
            'type'     => ['required', Rule::in(['in', 'out', 'set'])],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note'     => ['nullable', 'string', 'max:200'],
        ]);
        try {
            DB::transaction(function () use ($data, $product, $wid) {
                $cur = (int) WarehouseStock::where('warehouse_id', $wid)->where('product_id', $product->id)->value('qty');
                $qty = (int) $data['quantity'];
                match ($data['type']) {
                    'in'  => $qty < 1 ? throw new \DomainException('Jumlah barang masuk minimal 1.')
                        : StockService::moveWarehouse($wid, $product, $qty, 'in', $data['note'] ?? 'Barang masuk gudang'),
                    'out' => $qty < 1 ? throw new \DomainException('Jumlah barang keluar minimal 1.')
                        : StockService::moveWarehouse($wid, $product, -$qty, 'out', $data['note'] ?? 'Barang keluar gudang'),
                    'set' => StockService::moveWarehouse($wid, $product, $qty - $cur, 'adjustment', $data['note'] ?? 'Penyesuaian stok gudang'),
                };
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        Audit::record('WSTOCK_ADJUST', "Stok gudang {$product->name} disesuaikan ({$data['type']} {$data['quantity']}).", 'product', $product->id);
        return back()->with('success', 'Stok gudang diperbarui.');
    }

    protected function uploadProductImage(Request $request): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }
        $dir = public_path('uploads/products');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }
        $file = $request->file('image');
        $filename = Str::random(32) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move($dir, $filename);
        return 'uploads/products/' . $filename;
    }

    protected function deleteOldUploadedImage(?string $image): void
    {
        if (!$image) {
            return;
        }
        $normalized = ltrim(str_replace('\\', '/', $image), '/');
        if (str_starts_with($normalized, 'uploads/products/')) {
            $fullPath = public_path($normalized);
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }
    }
}