<?php

namespace Database\Seeders\Professors;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class JosePenalozaSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public function run(): void
    {
        $this->seedProfessor(
            name: 'José Peñaloza',
            email: 'jose.penaloza.demo@upel.test',
            password: self::DEMO_PASSWORD,
            roles: [RoleEnum::Profesor],
            profileData: [
                'employee_code' => 'DEMO-PROF-106',
                'identity_document' => 'V-8.665.410',
                'department' => 'Investigación Educativa',
                'academic_title' => 'Doctor en Educación',
            ],
            subjectsByCareer: [
                'EDPRI' => ['Investigación I'],
            ],
        );
    }
}
