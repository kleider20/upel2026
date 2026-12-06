<?php

namespace Database\Seeders\Professors;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class LeonardoDiazSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public function run(): void
    {
        $this->seedProfessor(
            name: 'Leonardo Díaz',
            email: 'leonardo.diaz.demo@upel.test',
            password: self::DEMO_PASSWORD,
            roles: [RoleEnum::Profesor],
            profileData: [
                'employee_code' => 'DEMO-PROF-105',
                'identity_document' => 'V-14.009.238',
                'department' => 'Ciencias Sociales',
                'academic_title' => 'Licenciado en Educación',
            ],
            subjectsByCareer: [
                'EDPRI' => ['Sociedad y Educación'],
            ],
        );
    }
}
