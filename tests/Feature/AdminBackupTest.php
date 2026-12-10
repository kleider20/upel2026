<?php

use App\Enums\Permission as PermissionEnum;
use App\Enums\Role as RoleEnum;
use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role as SpatieRole;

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
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/backups/index')
            ->has('settings')
            ->has('backups'));
});

test('non superadmins cannot access backups routes', function (RoleEnum $role) {
    $user = User::factory()->create();
    $user->assignRole($role->value);

    $this->actingAs($user)->get(route('admin.backups.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.backups.run'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.backups.settings.update'), [
        'enabled' => true,
        'frequency' => 'daily',
        'time' => '02:00',
        'retention_count' => 15,
    ])->assertForbidden();
})->with([
    'administrador' => RoleEnum::Admin,
    'decano' => RoleEnum::Decano,
]);

test('superadmin can create a manual backup on b2 disk', function () {
    Storage::fake('b2');
    config()->set('filesystems.disks.b2.bucket', 'respaldos-upel2026');
    SystemSetting::set('backup_disk', 'b2', 'backups');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->post(route('admin.backups.run'))
        ->assertRedirect()
        ->assertSessionHas('success');

    $backup = SystemBackup::query()->first();

    expect($backup)->not->toBeNull()
        ->and($backup->disk)->toBe('b2')
        ->and($backup->origin)->toBe('manual')
        ->and($backup->status)->toBe('completed')
        ->and($backup->size_bytes)->toBeGreaterThan(0)
        ->and($backup->user_id)->toBe($superAdmin->id);

    Storage::disk('b2')->assertExists($backup->path);
});

test('superadmin can download a backup', function () {
    Storage::fake('local');
    Storage::disk('local')->put('backups/database/test.sql.gz', 'backup-content');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $backup = SystemBackup::query()->create([
        'name' => 'test.sql.gz',
        'disk' => 'local',
        'path' => 'backups/database/test.sql.gz',
        'size_bytes' => 14,
        'origin' => 'manual',
        'status' => 'completed',
        'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)
        ->get(route('admin.backups.download', $backup))
        ->assertOk()
        ->assertDownload('test.sql.gz');
});

test('superadmin can delete a backup file and history record', function () {
    Storage::fake('b2');
    Storage::disk('b2')->put('backups/database/delete-me.sql.gz', 'backup-content');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $backup = SystemBackup::query()->create([
        'name' => 'delete-me.sql.gz',
        'disk' => 'b2',
        'path' => 'backups/database/delete-me.sql.gz',
        'size_bytes' => 14,
        'origin' => 'manual',
        'status' => 'completed',
        'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)
        ->delete(route('admin.backups.destroy', $backup))
        ->assertRedirect()
        ->assertSessionHas('success');

    Storage::disk('b2')->assertMissing('backups/database/delete-me.sql.gz');
    expect(SystemBackup::query()->whereKey($backup->id)->exists())->toBeFalse();
});

test('superadmin can save automatic backup settings', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->post(route('admin.backups.settings.update'), [
            'enabled' => true,
            'frequency' => 'weekly',
            'time' => '03:30',
            'retention_count' => 20,
            'auto_files' => 'both',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(SystemSetting::get('backup_auto_enabled'))->toBe('true')
        ->and(SystemSetting::get('backup_frequency'))->toBe('weekly')
        ->and(SystemSetting::get('backup_time'))->toBe('03:30')
        ->and(SystemSetting::get('backup_retention_count'))->toBe('20')
        ->and(SystemSetting::get('backup_auto_files'))->toBe('both');
});

test('automatic backup run applies retention policy', function () {
    Storage::fake('backup');
    SystemSetting::set('backup_disk', 'backup', 'backups');
    SystemSetting::set('backup_retention_count', '2', 'backups');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    // Create 2 existing completed backups.
    foreach (['old1.zip', 'old2.zip'] as $name) {
        Storage::disk('backup')->put('backup/database/'.$name, 'old');
        SystemBackup::query()->create([
            'name' => $name,
            'type' => 'database',
            'disk' => 'backup',
            'path' => 'backup/database/'.$name,
            'size_bytes' => 3,
            'origin' => 'automatic',
            'status' => 'completed',
            'user_id' => $superAdmin->id,
            'created_at' => now()->subMinutes(10),
        ]);
    }

    $this->artisan('backups:run --automatic --type=database')->assertSuccessful();

    expect(SystemBackup::query()->where('type', 'database')->where('status', 'completed')->count())->toBe(2);
});
