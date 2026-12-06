<?php

use App\Models\Campus;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\CampusContextResolver;
use App\Services\CampusService;
use App\Support\StudentEnrollment;
use Database\Seeders\Core\RolePermissionSeeder;
use Database\Seeders\System\SystemSettingSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(SystemSettingSeeder::class);
    app(CampusContextResolver::class)->useCampus(1);
});

test('el scope aísla los estudiantes del núcleo activo', function () {
    $carousel = Campus::query()->where('code', 'IPC-01')->firstOrFail();

    $deLaGuaira = User::factory()->create(['email' => 'lg@example.test', 'campus_id' => 1]);
    $deCaracas = User::factory()->create(['email' => 'cr@example.test', 'campus_id' => $carousel->id]);

    StudentProfile::factory()->for($deLaGuaira)->create([
        'campus_id' => 1,
        'student_code' => 'EST-LG-001',
    ]);
    StudentProfile::factory()->for($deCaracas)->create([
        'campus_id' => $carousel->id,
        'student_code' => 'EST-CR-001',
    ]);

    expect(User::query()->where('email', 'lg@example.test')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'cr@example.test')->exists())->toBeFalse()
        ->and(StudentProfile::query()->count())->toBe(1);
});

test('an admin with sees_all_campuses sees all students', function () {
    $otro = Campus::query()->where('code', 'IPMJMSM-01')->firstOrFail();

    User::factory()->create(['campus_id' => 1]);
    User::factory()->create(['campus_id' => $otro->id]);

    expect(User::query()->count())->toBe(1);

    app(CampusContextResolver::class)->seeAll();

    expect(User::query()->count())->toBe(2);
});

test('cambiar el núcleo activo actualiza la entidad académica de los documentos', function () {
    $campus = Campus::query()->where('code', 'IPC-01')->firstOrFail();

    app(CampusService::class)->updateCampusConfig(['campus_id' => $campus->id]);

    expect(app(CampusService::class)->getCurrentCampusId())->toBe($campus->id)
        ->and(app(CampusService::class)->getCurrentCampusFullName())->toBe('UPEL ? Instituto Pedag?gico de Caracas (IPC)')
        ->and(SystemSetting::get('campus_code'))->toBe('IPC-01')
        ->and(StudentEnrollment::entity())->toBe('UPEL ? Instituto Pedag?gico de Caracas (IPC)');
});

test('el c?digo de verificaci?n incluye el n?cleo y marca de tiempo', function () {
    $code = app(CampusService::class)->verificationCode();

    expect($code)->toMatch('/^[A-Z0-9]+(?:-[A-Z0-9]+)*-\\d{14}-[0-9A-F]{6}$/');
});
