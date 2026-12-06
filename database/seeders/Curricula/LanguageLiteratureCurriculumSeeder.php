<?php

namespace Database\Seeders\Curricula;

use Database\Seeders\Concerns\ManagesCurricula;
use Illuminate\Database\Seeder;

class LanguageLiteratureCurriculumSeeder extends Seeder
{
    use ManagesCurricula;

    public function run(): void
    {
        $this->seedCareerPensum(
            careerCode: 'LENLI',
            subjects: [
                ['Introducción a los Estudios de la Lengua', 1],
                ['Cultura y Discurso Literario', 1],
                ['Sociedad y Educación', 1, 'CFD'],
                ['Desarrollo de Procesos Cognitivos', 1, 'CFD'],
                ['Investigación I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['Tendencias de la Lingüística', 2],
                ['Pensamiento Filosófico y Pedagógico', 2, 'CFD'],
                ['Psicología del Aprendizaje', 2, 'CFD'],
                ['Expresión Oral y Escrita', 2, 'CFC'],
                ['Práctica Profesional I', 2, 'ECU', 'UNCO', 8, 8, 6],
                ['Gramática', 3],
                ['Visiones de la Literatura', 3],
                ['Didáctica General', 3, 'CFD'],
                ['Desarrollo Curricular', 3, 'CFD'],
                ['Investigación II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['Comprensión de Textos Orales y Escritos', 4],
                ['Literatura Venezolana', 4],
                ['Planificación de la Enseñanza y del Aprendizaje', 4, 'CFD'],
                ['Discursos Especializados en Idioma Inglés', 4, 'CFC'],
                ['Práctica Profesional II', 4, 'ECU', 'UNCO', 8, 8, 6],
                ['Léxico-Semántica y Semiótica', 5],
                ['Literatura Latinoamericana y Caribeña', 5],
                ['Evaluación del Aprendizaje', 5, 'CFD'],
                ['Actividad Física, Deporte y Recreación', 5, 'CFC'],
                ['Investigación III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['Latín', 6],
                ['Literatura Juvenil', 6],
                ['Gerencia y Legislación', 6, 'CFD'],
                ['Práctica Profesional III', 6, 'ECU', 'UNCO', 8, 8, 6],
                ['Español de Venezuela', 7],
                ['Lengua, Literatura y Sociedad', 7],
                ['Orientación Educativa y Diversidad', 7, 'CFD'],
                ['Educación Ambiental', 7, 'CFC'],
                ['Investigación IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['Práctica Profesional IV', 8, 'ECU', 'UNCO', 8, 8, 6],
            ],
        );
    }
}
