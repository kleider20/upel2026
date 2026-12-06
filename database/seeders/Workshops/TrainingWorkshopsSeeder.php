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
                'name' => 'Taller de Neuroeducaci?n',
                'category' => 'taller',
                'vicerrectorado' => 'extension',
                'description' => 'Comprende c?mo aprende el cerebro y aplica estrategias basadas en evidencia cient?fica.',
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
                'category' => 'taller',
                'vicerrectorado' => 'extension',
                'description' => 'Fortalece tu voz, presencia y capacidad de inspirar en el aula y en la gesti?n escolar.',
                'modality' => 'mixta',
                'duration_weeks' => 6,
                'workload_hours' => 48,
                'price' => 'Bs. 1.800',
                'icon' => 'mic',
                'color' => 'dorado',
                'audience' => 'publico',
            ],
            [
                'name' => 'Primeros Auxilios en el Aula',
                'category' => 'taller',
                'vicerrectorado' => 'extension',
                'description' => 'Act?a con seguridad ante emergencias escolares con protocolos de atenci?n b?sica.',
                'modality' => 'presencial',
                'duration_weeks' => 2,
                'workload_hours' => 16,
                'price' => 'Bs. 1.200',
                'icon' => 'heart',
                'color' => 'rojo',
                'audience' => 'publico',
            ],
            [
                'name' => 'Taller de Tutor?a y Acompa?amiento Docente',
                'category' => 'taller',
                'vicerrectorado' => 'docencia',
                'description' => 'Herramientas de tutor?a y acompa?amiento para docentes en servicio con t?tulo de docente.',
                'modality' => 'presencial',
                'duration_weeks' => 4,
                'workload_hours' => 24,
                'price' => 'Certificado',
                'icon' => 'heart',
                'color' => 'upel',
                'audience' => 'docente',
            ],
        ], 40);
    }
}
