<?php

namespace App\Console\Commands;

use App\Services\DocumentDirectoryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('documents:purge-papelera {--days= : Días de retención; por defecto la configuración (90)}')]
#[Description('Purga permanentemente los expedientes en papelera con más de N días.')]
class PurgePapelera extends Command
{
    public function __construct(private readonly DocumentDirectoryService $directory)
    {
        parent::__construct();
    }

    /**
     * Elimina de la papelera lo que exceda el periodo de retención.
     */
    public function handle(): int
    {
        $daysOption = $this->option('days');
        $retentionDays = $daysOption !== null && $daysOption !== ''
            ? max(1, (int) $daysOption)
            : $this->directory->trashRetentionDays();

        $result = $this->directory->purgeTrashed($retentionDays);

        $this->info(sprintf(
            'Papelera purgada: %d expediente(s). Retención: %d día(s).',
            $result['purged'],
            $result['retention_days'],
        ));

        return self::SUCCESS;
    }
}
