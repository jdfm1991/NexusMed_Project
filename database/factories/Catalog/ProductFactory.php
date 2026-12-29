<?php

namespace Database\Factories\Catalog;

use App\Models\Catalog\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'code' => 'PRD-' . $this->faker->unique()->numerify('####'),
            'name' => $this->faker->words(3, true),
            'price_usd' => $this->faker->randomFloat(2, 1, 100),
            'tax_classification' => 'exempt',
            'stock_tracked' => true,
            'is_active' => true,
        ];
    }
}