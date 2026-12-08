<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * EN: Add the master-campus flag used by the institutional headquarters.
     * ES: Agrega la bandera de sede maestra usada por el rectorado institucional.
     */
    public function up(): void
    {
        Schema::table('campuses', static function (Blueprint $table): void {
            $table->boolean('is_master')->default(false)->index()->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     * EN: Remove the master-campus flag.
     * ES: Elimina la bandera de sede maestra.
     */
    public function down(): void
    {
        Schema::table('campuses', static function (Blueprint $table): void {
            $table->dropColumn('is_master');
        });
    }
};
