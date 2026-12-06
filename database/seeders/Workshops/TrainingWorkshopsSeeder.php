<?php

namespace Database\Seeders\Workshops;

use Database\Seeders\Concerns\ManagesCourses;
use Illuminate\Database\Seeder;

class TrainingWorkshopsSeeder extends Seeder
{
    use ManagesCourses;

    public function run(): void
    {
        $this->seedCourses([
            [
                'name' => 'Taller de Neuroeducación',
                'description' => 'Comprende cómo aprende el cerebro y aplica estrategias basadas en evidencia científica.',
                'modality' => 'presencial',
                'duration_weeks' => 4,
                'workload_hours' => 32,
                'price' => 'Bs. 2.400',
                'icon' => 'brain',
                'color' => 'verde',
                'audience' => 'publico',
            ],
            [
                'name' => 'Taller de Oratoria y Liderazgo Docente',
                'description' => 'Fortalece tu voz, presencia y capacidad de inspirar en el aula y en la gestión escolar.',
                'modality' => 'mixta',
                'duration_weeks' => 6,
                'workload_hours' => 48,
                'price' => 'Bs. 1.800',
                'icon' => 'mic',
                'color' => 'dorado',
                'audience' => 'publico',
            ],
            [
                'name' => 'Taller de Actualización para Docentes en Servicio',
                'description' => 'Actualiza tus prácticas de aula con enfoques recientes de enseñanza y evaluación.',
                'modality' => 'mixta',
                'duration_weeks' => 4,
                'workload_hours' => 40,
                'price' => 'Bs. 1.500',
                'icon' => 'checklist',
                'color' => 'dorado',
                'audience' => 'docente',
            ],
        ], orderOffset: 20);
    }
}
