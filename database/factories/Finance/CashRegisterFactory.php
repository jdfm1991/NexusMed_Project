<?php

namespace Database\Factories\Finance;

use App\Models\Finance\CashRegister;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CashRegisterFactory extends Factory
{
    protected $model = CashRegister::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => 'Caja ' . $this->faker->word(),
            'is_active' => true,
        ];
    }
}