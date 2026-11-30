<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Los datos existentes pasan al primer núcleo (La Guaira). */
    public function up(): void
    {
        $firstNucleoId = DB::table('nucleos')->orderBy('id')->value('id');

        if ($firstNucleoId === null) {
            return;
        }

        foreach ([
            'users', 'careers', 'subjects', 'student_profiles', 'professor_profiles',
            'enrollments', 'schedules', 'admissions', 'payments', 'programs',
            'classrooms', 'career_offerings', 'evaluation_plans', 'news_posts', 'courses',
        ] as $table) {
            DB::table($table)->whereNull('nucleo_id')->update(['nucleo_id' => $firstNucleoId]);
        }
    }

    public function down(): void
    {
        // Los valores asignados se conservan: revertirlos dejaría registros huérfanos.
    }
};
