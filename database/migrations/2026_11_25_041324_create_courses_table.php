<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cursos y talleres de formación continua mostrados en la landing.
     */
    public function up(): void
    {
        Schema::create('courses', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description');
            $table->string('modality')->default('online');
            $table->unsignedTinyInteger('duration_weeks')->default(1);
            $table->unsignedSmallInteger('workload_hours')->default(1);
            $table->string('price')->default('Certificado');
            $table->string('icon')->default('monitor');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
