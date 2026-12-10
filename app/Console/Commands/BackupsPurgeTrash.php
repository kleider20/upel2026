<?php

namespace App\Console\Commands;

use App\Services\BackupTrashService;
use Illuminate\Console\Command;

class BackupsPurgeTrash extends Command
{
    /**
     * @var string
     */
    protected $signature = 'backups:purge-trash';

    /**
     * @var string
     */
    protected $description = 'Permanently purge expired backups from the trash. | Purga definitivamente los respaldos vencidos de la papelera.';

    public function handle(BackupTrashService $trash): int
    {
        $purged = $trash->purgeExpired();

        $this->info("Respaldos purgados de la papelera: {$purged}");

        return self::SUCCESS;
    }
}
