<?php

namespace Database\Factories\Billing;

use App\Models\Billing\DocumentLine;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DocumentLineFactory extends Factory
{
    protected $model = DocumentLine::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'line_type' => 'clinic_income',
            'description' => $this->faker->sentence(),
            'quantity' => 1,
            'unit_price_usd' => 100,
            'unit_price_ves' => 55000,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'line_total' => 55000,
        ];
    }
}