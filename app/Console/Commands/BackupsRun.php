<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupsRun extends Command
{
    /**
     * @var string
     */
    protected $signature = 'backups:run {--automatic : Mark backup origin as automatic} {--type=database : database|files_private|files_public|all}';

    /**
     * @var string
     */
    protected $description = 'Create backups and store them on the configured backup disk. | Crea respaldos y los guarda en el disco configurado.';

    public function handle(DatabaseBackupService $service): int
    {
        $origin = $this->option('automatic') ? 'automatic' : 'manual';
        $type = (string) $this->option('type');

        $types = match ($type) {
            'all' => ['database', 'files_private', 'files_public'],
            'files' => ['files_private', 'files_public'],
            default => [$type],
        };

        $failed = false;
        foreach ($types as $backupType) {
            try {
                $backup = $service->run($origin, null, $backupType);
                $this->info("Backup completed: {$backup->name} ({$backup->disk}) [{$backup->type}]");
            } catch (\Throwable $e) {
                $failed = true;
                $this->error("Backup failed ({$backupType}): ".$e->getMessage());
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
