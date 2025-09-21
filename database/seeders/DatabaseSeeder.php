<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\Hash;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed core users
        User::firstOrCreate(
            ['email' => 'admin@yiliansnails.test'],
            ['name' => 'Admin', 'password' => Hash::make('password'), 'role' => 'admin']
        );
        User::firstOrCreate(
            ['email' => 'hands@yiliansnails.test'],
            ['name' => 'Manicurist Hands', 'password' => Hash::make('password'), 'role' => 'manicurist', 'specialty' => 'hands']
        );
        User::firstOrCreate(
            ['email' => 'feet@yiliansnails.test'],
            ['name' => 'Manicurist Feet', 'password' => Hash::make('password'), 'role' => 'manicurist', 'specialty' => 'feet']
        );
        User::firstOrCreate(
            ['email' => 'client@yiliansnails.test'],
            ['name' => 'Client Demo', 'password' => Hash::make('password'), 'role' => 'client']
        );



        // E-commerce demo data
        Category::factory(5)->create();
        Brand::factory(5)->create();
        Product::factory(30)->create();
        $client = User::firstWhere('email', 'client@yiliansnails.test');
        if ($client) {
            $address = Address::firstOrCreate(
                ['user_id' => $client->id, 'line1' => 'Av. Demo 123'],
                ['full_name' => $client->name, 'phone' => '0412-0000000', 'city' => 'Caracas', 'state' => 'DC', 'postal_code' => '1010', 'country' => 'VE', 'is_default' => true]
            );

            $cart = $client->cart()->firstOrCreate();
            $products = Product::inRandomOrder()->take(3)->get();
            foreach ($products as $p) {
                $cart->items()->updateOrCreate(
                    ['product_id' => $p->id],
                    ['quantity' => rand(1, 3), 'unit_price' => $p->discount_price ?? $p->price]
                );
            }

            $subtotal = $cart->items->sum(fn($i) => $i->quantity * $i->unit_price);
            $order = Order::create([
                'user_id' => $client->id,
                'address_id' => $address->id,
                'status' => 'paid',
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'subtotal' => $subtotal,
                'discount_total' => 0,
                'shipping_total' => 0,
                'tax_total' => 0,
                'grand_total' => $subtotal,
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
            }
        }
    }
}
