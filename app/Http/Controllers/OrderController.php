<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return $request->user()->orders()->with('items.product', 'address')->latest()->paginate(20);
    }

    public function show(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403);
        }
        return $order->load('items.product', 'address');
    }

    public function checkout(Request $request)
    {
        $validated = $request->validate([
            'address_id' => 'required|exists:addresses,id',
            'payment_method' => 'required|string',
            'shipping_total' => 'nullable|numeric|min:0',
            'tax_total' => 'nullable|numeric|min:0',
        ]);

        $user = $request->user();
        $cart = $user->cart()->with('items.product')->firstOrFail();
        if ($cart->items->isEmpty()) {
            return response()->json(['message' => 'Cart is empty'], 422);
        }

        return DB::transaction(function () use ($user, $cart, $validated) {
            $subtotal = $cart->items->sum(function ($i) {
                return $i->quantity * $i->unit_price;
            });

            $shipping = (float)($validated['shipping_total'] ?? 0);
            $tax = (float)($validated['tax_total'] ?? 0);

            $order = Order::create([
                'user_id' => $user->id,
                'address_id' => $validated['address_id'],
                'status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'unpaid',
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'shipping_total' => $shipping,
                'tax_total' => $tax,
                'grand_total' => $subtotal + $shipping + $tax,
            ]);

            foreach ($cart->items as $ci) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $ci->product_id,
                    'name' => $ci->product->name,
                    'sku' => $ci->product->sku,
                    'quantity' => $ci->quantity,
                    'unit_price' => $ci->unit_price,
                    'total' => $ci->quantity * $ci->unit_price,
                ]);

                $ci->product->decrement('stock', $ci->quantity);
            }

            // Clear cart items
            $cart->items()->delete();

            return $order->load('items.product', 'address');
        });
    }

    public function updateStatus(Request $request, Order $order)
    {
        if (!$request->user()->isAdmin()) {
            abort(403);
        }
        $validated = $request->validate([
            'status' => 'required|string|in:pending,paid,shipped,completed,cancelled',
            'payment_status' => 'sometimes|string|in:unpaid,paid,refunded',
        ]);

        $order->update($validated);
        return $order->load('items.product', 'address');
    }
}



