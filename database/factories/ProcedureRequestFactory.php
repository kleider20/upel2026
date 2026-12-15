<?php

namespace Database\Factories;

use App\Enums\ProcedureRequestStatus;
use App\Enums\ProcedureRequestType;
use App\Models\ProcedureRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProcedureRequest>
 */
class ProcedureRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $student = User::factory();

        return [
            'tracking_code' => 'TRA-'.now()->year.'-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'student_id' => $student,
            // EN: Reuse the resolved student id as requester. | ES: Reutiliza el id del estudiante como solicitante.
            'user_id' => static fn (array $attributes): int => (int) $attributes['student_id'],
            'campus_id' => 1,
            'career_id' => null,
            'type' => fake()->randomElement(ProcedureRequestType::values()),
            'reason' => fake()->sentence(12),
            'status' => ProcedureRequestStatus::Pendiente->value,
            'student_attachment_path' => null,
            'response_document_path' => null,
            'admin_notes' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Request already resolved by Control de Estudios.
     * Solicitud ya resuelta por Control de Estudios.
     */
    public function resolved(ProcedureRequestStatus $status = ProcedureRequestStatus::Aprobado): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status->value,
            'reviewed_at' => now(),
            'completed_at' => $status->isCompleted() ? now() : null,
        ]);
    }
}
