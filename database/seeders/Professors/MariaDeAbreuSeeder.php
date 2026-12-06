<?php

namespace Database\Seeders\Professors;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class MariaDeAbreuSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public function run(): void
    {
        $this->seedProfessor(
            name: 'María De Abreu',
            email: 'maria.deabreu.demo@upel.test',
            password: self::DEMO_PASSWORD,
            roles: [RoleEnum::Profesor],
            profileData: [
                'employee_code' => 'DEMO-PROF-102',
                'identity_document' => 'V-12.334.905',
                'department' => 'Educación Integral',
                'academic_title' => 'Magíster en Educación',
            ],
            subjectsByCareer: [
                'EDPRI' => ['Educación Alimentaria y Nutrición'],
            ],
        );
    }
}
