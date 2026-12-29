<?php

namespace Database\Factories\Catalog;

use App\Models\Catalog\Service;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'code' => 'SRV-' . $this->faker->unique()->numerify('####'),
            'name' => $this->faker->words(3, true),
            'price_usd' => $this->faker->randomFloat(2, 10, 500),
            'tax_classification' => 'exempt',
            'concept_type' => 'medical_service',
            'is_active' => true,
        ];
    }
}