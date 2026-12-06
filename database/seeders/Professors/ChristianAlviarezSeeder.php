<?php

namespace Database\Seeders\Professors;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class ChristianAlviarezSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public function run(): void
    {
        $this->seedProfessor(
            name: 'Christian Alviarez',
            email: 'christian.alviarez.demo@upel.test',
            password: self::DEMO_PASSWORD,
            roles: [RoleEnum::Profesor],
            profileData: [
                'employee_code' => 'DEMO-PROF-107',
                'identity_document' => 'V-17.452.881',
                'department' => 'Tecnología Educativa',
                'academic_title' => 'Especialista en Tecnología Educativa',
            ],
            subjectsByCareer: [
                'EDPRI' => ['TIC I'],
            ],
        );
    }
}
