<?php

namespace Database\Seeders\Procedures;

use App\Enums\ProcedureRequestStatus;
use App\Enums\ProcedureRequestType;
use App\Models\ProcedureRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo procedure requests for the student portal.
 * Trámites de demostración para el portal estudiantil.
 *
 * EN: Idempotent: each demo code is upserted, never duplicated.
 * ES: Idempotente: cada código demo se actualiza o crea, nunca se duplica.
 */
class ProcedureRequestSeeder extends Seeder
{
    public function run(): void
    {
        $students = User::query()
            ->whereHas('studentProfile')
            ->whereHas('admission')
            ->orderBy('id')
            ->limit(3)
            ->get();

        if ($students->isEmpty()) {
            return;
        }

        $samples = [
            [
                'type' => ProcedureRequestType::ConstanciaEstudios,
                'status' => ProcedureRequestStatus::Entregado,
                'reason' => 'Solicito constancia de estudios para trámite bancario.',
                'admin_notes' => 'Documento emitido y disponible en el portal.',
            ],
            [
                'type' => ProcedureRequestType::ConstanciaNotas,
                'status' => ProcedureRequestStatus::EnProceso,
                'reason' => 'Necesito constancia de notas para postulación de beca.',
                'admin_notes' => null,
            ],
            [
                'type' => ProcedureRequestType::SolvenciaAdministrativa,
                'status' => ProcedureRequestStatus::Pendiente,
                'reason' => 'Requiero solvencia administrativa para retiro de documentos.',
                'admin_notes' => null,
            ],
        ];

        foreach ($students->values() as $index => $student) {
            $sample = $samples[$index] ?? $samples[0];
            $profile = $student->studentProfile;
            $code = sprintf('TRA-%d-%06d', (int) now()->year, $index + 1);

            ProcedureRequest::query()->updateOrCreate(
                ['tracking_code' => $code],
                [
                    'student_id' => $student->id,
                    'user_id' => $student->id,
                    'campus_id' => $profile?->campus_id ?? $student->campus_id,
                    'career_id' => $profile?->career_id,
                    'type' => $sample['type']->value,
                    'reason' => $sample['reason'],
                    'status' => $sample['status']->value,
                    'admin_notes' => $sample['admin_notes'],
                    'reviewed_at' => $sample['status'] !== ProcedureRequestStatus::Pendiente ? now() : null,
                    'completed_at' => $sample['status']->isCompleted() ? now() : null,
                ],
            );
        }
    }
}
