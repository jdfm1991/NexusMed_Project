<?php

namespace App\Console\Commands;

use App\Services\Reporting\CashClosingService;
use App\Services\Reporting\ReceivablesPayablesService;
use App\Services\Reporting\SalesByPeriodService;
use Illuminate\Console\Command;

class ReportCommand extends Command
{
    protected $signature = 'nexusmed:report {type : sales|receivables|payables|cash-closing} {tenant_id : ID del tenant} {--from= : Fecha inicio (Y-m-d)} {--to= : Fecha fin (Y-m-d)} {--group-by=day : day|week|month} {--session-id= : ID de la sesión de caja}';

    protected $description = 'Genera reportes esenciales de NexusMed';

    public function handle(
        SalesByPeriodService $salesService,
        ReceivablesPayablesService $rpService,
        CashClosingService $cashService,
    ): int {
        $type = $this->argument('type');
        $tenantId = $this->argument('tenant_id');

        try {
            $report = match ($type) {
                'sales' => $salesService->generate(
                    $tenantId,
                    $this->option('from') ?? now()->startOfMonth()->toDateString(),
                    $this->option('to') ?? now()->endOfMonth()->toDateString(),
                    $this->option('group-by'),
                ),
                'receivables', 'payables' => $rpService->generate($tenantId),
                'cash-closing' => $cashService->generateForSession($this->option('session-id')),
                default => throw new \RuntimeException("Tipo de reporte inválido: {$type}"),
            };
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Reporte {$type} generado.");

        $path = storage_path("app/reports/{$type}-{$tenantId}-" . now()->format('Ymd_His') . '.json');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("Reporte guardado en: {$path}");

        return self::SUCCESS;
    }
}