<?php

namespace App\Console\Commands;

use App\Services\Reporting\SalesBookService;
use Illuminate\Console\Command;

class SalesBookCommand extends Command
{
    protected $signature = 'nexusmed:sales-book {tenant_id : ID del tenant} {period : Período en formato YYYY-MM}';

    protected $description = 'Genera el Libro de Ventas para un tenant y período';

    public function handle(SalesBookService $service): int
    {
        $tenantId = $this->argument('tenant_id');
        $period = $this->argument('period');

        try {
            $report = $service->generate($tenantId, $period);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Libro de Ventas para tenant {$tenantId}, período {$period}:");
        $this->info("  - Facturas: {$report['summary']['total_invoices']} (Bs {$report['summary']['total_invoices_amount']})");
        $this->info("  - Notas de Crédito: {$report['summary']['total_credit_notes']} (Bs {$report['summary']['total_credit_notes_amount']})");
        $this->info("  - Notas de Débito: {$report['summary']['total_debit_notes']} (Bs {$report['summary']['total_debit_notes_amount']})");
        $this->info("  - Subtotal: Bs {$report['summary']['total_subtotal']}");
        $this->info("  - IVA: Bs {$report['summary']['total_tax']}");
        $this->info("  - Total General: Bs {$report['summary']['total_general']}");

        // Guardar el reporte como JSON en storage/app/reports/
        $path = storage_path("app/reports/sales-book-{$tenantId}-{$period}.json");
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("Reporte guardado en: {$path}");

        return self::SUCCESS;
    }
}