<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(protected CartService $cart)
    {
    }

    public function show()
    {
        return response()->json($this->cart->payload());
    }

    public function add(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'qty'        => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);

        try {
            $payload = $this->cart->add((int) $data['product_id'], (int) ($data['qty'] ?? 1));
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($payload + ['message' => 'Produk ditambahkan ke keranjang.']);
    }

    public function update(Request $request, int $product)
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:0', 'max:1000000']]);

        try {
            $payload = $this->cart->setQty($product, (int) $data['qty']);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()] + $this->cart->payload(), 422);
        }

        return response()->json($payload);
    }

    public function remove(int $product)
    {
        return response()->json($this->cart->remove($product));
    }

    public function clear()
    {
        $this->cart->clear();

        return response()->json($this->cart->payload());
    }
}