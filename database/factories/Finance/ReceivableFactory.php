<?php

namespace Database\Factories\Finance;

use App\Models\Finance\Receivable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ReceivableFactory extends Factory
{
    protected $model = Receivable::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'source_type' => 'patient',
            'original_amount' => 1000,
            'paid_amount' => 0,
            'balance' => 1000,
            'status' => 'pending',
        ];
    }
}