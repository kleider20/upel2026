<?php

namespace Database\Seeders\Curricula;

use Database\Seeders\Concerns\ManagesCurricula;
use Illuminate\Database\Seeder;

class GeographyHistoryCurriculumSeeder extends Seeder
{
    use ManagesCurricula;

    public function run(): void
    {
        $this->seedCareerPensum(
            careerCode: 'GEHIS',
            subjects: [
                ['Historia Originaria y Colonial de Venezuela', 1],
                ['Geografía General', 1],
                ['Sociedad y Educación', 1, 'CFD'],
                ['Desarrollo de Procesos Cognitivos', 1, 'CFD'],
                ['Investigación I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC I', 1, 'ECU', 'UNCO', 4, 4, 0],
                ['Interpretación de Recursos Cartográficos', 2],
                ['Pensamiento Filosófico y Pedagógico', 2, 'CFD'],
                ['Psicología del Aprendizaje', 2, 'CFD'],
                ['Expresión Oral y Escrita', 2, 'CFC'],
                ['Práctica Profesional I', 2, 'ECU', 'UNCO', 8, 8, 6],
                ['Análisis y Organización del Espacio Geográfico', 3, 'CFPE', 'UNCO', 4, 4, 8, 'Interpretación de Recursos Cartográficos'],
                ['Procesos Históricos del Mundo I', 3],
                ['Didáctica General', 3, 'CFD'],
                ['Desarrollo Curricular', 3, 'CFD'],
                ['Investigación II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC II', 3, 'ECU', 'UNCO', 4, 4, 0],
                ['Pensamiento Bolivariano', 4, 'CFPE', 'UNCO', 4, 4, 8, 'Historia Originaria y Colonial de Venezuela'],
                ['Ecogeografía de Venezuela', 4, 'CFPE', 'UNCO', 4, 4, 8, 'Geografía General'],
                ['Planificación de la Enseñanza y del Aprendizaje', 4, 'CFD'],
                ['Discurso Especializado en Idioma Inglés', 4, 'CFC'],
                ['Práctica Profesional II', 4, 'ECU', 'UNCO', 8, 8, 6],
                ['Geografía Social y Económica de Venezuela', 5, 'CFPE', 'UNCO', 4, 4, 8, 'Análisis y Organización del Espacio Geográfico'],
                ['Procesos Históricos del Mundo II', 5, 'CFPE', 'UNCO', 4, 4, 8, 'Procesos Históricos del Mundo I'],
                ['Evaluación del Aprendizaje', 5, 'CFD'],
                ['Actividad Física, Deporte y Recreación', 5, 'CFC'],
                ['Investigación III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC III', 5, 'ECU', 'UNCO', 4, 4, 0],
                ['Historia Republicana de Venezuela', 6, 'CFPE', 'UNCO', 4, 4, 8, 'Pensamiento Bolivariano'],
                ['Didáctica de la Geografía y la Historia', 6, 'CFPE', 'UNCO', 4, 4, 8, 'Ecogeografía de Venezuela'],
                ['Gerencia y Legislación', 6, 'CFD'],
                ['Práctica Profesional III', 6, 'ECU', 'UNCO', 8, 8, 6],
                ['Procesos Históricos de América y el Caribe', 7, 'CFPE', 'UNCO', 4, 4, 8, 'Procesos Históricos del Mundo II'],
                ['Geografía Económica y Social del Mundo', 7],
                ['Orientación Educativa y Diversidad', 7, 'CFD'],
                ['Educación Ambiental', 7, 'CFC'],
                ['Investigación IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['TIC IV', 7, 'ECU', 'UNCO', 4, 4, 0],
                ['Práctica Profesional IV', 8, 'ECU', 'UNCO', 8, 8, 6],
            ],
        );
    }
}
