<?php

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SuspensionResolution;
use App\Models\AcademicPeriod;
use App\Models\Career;
use App\Models\Enrollment;
use App\Models\EnrollmentWindowSetting;
use App\Models\StudentProfile;
use App\Models\StudentSuspension;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\StudentSuspendedNotification;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

/**
 * Student with three consecutive failures in the same subject.
 * Estudiante con tres reprobazos consecutivos de la misma materia.
 *
 * @return array{student: User, subject: Subject, code: string}
 */
function studentWithThreeFailures(): array
{
    $career = Career::factory()->create(['code' => 'EDPRI']);

    $student = User::factory()->create(['must_change_password' => false]);
    $student->assignRole(Role::Estudiante->value);

    $code = 'EST-SUSP-001';
    StudentProfile::factory()->create([
        'user_id' => $student->id,
        'career_id' => $career->id,
        'student_code' => $code,
        'current_period' => 1,
    ]);

    $subject = Subject::factory()->create([
        'career_id' => $career->id,
        'period' => 1,
        'credits' => 4,
    ]);

    foreach (['2024-I', '2024-II', '2025-I'] as $name) {
        $period = AcademicPeriod::factory()->create([
            'name' => $name,
            'is_active' => $name === '2025-I',
        ]);

        Enrollment::factory()->graded(3.0)->create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'academic_period_id' => $period->id,
        ]);
    }

    return compact('student', 'subject', 'code');
}

/**
 * Administrative user of the given nucleus.
 * Usuario administrativo del núcleo indicado.
 */
function suspensionActor(Role $role, int $nucleoId = 1): User
{
    $actor = User::factory()->create(['campus_id' => $nucleoId]);
    $actor->assignRole($role->value);

    return $actor;
}

test('coordinador, decano, admin y superadmin pueden gestionar suspensiones e inscripciones manuales', function () {
    foreach ([Role::CoordinadorAcademico, Role::Decano, Role::Admin, Role::SuperAdmin] as $role) {
        $model = SpatieRole::findByName($role->value);

        expect($model->hasPermissionTo(Permission::StudentsSuspensionManage->value))->toBeTrue()
            ->and($model->hasPermissionTo(Permission::EnrollmentsManage->value))->toBeTrue();
    }

    $personal = SpatieRole::findByName(Role::PersonalAdministrativo->value);

    expect($personal->hasPermissionTo(Permission::StudentsSuspensionManage->value))->toBeFalse()
        ->and($personal->hasPermissionTo(Permission::EnrollmentsManage->value))->toBeFalse();
});

test('el tercer reprobazo crea el caso, avisa una sola vez y oculta la inscripción', function () {
    Notification::fake();

    ['student' => $student, 'subject' => $subject] = studentWithThreeFailures();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('studentEnrollment.is_suspended', true)
            ->where('studentEnrollment.suspension_resolution', 'Por revisar'));

    $suspension = StudentSuspension::query()->where('user_id', $student->id)->firstOrFail();

    expect($suspension->resolution)->toBe(SuspensionResolution::Pendiente)
        ->and($suspension->subject_ids)->toBe([$subject->id])
        ->and($suspension->notified_at)->not->toBeNull();

    Notification::assertSentToTimes($student, StudentSuspendedNotification::class, 1);

    $this->actingAs($student)->get(route('dashboard'))->assertOk();

    expect(StudentSuspension::query()->where('user_id', $student->id)->count())->toBe(1);
    Notification::assertSentToTimes($student, StudentSuspendedNotification::class, 1);
});

