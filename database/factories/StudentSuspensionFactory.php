<?php

namespace Database\Factories;

use App\Enums\SuspensionResolution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentSuspension>
 */
class StudentSuspensionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nucleo_id' => 1,
            'subject_ids' => [],
            'resolution' => SuspensionResolution::Pendiente,
            'ends_at' => null,
            'resolved_at' => null,
            'resolved_by' => null,
            'notes' => null,
            'notified_at' => null,
        ];
    }

    public function resolved(SuspensionResolution $resolution): static
    {
        return $this->state(fn (array $attributes): array => [
            'resolution' => $resolution,
            'resolved_at' => now(),
            'resolved_by' => User::factory(),
        ]);
    }
}
