<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Create the continuing-education courses table (courses, diplomas, workshops).
     * ES: Crea la tabla de formación continua (cursos, diplomados y talleres).
     */
    public function up(): void
    {
        Schema::create('courses', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category', 20)->default('curso');
            $table->string('vicerrectorado', 40)->default('extension');
            $table->text('description');
            $table->string('modality', 20)->default('online');
            $table->unsignedTinyInteger('duration_weeks')->default(1);
            $table->unsignedSmallInteger('workload_hours')->default(1);
            $table->string('price')->default('Certificado');
            $table->string('icon')->default('monitor');
            $table->string('audience', 40)->default('publico');
            $table->string('color', 20)->default('upel');
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'category']);
            $table->index(['is_active', 'audience']);
        });
    }

    /**
     * Reverse the migrations.
     * EN: Drop the courses table.
     * ES: Elimina la tabla de cursos.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
