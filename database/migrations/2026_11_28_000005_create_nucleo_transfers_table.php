<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Historial de cierre, archivado, recepción y lectura de traslados. */
    public function up(): void
    {
        Schema::create('nucleo_transfers', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('nucleo_origen_id')->constrained('nucleos')->nullOnDelete();
            $table->foreignId('nucleo_destino_id')->constrained('nucleos')->nullOnDelete();
            $table->string('tipo', 20)->default('estudiante');
            $table->text('razon')->nullable();
            $table->timestamp('fecha_cierre')->nullable();
            $table->timestamp('fecha_archivado')->nullable();
            $table->timestamp('fecha_recepcion')->nullable();
            $table->timestamp('fecha_lectura')->nullable();
            $table->boolean('forzado')->default(false);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nucleo_transfers');
    }
};
