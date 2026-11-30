<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;

#[Fillable([
    'name',
    'display_name',
    'database_path',
    'status',
    'is_active',
    'auto_fallback',
    'priority',
    'last_health_check',
    'is_healthy',
    'health_error',
])]
class DatabaseConnection extends Model
{
    /** @var array<string, string> */
    protected $casts = [
        'is_active' => 'boolean',
        'auto_fallback' => 'boolean',
        'is_healthy' => 'boolean',
        'last_health_check' => 'datetime',
        'priority' => 'integer',
    ];

    public function checkHealth(): bool
    {
        $healthy = File::exists($this->database_path) && is_readable($this->database_path);

        $this->forceFill([
            'is_healthy' => $healthy,
            'health_error' => $healthy ? null : 'No se pudo leer el archivo de la base de datos.',
            'last_health_check' => now(),
        ])->save();

        return $healthy;
    }

    public function getDatabaseSize(): int
    {
        return File::exists($this->database_path) ? (int) File::size($this->database_path) : 0;
    }

    public function getLastModified(): ?CarbonInterface
    {
        if (! File::exists($this->database_path)) {
            return null;
        }

        return Carbon::createFromTimestamp(File::lastModified($this->database_path));
    }
}
