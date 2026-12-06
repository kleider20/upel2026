<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Create campus transfer history table.
     * ES: Crea la tabla de historial de traslados entre sedes.
     */
    public function up(): void
    {
        Schema::create('campus_transfers', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->foreignId('destination_campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->string('type', 20)->default('estudiante');
            $table->text('reason')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->boolean('forced')->default(false);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     * EN: Drop campus transfer history table.
     * ES: Elimina la tabla de historial de traslados entre sedes.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_transfers');
    }
};
