<?php

namespace Database\Seeders;

use Database\Seeders\Administration\AdminSeeder;
use Database\Seeders\Admissions\AdmissionSeeder;
use Database\Seeders\Banners\BannerSlideSeeder;
use Database\Seeders\Careers\AcademicSeeder;
use Database\Seeders\Courses\CourseProgramSeeder;
use Database\Seeders\Databases\DatabaseConnectionSeeder;
use Database\Seeders\EmailTemplates\PlantillasCorreoSeeder;
use Database\Seeders\News\NewsPostSeeder;
use Database\Seeders\Schedules\ClassroomSeeder;
use Database\Seeders\System\SystemSettingSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * EN: Default seed entry point: `php artisan db:seed`.
 * ES: Semilla por defecto: `php artisan db:seed`.
 *
 * EN: Seeds CoreSeeder + demo data. For production use
 * `php artisan db:seed --class=CoreSeeder`.
 * ES: Siembra CoreSeeder + datos demo. Para producción usa
 * `php artisan db:seed --class=CoreSeeder`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            CoreSeeder::class,
            SystemSettingSeeder::class,
            DatabaseConnectionSeeder::class,
            AcademicSeeder::class,
            BannerSlideSeeder::class,
            NewsPostSeeder::class,
            CourseProgramSeeder::class,
            CourseSeeder::class,
            ClassroomSeeder::class,
            AdminSeeder::class,
            StudentsSeeder::class,
            CurriculaSeeder::class,
            ProfessorsSeeder::class,
            HighSchoolsSeeder::class,
            AdmissionSeeder::class,
            PlantillasCorreoSeeder::class,
        ]);
    }
}
