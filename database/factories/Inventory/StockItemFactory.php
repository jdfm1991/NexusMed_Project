<?php

namespace Database\Factories\Inventory;

use App\Models\Inventory\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class StockItemFactory extends Factory
{
    protected $model = StockItem::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'current_stock' => 0,
            'minimum_stock' => 0,
        ];
    }
}