<?php

namespace App\Console\Commands;

use App\Jobs\AlertContingencyDocuments;
use App\Jobs\ReconcileFiscalDocuments;
use Illuminate\Console\Command;

class FiscalJobsCommand extends Command
{
    protected $signature = 'nexusmed:fiscal-jobs';

    protected $description = 'Ejecuta los jobs de reconciliación y alerta de contingencia';

    public function handle(): int
    {
        $this->info('Ejecutando job de reconciliación...');
        ReconcileFiscalDocuments::dispatchSync();

        $this->info('Ejecutando job de alerta de contingencia...');
        AlertContingencyDocuments::dispatchSync();

        $this->info('Jobs ejecutados correctamente.');

        return self::SUCCESS;
    }
}