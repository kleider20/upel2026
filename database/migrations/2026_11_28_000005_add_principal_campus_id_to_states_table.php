<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Add the principal campus reference to states (after campuses table exists).
     * ES: Agrega la referencia de sede principal al estado (después de crear campuses).
     */
    public function up(): void
    {
        Schema::table('states', static function (Blueprint $table): void {
            $table->foreignId('principal_campus_id')
                ->nullable()
                ->after('code')
                ->constrained('campuses')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     * EN: Remove the principal campus reference from states.
     * ES: Elimina la referencia de sede principal del estado.
     */
    public function down(): void
    {
        Schema::table('states', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('principal_campus_id');
        });
    }
};
