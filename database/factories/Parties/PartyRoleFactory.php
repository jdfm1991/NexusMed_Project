<?php

namespace Database\Factories\Parties;

use App\Models\Parties\PartyRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PartyRoleFactory extends Factory
{
    protected $model = PartyRole::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'role' => 'patient',
            'is_active' => true,
        ];
    }
}