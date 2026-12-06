<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Create the parishes table.
     * ES: Crea la tabla de parroquias.
     */
    public function up(): void
    {
        Schema::create('parishes', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->string('code', 20)->nullable()->unique();
            $table->string('name', 150);
            $table->timestamps();

            $table->index(['municipality_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     * EN: Drop the parishes table.
     * ES: Elimina la tabla de parroquias.
     */
    public function down(): void
    {
        Schema::dropIfExists('parishes');
    }
};
