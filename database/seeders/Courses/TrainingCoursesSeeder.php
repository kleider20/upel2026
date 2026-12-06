<?php

namespace Database\Seeders\Courses;

use Database\Seeders\Concerns\ManagesCourses;
use Illuminate\Database\Seeder;

class TrainingCoursesSeeder extends Seeder
{
    use ManagesCourses;

    public function run(): void
    {
        $this->seedCourses([
            [
                'name' => 'Curso de Evaluación por Competencias',
                'category' => 'curso',
                'vicerrectorado' => 'docencia',
                'description' => 'Construye instrumentos de evaluación auténticos y rúbricas alineadas al currículo.',
                'modality' => 'online',
                'duration_weeks' => 8,
                'workload_hours' => 80,
                'price' => 'Certificado',
                'icon' => 'checklist',
                'color' => 'azul',
                'audience' => 'publico',
            ],
            [
                'name' => 'Inteligencia Artificial para Educadores',
                'category' => 'curso',
                'vicerrectorado' => 'extension',
                'description' => 'Integra herramientas de IA en la planificación, la evaluación y la personalización del aprendizaje.',
                'modality' => 'online',
                'duration_weeks' => 6,
                'workload_hours' => 60,
                'price' => 'Certificado',
                'icon' => 'sparkles',
                'color' => 'violeta',
                'audience' => 'publico',
            ],
            [
                'name' => 'Actualización Docente en Planificación por Proyectos',
                'category' => 'curso',
                'vicerrectorado' => 'docencia',
                'description' => 'Actualiza estrategias de planificación por proyectos para docentes en servicio, con énfasis en evaluación formativa.',
                'modality' => 'mixta',
                'duration_weeks' => 6,
                'workload_hours' => 48,
                'price' => 'Certificado',
                'icon' => 'checklist',
                'color' => 'verde',
                'audience' => 'docente',
            ],
        ], 20);
    }
}
