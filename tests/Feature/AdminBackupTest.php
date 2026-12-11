<?php

use App\Enums\Permission as PermissionEnum;
use App\Enums\Role as RoleEnum;
use App\Models\SystemBackup;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\DatabaseBackupService;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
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

test('superadmin can open the backups schedule page', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get(route('admin.backups.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/backups/index')
            ->has('settings')
            ->has('summary')
            ->missing('backups'));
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
        'auto_files' => 'both',
        'disk' => 'local',
    ])->assertForbidden();
    $this->actingAs($user)->get(route('admin.file-backups.index'))->assertForbidden();
    $this->actingAs($user)->post(route('admin.file-backups.run'), ['type' => 'files_private'])->assertForbidden();
})->with([
    'administrador' => RoleEnum::Admin,
    'decano' => RoleEnum::Decano,
]);

test('superadmin can create a manual backup on b2 disk', function () {
    Storage::fake('b2_backups');
    config()->set('filesystems.disks.b2_backups.bucket', 'respaldos-upel2026');
    SystemSetting::set('backup_disk', 'b2_backups', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->post(route('admin.backups.run'))
        ->assertRedirect()
        ->assertSessionHas('success');

    $backup = SystemBackup::query()->first();

    expect($backup)->not->toBeNull()
        ->and($backup->disk)->toBe('b2_backups')
        ->and($backup->origin)->toBe('manual')
        ->and($backup->status)->toBe('completed')
        ->and($backup->size_bytes)->toBeGreaterThan(0)
        ->and($backup->user_id)->toBe($superAdmin->id);

    Storage::disk('b2_backups')->assertExists($backup->path);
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

test('superadmin can send a backup to the trash without deleting its file', function () {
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

    Storage::disk('b2')->assertExists('backups/database/delete-me.sql.gz');

    $trashed = SystemBackup::query()->withTrashed()->findOrFail($backup->id);

    expect($trashed->trashed())->toBeTrue()
        ->and($trashed->deleted_by)->toBe($superAdmin->id)
        ->and($trashed->purge_after)->not->toBeNull()
        ->and($trashed->purge_after?->isSameDay(now()->addDays(30)))->toBeTrue();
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
            'disk' => 'b2_backups',
            'trash_retention_days' => 15,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(SystemSetting::get('backup_auto_enabled'))->toBe('true')
        ->and(SystemSetting::get('backup_frequency'))->toBe('weekly')
        ->and(SystemSetting::get('backup_time'))->toBe('03:30')
        ->and(SystemSetting::get('backup_retention_count'))->toBe('20')
        ->and(SystemSetting::get('backup_auto_files'))->toBe('both')
        ->and(SystemSetting::get('backup_disk'))->toBe('b2_backups')
        ->and(SystemSetting::get('backup_disk_explicit'))->toBe('true')
        ->and(SystemSetting::get('backup_trash_retention_days'))->toBe('15');
});

test('automatic backup run applies retention policy', function () {
    Storage::fake('backup');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');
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

test('superadmin can open the file backups page', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->get(route('admin.file-backups.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/file-backups/index')
            ->has('backups')
            ->has('disk_label'));
});

test('superadmin can create a manual private files backup', function () {
    Storage::fake('backup');
    Storage::fake('local');
    config()->set('filesystems.documents_disk', 'local');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');
    Storage::disk('local')->put('private/admisiones/test.txt', 'demo');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->post(route('admin.file-backups.run'), ['type' => 'files_private'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $backup = SystemBackup::query()->where('type', 'files_private')->first();

    expect($backup)->not->toBeNull()
        ->and($backup->status)->toBe('completed')
        ->and($backup->disk)->toBe('backup')
        ->and($backup->path)->toStartWith('backup/archivos/private/');

    Storage::disk('backup')->assertExists($backup->path);
});

test('file backups page only lists file backup types', function () {
    Storage::fake('backup');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    Storage::disk('backup')->put('backup/database/db.zip', 'zip');
    Storage::disk('backup')->put('backup/archivos/private/priv.zip', 'zip');
    Storage::disk('backup')->put('backup/archivos/public/pub.zip', 'zip');

    SystemBackup::query()->create([
        'name' => 'db.zip', 'type' => 'database', 'disk' => 'backup', 'path' => 'backup/database/db.zip',
        'size_bytes' => 1, 'origin' => 'manual', 'status' => 'completed', 'user_id' => $superAdmin->id,
    ]);
    SystemBackup::query()->create([
        'name' => 'priv.zip', 'type' => 'files_private', 'disk' => 'backup', 'path' => 'backup/archivos/private/priv.zip',
        'size_bytes' => 1, 'origin' => 'manual', 'status' => 'completed', 'user_id' => $superAdmin->id,
        'created_at' => now()->subMinute(),
    ]);
    SystemBackup::query()->create([
        'name' => 'pub.zip', 'type' => 'files_public', 'disk' => 'backup', 'path' => 'backup/archivos/public/pub.zip',
        'size_bytes' => 1, 'origin' => 'manual', 'status' => 'completed', 'user_id' => $superAdmin->id,
        'created_at' => now(),
    ]);

    $response = $this->actingAs($superAdmin)
        ->get(route('admin.file-backups.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/file-backups/index')
            ->has('backups', 2));

    /** @var array<int, array<string, mixed>> $items */
    $items = $response->original->getData()['page']['props']['backups'];
    expect(collect($items)->pluck('type')->sort()->values()->all())->toBe(['files_private', 'files_public']);
});

test('file backup zip excludes gitignore and backup folders', function () {
    Storage::fake('backup');
    Storage::fake('local');
    config()->set('filesystems.documents_disk', 'local');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');
    Storage::disk('local')->put('admisiones/doc.txt', 'demo');
    Storage::disk('local')->put('.gitignore', '*');
    Storage::disk('local')->put('backups/old.zip', 'old');
    Storage::disk('local')->put('backup/nested.zip', 'old2');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->post(route('admin.file-backups.run'), ['type' => 'files_private'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $backup = SystemBackup::query()->where('type', 'files_private')->firstOrFail();
    expect($backup->path)->toStartWith('backup/archivos/private/')
        ->and($backup->path)->not->toContain('backup/backup/');

    $zipPath = Storage::disk('backup')->path($backup->path);
    $zip = new ZipArchive;
    $zip->open($zipPath);
    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }
    $zip->close();

    expect($names)->toContain('admisiones/doc.txt')
        ->and($names)->not->toContain('.gitignore')
        ->and($names)->not->toContain('backups/old.zip')
        ->and($names)->not->toContain('backup/nested.zip');
});

test('backup disk falls back to env when not explicitly configured', function () {
    config()->set('backup.disk', 'b2_backups');
    SystemSetting::query()->where('key', 'backup_disk')->delete();
    SystemSetting::query()->where('key', 'backup_disk_explicit')->delete();

    expect(app(DatabaseBackupService::class)->diskName())->toBe('b2_backups')
        ->and(app(DatabaseBackupService::class)->diskPreference())->toBe('b2_backups');
});

test('explicit backup disk setting overrides env default', function () {
    config()->set('backup.disk', 'b2_backups');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');

    expect(app(DatabaseBackupService::class)->diskName())->toBe('backup');
});

test('superadmin can open the backups trash page', function () {
    Storage::fake('b2');
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $backup = SystemBackup::query()->create([
        'name' => 'trash-me.zip',
        'type' => 'database',
        'disk' => 'b2',
        'path' => 'backup/database/trash-me.zip',
        'size_bytes' => 10,
        'origin' => 'manual',
        'status' => 'completed',
        'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)->delete(route('admin.backups.destroy', $backup));
    $this->actingAs($superAdmin)->get(route('admin.backups.trash'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/backups/trash')
            ->has('backups', 1)
            ->where('retention_days', 30)
            ->where('backups.0.name', 'trash-me.zip')
            ->where('backups.0.created_by', $superAdmin->name)
            ->where('backups.0.deleted_by', $superAdmin->name));
});

test('superadmin can restore a backup from the trash', function () {
    Storage::fake('b2');
    Storage::disk('b2')->put('backup/database/restore-me.zip', 'zip-content');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $backup = SystemBackup::query()->create([
        'name' => 'restore-me.zip',
        'type' => 'database',
        'disk' => 'b2',
        'path' => 'backup/database/restore-me.zip',
        'size_bytes' => 11,
        'origin' => 'manual',
        'status' => 'completed',
        'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)->delete(route('admin.backups.destroy', $backup));

    $this->actingAs($superAdmin)
        ->post(route('admin.backups.restore', $backup->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    $restored = SystemBackup::query()->findOrFail($backup->id);

    expect($restored->trashed())->toBeFalse()
        ->and($restored->deleted_by)->toBeNull()
        ->and($restored->purge_after)->toBeNull()
        ->and(Storage::disk('b2')->exists('backup/database/restore-me.zip'))->toBeTrue();
});

test('superadmin can permanently delete a trashed backup and audit the actor', function () {
    Storage::fake('b2');
    Storage::disk('b2')->put('backup/database/purge-me.zip', 'zip-content');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $backup = SystemBackup::query()->create([
        'name' => 'purge-me.zip',
        'type' => 'database',
        'disk' => 'b2',
        'path' => 'backup/database/purge-me.zip',
        'size_bytes' => 11,
        'origin' => 'manual',
        'status' => 'completed',
        'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)->delete(route('admin.backups.destroy', $backup));

    $this->actingAs($superAdmin)
        ->delete(route('admin.backups.force-delete', $backup->id))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(SystemBackup::query()->withTrashed()->whereKey($backup->id)->exists())->toBeFalse()
        ->and(Storage::disk('b2')->exists('backup/database/purge-me.zip'))->toBeFalse();

    $log = DB::table('system_logs')
        ->where('message', 'Respaldo eliminado permanentemente')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();

    $context = json_decode((string) $log->context, true);

    expect($context['actor'])->toBe($superAdmin->name)
        ->and($context['name'])->toBe('purge-me.zip')
        ->and($context['disk'])->toBe('b2')
        ->and($context['path'])->toBe('backup/database/purge-me.zip');
});

test('backups purge command deletes expired trash entries as system actor', function () {
    Storage::fake('b2');
    Storage::disk('b2')->put('backup/database/expired.zip', 'zip-content');

    $backup = SystemBackup::query()->create([
        'name' => 'expired.zip',
        'type' => 'database',
        'disk' => 'b2',
        'path' => 'backup/database/expired.zip',
        'size_bytes' => 10,
        'origin' => 'automatic',
        'status' => 'completed',
        'user_id' => null,
    ]);

    $backup->forceFill([
        'deleted_by' => null,
        'purge_after' => now()->subDay(),
    ])->save();
    $backup->delete();

    $this->artisan('backups:purge-trash')->assertSuccessful();

    expect(SystemBackup::query()->withTrashed()->whereKey($backup->id)->exists())->toBeFalse()
        ->and(Storage::disk('b2')->exists('backup/database/expired.zip'))->toBeFalse();

    $log = DB::table('system_logs')
        ->where('message', 'Respaldo eliminado permanentemente')
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();

    $context = json_decode((string) $log->context, true);

    expect($context['actor'])->toBe('Sistema automático')
        ->and($context['actor_id'])->toBeNull()
        ->and($context['name'])->toBe('expired.zip');
});

test('superadmin can sync backup storage and import missing db records', function () {
    Storage::fake('backup');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');
    Storage::disk('backup')->put('backup/database/upel-db-2026-01-01-000000.zip', 'zip');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $this->actingAs($superAdmin)
        ->post(route('admin.database-manager.sync-storage'))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(SystemBackup::query()->where('path', 'backup/database/upel-db-2026-01-01-000000.zip')->count())->toBe(1);

    Storage::disk('backup')->delete('backup/database/upel-db-2026-01-01-000000.zip');

    $this->actingAs($superAdmin)
        ->post(route('admin.database-manager.sync-storage'))
        ->assertRedirect();

    $backup = SystemBackup::query()->where('path', 'backup/database/upel-db-2026-01-01-000000.zip')->first();

    expect($backup)->not->toBeNull()
        ->and($backup->status)->toBe('missing');
});

test('superadmin can update file backup storage settings', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $response = $this->actingAs($superAdmin)
        ->from(route('admin.file-backups.index'))
        ->post(route('admin.file-backups.storage.update'), [
            'documents_storage_mode' => 'b2',
            'file_backups_storage_mode' => 'local',
        ]);

    $response->assertRedirect(route('admin.file-backups.index'));
    $response->assertSessionHas('success');

    expect(SystemSetting::get('documents_storage_mode'))->toBe('b2')
        ->and(SystemSetting::get('file_backups_storage_mode'))->toBe('local')
        ->and(SystemSetting::get('documents_storage_mode_explicit'))->toBe('true')
        ->and(SystemSetting::get('file_backups_storage_mode_explicit'))->toBe('true');
});

test('file backups index auto syncs storage and marks missing backup as no fisico', function () {
    Storage::fake('backup');
    SystemSetting::set('backup_disk', 'local', 'backups');
    SystemSetting::set('backup_disk_explicit', 'true', 'backups');

    $superAdmin = User::factory()->create();
    $superAdmin->assignRole(RoleEnum::SuperAdmin->value);

    $backup = SystemBackup::query()->create([
        'name' => 'files-missing.zip',
        'type' => 'files_private',
        'disk' => 'backup',
        'path' => 'backup/archivos/private/files-missing.zip',
        'size_bytes' => 123,
        'origin' => 'manual',
        'status' => 'completed',
        'user_id' => $superAdmin->id,
    ]);

    $this->actingAs($superAdmin)
        ->get(route('admin.file-backups.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/file-backups/index')
            ->has('backups', 1)
            ->where('backups.0.id', $backup->id)
            ->where('backups.0.status', 'missing')
            ->where('backups.0.status_label', 'No físico'));

    expect($backup->fresh()->status)->toBe('missing');

    // EN: When the physical file reappears, auto-sync restores it to completed.
    // ES: Cuando el archivo físico reaparece, la auto-sincronización lo restaura a completado.
    Storage::disk('backup')->put('backup/archivos/private/files-missing.zip', 'zip-content');

    $this->actingAs($superAdmin)
        ->get(route('admin.file-backups.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('backups.0.status', 'completed')
            ->where('backups.0.status_label', 'Completado'));

    expect($backup->fresh()->status)->toBe('completed');
});
