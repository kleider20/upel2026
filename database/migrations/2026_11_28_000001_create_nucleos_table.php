<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Núcleos de la UPEL con jerarquía padre/hijo. */
    public function up(): void
    {
        Schema::create('nucleos', static function (Blueprint $table): void {
            $table->id();
            $table->string('codigo', 10)->unique();
            $table->string('nombre', 100);
            $table->string('nombre_completo', 200);
            $table->string('slug')->unique();
            $table->string('tipo', 20)->default('independiente');
            $table->foreignId('nucleo_padre_id')->nullable()->constrained('nucleos')->nullOnDelete();
            $table->string('telefono')->nullable();
            $table->string('email_contacto')->nullable();
            $table->text('direccion')->nullable();
            $table->string('horario')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->index(['activo', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nucleos');
    }
};
