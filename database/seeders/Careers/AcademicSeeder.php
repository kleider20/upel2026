<?php

namespace Database\Seeders\Careers;

use App\Models\AcademicPeriod;
use App\Models\Program;
use Database\Seeders\Concerns\ResolvesDemoCampus;
use Illuminate\Database\Seeder;

/**
 * EN: Loads UPEL academic offerings, periods and programs.
 * ES: Carga la oferta académica, los períodos y los programas de la UPEL.
 *
 * EN: Undergraduate careers are seeded by PregradoSeeder.
 * ES: Las carreras de pregrado se siembran en PregradoSeeder.
 */
class AcademicSeeder extends Seeder
{
    use ResolvesDemoCampus;

    /**
     * EN: Run the academic seeders.
     * ES: Ejecuta los seeders académicos.
     */
    public function run(): void
    {
        $this->call(PregradoSeeder::class);

        // EN: Demo academic records belong to La Guaira (LG-01).
        // ES: Los registros académicos de demostración pertenecen a La Guaira (LG-01).
        $campusId = $this->demoCampusId();

        $periods = [
            ['name' => '2025-II', 'starts_at' => '2025-09-15', 'ends_at' => '2026-01-31', 'is_active' => false],
            ['name' => '2026-I', 'starts_at' => '2026-02-01', 'ends_at' => '2026-07-31', 'is_active' => false],
            ['name' => '2026-II', 'starts_at' => '2026-09-01', 'ends_at' => '2027-01-31', 'is_active' => true],
        ];

        foreach ($periods as $period) {
            AcademicPeriod::updateOrCreate(
                ['name' => $period['name']],
                $period,
            );
        }

        $programs = [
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
        ];

        foreach ($programs as $program) {
            Program::updateOrCreate(
                ['name' => $program['name']],
                [...$program, 'is_active' => true, 'campus_id' => $campusId],
            );
        }
    }
}
