<?php

namespace Database\Seeders;

use Database\Seeders\Administration\AdminSeeder;
use Database\Seeders\Admissions\AdmissionSeeder;
use Database\Seeders\Banners\BannerSlideSeeder;
use Database\Seeders\Careers\AcademicSeeder;
use Database\Seeders\Courses\CourseProgramSeeder;
use Database\Seeders\Databases\DatabaseConnectionSeeder;
use Database\Seeders\News\NewsPostSeeder;
use Database\Seeders\Schedules\ClassroomSeeder;
use Database\Seeders\System\SystemSettingSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Default seed entry point: `php artisan db:seed`.
 * Semilla por defecto: `php artisan db:seed`.
 *
 * Seeds CoreSeeder + demo data. For production use
 * `php artisan db:seed --class=CoreSeeder`.
 * Siembra CoreSeeder + datos demo. Para producci?n usa
 * `php artisan db:seed --class=CoreSeeder`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            CoreSeeder::class,
            CampusesSeeder::class,
            SystemSettingSeeder::class,
            DatabaseConnectionSeeder::class,
            AcademicSeeder::class,
            BannerSlideSeeder::class,
            NewsPostSeeder::class,
            CourseProgramSeeder::class,
            ClassroomSeeder::class,
            AdminSeeder::class,
            StudentsSeeder::class,
            CurriculaSeeder::class,
            ProfessorsSeeder::class,
            HighSchoolsSeeder::class,
            AdmissionSeeder::class,
        ]);
    }
}
