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
        Schema::table('admissions', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('admission_document_revisions', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('admission_document_revisions', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
