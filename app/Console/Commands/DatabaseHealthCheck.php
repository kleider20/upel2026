<?php

namespace App\Console\Commands;

use App\Services\DatabaseManagerService;
use Illuminate\Console\Command;

class DatabaseHealthCheck extends Command
{
    protected $signature = 'db:health-check';

    protected $description = 'Verifica la salud de las bases de datos configuradas';

    public function handle(DatabaseManagerService $service): int
    {
        $results = $service->checkAllConnectionsHealth();

        foreach ($results as $result) {
            $status = $result['is_healthy'] ? 'OK' : 'ERROR';
            $this->line(sprintf('%s: %s (%s)', $result['name'], $status, $result['health_error'] ?? 'sin errores'));
        }

        return collect($results)->every(fn (array $result): bool => $result['is_healthy'])
            ? self::SUCCESS
            : self::FAILURE;
    }
}
