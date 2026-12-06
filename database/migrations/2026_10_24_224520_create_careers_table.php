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
        Schema::create('careers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->string('modality')->default('mixta');
            $table->unsignedTinyInteger('duration_periods')->default(8);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->string('degree')->default('Licenciatura')->after('description');
            $table->string('icon', 16)->nullable()->after('degree');
            $table->string('image_path')->nullable()->after('icon');
            $table->string('program_type', 20)->default('pregrado')->after('code');
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('careers');
    }
};
