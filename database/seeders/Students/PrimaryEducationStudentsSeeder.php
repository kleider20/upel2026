<?php

declare(strict_types=1);

namespace Database\Seeders\Students;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Database\Seeders\Concerns\ResolvesAcademicEntities;
use Database\Seeders\Concerns\SyncsRolePermissions;
use Illuminate\Database\Seeder;

class PrimaryEducationStudentsSeeder extends Seeder
{
    use ManagesUsersProfiles, ResolvesAcademicEntities, SyncsRolePermissions;

    /**
     * Contraseña compartida por los estudiantes de prueba.
     */
    public const DEFAULT_PASSWORD = 'Estudiante12345!';

    /**
     * Crea estudiantes nuevos de Educación Primaria (EDPRI).
     */
    public function run(): void
    {
        $career = $this->getCareer('EDPRI');

        $students = [
            ['name' => 'Yerly Aymara Vásquez Lucero', 'cedula' => '15267143', 'email' => 'v15267143@upel.edu.ve', 'student_code' => 'EST-EDPRI-001', 'cohort' => '2021-I', 'current_period' => 1],
            ['name' => 'Luisbelys Geraldine Correa Garcia', 'cedula' => '20190193', 'email' => 'v20190193@upel.edu.ve', 'student_code' => 'EST-EDPRI-002', 'cohort' => '2021-I', 'current_period' => 1],
            ['name' => 'José De Jesús Herrera Bozzo', 'cedula' => '12459024', 'email' => 'v12459024@upel.edu.ve', 'student_code' => 'EST-EDPRI-003', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Nathaly Claret Subero Rodríguez', 'cedula' => '15545705', 'email' => 'v15545705@upel.edu.ve', 'student_code' => 'EST-EDPRI-004', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Nilsia De Jesús Rivas Meneses', 'cedula' => '15934968', 'email' => 'v15934968@upel.edu.ve', 'student_code' => 'EST-EDPRI-005', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Yessica Yesenia Suárez León', 'cedula' => '17384031', 'email' => 'v17384031@upel.edu.ve', 'student_code' => 'EST-EDPRI-006', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Cristiarbel Domínguez Blanco', 'cedula' => '17815966', 'email' => 'v17815966@upel.edu.ve', 'student_code' => 'EST-EDPRI-007', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Kleider Keith Rosamilia Rojas', 'cedula' => '18534451', 'email' => 'v18534451@upel.edu.ve', 'student_code' => 'EST-EDPRI-008', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Raymar Joseph Romero Romero', 'cedula' => '18930359', 'email' => 'v18930359@upel.edu.ve', 'student_code' => 'EST-EDPRI-009', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Yaskary María Bolívar Glod', 'cedula' => '20559360', 'email' => 'v20559360@upel.edu.ve', 'student_code' => 'EST-EDPRI-010', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Angeli Andreina Peraza Álvarez', 'cedula' => '20560773', 'email' => 'v20560773@upel.edu.ve', 'student_code' => 'EST-EDPRI-011', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Mariana Jose Quintero Martinez', 'cedula' => '20782755', 'email' => 'v20782755@upel.edu.ve', 'student_code' => 'EST-EDPRI-012', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Yisbely Maria Canelon Adrian', 'cedula' => '21192641', 'email' => 'v21192641@upel.edu.ve', 'student_code' => 'EST-EDPRI-013', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Stefany Del Valle Perez Rangel', 'cedula' => '21253160', 'email' => 'v21253160@upel.edu.ve', 'student_code' => 'EST-EDPRI-014', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Jorlene Victoria Vasquez Campos', 'cedula' => '21632071', 'email' => 'v21632071@upel.edu.ve', 'student_code' => 'EST-EDPRI-015', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Stefany Elizabeth Rodríguez Cordova', 'cedula' => '22281700', 'email' => 'v22281700@upel.edu.ve', 'student_code' => 'EST-EDPRI-016', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Yinetsy Lucia González Oropeza', 'cedula' => '22282645', 'email' => 'v22282645@upel.edu.ve', 'student_code' => 'EST-EDPRI-017', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Vanesa Marina Chacín Romero', 'cedula' => '24182276', 'email' => 'v24182276@upel.edu.ve', 'student_code' => 'EST-EDPRI-018', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Gloriana Isabel Vásquez Noguera', 'cedula' => '24465662', 'email' => 'v24465662@upel.edu.ve', 'student_code' => 'EST-EDPRI-019', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Wilniry Jean Carlis Mendez Acosta', 'cedula' => '24805344', 'email' => 'v24805344@upel.edu.ve', 'student_code' => 'EST-EDPRI-020', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Stefany Enmary Ledezma Cordero', 'cedula' => '26828521', 'email' => 'v26828521@upel.edu.ve', 'student_code' => 'EST-EDPRI-021', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'David Alejandro Rojas Guatarama', 'cedula' => '28306196', 'email' => 'v28306196@upel.edu.ve', 'student_code' => 'EST-EDPRI-022', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Airam Del Carmen Guaregua Luna', 'cedula' => '29665920', 'email' => 'v29665920@upel.edu.ve', 'student_code' => 'EST-EDPRI-023', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Moises Eduardo Castillo Romero', 'cedula' => '30633438', 'email' => 'v30633438@upel.edu.ve', 'student_code' => 'EST-EDPRI-024', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Alexanyela Del Valle Ugueto Rodríguez', 'cedula' => '30887695', 'email' => 'v30887695@upel.edu.ve', 'student_code' => 'EST-EDPRI-025', 'cohort' => '2025-II', 'current_period' => 1],
            ['name' => 'Jesús Ramon Torres Bello', 'cedula' => '7990129', 'email' => 'v7990129@upel.edu.ve', 'student_code' => 'EST-EDPRI-026', 'cohort' => '2025-II', 'current_period' => 1],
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
