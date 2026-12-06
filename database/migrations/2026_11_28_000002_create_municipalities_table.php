<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Create the municipalities table.
     * ES: Crea la tabla de municipios.
     */
    public function up(): void
    {
        Schema::create('municipalities', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('state_id')->constrained('states')->cascadeOnDelete();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name', 150);
            $table->timestamps();

            $table->index(['state_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     * EN: Drop the municipalities table.
     * ES: Elimina la tabla de municipios.
     */
    public function down(): void
    {
        Schema::dropIfExists('municipalities');
    }
};
