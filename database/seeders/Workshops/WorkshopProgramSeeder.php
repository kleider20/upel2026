<?php

namespace Database\Seeders\Workshops;

use Database\Seeders\Concerns\ManagesPrograms;
use Illuminate\Database\Seeder;

class WorkshopProgramSeeder extends Seeder
{
    use ManagesPrograms;

    public function run(): void
    {
        $this->seedPrograms([
            [
                'name' => 'Taller: Diseño de Materiales Didácticos',
                'type' => 'taller',
                'description' => 'Crea recursos concretos, visuales y digitales para acompañar los procesos de aprendizaje.',
                'duration' => '6 semanas',
                'modality' => 'mixta',
            ],
            [
                'name' => 'Taller: Convivencia Escolar y Mediación',
                'type' => 'taller',
                'description' => 'Herramientas para la resolución pacífica de conflictos y la construcción de comunidades escolares.',
                'duration' => '6 semanas',
                'modality' => 'presencial',
            ],
        ]);
    }
}
