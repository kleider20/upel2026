<?php

use App\Enums\Role;
use App\Models\AcademicPeriod;
use App\Models\Career;
use App\Models\Enrollment;
use App\Models\Schedule;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Teacher with an assigned subject and active student in that career.
 * Docente con una materia asignada y estudiante activo de esa carrera.
 *
 * @return array{professor: User, career: Career, subject: Subject, student: User}
 */
function professorStudentScenario(): array
{
    $career = Career::factory()->create();
    $subject = Subject::factory()->for($career)->create();

    $schedule = Schedule::factory()->for($career)->create([
        'period' => 1,
        'cohort' => '2026-I',
    ]);

    $professor = User::factory()->create(['name' => 'Ana Pérez']);
    $professor->assignRole(Role::Profesor->value);

    $schedule->subjects()->attach($subject->id, [
        'position' => 1,
        'professor_id' => $professor->id,
    ]);

    $student = User::factory()->create(['name' => 'Kleider Keith Rosamilia Rojas']);
    $student->assignRole(Role::Estudiante->value);

    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'career_id' => $career->id,
        'status' => 'is_active',
        'student_code' => 'EST-2026-001',
        'current_period' => 1,
    ]);

    Enrollment::factory()->create([
        'student_id' => $student->id,
        'subject_id' => $subject->id,
        'academic_period_id' => AcademicPeriod::factory()->create()->id,
        'final_grade' => 8.5,
        'status' => 'aprobado',
    ]);

    return compact('professor', 'career', 'subject', 'student');
}

test('el docente ve el perfil público del estudiante de su materia', function () {
    ['professor' => $professor, 'career' => $career, 'student' => $student] = professorStudentScenario();

    $this->actingAs($professor)
        ->get(route('professor.students.show', ['student' => 'EST-2026-001']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('professor/students/show')
            ->where('student.name', $student->name)
            ->where('student.career', $career->name)
            ->where('student.average', 8.5)
            ->missing('student.email')
            ->missing('student.address')
            ->missing('student.documents'));
});

test('el docente sin materias asignadas no ve el perfil del estudiante', function () {
    professorStudentScenario();

    $other = User::factory()->create();
    $other->assignRole(Role::Profesor->value);

    $this->actingAs($other)
        ->get(route('professor.students.show', ['student' => 'EST-2026-001']))
        ->assertNotFound();
});

test('un estudiante no puede abrir el perfil público por la ruta docente', function () {
    ['student' => $student] = professorStudentScenario();

    $this->actingAs($student)
        ->get(route('professor.students.show', ['student' => 'EST-2026-001']))
        ->assertForbidden();
});
