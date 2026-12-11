<?php

namespace Database\Seeders\Careers;

use App\Models\Career;
use App\Models\CareerOffering;
use Database\Seeders\Concerns\ResolvesDemoCampus;
use Illuminate\Database\Seeder;

/**
 * EN: Seeds the full UPEL · IMPM undergraduate (pregrado) careers catalog.
 * ES: Siembra el catálogo completo de carreras de pregrado de la UPEL · IMPM.
 */
class PregradoSeeder extends Seeder
{
    use ResolvesDemoCampus;

    /**
     * EN: Run the undergraduate careers seeder.
     * ES: Ejecuta el seeder de carreras de pregrado.
     */
    public function run(): void
    {
        // EN: Demo academic records belong to La Guaira (LG-01) when available.
        // ES: Los registros académicos de demostración pertenecen a La Guaira (LG-01) cuando existe.
        $campusId = $this->demoCampusId();

        // EN: Rename historical codes to preserve their curricula and offerings.
        // ES: Renombra códigos históricos para conservar sus pensum y ofertas.
        Career::query()->where('code', 'GEOHIS')->update(['code' => 'GEHIS']);
        Career::query()->where('code', 'LENLIT')->update(['code' => 'LENLI']);

        foreach ($this->careers() as $careerData) {
            $career = Career::updateOrCreate(
                ['code' => $careerData['code']],
                [...$careerData, 'campus_id' => $campusId, 'program_type' => 'pregrado'],
            );

            // EN: Create offerings only when a campus context is available.
            // ES: Crea ofertas solo cuando existe un contexto de sede.
            if ($campusId === null) {
                continue;
            }

            foreach ($this->offeringsFor($careerData) as $offering) {
                CareerOffering::updateOrCreate(
                    [
                        'career_id' => $career->id,
                        'modality' => $offering['modality'],
                        'schedule' => $offering['schedule'],
                        'shift' => $offering['shift'],
                    ],
                    ['is_active' => true, 'campus_id' => $campusId],
                );
            }
        }
    }

    /**
     * EN: Base offerings for each career: main modality in two schedules and an
     * online Saturday variant for in-person or mixed careers.
     * ES: Ofertas base de cada carrera: modalidad principal en dos horarios y
     * una variante online los sábados para carreras presenciales o mixtas.
     *
     * @param  array<string, mixed>  $career
     * @return array<int, array{modality: string, schedule: string, shift: string}>
     */
    private function offeringsFor(array $career): array
    {
        $modality = (string) $career['modality'];

        $offerings = [
            ['modality' => $modality, 'schedule' => 'lunes_viernes', 'shift' => 'diurno'],
            ['modality' => $modality, 'schedule' => 'sabatino', 'shift' => 'diurno'],
        ];

        if ($modality !== 'online') {
            $offerings[] = ['modality' => 'online', 'schedule' => 'sabatino', 'shift' => 'diurno'];
        }

        return $offerings;
    }

    /**
     * EN: Official undergraduate careers catalog (UPEL · IMPM).
     * ES: Catálogo oficial de carreras de pregrado (UPEL · IMPM).
     *
     * @return array<int, array<string, mixed>>
     */
    private function careers(): array
    {
        return [
            [
                'name' => 'Educación Primaria',
                'code' => 'EDPRI',
                'description' => 'Formación docente para acompañar el desarrollo integral de niñas y niños en la educación primaria, con herramientas pedagógicas y didácticas innovadoras.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '📚',
                'modality' => 'mixta',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Educación Inicial',
                'code' => 'EDINI',
                'description' => 'Formación docente orientada a la atención integral de niñas y niños en la primera infancia, promoviendo el desarrollo afectivo, social, cognitivo y psicomotor.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '🧒',
                'modality' => 'mixta',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Educación Especial para Personas en Situación de Discapacidad',
                'code' => 'EDESP',
                'description' => 'Atención educativa a personas en situación de discapacidad desde un enfoque inclusivo, con estrategias pedagógicas adaptadas a la diversidad.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '🤝',
                'modality' => 'online',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Educación Física',
                'code' => 'EDFIS',
                'description' => 'Formación docente para la enseñanza de la educación física, el deporte y la recreación, promoviendo la salud, el bienestar y la formación integral del estudiante.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '⚽',
                'modality' => 'presencial',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Lengua y Literatura',
                'code' => 'LENLI',
                'description' => 'Desarrollo de la competencia comunicativa y la enseñanza de la lengua y la literatura, fortaleciendo la lectura, la escritura y el pensamiento crítico.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '📖',
                'modality' => 'online',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Matemática',
                'code' => 'MATEM',
                'description' => 'Formación docente para la enseñanza de la matemática, con énfasis en el razonamiento lógico, la resolución de problemas y la didáctica de los contenidos matemáticos.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '🧮',
                'modality' => 'mixta',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Informática',
                'code' => 'INFOR',
                'description' => 'Formación docente para la enseñanza de la informática y las tecnologías de la información, integrando herramientas digitales en los procesos educativos.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '💻',
                'modality' => 'mixta',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Inglés',
                'code' => 'INGLE',
                'description' => 'Formación docente para la enseñanza del idioma inglés, desarrollando competencias lingüísticas, comunicativas y pedagógicas para el aula.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '🌎',
                'modality' => 'mixta',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Geografía e Historia',
                'code' => 'GEHIS',
                'description' => 'Comprensión del espacio geográfico y los procesos históricos para la enseñanza de las ciencias sociales, la ciudadanía y la identidad nacional.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '🌍',
                'modality' => 'mixta',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Educación Musical',
                'code' => 'EDMUS',
                'description' => 'Formación docente para la enseñanza de la música, la expresión artística y la apreciación cultural, fortaleciendo la sensibilidad estética y creativa.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '🎵',
                'modality' => 'presencial',
                'duration_periods' => 8,
                'is_active' => true,
            ],
            [
                'name' => 'Educación Intercultural Bilingüe',
                'code' => 'EIBIL',
                'description' => 'Formación docente para la atención educativa en contextos interculturales y bilingües, respetando la diversidad cultural y lingüística de los pueblos indígenas.',
                'degree' => 'Licenciado(a) en Educación',
                'icon' => '🗣️',
                'modality' => 'mixta',
                'duration_periods' => 8,
                'is_active' => true,
            ],
        ];
    }
}
