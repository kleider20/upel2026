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
        Schema::table('banner_slides', function (Blueprint $table): void {
            // EN: Source of the countdown date (custom/pre_enrollment/enrollment). / ES: Origen de la fecha de cuenta regresiva (personalizada/preinscripción/inscripción).
            $table->string('countdown_source', 30)->default('custom')->after('countdown_label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('banner_slides', function (Blueprint $table): void {
            $table->dropColumn('countdown_source');
        });
    }
};
