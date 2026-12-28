<?php

namespace App\Filament\Resources\Admissions\Tables;

use App\Actions\Clinical\ConvertAdmissionToInvoiceAction;
use App\Actions\Clinical\DischargeAdmissionAction;
use App\Actions\Clinical\RegisterDiagnosisAction;
use App\Actions\Clinical\AddAdmissionChargeAction;
use App\Models\Clinical\Admission;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AdmissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('admission_number')
                    ->label('N° Ingreso')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('patient.name')
                    ->label('Paciente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'ambulatory' => 'Ambulatorio',
                        'hospitalization' => 'Hospitalización',
                        'emergency' => 'Emergencia',
                        default => $state,
                    }),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn(string $state): string => match ($state) {
                        'open' => 'Abierto',
                        'discharged' => 'Dado de Alta',
                        'invoiced' => 'Facturado',
                        default => $state,
                    })
                    ->color(fn(string $state): string => match ($state) {
                        'open' => 'success',
                        'discharged' => 'warning',
                        'invoiced' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('admission_date')
                    ->label('Ingreso')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('discharge_date')
                    ->label('Alta')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Tipo')
                    ->options([
                        'ambulatory' => 'Ambulatorio',
                        'hospitalization' => 'Hospitalización',
                        'emergency' => 'Emergencia',
                    ]),
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        'open' => 'Abierto',
                        'discharged' => 'Dado de Alta',
                        'invoiced' => 'Facturado',
                    ]),
            ])
            ->actions([
                EditAction::make()
                    ->visible(fn(Admission $record): bool => $record->isOpen()),
                Action::make('add_charge')
                    ->label('Agregar Cargo')
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->visible(fn(Admission $record): bool => $record->isOpen())
                    ->form([
                        Select::make('charge_type')
                            ->label('Tipo de Cargo')
                            ->options([
                                'service' => 'Servicio',
                                'product' => 'Producto / Insumo',
                                'professional_fee' => 'Honorario Profesional',
                            ])
                            ->required(),
                        Select::make('service_id')
                            ->label('Servicio')
                            ->options(\App\Models\Catalog\Service::pluck('name', 'id'))
                            ->searchable()
                            ->visible(fn(Get $get) => $get('charge_type') === 'service'),
                        Select::make('product_id')
                            ->label('Producto')
                            ->options(\App\Models\Catalog\Product::pluck('name', 'id'))
                            ->searchable()
                            ->visible(fn(Get $get) => $get('charge_type') === 'product'),
                        Select::make('professional_party_id')
                            ->label('Profesional')
                            ->options(
                                \App\Models\Parties\Party::whereHas('partyRoles', function ($query) {
                                    $query->where('role', 'professional');
                                })->pluck('name', 'id')
                            )
                            ->searchable()
                            ->visible(fn(Get $get) => $get('charge_type') === 'professional_fee'),
                        Select::make('distribution_rule_id')
                            ->label('Regla de Distribución')
                            ->options(
                                \App\Models\Catalog\DistributionRule::with('service')->get()
                                    ->mapWithKeys(fn($rule) => [
                                        $rule->id => ($rule->service?->name ?? 'Servicio') . ' — ' . $rule->component_type . ' (' . $rule->percentage . '%)',
                                    ])
                            )
                            ->searchable()
                            ->visible(fn(Get $get) => $get('charge_type') === 'professional_fee'),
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
                    ->action(function (Admission $record, array $data): void {
                        try {
                            app(AddAdmissionChargeAction::class)->execute($record, $data);

                            Notification::make()
                                ->title('Cargo agregado')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al agregar cargo')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('add_diagnosis')
                    ->label('Registrar Diagnóstico')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('info')
                    ->visible(fn(Admission $record): bool => $record->isOpen())
                    ->form([
                        Select::make('treating_professional_party_id')
                            ->label('Médico Tratante')
                            ->options(
                                \App\Models\Parties\Party::whereHas('partyRoles', function ($query) {
                                    $query->where('role', 'professional');
                                })->pluck('name', 'id')
                            )
                            ->searchable()
                            ->nullable(),
                        Select::make('cie10_chapter_id')
                            ->label('Capítulo CIE-10')
                            ->options(\App\Models\Catalog\Cie10Chapter::where('is_active', true)->pluck('name', 'id'))
                            ->searchable()
                            ->required(),
                        TextInput::make('cie10_code')
                            ->label('Código CIE-10 (opcional)')
                            ->maxLength(20)
                            ->nullable(),
                        Textarea::make('description')
                            ->label('Descripción del Diagnóstico')
                            ->required()
                            ->columnSpanFull(),
                        Toggle::make('is_primary')
                            ->label('Diagnóstico Principal')
                            ->default(false),
                    ])
                    ->action(function (Admission $record, array $data): void {
                        try {
                            app(RegisterDiagnosisAction::class)->execute($record, $data);

                            Notification::make()
                                ->title('Diagnóstico registrado')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al registrar diagnóstico')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('discharge')
                    ->label('Dar de Alta')
                    ->icon('heroicon-o-check-circle')
                    ->color('warning')
                    ->visible(fn(Admission $record): bool => $record->isOpen())
                    ->requiresConfirmation()
                    ->action(function (Admission $record): void {
                        try {
                            app(DischargeAdmissionAction::class)->execute($record);

                            Notification::make()
                                ->title('Paciente dado de alta')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al dar de alta')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('convert_to_invoice')
                    ->label('Convertir en Factura')
                    ->icon('heroicon-o-document-text')
                    ->color('success')
                    ->visible(fn(Admission $record): bool => $record->isDischarged())
                    ->requiresConfirmation()
                    ->action(function (Admission $record): void {
                        try {
                            $document = app(ConvertAdmissionToInvoiceAction::class)->execute($record);

                            Notification::make()
                                ->title('Factura creada')
                                ->body("Borrador de factura creado: {$document->id}")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Error al convertir en factura')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }
}
