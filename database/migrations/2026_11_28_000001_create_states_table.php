<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Create the states (federal entities) table.
     * ES: Crea la tabla de estados (entidades federales).
     */
    public function up(): void
    {
        Schema::create('states', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('code', 10)->nullable()->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     * EN: Drop the states table.
     * ES: Elimina la tabla de estados.
     */
    public function down(): void
    {
        Schema::dropIfExists('states');
    }
};
