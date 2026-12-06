<?php

namespace Database\Seeders\Courses;

use Database\Seeders\Concerns\ManagesPrograms;
use Illuminate\Database\Seeder;

class CourseProgramSeeder extends Seeder
{
    use ManagesPrograms;

    public function run(): void
    {
        $this->seedPrograms([
            [
                'name' => 'Curso: Evaluación por Competencias',
                'type' => 'curso',
                'description' => 'Diseña instrumentos y estrategias para evaluar aprendizajes desde un enfoque por competencias.',
                'duration' => '8 semanas',
                'modality' => 'online',
            ],
            [
                'name' => 'Curso: Innovación Docente con TIC',
                'type' => 'curso',
                'description' => 'Integra herramientas digitales y metodologías activas en el aula.',
                'duration' => '10 semanas',
                'modality' => 'online',
            ],
        ]);
    }
}
