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
                'category' => 'diplomado',
                'vicerrectorado' => 'extension',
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
                'category' => 'diplomado',
                'vicerrectorado' => 'investigacion_postgrado',
                'description' => 'Profundiza en estrategias de inclusión escolar para docentes egresados de la UPEL.',
                'modality' => 'online',
                'duration_weeks' => 24,
                'workload_hours' => 240,
                'price' => 'Certificado',
                'icon' => 'monitor',
                'color' => 'upel',
                'audience' => 'postgrado',
            ],
            [
                'name' => 'Componente Docente (Programa de Capacitación Pedagógica para Profesionales No Docentes)',
                'category' => 'diplomado',
                'vicerrectorado' => 'extension',
                'description' => 'Programa de formación pedagógica para profesionales no docentes que desean ejercer la docencia, con bases didácticas, planificación y evaluación.',
                'modality' => 'presencial',
                'duration_weeks' => 16,
                'workload_hours' => 240,
                'price' => 'Bs. 3.500',
                'icon' => 'checklist',
                'color' => 'azul',
                'audience' => 'profesionales_no_docentes',
            ],
        ]);
    }
}
