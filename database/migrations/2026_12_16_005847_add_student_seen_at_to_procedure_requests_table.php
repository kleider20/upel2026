<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * EN: Records when the student last opened the procedures module so the
     * sidebar badge only counts resolutions the student has not seen yet.
     * ES: Registra cuándo el estudiante abrió por última vez el módulo de
     * trámites para que la insignia solo cuente resoluciones no vistas.
     */
    public function up(): void
    {
        Schema::table('procedure_requests', function (Blueprint $table): void {
            $table->timestamp('student_seen_at')->nullable()->after('completed_at');
        });
    }

    /**
     * Reverse the migrations.
     * Revertir la migración.
     */
    public function down(): void
    {
        Schema::table('procedure_requests', function (Blueprint $table): void {
            $table->dropColumn('student_seen_at');
        });
    }
};
