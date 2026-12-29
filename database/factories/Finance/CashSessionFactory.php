<?php

namespace Database\Factories\Finance;

use App\Models\Finance\CashSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class CashSessionFactory extends Factory
{
    protected $model = CashSession::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'opened_at' => now(),
            'status' => 'open',
        ];
    }
}