test('la decisión de control de estudios aparece en la planilla del estudiante', function () {
    openStudentSuspensionEnrollmentWindow();

    ['student' => $student] = studentWithThreeFailures();
    $actor = suspensionActor(Role::CoordinadorAcademico);

    $this->actingAs($student)->get(route('dashboard'));

    $suspension = StudentSuspension::query()->where('user_id', $student->id)->firstOrFail();

    $this->actingAs($actor)
        ->put(route('admin.suspensions.update', ['suspension' => $suspension->id]), [
            'resolution' => SuspensionResolution::HastaFecha->value,
            'ends_at' => now()->addMonth()->toDateString(),
            'notes' => 'Según reglamento vigente.',
        ])
        ->assertRedirect();

    expect($suspension->fresh()->resolution)->toBe(SuspensionResolution::HastaFecha);

    $this->actingAs($student)
        ->get(route('student.enrollment.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('enrollment.suspension.resolution', 'hasta_fecha')
            ->where('enrollment.suspension.reviewed', true)
            ->where('enrollment.suspension.detail', fn (string $detail): bool => str_contains($detail, 'Podrás inscribirte nuevamente')));
});

test('la resolución con fecha exige una fecha futura', function () {
    ['student' => $student] = studentWithThreeFailures();
    $actor = suspensionActor(Role::Decano);

    $this->actingAs($student)->get(route('dashboard'));
    $suspension = StudentSuspension::query()->where('user_id', $student->id)->firstOrFail();

    $this->actingAs($actor)
        ->put(route('admin.suspensions.update', ['suspension' => $suspension->id]), [
            'resolution' => SuspensionResolution::HastaFecha->value,
            'ends_at' => '',
        ])
        ->assertSessionHasErrors('ends_at');

    expect($suspension->fresh()->resolution)->toBe(SuspensionResolution::Pendiente);
});

test('el personal administrativo no puede resolver suspensiones', function () {
    ['student' => $student] = studentWithThreeFailures();
    $actor = User::factory()->create(['campus_id' => 1]);
    $actor->assignRole(Role::PersonalAdministrativo->value);

    $this->actingAs($student)->get(route('dashboard'));
    $suspension = StudentSuspension::query()->where('user_id', $student->id)->firstOrFail();

    $this->actingAs($actor)
        ->put(route('admin.suspensions.update', ['suspension' => $suspension->id]), [
            'resolution' => SuspensionResolution::Levantada->value,
        ])
        ->assertForbidden();
});

test('el coordinador solo resuelve suspensiones de su núcleo', function () {
    ['student' => $student] = studentWithThreeFailures();
    $actor = suspensionActor(Role::CoordinadorAcademico, 2);

    $this->actingAs($student)->get(route('dashboard'));
    $suspension = StudentSuspension::query()->where('user_id', $student->id)->firstOrFail();

    $this->actingAs($actor)
        ->put(route('admin.suspensions.update', ['suspension' => $suspension->id]), [
            'resolution' => SuspensionResolution::Levantada->value,
        ])
        ->assertForbidden();

    $this->actingAs($actor)
        ->get(route('admin.suspensions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('suspensions.total', 0));
});

test('el decano puede inscribir manualmente fuera de ventana y queda auditado', function () {
    openStudentSuspensionEnrollmentWindow();

    ['student' => $student, 'subject' => $subject, 'code' => $code] = studentWithThreeFailures();
    $actor = suspensionActor(Role::Decano);

    $this->actingAs($student)->get(route('student.enrollment.index'))->assertOk();

    $this->actingAs($actor)
        ->post(route('admin.students.manual-enrollment', ['student' => $code]), [
            'subject_ids' => [$subject->id],
            'reason' => 'Corrección de nota pendiente.',
        ])
        ->assertRedirect();

    expect(Enrollment::query()
        ->where('student_id', $student->id)
        ->where('subject_id', $subject->id)
        ->exists())->toBeTrue();

    expect(DB::table('system_logs')
        ->where('message', 'Inscripción manual realizada')
        ->where('context', 'like', '%Corrección de nota pendiente.%')
        ->exists())->toBeTrue();
});

test('la inscripción manual rechaza materias inexistentes', function () {
    ['code' => $code] = studentWithThreeFailures();
    $actor = suspensionActor(Role::CoordinadorAcademico);

    $this->actingAs($actor)
        ->post(route('admin.students.manual-enrollment', ['student' => $code]), [
            'subject_ids' => [999999],
            'reason' => 'Error de carga.',
        ])
        ->assertSessionHasErrors('subject_ids.0');
});

/**
 * Enrollment window open for this file's tests.
 * Ventana de inscripción abierta para las pruebas de este archivo.
 */
function openStudentSuspensionEnrollmentWindow(): void
{
    EnrollmentWindowSetting::query()->create([
        'opens_on' => '2026-11-01',
        'closes_on' => '2026-12-15',
        'mode' => EnrollmentWindowSetting::MODE_OPEN,
    ]);
}
