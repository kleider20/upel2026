<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupsRun extends Command
{
    /**
     * @var string
     */
    protected $signature = 'backups:run {--automatic : Mark backup origin as automatic}';

    /**
     * @var string
     */
    protected $description = 'Create a database backup and store it on the configured backup disk. | Crea un respaldo de base de datos y lo guarda en el disco configurado.';

    public function handle(DatabaseBackupService $service): int
    {
        $origin = $this->option('automatic') ? 'automatic' : 'manual';

        try {
            $backup = $service->run($origin);
            $this->info("Backup completed: {$backup->name} ({$backup->disk})");

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
