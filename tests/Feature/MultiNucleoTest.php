<?php

use App\Models\Nucleo;
use App\Models\StudentProfile;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\NucleoContextResolver;
use App\Services\NucleoService;
use App\Support\StudentEnrollment;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SystemSettingSeeder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(SystemSettingSeeder::class);
    app(NucleoContextResolver::class)->useNucleo(1);
});

test('el scope aísla los estudiantes del núcleo activo', function () {
    $carousel = Nucleo::query()->where('codigo', 'CR')->firstOrFail();

    $deLaGuaira = User::factory()->create(['email' => 'lg@example.test', 'nucleo_id' => 1]);
    $deCaracas = User::factory()->create(['email' => 'cr@example.test', 'nucleo_id' => $carousel->id]);

    StudentProfile::factory()->for($deLaGuaira)->create([
        'nucleo_id' => 1,
        'student_code' => 'EST-LG-001',
    ]);
    StudentProfile::factory()->for($deCaracas)->create([
        'nucleo_id' => $carousel->id,
        'student_code' => 'EST-CR-001',
    ]);

    expect(User::query()->where('email', 'lg@example.test')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'cr@example.test')->exists())->toBeFalse()
        ->and(StudentProfile::query()->count())->toBe(1);
});

test('el administrador con sees_all_nucleos ve todos los estudiantes', function () {
    $otro = Nucleo::query()->where('codigo', 'MR')->firstOrFail();

    User::factory()->create(['nucleo_id' => 1]);
    User::factory()->create(['nucleo_id' => $otro->id]);

    expect(User::query()->count())->toBe(1);

    app(NucleoContextResolver::class)->seeAll();

    expect(User::query()->count())->toBe(2);
});

test('cambiar el núcleo activo actualiza la entidad académica de los documentos', function () {
    $nucleo = Nucleo::query()->where('codigo', 'CR')->firstOrFail();

    app(NucleoService::class)->updateNucleoConfig(['nucleo_id' => $nucleo->id]);

    expect(app(NucleoService::class)->getCurrentNucleoId())->toBe($nucleo->id)
        ->and(app(NucleoService::class)->getCurrentNucleoNombreCompleto())->toBe('EA Caracas')
        ->and(SystemSetting::get('nucleo_codigo'))->toBe('CR')
        ->and(StudentEnrollment::entity())->toBe('EA Caracas');
});

test('el código de verificación incluye el núcleo y marca de tiempo', function () {
    $code = app(NucleoService::class)->verificationCode();

    expect($code)->toMatch('/^LG-\d{14}-[0-9A-F]{6}$/');
});
