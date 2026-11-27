<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * Cursos y talleres originales de la sección de formación continua, más la
 * oferta de postgrado para egresados con título de docente.
 */
class CourseSeeder extends Seeder
{
    public function run(): void
    {
        $courses = [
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
        ];

        foreach ($courses as $index => $course) {
            Course::query()->updateOrCreate(
                ['name' => $course['name']],
                [
                    ...$course,
                    // Los primeros del listado quedan como los más recientes.
                    'created_at' => now()->subMinutes($index),
                ],
            );
        }
    }
}
