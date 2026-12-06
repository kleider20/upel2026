<?php

namespace Database\Seeders\Professors;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class EdiliaDiazSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public function run(): void
    {
        $this->seedProfessor(
            name: 'Edilia Díaz',
            email: 'edilia.diaz@upel.edu.ve',
            password: 'Profesor12345!',
            roles: [RoleEnum::Profesor],
            profileData: [
                'employee_code' => 'PROF-101',
                'identity_document' => 'V-9.874.112',
                'department' => 'Lengua y Literatura',
                'academic_title' => 'Licenciada en Educación',
            ],
            subjectsByCareer: [
                'EDPRI' => ['Introducción al Estudio de la Lengua'],
            ],
        );
    }
}
