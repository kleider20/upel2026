<?php

declare(strict_types=1);

namespace Database\Seeders\Students;

use Database\Seeders\Concerns\ManagesUsersProfiles;
use Illuminate\Database\Seeder;

class GeographyHistoryStudentsSeeder extends Seeder
{
    use ManagesUsersProfiles;

    public const DEFAULT_PASSWORD = 'Estudiante12345!';

    public function run(): void
    {
        $this->seedStudentsBatch(
            careerCode: 'GEHIS',
            defaultPassword: self::DEFAULT_PASSWORD,
            students: [
                ['name' => 'Richard Alexander González Azpurua', 'cedula' => '11031317', 'email' => 'v11031317@upel.edu.ve', 'student_code' => 'EST-GEHIS-001', 'cohort' => '2025-II'],
                ['name' => 'Keila Hermelina Cordero Keila', 'cedula' => '14139141', 'email' => 'v14139141@upel.edu.ve', 'student_code' => 'EST-GEHIS-002', 'cohort' => '2025-II'],
                ['name' => 'Yanata Josefina Alonzo De Boxill', 'cedula' => '15545793', 'email' => 'v15545793@upel.edu.ve', 'student_code' => 'EST-GEHIS-003', 'cohort' => '2025-II'],
                ['name' => 'Mary Luz Romero González', 'cedula' => '15780718', 'email' => 'v15780718@upel.edu.ve', 'student_code' => 'EST-GEHIS-004', 'cohort' => '2025-II'],
                ['name' => 'Jesús Gregorio Linares Salazar', 'cedula' => '17153142', 'email' => 'v17153142@upel.edu.ve', 'student_code' => 'EST-GEHIS-005', 'cohort' => '2025-II'],
                ['name' => 'Angel Luis Rey Gil', 'cedula' => '18039759', 'email' => 'v18039759@upel.edu.ve', 'student_code' => 'EST-GEHIS-006', 'cohort' => '2025-II'],
                ['name' => 'Sandra Delgado Briceño', 'cedula' => '18072884', 'email' => 'v18072884@upel.edu.ve', 'student_code' => 'EST-GEHIS-007', 'cohort' => '2025-II'],
                ['name' => 'Joulieth Del Valle Díaz Salazar', 'cedula' => '18535052', 'email' => 'v18535052@upel.edu.ve', 'student_code' => 'EST-GEHIS-008', 'cohort' => '2025-II'],
                ['name' => 'Jesús Alberto Osorio García', 'cedula' => '30092296', 'email' => 'v30092296@upel.edu.ve', 'student_code' => 'EST-GEHIS-009', 'cohort' => '2025-II'],
                ['name' => 'Genesis Albanis Lozano Colmenares', 'cedula' => '31308762', 'email' => 'v31308762@upel.edu.ve', 'student_code' => 'EST-GEHIS-010', 'cohort' => '2025-II'],
                ['name' => 'Albert Ignacio Montiel Colón', 'cedula' => '31748199', 'email' => 'v31748199@upel.edu.ve', 'student_code' => 'EST-GEHIS-011', 'cohort' => '2025-II'],
                ['name' => 'Dorianny Alberlyn Martínez Cedeño', 'cedula' => '34805942', 'email' => 'v34805942@upel.edu.ve', 'student_code' => 'EST-GEHIS-012', 'cohort' => '2025-II'],
            ],
        );
    }
}
