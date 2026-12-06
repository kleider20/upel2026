<?php

namespace Database\Seeders\Curricula;

use Database\Seeders\Concerns\ManagesCurricula;
use Illuminate\Database\Seeder;

class PrimaryEducationCurriculumSeeder extends Seeder
{
    use ManagesCurricula;

    public function run(): void
    {
        $this->seedCareerPensum(
            careerCode: 'EDPRI',
            subjects: [
                ['Fundamentos de la Educación Primaria', 1],
                ['Introducción al Estudio de la Lengua', 1],
                ['Sociedad y Educación', 1, 'CFD'],
                ['Desarrollo de Procesos Cognitivos', 1, 'CFD'],
                ['Investigación I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['Aprendizaje Matemático I', 2],
                ['Pensamiento Filosófico y Pedagógico', 2, 'CFD'],
                ['Psicología del Aprendizaje', 2, 'CFD'],
                ['Expresión Oral y Escrita', 2, 'CFC'],
                ['Práctica Profesional I', 2, 'ECU', 'UNCO', 8, 8, 6],
                ['Historia de Venezuela y Ciudadanía', 3],
                ['Ciencias Naturales', 3],
                ['Didáctica General', 3, 'CFD'],
                ['Desarrollo Curricular', 3, 'CFD'],
                ['Investigación II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['Aprendizaje Matemático II', 4],
                ['Geografía de Venezuela', 4],
                ['Planificación de la Enseñanza y del Aprendizaje', 4, 'CFD'],
                ['Discursos Especializados en Idioma Inglés', 4, 'CFC'],
                ['Práctica Profesional II', 4, 'ECU', 'UNCO', 8, 8, 6],
                ['Adquisición y Desarrollo del Lenguaje', 5],
                ['Atención a Niños y Jóvenes con Discapacidad', 5],
                ['Evaluación del Aprendizaje', 5, 'CFD'],
                ['Actividad Física, Deporte y Recreación', 5, 'CFC'],
                ['Investigación III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['Didáctica de la Lectura y Escritura', 6],
                ['Geometría', 6],
                ['Gerencia y Legislación', 6, 'CFD'],
                ['Práctica Profesional III', 6, 'ECU', 'UNCO', 8, 8, 6],
                ['Didáctica en la Educación Primaria', 7],
                ['Educación para las Artes', 7],
                ['Orientación Educativa y Diversidad', 7, 'CFD'],
                ['Educación Ambiental', 7, 'CFC'],
                ['Investigación IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['Práctica Profesional IV', 8, 'ECU', 'UNCO', 8, 8, 6],
            ],
            electives: [
                [
                    'name' => 'Desarrollo Socio Afectivo y Sexualidad',
                    'period' => 2,
                    'component' => 'CFPE',
                    'modality' => 'online',
                    'credits' => 2,
                    'theory_hours' => 2,
                    'practice_hours' => 4,
                ],
                [
                    'name' => 'Educación Alimentaria y Nutrición',
                    'period' => 1,
                    'component' => 'CFC',
                    'modality' => 'online',
                    'credits' => 2,
                    'theory_hours' => 2,
                    'practice_hours' => 4,
                ],
            ],
        );
    }
}
