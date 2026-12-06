<?php

use App\Enums\SuspensionResolution;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registro de las suspensiones detectadas y su resolución por control de estudios.
     *
     * La condición que bloquea la inscripción sigue calculándose en
     * StudentEnrollment; esta tabla guarda el aviso, la decisión y la auditoría.
     */
    public function up(): void
    {
        Schema::create('student_suspensions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete()->index();
            $table->json('subject_ids');
            $table->string('resolution', 30)->default(SuspensionResolution::Pendiente->value);
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index('resolution');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_suspensions');
    }
};
