<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renombra las columnas "semestre" a "período" en instalaciones existentes.
     *
     * Las migraciones originales ya crean las columnas con el nombre nuevo, de
     * modo que las comprobaciones hacen de esta migración una operación segura
     * tanto en bases nuevas como en las que ya estaban desplegadas.
     */
    public function up(): void
    {
        $renames = [
            'careers' => ['duration_semesters' => 'duration_periods'],
            'student_profiles' => ['current_semester' => 'current_period'],
            'subjects' => ['semester' => 'period'],
        ];

        foreach ($renames as $table => $columns) {
            foreach ($columns as $from => $to) {
                if (! Schema::hasColumn($table, $from)) {
                    continue;
                }

                Schema::table($table, static function (Blueprint $table) use ($from, $to): void {
                    $table->renameColumn($from, $to);
                });
            }
        }
    }

    /**
     * Restaura los nombres anteriores.
     */
    public function down(): void
    {
        $renames = [
            'careers' => ['duration_periods' => 'duration_semesters'],
            'student_profiles' => ['current_period' => 'current_semester'],
            'subjects' => ['period' => 'semester'],
        ];

        foreach ($renames as $table => $columns) {
            foreach ($columns as $from => $to) {
                if (! Schema::hasColumn($table, $from)) {
                    continue;
                }

                Schema::table($table, static function (Blueprint $table) use ($from, $to): void {
                    $table->renameColumn($from, $to);
                });
            }
        }
    }
};
