<?php

declare(strict_types=1);

namespace Database\Seeders\Students;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Database\Seeders\Concerns\ResolvesAcademicEntities;
use Database\Seeders\Concerns\SyncsRolePermissions;
use Illuminate\Database\Seeder;

class LanguageLiteratureStudentsSeeder extends Seeder
{
    use ManagesUsersProfiles, ResolvesAcademicEntities, SyncsRolePermissions;

    /**
     * Contraseña compartida por los estudiantes de prueba.
     */
    public const DEFAULT_PASSWORD = 'Estudiante12345!';

    /**
     * Crea estudiantes nuevos de Lengua y Literatura (LENLI).
     */
    public function run(): void
    {
        $career = $this->getCareer('LENLI');

        $students = [
            ['name' => 'Yasmin Sira Torres', 'cedula' => '11553708', 'email' => 'v11553708@upel.edu.ve', 'student_code' => 'EST-LENLI-001', 'cohort' => '2023', 'current_period' => 1],
            ['name' => 'Katty Del Carmen Ramos', 'cedula' => '10829387', 'email' => 'v10829387@upel.edu.ve', 'student_code' => 'EST-LENLI-002', 'cohort' => '2024', 'current_period' => 1],
            ['name' => 'Bogar Simón Acosta Tovar', 'cedula' => '12864647', 'email' => 'v12864647@upel.edu.ve', 'student_code' => 'EST-LENLI-003', 'cohort' => '2025-I', 'current_period' => 1],
            ['name' => 'Steffany Lorraine Chacón Contreras', 'cedula' => '20007104', 'email' => 'v20007104@upel.edu.ve', 'student_code' => 'EST-LENLI-004', 'cohort' => '2025-I', 'current_period' => 1],
            ['name' => 'Zailet Nahomi Campos Melo', 'cedula' => '24802126', 'email' => 'v24802126@upel.edu.ve', 'student_code' => 'EST-LENLI-005', 'cohort' => '2025-I', 'current_period' => 1],
            ['name' => 'Irma Grissel Longar Mateo', 'cedula' => '28013279', 'email' => 'v28013279@upel.edu.ve', 'student_code' => 'EST-LENLI-006', 'cohort' => '2025-I', 'current_period' => 1],
            ['name' => 'Edelitza Josefina Marcano Peña', 'cedula' => '30811536', 'email' => 'v30811536@upel.edu.ve', 'student_code' => 'EST-LENLI-007', 'cohort' => '2025-I', 'current_period' => 1],
            ['name' => 'Maria Gregoria Hidalgo Linares', 'cedula' => '10262426', 'email' => 'v10262426@upel.edu.ve', 'student_code' => 'EST-LENLI-008', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Crisoid Del Valle Romero Soto', 'cedula' => '11058372', 'email' => 'v11058372@upel.edu.ve', 'student_code' => 'EST-LENLI-009', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Gladys Carolina Alas Omaña', 'cedula' => '11639799', 'email' => 'v11639799@upel.edu.ve', 'student_code' => 'EST-LENLI-010', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Thais Coromoto Godoy Pérez', 'cedula' => '11681865', 'email' => 'v11681865@upel.edu.ve', 'student_code' => 'EST-LENLI-011', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Maria Emilia Hernández Osuna', 'cedula' => '13042459', 'email' => 'v13042459@upel.edu.ve', 'student_code' => 'EST-LENLI-012', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Yamani Eleazar Franco Velasquez', 'cedula' => '14073078', 'email' => 'v14073078@upel.edu.ve', 'student_code' => 'EST-LENLI-013', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Norka Esmeralda Leiva Rodríguez', 'cedula' => '14312791', 'email' => 'v14312791@upel.edu.ve', 'student_code' => 'EST-LENLI-014', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Yoise Catherine Duque López', 'cedula' => '15504678', 'email' => 'v15504678@upel.edu.ve', 'student_code' => 'EST-LENLI-015', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Andrea Del Carmen Machado Annunziata', 'cedula' => '17166541', 'email' => 'v17166541@upel.edu.ve', 'student_code' => 'EST-LENLI-016', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Anmar Maydolis Arrieta Romero', 'cedula' => '17482122', 'email' => 'v17482122@upel.edu.ve', 'student_code' => 'EST-LENLI-017', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Jenifer Lorena Guerrero Ortega', 'cedula' => '18131388', 'email' => 'v18131388@upel.edu.ve', 'student_code' => 'EST-LENLI-018', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Yenifer Desire Mariño Esteves', 'cedula' => '18534434', 'email' => 'v18534434@upel.edu.ve', 'student_code' => 'EST-LENLI-019', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Ruben Dario Blanco Gómez', 'cedula' => '19203481', 'email' => 'v19203481@upel.edu.ve', 'student_code' => 'EST-LENLI-020', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Angel De La Trinidad Escobar Henríquez', 'cedula' => '26822516', 'email' => 'v26822516@upel.edu.ve', 'student_code' => 'EST-LENLI-021', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Rita Georgette Rodríguez Alvarez', 'cedula' => '29547703', 'email' => 'v29547703@upel.edu.ve', 'student_code' => 'EST-LENLI-022', 'cohort' => '2025-II', 'current_period' => 1],
        ];

        foreach ($students as $student) {
            $user = $this->createUserWithRole(
                $student['name'],
                $student['email'],
                self::DEFAULT_PASSWORD,
                RoleEnum::Estudiante,
            );

            $profile = $this->createStudentProfile(
                $user,
                $career,
                $student['student_code'],
                $student['current_period'],
            );

            $profile->update([
                'cohort' => $student['cohort'],
                'identity_document' => $student['cedula'],
            ]);
        }
    }
}
