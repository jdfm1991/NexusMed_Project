<?php

namespace Database\Factories\Parties;

use App\Models\Parties\Party;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PartyFactory extends Factory
{
    protected $model = Party::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'type' => 'person',
            'name' => $this->faker->name(),
            'tax_id' => 'V' . $this->faker->unique()->numerify('########'),
            'tax_id_type' => 'cedula',
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->phoneNumber(),
            'is_active' => true,
        ];
    }
}