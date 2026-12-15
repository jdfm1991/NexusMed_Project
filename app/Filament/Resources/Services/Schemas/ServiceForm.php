<?php

namespace App\Filament\Resources\Services\Schemas;

use App\Models\Catalog\Category;
use App\Models\Catalog\Unit;
use App\Models\Parties\Specialty;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Código')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Descripción')
                    ->columnSpanFull(),
                Select::make('category_id')
                    ->label('Categoría')
                    ->options(Category::pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                Select::make('unit_id')
                    ->label('Unidad de Medida')
                    ->options(Unit::pluck('name', 'id'))
                    ->searchable()
                    ->nullable(),
                TextInput::make('price_usd')
                    ->label('Precio (USD)')
                    ->numeric()
                    ->required()
                    ->default(0)
                    ->prefix('$'),
                Select::make('tax_classification')
                    ->label('Clasificación Fiscal')
                    ->options([
                        'exempt' => 'Exento',
                        'taxed' => 'Gravado',
                        'exonerated' => 'Exonerado',
                    ])
                    ->required()
                    ->default('exempt'),
                Select::make('concept_type')
                    ->label('Tipo de Concepto')
                    ->options([
                        'medical_service' => 'Servicio Médico',
                        'administrative_fee' => 'Concepto Administrativo',
                        'lease' => 'Arrendamiento',
                    ])
                    ->required()
                    ->default('medical_service'),
                Toggle::make('is_active')
                    ->label('Activo')
                    ->default(true),
                Repeater::make('distributionRules')
                    ->label('Reglas de Distribución de Honorarios')
                    ->relationship()
                    ->schema([
                        Select::make('component_type')
                            ->label('Tipo de Componente')
                            ->options([
                                'specialist' => 'Especialista',
                                'technician' => 'Técnico',
                                'anesthesiologist' => 'Anestesiólogo',
                                'instrumentator' => 'Instrumentador',
                                'other' => 'Otro',
                            ])
                            ->required(),
                        Select::make('specialty_id')
                            ->label('Especialidad')
                            ->options(Specialty::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->requiredWithout('professional_party_id'),
                        Select::make('professional_party_id')
                            ->label('Profesional Específico')
                            ->options(
                                \App\Models\Parties\Party::whereHas('partyRoles', function ($query) {
                                    $query->where('role', 'professional');
                                })->pluck('name', 'id')
                            )
                            ->searchable()
                            ->nullable()
                            ->requiredWithout('specialty_id'),
                        TextInput::make('percentage')
                            ->label('Porcentaje')
                            ->numeric()
                            ->required()
                            ->minValue(0.01)
                            ->maxValue(100)
                            ->suffix('%'),
                        Toggle::make('is_active')
                            ->label('Activa')
                            ->default(true),
                    ])
                    ->columns(2)
                    ->defaultItems(0)
                    ->addActionLabel('Agregar Componente')
                    ->collapsible()
                    ->itemLabel(
                        fn(array $state): ?string => ($state['component_type'] ?? 'Componente') . ' — ' . ($state['percentage'] ?? '0') . '%'
                    )
                    ->columnSpanFull()
                    ->rules([
                        fn(): Closure => function (string $attribute, $value, Closure $fail) {
                            // $value es el array de items del repeater
                            $total = collect($value)->sum('percentage');

                            if ($total > 100) {
                                $fail("La suma de porcentajes de los componentes ({$total}%) excede el 100%. El porcentaje de la clínica quedaría negativo.");
                            }
                        },
                    ])
                    ->mutateRelationshipDataBeforeCreateUsing(function (array $data): array {
                        $data['tenant_id'] = session('current_tenant_id');
                        return $data;
                    })
            ]);
    }
}
