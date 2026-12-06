<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Add trash tracking columns to admission/document tables.
     * ES: Agrega columnas de seguimiento de papelera a tablas de admisi?n/documentos.
     */
    public function up(): void
    {
        Schema::table('admissions', static function (Blueprint $table): void {
            $table->string('trash_original_folder')->nullable()->after('status');
            $table->string('trash_folder')->nullable()->after('trash_original_folder');
        });

        Schema::table('admission_documents', static function (Blueprint $table): void {
            $table->string('trash_original_path')->nullable()->after('reviewed_by');
        });

        Schema::table('admission_document_revisions', static function (Blueprint $table): void {
            $table->string('trash_original_path')->nullable()->after('reviewed_by');
        });
    }

    /**
     * Reverse the migrations.
     * EN: Remove trash tracking columns.
     * ES: Elimina columnas de seguimiento de papelera.
     */
    public function down(): void
    {
        Schema::table('admission_document_revisions', static function (Blueprint $table): void {
            $table->dropColumn('trash_original_path');
        });

        Schema::table('admission_documents', static function (Blueprint $table): void {
            $table->dropColumn('trash_original_path');
        });

        Schema::table('admissions', static function (Blueprint $table): void {
            $table->dropColumn(['trash_original_folder', 'trash_folder']);
        });
    }
};
