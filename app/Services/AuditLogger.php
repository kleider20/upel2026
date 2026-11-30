<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Registro de auditoría en la tabla system_logs.
 *
 * Laravel 13 ya no incluye el driver de logging "database": el canal configurado
 * cae silenciosamente en un StreamHandler. Por eso las operaciones sensibles
 * escriben directamente en la misma tabla que alimentaba ese canal.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function log(string $message, array $context = [], string $level = 'info'): void
    {
        DB::table('system_logs')->insert([
            'level' => $level,
            'message' => $message,
            'context' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'extra' => null,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }
}
