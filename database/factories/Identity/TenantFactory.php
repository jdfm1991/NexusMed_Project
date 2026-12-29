<?php

namespace Database\Factories\Identity;

use App\Models\Identity\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class TenantFactory extends Factory
{
    protected $model = Tenant::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => $this->faker->company(),
            'rif' => 'J-' . $this->faker->unique()->numerify('########') . '-' . $this->faker->numerify('#'),
            'address' => $this->faker->address(),
            'phone' => $this->faker->phoneNumber(),
            'email' => $this->faker->unique()->safeEmail(),
            'is_active' => true,
            'settings' => [],
        ];
    }
}