<?php

namespace Database\Seeders\Careers;

use Database\Seeders\Concerns\ManagesPrograms;
use Illuminate\Database\Seeder;

class PostgradoSeeder extends Seeder
{
    use ManagesPrograms;

    public function run(): void
    {
        $this->seedPrograms([
            [
                'name' => 'Especialización en Didáctica de la Lengua',
                'type' => 'especializacion',
                'description' => 'Profundiza en la enseñanza de la lectura, la escritura y la literatura en todos los niveles educativos.',
                'duration' => '18 meses',
                'modality' => 'online',
            ],
            [
                'name' => 'Especialización en Educación Especial',
                'type' => 'especializacion',
                'description' => 'Formación avanzada para la atención educativa de personas en situación de discapacidad.',
                'duration' => '18 meses',
                'modality' => 'mixta',
            ],
            [
                'name' => 'Maestría en Educación Primaria',
                'type' => 'maestria',
                'description' => 'Investiga y transforma las prácticas pedagógicas de la educación primaria venezolana.',
                'duration' => '24 meses',
                'modality' => 'mixta',
            ],
            [
                'name' => 'Maestría en Gestión Educativa',
                'type' => 'maestria',
                'description' => 'Desarrolla competencias de liderazgo, planificación y gerencia de instituciones educativas.',
                'duration' => '24 meses',
                'modality' => 'online',
            ],
            [
                'name' => 'Doctorado en Educación',
                'type' => 'doctorado',
                'description' => 'Programa de investigación avanzada para la producción de conocimiento educativo original.',
                'duration' => '36 meses',
                'modality' => 'presencial',
            ],
        ]);
    }
}
