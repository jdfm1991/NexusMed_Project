<?php

namespace App\Console\Commands;

use App\Services\Reporting\MorbidityReportService;
use Illuminate\Console\Command;

class MorbidityReportCommand extends Command
{
    protected $signature = 'nexusmed:morbidity-report {tenant_id : ID del tenant} {period : Período en formato YYYY-MM} {--type= : Tipo de ingreso (ambulatory|hospitalization|emergency)}';

    protected $description = 'Genera el reporte de morbilidad para un tenant y período';

    public function handle(MorbidityReportService $service): int
    {
        $tenantId = $this->argument('tenant_id');
        $period = $this->argument('period');
        $type = $this->option('type');

        try {
            $report = $service->generate($tenantId, $period, $type);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $this->info("Reporte de morbilidad para tenant {$tenantId}, período {$period}:");
        $this->info("  - Total diagnósticos: {$report['summary']['total_diagnoses']}");
        $this->info("  - Primarios: {$report['summary']['total_primary']}");
        $this->info("  - Secundarios: {$report['summary']['total_secondary']}");
        $this->info("  - Capítulos: {$report['summary']['total_chapters']}");

        // Tabla por capítulo
        $this->table(
            ['Capítulo', 'Código', 'Total', 'Primarios', 'Secundarios'],
            collect($report['by_chapter'])->map(fn($c) => [
                $c['chapter_name'],
                $c['chapter_code'],
                $c['total'],
                $c['primary_count'],
                $c['secondary_count'],
            ])->toArray()
        );

        // Tabla por grupo etario y sexo
        $this->info('Distribución por Grupo Etario y Sexo:');
        $this->table(
            ['Grupo Etario', 'Masculino', 'Femenino', 'Otro', 'Desconocido', 'Total'],
            collect($report['by_age_group_and_sex'])->map(fn($g) => [
                $g['age_group'],
                $g['male'],
                $g['female'],
                $g['other'],
                $g['unknown'],
                $g['total'],
            ])->toArray()
        );

        // Tabla por médico tratante
        $this->info('Distribución por Médico Tratante:');
        $this->table(
            ['Médico Tratante', 'Total', 'Primarios'],
            collect($report['by_treating_professional'])->map(fn($p) => [
                $p['professional_name'],
                $p['total'],
                $p['primary_count'],
            ])->toArray()
        );

        $path = storage_path("app/reports/morbidity-{$tenantId}-{$period}" . ($type ? "-{$type}" : '') . '.json');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->info("Reporte guardado en: {$path}");

        return self::SUCCESS;
    }
}
