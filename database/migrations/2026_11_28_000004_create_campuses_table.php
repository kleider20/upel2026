<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Create the campuses table (UPEL academic sites).
     * ES: Crea la tabla de sedes (núcleos académicos UPEL).
     */
    public function up(): void
    {
        Schema::create('campuses', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('state_id')->nullable()->constrained('states')->nullOnDelete();
            $table->foreignId('municipality_id')->nullable()->constrained('municipalities')->nullOnDelete();
            $table->foreignId('parish_id')->nullable()->constrained('parishes')->nullOnDelete();
            $table->string('code', 10)->unique();
            $table->string('name', 100);
            $table->string('full_name', 200);
            $table->string('slug')->unique();
            $table->string('phone')->nullable();
            $table->string('contact_email')->nullable();
            $table->text('address')->nullable();
            $table->string('schedule')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['state_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     * EN: Drop the campuses table.
     * ES: Elimina la tabla de sedes.
     */
    public function down(): void
    {
        Schema::dropIfExists('campuses');
    }
};
