<?php

use App\Enums\Role;
use App\Models\AcademicPeriod;
use App\Models\Career;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);

    $this->admin = User::factory()->create(['campus_id' => 1]);
    $this->admin->assignRole(Role::Admin->value);

    $this->career = Career::factory()->create([
        'campus_id' => 1,
        'code' => 'EDPRI',
        'name' => 'Educación Primaria',
    ]);

    $this->period = AcademicPeriod::factory()->create();
    $this->cohort = '2025-I';
});

function honorStudent(Career $career, string $status = 'is_active', int $nucleoId = 1, ?string $cohort = '2025-I'): StudentProfile
{
    $user = User::factory()->create(['campus_id' => $nucleoId]);

    return StudentProfile::factory()->for($user)->create([
        'campus_id' => $nucleoId,
        'career_id' => $career->id,
        'status' => $status,
        'cohort' => $cohort,
    ]);
}

function grade(StudentProfile $profile, Subject $subject, ?float $finalGrade, int $nucleoId = 1): Enrollment
{
    return Enrollment::factory()->create([
        'campus_id' => $nucleoId,
        'student_id' => $profile->user_id,
        'subject_id' => $subject->id,
        'academic_period_id' => AcademicPeriod::query()->first()?->id ?? AcademicPeriod::factory()->create()->id,
        'final_grade' => $finalGrade,
        'status' => $finalGrade === null ? 'cursando' : ($finalGrade >= Subject::PASSING_GRADE ? 'aprobado' : 'reprobado'),
    ]);
}

function honorSubject(Career $career, int $credits = 4, int $nucleoId = 1): Subject
{
    return Subject::factory()->create([
        'campus_id' => $nucleoId,
        'career_id' => $career->id,
        'credits' => $credits,
    ]);
}

test('honor roll requires grades view permission', function () {
    $user = User::factory()->create(['campus_id' => 1]);
    $user->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($user)
        ->get(route('admin.honor-roll.index'))
        ->assertForbidden();
});

test('honor roll computes weighted index, includes failed grades, excludes null grades', function () {
    $career = $this->career;
    $profile = honorStudent($career, cohort: $this->cohort);

    // CA4 subject with grade 10 -> 40 | Materia CA4 con nota 10 -> 40
    grade($profile, honorSubject($career, 4), 10.0);

    // CA2 subject on probation with grade 0 -> 0 (included; counts in denominator) | Materia CA2 aplazada con nota 0 -> 0 (incluida; cuenta en denominador)
    grade($profile, honorSubject($career, 2), 0.0);

    // CA4 subject with no final grade -> excluded from numerator and denominator | Materia CA4 sin nota definitiva -> excluida de numerador y denominador
    grade($profile, honorSubject($career, 4), null);

    // Index = (10*4 + 0*2) / (4 + 2) = 40 / 6 = 6.67 ; credits taken = 6 | Índice = (10*4 + 0*2) / (4 + 2) = 40 / 6 = 6.67 ; créditos cursados = 6
    $this->actingAs($this->admin)
        ->get(route('admin.honor-roll.index', ['career' => 'EDPRI', 'cohort' => $this->cohort]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/honor-roll')
            ->where('selectedCareer.code', 'EDPRI')
            ->where('selectedCohort', $this->cohort)
            ->has('topStudents', 1)
            ->where('topStudents.0.indice_general', 6.67)
            ->where('topStudents.0.creditos_cursados', 6)
        );
});

test('honor roll excludes students without grades and students not activo', function () {
    $career = $this->career;

    $active = honorStudent($career, 'is_active', cohort: $this->cohort);
    grade($active, honorSubject($career, 4), 9.0);

    $suspended = honorStudent($career, 'suspendido', cohort: $this->cohort);
    grade($suspended, honorSubject($career, 4), 10.0);

    $graduated = honorStudent($career, 'egresado', cohort: $this->cohort);
    grade($graduated, honorSubject($career, 4), 10.0);

    $noGrades = honorStudent($career, 'is_active', cohort: $this->cohort);
    grade($noGrades, honorSubject($career, 4), null);

    $this->actingAs($this->admin)
        ->get(route('admin.honor-roll.index', ['career' => 'EDPRI', 'cohort' => $this->cohort]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('topStudents', 1)
            ->where('topStudents.0.user_id', $active->user_id)
        );
});

test('honor roll breaks ties by credits cursados desc and limits to top 3 per career and cohort', function () {
    $career = $this->career;

    $mk = function (int $credits, float $gradeValue, string $cohort) use ($career) {
        $profile = honorStudent($career, cohort: $cohort);
        grade($profile, honorSubject($career, $credits), $gradeValue);

        return $profile;
    };

    // Must not compete in another cohort: | En otra cohorte no debe competir:
    $mk(8, 10.0, '2024-I');

    $mk(4, 8.0, $this->cohort);
    $b = $mk(8, 8.0, $this->cohort);  // index 8, 8 credits -> 1st | índice 8, 8 créditos -> 1.º
    $mk(2, 8.0, $this->cohort);
    $mk(4, 8.0, $this->cohort);

    $this->actingAs($this->admin)
        ->get(route('admin.honor-roll.index', ['career' => 'EDPRI', 'cohort' => $this->cohort]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('topStudents', 3)
            ->where('topStudents.0.user_id', $b->user_id)
            ->where('topStudents.0.creditos_cursados', 8)
        );
});

test('honor roll filters by career and cohort', function () {
    $primary = $this->career;
    $literature = Career::factory()->create(['campus_id' => 1, 'code' => 'LENLI', 'name' => 'Lengua y Literatura']);

    $p = honorStudent($primary, cohort: $this->cohort);
    grade($p, honorSubject($primary, 4), 10.0);

    $l = honorStudent($literature, cohort: '2024-II');
    grade($l, honorSubject($literature, 4), 10.0);

    $this->actingAs($this->admin)
        ->get(route('admin.honor-roll.index', ['career' => 'LENLI', 'cohort' => '2024-II']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCareer.code', 'LENLI')
            ->where('selectedCohort', '2024-II')
            ->has('topStudents', 1)
            ->where('topStudents.0.user_id', $l->user_id)
        );
});

test('student belongs to ingress cohort even when repeating a course in a later period', function () {
    $career = $this->career;
    $profile = honorStudent($career, cohort: '2025-II');
    // failed on probation and re-enrolled in a later period: stays in incoming cohort | reprobada aplazada y reinscripción en período posterior: sigue en su cohorte de ingreso
    grade($profile, honorSubject($career, 4), 0.0);
    grade($profile, honorSubject($career, 4), 8.0);

    $this->actingAs($this->admin)
        ->get(route('admin.honor-roll.index', ['career' => 'EDPRI', 'cohort' => '2025-II']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCohort', '2025-II')
            ->has('topStudents', 1)
            ->where('topStudents.0.user_id', $profile->user_id)
        );
});

test('cohorts are listed most recent first and most recent is default', function () {
    $career = $this->career;

    honorStudent($career, cohort: '2025-I');
    honorStudent($career, cohort: '2026-I');
    honorStudent($career, cohort: '2025-II');

    $this->actingAs($this->admin)
        ->get(route('admin.honor-roll.index', ['career' => 'EDPRI']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('cohorts', ['2026-I', '2025-II', '2025-I'])
            ->where('selectedCohort', '2026-I')
        );
});

test('honor roll defaults to EDPRI career', function () {
    honorStudent($this->career, cohort: $this->cohort);

    $this->actingAs($this->admin)
        ->get(route('admin.honor-roll.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('selectedCareer.code', 'EDPRI')
        );
});
