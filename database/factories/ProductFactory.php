<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = $this->faker->unique()->words(3, true);
        return [
            'category_id' => Category::factory(),
            'brand_id' => $this->faker->boolean(70) ? Brand::factory() : null,
            'name' => ucfirst($name),
            'slug' => Str::slug($name) . '-' . Str::random(5),
            'sku' => strtoupper(Str::random(10)),
            'description' => $this->faker->optional()->paragraph(),
            'stock' => $this->faker->numberBetween(0, 100),
            'price' => $this->faker->randomFloat(2, 10, 500),
            'discount_price' => $this->faker->boolean(30) ? $this->faker->randomFloat(2, 5, 400) : null,
            'is_active' => true,
        ];
    }
}



