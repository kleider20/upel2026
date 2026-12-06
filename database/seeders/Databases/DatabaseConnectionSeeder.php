<?php

namespace Database\Seeders\Databases;

use App\Models\DatabaseConnection;
use Illuminate\Database\Seeder;

class DatabaseConnectionSeeder extends Seeder
{
    public function run(): void
    {
        $connections = [
            [
                'name' => 'upel2026',
                'display_name' => 'Base principal',
                'database_path' => database_path('upel2026.db'),
                'status' => 'active',
                'is_active' => true,
                'auto_fallback' => true,
                'priority' => 1,
            ],
            [
                'name' => 'upel2026backup',
                'display_name' => 'Respaldo automático',
                'database_path' => database_path('upel2026backup.db'),
                'status' => 'active',
                'is_active' => false,
                'auto_fallback' => true,
                'priority' => 2,
            ],
            [
                'name' => 'upel2026global',
                'display_name' => 'Respaldo global manual',
                'database_path' => database_path('upel2026global.db'),
                'status' => 'active',
                'is_active' => false,
                'auto_fallback' => false,
                'priority' => 3,
            ],
        ];

        foreach ($connections as $connection) {
            DatabaseConnection::query()->updateOrCreate(
                ['name' => $connection['name']],
                $connection,
            );
        }
    }
}
