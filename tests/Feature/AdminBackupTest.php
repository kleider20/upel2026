<?php

use App\Enums\Permission as PermissionEnum;
use App\Enums\Role as RoleEnum;
use App\Models\User;
use App\Services\BackupService;
use Database\Seeders\Core\RolePermissionSeeder;
use Spatie\Permission\Models\Role as SpatieRole;
use Symfony\Component\Process\ExecutableFinder;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('only the superadmin role receives the backups permission', function () {
    expect(SpatieRole::findByName(RoleEnum::SuperAdmin->value)->hasPermissionTo(PermissionEnum::BackupsManage->value))
        ->toBeTrue()
        ->and(SpatieRole::findByName(RoleEnum::Admin->value)->hasPermissionTo(PermissionEnum::BackupsManage->value))
        ->toBeFalse();
});

test('superadmin can open the backups page', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get(route('admin.backups.index'))
        ->assertOk();
});

test('administrators and deans cannot open the backups page', function (RoleEnum $role) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    $this->actingAs($user)
        ->get(route('admin.backups.index'))
        ->assertForbidden();
})->with([
    'administrador' => RoleEnum::Admin,
    'decano' => RoleEnum::Decano,
]);

test('superadmin can run a manual backup', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->mock(BackupService::class, function ($mock): void {
        $mock->shouldReceive('run')
            ->once()
            ->andReturn(['ok' => true, 'message' => 'Respaldo creado.']);
    });

    $this->actingAs($superAdmin)
        ->post(route('admin.backups.run'))
        ->assertRedirect()
        ->assertSessionHas('success', 'Respaldo creado.');
});

test('a failed manual backup flashes an error', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->mock(BackupService::class, function ($mock): void {
        $mock->shouldReceive('run')
            ->once()
            ->andReturn(['ok' => false, 'message' => 'El respaldo falló.']);
    });

    $this->actingAs($superAdmin)
        ->post(route('admin.backups.run'))
        ->assertRedirect()
        ->assertSessionHas('error', 'El respaldo falló.');
});

test('connection test reports missing credentials without touching the network', function () {
    config()->set('filesystems.disks.backblaze.key', null);

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->post(route('admin.backups.test-connection'))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect(app(BackupService::class)->status()['configured'])->toBeFalse();
});

test('manual backup refuses to run without an encryption password', function () {
    config()->set('filesystems.disks.backblaze.key', 'key');
    config()->set('filesystems.disks.backblaze.secret', 'secret');
    config()->set('filesystems.disks.backblaze.bucket', 'bucket');
    config()->set('filesystems.disks.backblaze.endpoint', 'https://example.com');
    config()->set('backup.backup.password', null);

    $result = app(BackupService::class)->run();

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('BACKUP_PASSWORD');
});

test('manual backup refuses when the database dump binary is missing', function () {
    config()->set('database.default', 'mysql');
    config()->set('database.connections.mysql.driver', 'mysql');
    config()->set('filesystems.disks.backblaze.key', 'key');
    config()->set('filesystems.disks.backblaze.secret', 'secret');
    config()->set('filesystems.disks.backblaze.bucket', 'bucket');
    config()->set('filesystems.disks.backblaze.endpoint', 'https://example.com');
    config()->set('backup.backup.password', 'secret');

    $finder = Mockery::mock(ExecutableFinder::class);
    $finder->shouldReceive('find')->with('mysqldump')->andReturn(null);

    $result = (new BackupService($finder))->run();

    config()->set('database.default', 'sqlite');

    expect($result['ok'])->toBeFalse()
        ->and($result['message'])->toContain('mysqldump');
});

test('non superadmins cannot run or test backups', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleEnum::Admin->value);

    $this->actingAs($administrator)->post(route('admin.backups.run'))->assertForbidden();
    $this->actingAs($administrator)->post(route('admin.backups.test-connection'))->assertForbidden();
});
