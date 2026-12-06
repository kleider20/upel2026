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
    $carousel = Campus::query()->where('code', 'CR')->firstOrFail();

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
    $otro = Campus::query()->where('code', 'MR')->firstOrFail();

    User::factory()->create(['campus_id' => 1]);
    User::factory()->create(['campus_id' => $otro->id]);

    expect(User::query()->count())->toBe(1);

    app(CampusContextResolver::class)->seeAll();

    expect(User::query()->count())->toBe(2);
});

test('cambiar el núcleo activo actualiza la entidad académica de los documentos', function () {
    $campus = Campus::query()->where('code', 'CR')->firstOrFail();

    app(CampusService::class)->updateCampusConfig(['campus_id' => $campus->id]);

    expect(app(CampusService::class)->getCurrentCampusId())->toBe($campus->id)
        ->and(app(CampusService::class)->getCurrentCampusFullName())->toBe('EA Caracas')
        ->and(SystemSetting::get('campus_code'))->toBe('CR')
        ->and(StudentEnrollment::entity())->toBe('EA Caracas');
});

test('el código de verificación incluye el núcleo y marca de tiempo', function () {
    $code = app(CampusService::class)->verificationCode();

    expect($code)->toMatch('/^LG-\d{14}-[0-9A-F]{6}$/');
});
