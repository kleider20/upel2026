<?php

namespace App\Console\Commands;

use App\Services\SetupStatusService;
use Illuminate\Console\Command;

class SetupReset extends Command
{
    protected $signature = 'setup:reset {--force : No pedir confirmación}';

    protected $description = 'Permite volver a ejecutar el asistente de configuración';

    public function handle(SetupStatusService $setup): int
    {
        if (! $this->option('force') && ! $this->confirm('¿Volver a mostrar el asistente de configuración?')) {
            return self::SUCCESS;
        }

        $setup->markAsUnconfigured();
        $this->warn('El asistente de configuración vuelve a estar disponible.');

        return self::SUCCESS;
    }
}
