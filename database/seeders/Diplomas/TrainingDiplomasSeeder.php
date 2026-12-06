<?php

namespace Database\Seeders\Diplomas;

use Database\Seeders\Concerns\ManagesCourses;
use Illuminate\Database\Seeder;

class TrainingDiplomasSeeder extends Seeder
{
    use ManagesCourses;

    public function run(): void
    {
        $this->seedCourses([
            [
                'name' => 'Diplomado en Docencia Virtual',
                'description' => 'Diseña aulas virtuales efectivas, gestiona entornos LMS y evalúa aprendizajes en línea.',
                'modality' => 'online',
                'duration_weeks' => 12,
                'workload_hours' => 120,
                'price' => 'Certificado',
                'icon' => 'monitor',
                'color' => 'upel',
                'audience' => 'publico',
            ],
            [
                'name' => 'Especialización en Educación Inclusiva',
                'description' => 'Profundiza en estrategias de inclusión escolar para docentes egresados de la UPEL.',
                'modality' => 'online',
                'duration_weeks' => 24,
                'workload_hours' => 240,
                'price' => 'Certificado',
                'icon' => 'monitor',
                'color' => 'upel',
                'audience' => 'postgrado',
            ],
        ], orderOffset: 0);
    }
}
