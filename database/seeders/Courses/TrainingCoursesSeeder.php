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
                'name' => 'Primeros Auxilios Pedagógicos',
                'description' => 'Aprende a actuar ante emergencias escolares y a promover entornos seguros y protectores.',
                'modality' => 'presencial',
                'duration_weeks' => 3,
                'workload_hours' => 24,
                'price' => 'Bs. 1.200',
                'icon' => 'heart',
                'color' => 'rojo',
                'audience' => 'publico',
            ],
        ], orderOffset: 10);
    }
}
