<?php

namespace Database\Factories\Billing;

use App\Models\Billing\Document;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class DocumentFactory extends Factory
{
    protected $model = Document::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'document_type' => 'invoice',
            'status' => 'draft',
            'series' => 'A',
            'currency' => 'VES',
            'exchange_rate' => 550,
            'subtotal' => 0,
            'tax_total' => 0,
            'total' => 0,
        ];
    }
}