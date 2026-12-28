<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Models\Catalog\Product;
use App\Models\Catalog\Service;
use App\Models\Parties\Party;
use App\Services\Catalog\ExchangeRateService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('document_type')
                    ->label('Tipo de Documento')
                    ->options([
                        'invoice' => 'Factura',
                        'credit_note' => 'Nota de Crédito',
                        'debit_note' => 'Nota de Débito',
                    ])
                    ->required()
                    ->default('invoice')
                    ->disabled(fn(string $operation): bool => $operation === 'edit'),
                Select::make('client_party_id')
                    ->label('Cliente Fiscal')
                    ->options(Party::where('is_active', true)->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                TextInput::make('series')
                    ->label('Serie')
                    ->default('A')
                    ->maxLength(20),
                TextInput::make('exchange_rate')
                    ->label('Tasa de Cambio (Bs/USD)')
                    ->numeric()
                    ->required()
                    ->default(fn() => app(ExchangeRateService::class)->resolve('USD'))
                    ->helperText('Se carga automáticamente la tasa vigente. Puedes cambiarla si necesitas una tasa manual por excepción.'),
                Select::make('currency')
                    ->label('Moneda')
                    ->options([
                        'VES' => 'Bolívares (VES)',
                    ])
                    ->default('VES')
                    ->required(),
                Textarea::make('void_reason')
                    ->label('Motivo de Anulación')
                    ->columnSpanFull()
                    ->visible(fn(string $operation): bool => $operation === 'edit'),
                Repeater::make('lines')
                    ->label('Líneas del Documento')
                    ->relationship()
                    ->schema([
                        Select::make('concept_type')
                            ->label('Tipo de Concepto')
                            ->options([
                                'service' => 'Servicio',
                                'product' => 'Producto',
                                'professional_fee' => 'Honorario Profesional',
                            ])
                            ->required()
                            ->default('service')
                            ->live()
                            ->formatStateUsing(function ($state, Get $get) {
                                // Si ya hay un valor (creación), usarlo
                                if ($state) {
                                    return $state;
                                }

                                // Derivar de los campos existentes (edición)
                                if ($get('service_id')) {
                                    return 'service';
                                }
                                if ($get('product_id')) {
                                    return 'product';
                                }
                                if ($get('professional_party_id')) {
                                    return 'professional_fee';
                                }

                                return 'service';
                            })
                            ->afterStateUpdated(function (Set $set) {
                                $set('service_id', null);
                                $set('product_id', null);
                                $set('professional_party_id', null);
                                $set('distribution_rule_id', null);
                                $set('description', '');
                                $set('unit_price_usd', 0);
                                $set('unit_price_ves', 0);
                                $set('tax_rate', 0);
                                $set('tax_amount', 0);
                                $set('line_total', 0);
                            }),

                        Select::make('service_id')
                            ->label('Servicio')
                            ->options(Service::pluck('name', 'id'))
                            ->searchable()
                            ->visible(fn(Get $get) => $get('concept_type') === 'service')
                            ->required(fn(Get $get) => $get('concept_type') === 'service')
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                if (! $state) return;
                                $service = Service::find($state);
                                if (! $service) return;

                                $exchangeRate = (float) $get('../../exchange_rate') ?: 1;

                                $set('line_type', 'clinic_income');
                                $set('description', $service->name);
                                $set('unit_price_usd', (float) $service->price_usd);
                                $set('unit_price_ves', round((float) $service->price_usd * $exchangeRate, 2));
                                $set('tax_rate', $service->isTaxed() ? 16 : 0);
                                $set('tax_amount', 0);
                                $set('line_total', 0);
                            }),

                        Select::make('product_id')
                            ->label('Producto')
                            ->options(Product::pluck('name', 'id'))
                            ->searchable()
                            ->visible(fn(Get $get) => $get('concept_type') === 'product')
                            ->required(fn(Get $get) => $get('concept_type') === 'product')
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get, ?string $state) {
                                if (! $state) return;
                                $product = Product::find($state);
                                if (! $product) return;

                                $exchangeRate = (float) $get('../../exchange_rate') ?: 1;

                                $set('line_type', 'clinic_income');
                                $set('description', $product->name);
                                $set('unit_price_usd', (float) $product->price_usd);
                                $set('unit_price_ves', round((float) $product->price_usd * $exchangeRate, 2));
                                $set('tax_rate', $product->isTaxed() ? 16 : 0);
                                $set('tax_amount', 0);
                                $set('line_total', 0);
                            }),

                        Select::make('professional_party_id')
                            ->label('Profesional')
                            ->options(
                                \App\Models\Parties\Party::whereHas('partyRoles', function ($query) {
                                    $query->where('role', 'professional');
                                })->pluck('name', 'id')
                            )
                            ->searchable()
                            ->visible(fn(Get $get) => $get('concept_type') === 'professional_fee')
                            ->required(fn(Get $get) => $get('concept_type') === 'professional_fee'),

                        Select::make('distribution_rule_id')
                            ->label('Regla de Distribución')
                            ->options(
                                \App\Models\Catalog\DistributionRule::with('service')->get()
                                    ->mapWithKeys(fn($rule) => [
                                        $rule->id => ($rule->service?->name ?? 'Servicio') . ' — ' . $rule->component_type . ' (' . $rule->percentage . '%)',
                                    ])
                            )
                            ->searchable()
                            ->visible(fn(Get $get) => $get('concept_type') === 'professional_fee')
                            ->required(fn(Get $get) => $get('concept_type') === 'professional_fee'),

                        Select::make('line_type')
                            ->label('Tipo de Línea')
                            ->options([
                                'clinic_income' => 'Ingreso de Clínica',
                                'professional_fee' => 'Honorario Profesional',
                            ])
                            ->required()
                            ->default('clinic_income')
                            ->live(),

                        TextInput::make('description')
                            ->label('Descripción')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),

                        TextInput::make('quantity')
                            ->label('Cantidad')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(0.01)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                $quantity = (float) $get('quantity');
                                $unitPriceVes = (float) $get('unit_price_ves');
                                $taxRate = (float) $get('tax_rate');

                                $lineTotal = round($quantity * $unitPriceVes, 2);
                                $taxAmount = round($lineTotal * ($taxRate / 100), 2);

                                $set('line_total', $lineTotal);
                                $set('tax_amount', $taxAmount);
                            }),

                        TextInput::make('unit_price_usd')
                            ->label('Precio Unitario (USD)')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                $exchangeRate = (float) $get('../../exchange_rate') ?: 1;
                                $unitPriceUsd = (float) $get('unit_price_usd');

                                $set('unit_price_ves', round($unitPriceUsd * $exchangeRate, 2));

                                $quantity = (float) $get('quantity');
                                $taxRate = (float) $get('tax_rate');
                                $lineTotal = round($quantity * $unitPriceUsd * $exchangeRate, 2);
                                $taxAmount = round($lineTotal * ($taxRate / 100), 2);

                                $set('line_total', $lineTotal);
                                $set('tax_amount', $taxAmount);
                            }),

                        TextInput::make('unit_price_ves')
                            ->label('Precio Unitario (VES)')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->readOnly()
                            ->helperText('Calculado automáticamente.'),

                        TextInput::make('tax_rate')
                            ->label('Alícuota IVA (%)')
                            ->numeric()
                            ->default(0)
                            ->live()
                            ->afterStateUpdated(function (Set $set, Get $get) {
                                $quantity = (float) $get('quantity');
                                $unitPriceVes = (float) $get('unit_price_ves');
                                $taxRate = (float) $get('tax_rate');

                                $lineTotal = round($quantity * $unitPriceVes, 2);
                                $taxAmount = round($lineTotal * ($taxRate / 100), 2);

                                $set('tax_amount', $taxAmount);
                                $set('line_total', $lineTotal);
                            }),

                        TextInput::make('tax_amount')
                            ->label('Monto IVA')
                            ->numeric()
                            ->default(0)
                            ->readOnly()
                            ->helperText('Calculado automáticamente.'),

                        TextInput::make('line_total')
                            ->label('Total Línea')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->readOnly()
                            ->helperText('Calculado automáticamente.'),
                    ])
                    ->columns(3)
                    ->defaultItems(0)
                    ->addActionLabel('Agregar Línea')
                    ->collapsible()
                    ->columnSpanFull()
                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                        $data['tenant_id'] = session('current_tenant_id');
                        return $data;
                    }),
            ]);
    }
}
