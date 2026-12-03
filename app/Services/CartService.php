<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Support\Fmt;
use Illuminate\Support\Str;

/**
 * Keranjang belanja (tersimpan di database, dikenali lewat token pada session).
 * - Pembeli umum  : jumlah dibatasi stok toko.
 * - PAC (borongan): stok dipenuhi dari gudang stokis, jadi tidak dibatasi stok toko.
 */
class CartService
{
    private function current(bool $create = false): ?Cart
    {
        $token = session('cart_token');
        $cart  = $token ? Cart::where('token', $token)->first() : null;
        if (!$cart && $create) {
            $cart = Cart::create(['token' => Str::random(40)]);
            session(['cart_token' => $cart->token]);
        }
        return $cart;
    }

    private function findAvailableProduct(int $productId, bool $bulk): ?Product
    {
        $p = Product::where('is_active', true)->find($productId);
        if (!$p) {
            return null;
        }
        if ($bulk) {
            return $p->sell_pac ? $p : null;
        }
        return ($p->sell_online && !$p->sell_pac) ? $p : null;
    }

    public function payload(): array
    {
        $bulk  = Fmt::bulk();
        $cart  = $this->current(false);
        $items = [];
        $count = 0;
        $subtotal = 0;
        $discount = 0;

        if ($cart) {
            $rows = $cart->items()->with('product.promotions')->get();
            foreach ($rows as $row) {
                $p = $row->product;
                $valid = $p && $p->is_active && ($bulk ? (bool) $p->sell_pac : ((bool) $p->sell_online && !$p->sell_pac && $p->stock >= 1));
                if (!$valid) {
                    $row->delete();
                    continue;
                }
                if (!$bulk && $row->qty > $p->stock) {
                    $row->qty = $p->stock;
                    $row->save();
                }
                $final = $p->finalPriceFor($bulk ? 'pac' : 'general');
                $items[] = [
                    'id'         => $p->id,
                    'name'       => $p->name,
                    'slug'       => $p->slug,
                    'unit'       => $p->unit,
                    'image'      => $p->image_url,
                    'price'      => $p->price,
                    'unit_price' => $final,
                    'qty'        => $row->qty,
                    'stock'      => $bulk ? null : $p->stock,
                    'subtotal'   => $final * $row->qty,
                ];
                $count    += $row->qty;
                $subtotal += $p->price * $row->qty;
                $discount += ($p->price - $final) * $row->qty;
            }
        }

        $fee = $count > 0 ? (int) config('hanura.extra_fee', 0) : 0;
        return [
            'items'     => $items,
            'count'     => $count,
            'lines'     => count($items),
            'subtotal'  => $subtotal,
            'discount'  => $discount,
            'extra_fee' => $fee,
            'total'     => $subtotal - $discount + $fee,
            'bulk'      => $bulk,
        ];
    }

    public function add(int $productId, int $qty = 1): array
    {
        $bulk = Fmt::bulk();
        $product = $this->findAvailableProduct($productId, $bulk);
        if (!$product) {
            throw new \DomainException('Produk tidak ditemukan atau tidak tersedia untuk jalur ini.');
        }
        if (!$bulk && $product->stock < 1) {
            throw new \DomainException('Maaf, stok produk ini sedang habis.');
        }
        $cart = $this->current(true);
        $item = $cart->items()->where('product_id', $product->id)->first();
        $new  = ($item?->qty ?? 0) + max(1, $qty);
        if (!$bulk && $new > $product->stock) {
            throw new \DomainException("Jumlah melebihi stok tersedia ({$product->stock} {$product->unit}).");
        }
        if ($item) {
            $item->update(['qty' => $new]);
        } else {
            $cart->items()->create(['product_id' => $product->id, 'qty' => $new]);
        }
        return $this->payload();
    }

    public function setQty(int $productId, int $qty): array
    {
        $cart = $this->current(false);
        if (!$cart) {
            return $this->payload();
        }
        if ($qty < 1) {
            return $this->remove($productId);
        }
        $bulk = Fmt::bulk();
        $product = $this->findAvailableProduct($productId, $bulk);
        if (!$product) {
            throw new \DomainException('Produk tidak ditemukan atau tidak tersedia untuk jalur ini.');
        }
        if (!$bulk && $qty > $product->stock) {
            throw new \DomainException("Jumlah melebihi stok tersedia ({$product->stock} {$product->unit}).");
        }
        $cart->items()->where('product_id', $productId)->update(['qty' => $qty]);
        return $this->payload();
    }

    public function remove(int $productId): array
    {
        $cart = $this->current(false);
        $cart?->items()->where('product_id', $productId)->delete();
        return $this->payload();
    }

    public function clear(): void
    {
        $cart = $this->current(false);
        if ($cart) {
            $cart->items()->delete();
        }
    }
}