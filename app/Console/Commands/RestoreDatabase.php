<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RestoreDatabase extends Command
{
    protected $signature = 'db:restore {source : Archivo .db a restaurar}';

    protected $description = 'Restaura la base principal desde un respaldo';

    public function handle(): int
    {
        $source = (string) $this->argument('source');
        $target = database_path('upel2026.db');

        if (! File::exists($source)) {
            $this->error('El archivo de respaldo no existe: '.$source);

            return self::FAILURE;
        }

        $this->warn('La aplicación debe estar en modo mantenimiento antes de restaurar.');
        File::copy($source, $target);
        $this->info('Base restaurada desde '.$source);

        return self::SUCCESS;
    }
}
