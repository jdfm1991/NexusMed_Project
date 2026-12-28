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
                        Select::make('line_type')
                            ->label('Tipo de Línea')
                            ->options([
                                'clinic_income' => 'Ingreso de Clínica',
                                'professional_fee' => 'Honorario Profesional',
                            ])
                            ->required()
                            ->default('clinic_income'),
                        Select::make('service_id')
                            ->label('Servicio')
                            ->options(Service::pluck('name', 'id'))
                            ->searchable()
                            ->nullable(),
                        Select::make('product_id')
                            ->label('Producto')
                            ->options(Product::pluck('name', 'id'))
                            ->searchable()
                            ->nullable(),
                        Select::make('distribution_rule_id')
                            ->label('Regla de Distribución')
                            ->options(
                                \App\Models\Catalog\DistributionRule::with('service')
                                    ->get()
                                    ->mapWithKeys(fn($rule) => [
                                        $rule->id => ($rule->service?->name ?? 'Servicio') . ' — ' . $rule->component_type . ' (' . $rule->percentage . '%)',
                                    ])
                            )
                            ->searchable()
                            ->nullable()
                            ->helperText('Obligatorio para líneas de tipo "Honorario Profesional".'),
                        TextInput::make('description')
                            ->label('Descripción')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('quantity')
                            ->label('Cantidad')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(0.01),
                        TextInput::make('unit_price_usd')
                            ->label('Precio Unitario (USD)')
                            ->numeric()
                            ->required()
                            ->default(0),
                        TextInput::make('unit_price_ves')
                            ->label('Precio Unitario (VES)')
                            ->numeric()
                            ->required()
                            ->default(0),
                        TextInput::make('tax_rate')
                            ->label('Alícuota IVA (%)')
                            ->numeric()
                            ->default(0),
                        TextInput::make('tax_amount')
                            ->label('Monto IVA')
                            ->numeric()
                            ->default(0),
                        TextInput::make('line_total')
                            ->label('Total Línea')
                            ->numeric()
                            ->required()
                            ->default(0),
                    ])
                    ->columns(2)
                    ->defaultItems(0)
                    ->addActionLabel('Agregar Línea')
                    ->collapsible()
                    ->columnSpanFull()
                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                        $data['tenant_id'] = session('current_tenant_id');
                        return $data;
                    })
            ]);
    }
}
