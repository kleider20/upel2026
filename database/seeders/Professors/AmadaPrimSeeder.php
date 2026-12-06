<?php

namespace Database\Seeders\Professors;

use App\Enums\Role as RoleEnum;
use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class AmadaPrimSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public function run(): void
    {
        $this->seedProfessor(
            name: 'Amada Prim',
            email: 'amada.prim@upel.edu.ve',
            password: 'DecanoProfesor12345!',
            roles: [
                RoleEnum::Profesor,
                RoleEnum::Decano,
            ],
            profileData: [
                'employee_code' => 'PROF-DEC-001',
                'identity_document' => 'V-12.345.678',
                'department' => 'Decanato',
                'academic_title' => 'Doctora en Educación',
            ],
        );
    }
}
