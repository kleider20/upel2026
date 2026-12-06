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
        Schema::create('professor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('employee_code')->unique();
            $table->string('department')->nullable();
            $table->string('academic_title')->nullable();
            $table->timestamps();
            $table->string('identity_document', 20)->nullable()->after('employee_code');
            $table->string('position')->nullable()->after('academic_title');
            $table->text('bio')->nullable()->after('position');
            $table->string('photo_path')->nullable()->after('bio');
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('professor_profiles');
    }
};
