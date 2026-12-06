<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Ejecutar las migraciones.
     */
    public function up(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropUnique(['career_id', 'period', 'cohort']);
            $table->unique([
                'career_id',
                'period',
                'cohort',
                'study_schedule',
                'modality',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::table('schedules', function (Blueprint $table) {
            $table->dropUnique([
                'career_id',
                'period',
                'cohort',
                'study_schedule',
                'modality',
            ]);
            $table->unique(['career_id', 'period', 'cohort']);
        });
    }
};
