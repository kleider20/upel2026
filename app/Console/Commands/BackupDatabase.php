<?php

namespace App\Console\Commands;

use App\Services\DatabaseManagerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BackupDatabase extends Command
{
    protected $signature = 'db:backup {--target= : Ruta destino del respaldo}';

    protected $description = 'Crea un respaldo consistente con VACUUM INTO';

    public function handle(DatabaseManagerService $service): int
    {
        $target = $this->option('target') ?: database_path('upel2026backup.db');
        $target = is_string($target) ? $target : database_path('upel2026backup.db');

        if (! $service->createManualBackup($target)) {
            $this->error('No se pudo crear el respaldo.');

            return self::FAILURE;
        }

        $this->info('Respaldo creado: '.$target.' ('.File::size($target).' bytes)');

        return self::SUCCESS;
    }
}
