<?php

namespace Database\Seeders\Professors;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class BenildeFigueroaSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public function run(): void
    {
        $this->seedProfessor(
            name: 'Benilde Figueroa',
            email: 'benilde.figueroa.demo@upel.test',
            password: self::DEMO_PASSWORD,
            roles: [RoleEnum::Profesor],
            profileData: [
                'employee_code' => 'DEMO-PROF-104',
                'identity_document' => 'V-10.556.773',
                'department' => 'Pedagogía',
                'academic_title' => 'Magíster en Educación',
            ],
            subjectsByCareer: [
                'EDPRI' => ['Fundamentos de la Educación Primaria'],
            ],
        );
    }
}
