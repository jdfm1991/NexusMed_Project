<?php

namespace App\Console\Commands;

use App\Services\Billing\MonthlyControlReportService;
use Illuminate\Console\Command;

class MockReportCommand extends Command
{
    protected $signature = 'nexusmed:mock-report {tenant_id : ID del tenant} {period : Período en formato YYYY-MM}';

    protected $description = 'Genera el reporte mensual de números de control del Mock';

    public function handle(MonthlyControlReportService $service): int
    {
        $tenantId = $this->argument('tenant_id');
        $period = $this->argument('period');

        try {
            $report = $service->generate($tenantId, $period);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Reporte mensual para tenant {$tenantId}, período {$period}:");
        $this->info("  - Total documentos: {$report['summary']['total_documents']}");
        $this->info("  - Total monto VES: {$report['summary']['total_amount_ves']}");
        $this->info("  - Primer control: {$report['summary']['first_control_number']}");
        $this->info("  - Último control: {$report['summary']['last_control_number']}");

        // Guardar el reporte como JSON en storage/app/reports/
        $path = storage_path("app/reports/mock-report-{$tenantId}-{$period}.json");
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("Reporte guardado en: {$path}");

        return self::SUCCESS;
    }
}