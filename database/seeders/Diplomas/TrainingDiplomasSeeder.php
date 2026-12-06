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
                'description' => 'Dise?a aulas virtuales efectivas, gestiona entornos LMS y eval?a aprendizajes en l?nea.',
                'modality' => 'online',
                'duration_weeks' => 12,
                'workload_hours' => 120,
                'price' => 'Certificado',
                'icon' => 'monitor',
                'color' => 'upel',
                'audience' => 'publico',
            ],
            [
                'name' => 'Especializaci?n en Educaci?n Inclusiva',
                'category' => 'diplomado',
                'vicerrectorado' => 'investigacion_postgrado',
                'description' => 'Profundiza en estrategias de inclusi?n escolar para docentes egresados de la UPEL.',
                'modality' => 'online',
                'duration_weeks' => 24,
                'workload_hours' => 240,
                'price' => 'Certificado',
                'icon' => 'monitor',
                'color' => 'upel',
                'audience' => 'postgrado',
            ],
            [
                'name' => 'Componente Docente (Programa de Capacitaci?n Pedag?gica para Profesionales No Docentes)',
                'category' => 'diplomado',
                'vicerrectorado' => 'extension',
                'description' => 'Programa de formaci?n pedag?gica para profesionales no docentes que desean ejercer la docencia, con bases did?cticas, planificaci?n y evaluaci?n.',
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
