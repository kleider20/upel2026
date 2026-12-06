<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * EN: Create campus move operations audit table.
     * ES: Crea la tabla de auditor?a de movimientos entre sedes.
     */
    public function up(): void
    {
        Schema::create('campus_move_operations', static function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type', 30)->index();
            $table->foreignId('admission_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('old_campus_id')->nullable();
            $table->unsignedBigInteger('new_campus_id');
            $table->json('snapshot');
            $table->json('post_snapshot')->nullable();
            $table->string('status', 30)->default('applied')->index();
            $table->boolean('forced')->default(false);
            $table->timestamp('rolled_back_at')->nullable();
            $table->foreignId('rolled_back_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['admission_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     * EN: Drop campus move operations audit table.
     * ES: Elimina la tabla de auditor?a de movimientos entre sedes.
     */
    public function down(): void
    {
        Schema::dropIfExists('campus_move_operations');
    }
};
