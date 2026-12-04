<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->string('papelera_original_folder')->nullable()->after('deleted_at');
            $table->string('papelera_trash_folder')->nullable()->after('papelera_original_folder');
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->string('papelera_original_path')->nullable()->after('deleted_at');
        });

        Schema::table('admission_document_revisions', function (Blueprint $table) {
            $table->string('papelera_original_path')->nullable()->after('deleted_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('admissions', function (Blueprint $table) {
            $table->dropColumn(['papelera_original_folder', 'papelera_trash_folder']);
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->dropColumn('papelera_original_path');
        });

        Schema::table('admission_document_revisions', function (Blueprint $table) {
            $table->dropColumn('papelera_original_path');
        });
    }
};
