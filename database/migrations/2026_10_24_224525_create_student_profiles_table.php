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
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('career_id')->nullable()->constrained()->nullOnDelete();
            $table->string('student_code')->unique();
            $table->unsignedTinyInteger('current_period')->default(1);
            $table->string('status')->default('activo');
            $table->unsignedSmallInteger('admission_year')->nullable();
            $table->unsignedSmallInteger('graduation_year')->nullable();
            $table->timestamps();
            $table->string('phone', 30)->nullable()->after('status');
            $table->string('personal_email')->nullable()->after('phone');
            $table->string('address', 500)->nullable()->after('personal_email');
            $table->date('birth_date')->nullable()->after('address');
            $table->string('birth_place')->nullable()->after('birth_date');
            $table->string('emergency_contact')->nullable()->after('birth_place');
            $table->string('shift', 30)->nullable()->after('emergency_contact');
            $table->string('advisor')->nullable()->after('shift');
            $table->string('identity_document', 20)->nullable()->after('user_id')->index();
            $table->string('cohort', 10)->nullable()->after('admission_year');
            $table->string('avatar_path')->nullable()->after('emergency_contact');
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_profiles');
    }
};
