<?php

use App\Enums\Role;
use App\Models\AcademicPeriod;
use App\Models\Career;
use App\Models\Enrollment;
use App\Models\EnrollmentWindowSetting;
use App\Models\StudentProfile;
use App\Models\Subject;
use App\Models\User;
use App\Services\StudentEnrollmentStatusService;
use Database\Seeders\Core\RolePermissionSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->service = app(StudentEnrollmentStatusService::class);
});

/**
 * Student with an active profile, enough to compute the enrollment status.
 * Estudiante con perfil activo, suficiente para calcular el estado de inscripción.
 */
function enrollmentStatusStudent(): User
{
    $career = Career::factory()->create(['code' => 'EDSTA', 'duration_periods' => 8]);

    $user = User::factory()->create(['must_change_password' => false]);
    $user->assignRole(Role::Estudiante->value);

    StudentProfile::factory()->create([
        'user_id' => $user->id,
        'career_id' => $career->id,
        'student_code' => 'EST-2026-040',
        'current_period' => 1,
        'cohort' => '2025-II',
    ]);

    return $user;
}

/**
 * Finished period used to place historical graded enrollments.
 * Período finalizado usado para ubicar inscripciones históricas calificadas.
 */
function enrollmentStatusPeriod(string $name, string $startsAt, string $endsAt): AcademicPeriod
{
    return AcademicPeriod::factory()->create([
        'name' => $name,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'is_active' => false,
    ]);
}

test('returns the empty payload for guests and non students', function () {
    $empty = $this->service->status(null);

    expect($empty['is_open'])->toBeFalse()
        ->and($empty['submitted'])->toBeFalse()
        ->and($empty['is_suspended'])->toBeFalse()
        ->and($empty['suspension_message'])->toBeNull()
        ->and($empty['url'])->toBe('')
        ->and($empty['reason'])->toBe('');

    $admin = User::factory()->create();
    $admin->assignRole(Role::Admin->value);

    $status = $this->service->status($admin);

    expect($status['is_open'])->toBeFalse()
        ->and($status['is_suspended'])->toBeFalse();
});

test('reports an open window for an active student without suspensions', function () {
    EnrollmentWindowSetting::query()->create([
        'opens_on' => now()->subMonth()->toDateString(),
        'closes_on' => now()->addMonth()->toDateString(),
        'mode' => EnrollmentWindowSetting::MODE_OPEN,
    ]);

    $user = enrollmentStatusStudent();

    $status = $this->service->status($user);

    expect($status['is_open'])->toBeTrue()
        ->and($status['is_suspended'])->toBeFalse()
        ->and($status['suspension_message'])->toBeNull()
        ->and($status['url'])->toBe(route('student.enrollment.index', absolute: false))
        ->and($status['opens_at'])->toMatch('/^\d{2}\/\d{2}\/\d{4}$/')
        ->and($status['closes_at'])->toMatch('/^\d{2}\/\d{2}\/\d{4}$/');
});

test('reports a manually closed window with its reason and dates', function () {
    EnrollmentWindowSetting::query()->create([
        'opens_on' => now()->subMonth()->toDateString(),
        'closes_on' => now()->addMonth()->toDateString(),
        'mode' => EnrollmentWindowSetting::MODE_CLOSED,
    ]);

    $user = enrollmentStatusStudent();

    $status = $this->service->status($user);

    expect($status['is_open'])->toBeFalse()
        ->and($status['is_suspended'])->toBeFalse()
        ->and($status['reason'])->toBe('manual');

    $message = $this->service->closedWindowMessage();

    expect($message)->toContain('La inscripción de materias está cerrada.')
        ->and($message)->toContain($status['opens_at'])
        ->and($message)->toContain($status['closes_at']);
});

test('the automatic mode only opens inside the configured date range', function () {
    $settings = EnrollmentWindowSetting::query()->create([
        'opens_on' => now()->addDay()->toDateString(),
        'closes_on' => now()->addDays(10)->toDateString(),
        'mode' => EnrollmentWindowSetting::MODE_AUTOMATIC,
    ]);

    $user = enrollmentStatusStudent();

    expect($this->service->status($user)['is_open'])->toBeFalse()
        ->and($this->service->status($user)['reason'])->toBe('before');

    $settings->update(['opens_on' => now()->subDay()->toDateString()]);

    expect($this->service->status($user)['is_open'])->toBeTrue();

    $settings->update([
        'opens_on' => now()->subDays(10)->toDateString(),
        'closes_on' => now()->subDays(2)->toDateString(),
    ]);

    expect($this->service->status($user)['is_open'])->toBeFalse()
        ->and($this->service->status($user)['reason'])->toBe('after');
});

test('the third failed attempt suspends the window with the institutional message', function () {
    EnrollmentWindowSetting::query()->create([
        'opens_on' => now()->subMonth()->toDateString(),
        'closes_on' => now()->addMonth()->toDateString(),
        'mode' => EnrollmentWindowSetting::MODE_OPEN,
    ]);

    $user = enrollmentStatusStudent();
    $career = Career::query()->firstWhere('code', 'EDSTA');

    $subject = Subject::factory()->create([
        'career_id' => $career->id,
        'code' => 'EDSTA-001',
        'period' => 1,
        'credits' => 4,
    ]);

    $older = enrollmentStatusPeriod('2024-II', '2024-09-01', '2025-01-31');
    $middle = enrollmentStatusPeriod('2025-I', '2025-02-01', '2025-07-31');
    $previous = enrollmentStatusPeriod('2025-II', '2025-09-15', '2026-01-31');

    foreach ([$older, $middle, $previous] as $period) {
        Enrollment::factory()->graded(3.0)->create([
            'student_id' => $user->id,
            'subject_id' => $subject->id,
            'academic_period_id' => $period->id,
        ]);
    }

    $status = $this->service->status($user);

    expect($status['is_suspended'])->toBeTrue()
        ->and($status['is_open'])->toBeFalse()
        ->and($status['suspension_message'])->toBe(StudentEnrollmentStatusService::SUSPENSION_MESSAGE)
        ->and($status['suspension_resolution'])->toBe('Por revisar');
});

test('the sheet closed message explains that the window is closed', function () {
    expect($this->service->closedSheetMessage())
        ->toBe('La planilla de inscripción no está disponible porque la ventana de inscripción está cerrada.')
        ->and($this->service->closedSaveMessage())
        ->toBe('La ventana de inscripciones está cerrada.');
});
