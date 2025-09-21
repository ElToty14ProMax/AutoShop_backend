<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(Request $request)
    {
        $cart = $request->user()->cart()->with('items.product.images')->firstOrCreate();
        return $cart;
    }

    public function addItem(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'nullable|numeric|min:0',
        ]);

        $cart = $request->user()->cart()->firstOrCreate();

        $item = $cart->items()->firstOrNew([
            'product_id' => $validated['product_id'],
        ]);

        $item->quantity = ($item->exists ? $item->quantity : 0) + $validated['quantity'];
        if (isset($validated['unit_price'])) {
            $item->unit_price = $validated['unit_price'];
        } elseif (!$item->exists) {
            $item->unit_price = $item->product->discount_price ?? $item->product->price;
        }
        $item->save();

        return $cart->load('items.product.images');
    }

    public function updateItem(Request $request, CartItem $item)
    {
        $cart = $request->user()->cart()->firstOrCreate();
        if ($item->cart_id !== $cart->id) {
            abort(403);
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $item->update($validated);
        return $cart->load('items.product.images');
    }

    public function removeItem(Request $request, CartItem $item)
    {
        $cart = $request->user()->cart()->firstOrCreate();
        if ($item->cart_id !== $cart->id) {
            abort(403);
        }
        $item->delete();
        return $cart->load('items.product.images');
    }
}



