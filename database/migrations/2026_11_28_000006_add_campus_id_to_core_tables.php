<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * EN: Core tables that belong to a campus.
     * ES: Tablas núcleo que pertenecen a una sede.
     *
     * @var array<int, string>
     */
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

    /**
     * Run the migrations.
     * EN: Add campus_id to core tables and sees_all_campuses to users.
     * ES: Agrega campus_id a tablas núcleo y sees_all_campuses a users.
     */
    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (Schema::hasColumn($tableName, 'campus_id')) {
                continue;
            }

            Schema::table($tableName, static function (Blueprint $table): void {
                $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete()->index();
            });
        }

        Schema::table('users', static function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'sees_all_campuses')) {
                $table->boolean('sees_all_campuses')->default(false)->after('must_change_password');
            }
        });
    }

    /**
     * Reverse the migrations.
     * EN: Remove campus_id from core tables and sees_all_campuses from users.
     * ES: Elimina campus_id de tablas núcleo y sees_all_campuses de users.
     */
    public function down(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->dropColumn('sees_all_campuses');
        });

        foreach (array_reverse(self::TABLES) as $tableName) {
            Schema::table($tableName, static function (Blueprint $table): void {
                $table->dropConstrainedForeignId('campus_id');
            });
        }
    }
};
