<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<int, string> */
    private const TABLES = [
        'users',
        'careers',
        'subjects',
        'student_profiles',
        'professor_profiles',
        'enrollments',
        'schedules',
        'admissions',
        'payments',
        'programs',
        'classrooms',
        'career_offerings',
        'evaluation_plans',
        'news_posts',
        'courses',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasColumn($tableName, 'nucleo_id')) {
                continue;
            }

            Schema::table($tableName, static function (Blueprint $table): void {
                $table->foreignId('nucleo_id')->nullable()->constrained('nucleos')->nullOnDelete()->index();
            });
        }

        Schema::table('users', static function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'sees_all_nucleos')) {
                $table->boolean('sees_all_nucleos')->default(false)->after('must_change_password');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->dropColumn('sees_all_nucleos');
        });

        foreach (array_reverse(self::TABLES) as $tableName) {
            Schema::table($tableName, static function (Blueprint $table): void {
                $table->dropConstrainedForeignId('nucleo_id');
            });
        }
    }
};
