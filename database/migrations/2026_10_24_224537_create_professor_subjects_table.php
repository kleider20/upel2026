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
        Schema::create('professor_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('professor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['professor_id', 'subject_id']);
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('professor_subjects');
    }
};
