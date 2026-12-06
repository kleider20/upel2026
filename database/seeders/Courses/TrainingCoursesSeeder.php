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
                'name' => 'Curso de Evaluaci?n por Competencias',
                'category' => 'curso',
                'vicerrectorado' => 'docencia',
                'description' => 'Construye instrumentos de evaluaci?n aut?nticos y r?bricas alineadas al curr?culo.',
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
                'description' => 'Integra herramientas de IA en la planificaci?n, la evaluaci?n y la personalizaci?n del aprendizaje.',
                'modality' => 'online',
                'duration_weeks' => 6,
                'workload_hours' => 60,
                'price' => 'Certificado',
                'icon' => 'sparkles',
                'color' => 'violeta',
                'audience' => 'publico',
            ],
            [
                'name' => 'Actualizaci?n Docente en Planificaci?n por Proyectos',
                'category' => 'curso',
                'vicerrectorado' => 'docencia',
                'description' => 'Actualiza estrategias de planificaci?n por proyectos para docentes en servicio, con ?nfasis en evaluaci?n formativa.',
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
