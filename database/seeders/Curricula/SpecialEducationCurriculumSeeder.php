<?php

namespace Database\Seeders\Curricula;

use Database\Seeders\Concerns\ManagesCurricula;
use Illuminate\Database\Seeder;

class SpecialEducationCurriculumSeeder extends Seeder
{
    use ManagesCurricula;

    public function run(): void
    {
        $this->seedCareerPensum(
            careerCode: 'EDESP',
            subjects: [
                ['Psicología Evolutiva', 1],
                ['Legislación de la Educación Especial', 1],
                ['Sociedad y Educación', 1, 'CFD'],
                ['Desarrollo de Procesos Cognitivos', 1, 'CFD'],
                ['Investigación I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['Discapacidad y Diferencia', 2, 'CFPE', 'UNCO', 4, 4, 8, 'Legislación de la Educación Especial'],
                ['Pensamiento Filosófico y Pedagógico', 2, 'CFD'],
                ['Psicología del Aprendizaje', 2, 'CFD'],
                ['Expresión Oral y Escrita', 2, 'CFC'],
                ['Práctica Profesional I', 2, 'ECU', 'UNCO', 8, 8, 6],
                ['Perspectiva de la Situación de Discapacidad', 3, 'CFPE', 'UNCO', 4, 4, 8, 'Discapacidad y Diferencia'],
                ['Neurociencia', 3, 'CFPE', 'UNCO', 4, 4, 8, 'Psicología Evolutiva'],
                ['Didáctica General', 3, 'CFD'],
                ['Desarrollo Curricular', 3, 'CFD'],
                ['Investigación II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['Abordaje Pedagógico de la Situación de Discapacidad en la Primera Infancia (0 a 6 años)', 4, 'CFPE', 'UNCO', 4, 4, 8, 'Perspectiva de la Situación de Discapacidad'],
                ['Evaluación de la Situación de Discapacidad', 4, 'CFPE', 'UNCO', 4, 4, 8, 'Didáctica General'],
                ['Planificación de la Enseñanza y del Aprendizaje', 4, 'CFD'],
                ['Discurso Especializado del Idioma Inglés', 4, 'CFC'],
                ['Práctica Profesional II', 4, 'ECU', 'UNCO', 8, 8, 6],
                ['Abordaje Pedagógico de la Situación de Discapacidad en la Edad Escolar (6 a 12 años)', 5, 'CFPE', 'UNCO', 4, 4, 8, 'Abordaje Pedagógico de la Situación de Discapacidad en la Primera Infancia (0 a 6 años)'],
                ['Orientación para la Atención de Personas en Situación de Discapacidad', 5, 'CFPE', 'UNCO', 4, 4, 8, 'Evaluación de la Situación de Discapacidad'],
                ['Evaluación del Aprendizaje', 5, 'CFD'],
                ['Educación Física, Deporte y Recreación', 5, 'CFC'],
                ['Investigación III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['Abordaje Pedagógico de la Situación de Discapacidad en la Adolescencia y la Adultez', 6, 'CFPE', 'UNCO', 4, 4, 8, 'Abordaje Pedagógico de la Situación de Discapacidad en la Edad Escolar (6 a 12 años)'],
                ['Tendencias Actuales y Futuras para la Atención de la Persona en Situación de Discapacidad', 6, 'CFPE', 'UNCO', 4, 4, 8, 'Orientación para la Atención de Personas en Situación de Discapacidad'],
                ['Gerencia y Legislación Educativa', 6, 'CFD'],
                ['Práctica Profesional III', 6, 'ECU', 'UNCO', 8, 8, 6],
                ['Adaptaciones Curriculares', 7, 'CFPE', 'UNCO', 4, 4, 8, 'Abordaje Pedagógico de la Situación de Discapacidad en la Adolescencia y la Adultez'],
                ['Visión Socioantropológica de la Discapacidad', 7, 'CFPE', 'UNCO', 4, 4, 8, 'Tendencias Actuales y Futuras para la Atención de la Persona en Situación de Discapacidad'],
                ['Orientación Educativa y Diversidad', 7, 'CFD'],
                ['Educación Ambiental', 7, 'CFC'],
                ['Investigación IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['Práctica Profesional IV', 8, 'ECU', 'UNCO', 8, 8, 6],
            ],
        );
    }
}
