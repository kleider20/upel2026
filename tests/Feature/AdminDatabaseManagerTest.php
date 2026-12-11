<?php

use App\Enums\Role as RoleEnum;
use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\DatabaseManagerService;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('super admin can open the database manager', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get(route('admin.database-manager.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/dashboard/database-manager/index')
            ->has('connections')
            ->has('backups'));
});

test('administrators can open the database manager', function () {
    $administrator = User::factory()->create();
    $administrator->assignRole(RoleEnum::Admin->value);

    $this->actingAs($administrator)
        ->get(route('admin.database-manager.index'))
        ->assertOk();
});

test('deans cannot open the database manager', function () {
    $dean = User::factory()->create();
    $dean->assignRole(RoleEnum::Decano->value);

    $this->actingAs($dean)
        ->get(route('admin.database-manager.index'))
        ->assertForbidden();
});

test('database manager shows only database backup history', function () {
    Storage::fake('backup');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    Storage::disk('backup')->put('backup/database/db.zip', 'zip');

    SystemBackup::query()->create([
        'name' => 'db.zip', 'type' => 'database', 'disk' => 'backup', 'path' => 'backup/database/db.zip',
        'size_bytes' => 1, 'origin' => 'manual', 'status' => 'completed', 'user_id' => $superAdmin->id,
    ]);
    SystemBackup::query()->create([
        'name' => 'priv.zip', 'type' => 'files_private', 'disk' => 'backup', 'path' => 'backup/archivos/private/priv.zip',
        'size_bytes' => 1, 'origin' => 'manual', 'status' => 'completed', 'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)
        ->get(route('admin.database-manager.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/dashboard/database-manager/index')
            ->has('backups', 1)
            ->where('backups.0.name', 'db.zip')
            ->where('backups.0.status', 'completed'));
});

test('database manager create backup returns real error when backup fails', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    // Force missing B2 credentials to surface a real error message.
    config()->set('filesystems.disks.b2_backups.key', null);
    config()->set('filesystems.disks.b2_backups.secret', null);
    config()->set('filesystems.disks.b2_backups.bucket', null);
    config()->set('filesystems.disks.b2_backups.region', null);
    config()->set('filesystems.disks.b2_backups.endpoint', null);
    SystemSetting::set('backup_disk', 'b2_backups', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');

    $response = $this->actingAs($superAdmin)
        ->from(route('admin.database-manager.index'))
        ->post(route('admin.database-manager.backup'));

    $response->assertRedirect(route('admin.database-manager.index'));
    $response->assertSessionHas('error');
    expect(session('error'))->toBeString()->not->toBe('');
});

test('database manager sync global returns real reason on non sqlite', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->mock(DatabaseManagerService::class, function ($mock): void {
        $mock->shouldReceive('syncGlobalBackup')
            ->once()
            ->andThrow(new RuntimeException('La sincronización global solo está disponible para SQLite. Para MySQL/B2 usa "Crear respaldo de Base de Datos". (Motor actual: mysql)'));
    });

    $response = $this->actingAs($superAdmin)
        ->from(route('admin.database-manager.index'))
        ->post(route('admin.database-manager.sync-global'));

    $response->assertRedirect(route('admin.database-manager.index'));
    $response->assertSessionHas('error');
    expect(session('error'))->toContain('solo está disponible para SQLite');
});

test('super admin can update database storage settings', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $response = $this->actingAs($superAdmin)
        ->from(route('admin.database-manager.index'))
        ->post(route('admin.database-manager.storage.update'), [
            'database_storage_mode' => 'local',
            'db_backups_storage_mode' => 'both',
        ]);

    $response->assertRedirect(route('admin.database-manager.index'));
    $response->assertSessionHas('success');

    expect(SystemSetting::get('database_storage_mode'))->toBe('local')
        ->and(SystemSetting::get('db_backups_storage_mode'))->toBe('both')
        ->and(SystemSetting::get('database_storage_mode_explicit'))->toBe('true')
        ->and(SystemSetting::get('db_backups_storage_mode_explicit'))->toBe('true');
});

test('database manager index auto syncs storage and marks missing backup as no fisico', function () {
    Storage::fake('backup');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $backup = SystemBackup::query()->create([
        'name' => 'db-missing.zip',
        'type' => 'database',
        'disk' => 'backup',
        'path' => 'backup/database/db-missing.zip',
        'size_bytes' => 123,
        'origin' => 'manual',
        'status' => 'completed',
        'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)
        ->get(route('admin.database-manager.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/dashboard/database-manager/index')
            ->has('backups', 1)
            ->where('backups.0.id', $backup->id)
            ->where('backups.0.status', 'missing')
            ->where('backups.0.status_label', 'No físico'));

    expect($backup->fresh()->status)->toBe('missing');

    // EN: When the physical file reappears, auto-sync restores it to completed.
    // ES: Cuando el archivo físico reaparece, la auto-sincronización lo restaura a completado.
    Storage::disk('backup')->put('backup/database/db-missing.zip', 'zip-content');

    $this->actingAs($superAdmin)
        ->get(route('admin.database-manager.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('backups.0.status', 'completed')
            ->where('backups.0.status_label', 'Completado'));

    expect($backup->fresh()->status)->toBe('completed');
});
