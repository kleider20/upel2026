<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Ejecutar las migraciones.
     *
     * EN: Persists the student procedure requests previously kept in session.
     * ES: Persiste las solicitudes de trámites que antes vivían en sesión.
     */
    public function up(): void
    {
        Schema::create('procedure_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('tracking_code', 40)->unique();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete()->index();
            $table->foreignId('career_id')->nullable()->constrained('careers')->nullOnDelete();
            $table->string('type', 40)->index();
            $table->text('reason');
            $table->string('status', 20)->default('pendiente')->index();
            $table->string('student_attachment_path')->nullable();
            $table->string('response_document_path')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // EN: Bandeja filters combine campus, status and type. | ES: Los filtros de la bandeja combinan sede, estado y tipo.
            $table->index(['campus_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     * Revertir las migraciones.
     */
    public function down(): void
    {
        Schema::dropIfExists('procedure_requests');
    }
};
