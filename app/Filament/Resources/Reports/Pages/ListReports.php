<?php

namespace App\Filament\Resources\Reports\Pages;

use App\Filament\Resources\Reports\ReportResource;
use App\Services\Reporting\CashClosingService;
use App\Services\Reporting\MorbidityReportService;
use App\Services\Reporting\ReceivablesPayablesService;
use App\Services\Reporting\SalesBookService;
use App\Services\Reporting\SalesByPeriodService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sales_book')
                ->label('Libro de Ventas')
                ->icon('heroicon-o-book-open')
                ->form([
                    TextInput::make('period')
                        ->label('Período (YYYY-MM)')
                        ->required()
                        ->default(now()->format('Y-m')),
                ])
                ->action(function (array $data): void {
                    try {
                        $tenantId = session('current_tenant_id');
                        $report = app(SalesBookService::class)->generate($tenantId, $data['period']);

                        $this->saveReport('sales_book', $tenantId, $report);

                        Notification::make()
                            ->title('Libro de Ventas generado')
                            ->body("Total: Bs {$report['summary']['total_general']}")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al generar reporte')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('sales_by_period')
                ->label('Ventas por Período')
                ->icon('heroicon-o-chart-bar')
                ->form([
                    DatePicker::make('from')->label('Desde')->required()->default(now()->startOfMonth()),
                    DatePicker::make('to')->label('Hasta')->required()->default(now()->endOfMonth()),
                    Select::make('group_by')
                        ->label('Agrupar por')
                        ->options(['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'])
                        ->default('day'),
                ])
                ->action(function (array $data): void {
                    try {
                        $tenantId = session('current_tenant_id');
                        $report = app(SalesByPeriodService::class)->generate(
                            $tenantId,
                            $data['from'],
                            $data['to'],
                            $data['group_by'],
                        );

                        $this->saveReport('sales_by_period', $tenantId, $report);

                        Notification::make()
                            ->title('Ventas por Período generado')
                            ->body("Total: Bs {$report['summary']['total_amount']}")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al generar reporte')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('receivables_payables')
                ->label('CxC / CxP')
                ->icon('heroicon-o-currency-dollar')
                ->action(function (): void {
                    try {
                        $tenantId = session('current_tenant_id');
                        $report = app(ReceivablesPayablesService::class)->generate($tenantId);

                        $this->saveReport('receivables_payables', $tenantId, $report);

                        Notification::make()
                            ->title('Reporte CxC/CxP generado')
                            ->body("CxC: Bs {$report['receivables']['total']} | CxP: Bs {$report['payables']['total']}")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al generar reporte')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            Action::make('cash_closing')
                ->label('Cierre de Caja')
                ->icon('heroicon-o-calculator')
                ->form([
                    Select::make('cash_session_id')
                        ->label('Sesión de Caja')
                        ->options(
                            \App\Models\Finance\CashSession::withoutGlobalScopes()
                                ->where('status', 'audited')
                                ->pluck('id', 'id')
                        )
                        ->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        $tenantId = session('current_tenant_id');
                        $report = app(CashClosingService::class)->generateForSession($data['cash_session_id']);

                        $this->saveReport('cash_closing', $tenantId, $report);

                        Notification::make()
                            ->title('Cierre de Caja generado')
                            ->body("Neto: Bs {$report['net']}")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al generar reporte')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('morbidity')
                ->label('Reporte de Morbilidad')
                ->icon('heroicon-o-heart')
                ->form([
                    TextInput::make('period')
                        ->label('Período (YYYY-MM)')
                        ->required()
                        ->default(now()->format('Y-m')),
                    Select::make('admission_type')
                        ->label('Tipo de Ingreso')
                        ->options([
                            '' => 'Todos',
                            'ambulatory' => 'Ambulatorio',
                            'hospitalization' => 'Hospitalización',
                            'emergency' => 'Emergencia',
                        ])
                        ->default(''),
                ])
                ->action(function (array $data): void {
                    try {
                        $tenantId = session('current_tenant_id');
                        $report = app(MorbidityReportService::class)->generate(
                            $tenantId,
                            $data['period'],
                            $data['admission_type'] ?: null,
                        );

                        $this->saveReport('morbidity', $tenantId, $report);

                        Notification::make()
                            ->title('Reporte de Morbilidad generado')
                            ->body("Total diagnósticos: {$report['summary']['total_diagnoses']}")
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Error al generar reporte')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),


        ];
    }

    private function saveReport(string $reportCode, ?string $tenantId, array $report): void
    {
        $path = "reports/{$reportCode}-{$tenantId}-" . now()->format('Ymd_His') . '.json';
        Storage::disk('local')->put($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        \App\Models\Reporting\ReportExecution::create([
            'tenant_id' => $tenantId,
            'report_code' => $reportCode,
            'parameters' => ['path' => $path],
            'executed_by' => auth()->id(),
        ]);
    }
}
