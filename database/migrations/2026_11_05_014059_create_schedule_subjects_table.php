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
        Schema::create('schedule_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('teacher_name', 120)->nullable();
            $table->unsignedTinyInteger('position');
            $table->json('dates')->nullable();
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
            $table->timestamps();

            $table->unique(['schedule_id', 'position']);
            $table->unique(['schedule_id', 'subject_id']);
            $table->json('date_times')->nullable()->after('dates');
            $table->foreignId('classroom_id')->nullable()->after('professor_id')->constrained('classrooms')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_subjects');
    }
};
