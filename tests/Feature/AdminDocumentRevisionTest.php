<?php

use App\Enums\AdmissionDocumentStatus;
use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\AdmissionDocumentRevision;
use App\Models\Campus;
use App\Models\CampusMoveOperation;
use App\Models\Career;
use App\Models\Enrollment;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\Core\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
});

/**
 * User with the directory permission on the given nucleus.
 * Usuario con el permiso del directorio en el núcleo indicado.
 */
function revisionActor(Role $role, int $nucleoId = 1): User
{
    $actor = User::factory()->create(['campus_id' => $nucleoId]);
    $actor->assignRole($role->value);

    return $actor;
}

/**
 * File with a physical folder and a registered document.
 * Expediente con una carpeta física y un documento registrado.
 */
function revisionAdmission(string $cedula, int $nucleoId = 1, ?string $type = null): Admission
{
    $admission = Admission::factory()->create([
        'id_number' => $cedula,
        'campus_id' => $nucleoId,
    ]);

    $dir = 'admissions/'.$nucleoId.'/'.preg_replace('/\D+/', '', $cedula);
    $type ??= AdmissionDocumentType::Cedula->value;
    $path = $dir.'/'.$type.'/documento.pdf';

    Storage::disk('local')->put($path, 'contenido de prueba');

    AdmissionDocument::factory()->create([
        'admission_id' => $admission->id,
        'type' => $type,
        'path' => $path,
        'original_name' => 'documento.pdf',
        'mime_type' => 'application/pdf',
        'size' => 100,
    ]);

    return $admission;
}

test('mover un documento a un destino sin ese tipo lo deja oficial y conserva su estado', function () {
    $source = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $target = revisionAdmission('22222222', 1, AdmissionDocumentType::NotasCertificadas->value);

    $document = $source->documents()->firstOrFail();
    $document->update(['status' => AdmissionDocumentStatus::Validado->value, 'original_name' => 'cedula.pdf']);
    Storage::disk('local')->put($document->path, 'contenido');

    $this->actingAs(revisionActor(Role::CoordinadorAcademico))
        ->post(route('admin.document-directory.move-document'), [
            'document_id' => $document->id,
            'target_id' => $target->id,
        ])
        ->assertRedirect();

    expect($source->documents()->where('type', AdmissionDocumentType::Cedula->value)->exists())->toBeFalse()
        ->and($target->documents()->where('type', AdmissionDocumentType::Cedula->value)->exists())->toBeTrue();

    $moved = $target->documents()->where('type', AdmissionDocumentType::Cedula->value)->firstOrFail();

    expect($moved->status)->toBe(AdmissionDocumentStatus::Validado->value)
        ->and($moved->path)->toBe('admissions/1/22222222/cedula/documento.pdf')
        ->and(Storage::disk('local')->exists('admissions/1/22222222/cedula/documento.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('admisiones/sede/1/11111111/cedula/documento.pdf'))->toBeFalse();

    expect(DB::table('system_logs')->where('message', 'Documento movido entre expedientes')->exists())->toBeTrue();
});

test('mover un documento a un destino que ya tiene ese tipo crea revisión pendiente', function () {
    $source = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $target = revisionAdmission('22222222', 1, AdmissionDocumentType::Cedula->value);

    $document = $source->documents()->firstOrFail();
    $document->update(['original_name' => 'nuevo.pdf']);
    Storage::disk('local')->put($document->path, 'nuevo contenido');

    $officialBefore = $target->documents()->firstOrFail()->path;

    $this->actingAs(revisionActor(Role::CoordinadorAcademico))
        ->post(route('admin.document-directory.move-document'), [
            'document_id' => $document->id,
            'target_id' => $target->id,
        ])
        ->assertRedirect();

    expect($source->documents()->exists())->toBeFalse()
        ->and($target->documents()->where('type', AdmissionDocumentType::Cedula->value)->count())->toBe(1)
        ->and($target->documents()->firstOrFail()->path)->toBe($officialBefore)
        ->and(Storage::disk('local')->exists($officialBefore))->toBeTrue();

    $revision = AdmissionDocumentRevision::query()
        ->where('admission_id', $target->id)
        ->where('type', AdmissionDocumentType::Cedula->value)
        ->firstOrFail();

    expect($revision->status)->toBe(AdmissionDocumentStatus::Pendiente->value)
        ->and($revision->path)->toBe('admissions/1/22222222/revision/revision_cedula.pdf')
        ->and($revision->original_name)->toBe('nuevo.pdf')
        ->and(Storage::disk('local')->exists('admissions/1/22222222/revision/revision_cedula.pdf'))->toBeTrue();

    expect(DB::table('system_logs')->where('message', 'Documento movido como revisión pendiente')->exists())->toBeTrue();
});

test('cannot mover otro documento del mismo tipo mientras hay revisión pendiente', function () {
    $target = revisionAdmission('22222222', 1, AdmissionDocumentType::Cedula->value);

    AdmissionDocumentRevision::factory()->create([
        'admission_id' => $target->id,
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'path' => 'admissions/1/22222222/revision/revision_cedula.pdf',
    ]);

    $source = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $document = $source->documents()->firstOrFail();
    Storage::disk('local')->put($document->path, 'contenido');

    $this->actingAs(revisionActor(Role::CoordinadorAcademico))
        ->post(route('admin.document-directory.move-document'), [
            'document_id' => $document->id,
            'target_id' => $target->id,
        ])
        ->assertStatus(422);

    expect($source->documents()->exists())->toBeTrue()
        ->and(AdmissionDocumentRevision::query()->where('admission_id', $target->id)->count())->toBe(1);
});

test('aprobar una revisión envía el oficial anterior a la papelera y ocupa su lugar como validado', function () {
    $target = revisionAdmission('22222222', 1, AdmissionDocumentType::Cedula->value);
    $official = $target->documents()->firstOrFail();
    Storage::disk('local')->put($official->path, 'original');

    $revisionPath = 'admissions/1/22222222/revision/revision_cedula.pdf';
    Storage::disk('local')->put($revisionPath, 'revision');

    $revision = AdmissionDocumentRevision::factory()->create([
        'admission_id' => $target->id,
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'original_name' => 'nuevo.pdf',
        'path' => $revisionPath,
        'mime_type' => 'application/pdf',
        'size' => 100,
    ]);

    $officialPath = $official->path;

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.revisions.approve', ['revision' => $revision->id]))
        ->assertRedirect();

    $official = $target->documents()->where('type', AdmissionDocumentType::Cedula->value)->firstOrFail();

    expect(AdmissionDocumentRevision::query()->whereKey($revision->id)->exists())->toBeFalse()
        ->and($official->status)->toBe(AdmissionDocumentStatus::Validado->value)
        ->and($official->original_name)->toBe('nuevo.pdf')
        ->and($official->path)->toBe($officialPath)
        ->and(Storage::disk('local')->exists($officialPath))->toBeTrue()
        ->and(Storage::disk('local')->exists($revisionPath))->toBeFalse()
        ->and(Storage::disk('local')->get($officialPath))->toBe('revision');

    expect(collect(Storage::disk('local')->allFiles('admisiones/sede/papelera'))->isNotEmpty())->toBeTrue()
        ->and(DB::table('system_logs')->where('message', 'Revisión de documento aprobada')->exists())->toBeTrue();
});

test('rechazar una revisión la deja listada y el archivo permanece', function () {
    $target = revisionAdmission('22222222', 1, AdmissionDocumentType::Cedula->value);
    $revisionPath = 'admissions/1/22222222/revision/revision_cedula.pdf';
    Storage::disk('local')->put($revisionPath, 'revision');

    $revision = AdmissionDocumentRevision::factory()->create([
        'admission_id' => $target->id,
        'type' => AdmissionDocumentType::Cedula->value,
        'status' => AdmissionDocumentStatus::Pendiente->value,
        'path' => $revisionPath,
    ]);

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.revisions.reject', ['revision' => $revision->id]), [
            'notes' => 'No se lee.',
        ])
        ->assertRedirect();

    $revision = $revision->fresh();

    expect($revision->status)->toBe(AdmissionDocumentStatus::Rechazado->value)
        ->and($revision->notes)->toBe('No se lee.')
        ->and($revision->reviewed_at)->not->toBeNull()
        ->and(Storage::disk('local')->exists($revisionPath))->toBeTrue();

    expect(DB::table('system_logs')->where('message', 'Revisión de documento rechazada')->exists())->toBeTrue();
});

test('reintentar una revisión rechazada la elimina y mueve el archivo a la papelera', function () {
    $target = revisionAdmission('22222222', 1, AdmissionDocumentType::Cedula->value);
    $revisionPath = 'admissions/1/22222222/revision/revision_cedula.pdf';
    Storage::disk('local')->put($revisionPath, 'revision');

    $revision = AdmissionDocumentRevision::factory()->rejected()->create([
        'admission_id' => $target->id,
        'type' => AdmissionDocumentType::Cedula->value,
        'path' => $revisionPath,
    ]);

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.revisions.retry', ['revision' => $revision->id]))
        ->assertRedirect();

    expect(AdmissionDocumentRevision::query()->whereKey($revision->id)->exists())->toBeFalse()
        ->and(Storage::disk('local')->exists($revisionPath))->toBeFalse()
        ->and(collect(Storage::disk('local')->allFiles('admisiones/sede/papelera'))->isNotEmpty())->toBeTrue();

    expect(DB::table('system_logs')->where('message', 'Revisión de documento reintentada')->exists())->toBeTrue();
});

test('sin permiso de núcleo no se puede mover un documento a otro núcleo', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $source = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $target = revisionAdmission('22222222', $otro->id, AdmissionDocumentType::NotasCertificadas->value);

    $document = $source->documents()->firstOrFail();
    Storage::disk('local')->put($document->path, 'contenido');

    $this->actingAs(revisionActor(Role::CoordinadorAcademico, 1))
        ->post(route('admin.document-directory.move-document'), [
            'document_id' => $document->id,
            'target_id' => $target->id,
        ])
        ->assertForbidden();

    expect($source->documents()->exists())->toBeTrue();
});

test('Mover documento entre núcleos exige admissions.move-nucleo + users.move-nucleo + users.manage', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $source = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $target = revisionAdmission('22222222', $otro->id, AdmissionDocumentType::NotasCertificadas->value);

    $document = $source->documents()->firstOrFail();
    Storage::disk('local')->put($document->path, 'contenido');

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.move-document'), [
            'document_id' => $document->id,
            'target_id' => $target->id,
        ])
        ->assertRedirect();

    expect($source->documents()->exists())->toBeFalse()
        ->and($target->documents()->where('type', AdmissionDocumentType::Cedula->value)->exists())->toBeTrue();
});

test('admissions.move-nucleo es otorgable pero exige users.move-nucleo y users.manage', function () {
    expect(SpatieRole::findByName(Role::SuperAdmin->value)->hasPermissionTo(Permission::AdmissionsMoveCampus->value))->toBeTrue()
        ->and(SpatieRole::findByName(Role::Admin->value)->hasPermissionTo(Permission::AdmissionsMoveCampus->value))->toBeTrue()
        ->and(SpatieRole::findByName(Role::Decano->value)->hasPermissionTo(Permission::AdmissionsMoveCampus->value))->toBeFalse()
        ->and(SpatieRole::findByName(Role::CoordinadorAcademico->value)->hasPermissionTo(Permission::AdmissionsMoveCampus->value))->toBeFalse();

    expect(SpatieRole::findByName(Role::SuperAdmin->value)->hasPermissionTo(Permission::UsersMoveCampus->value))->toBeTrue()
        ->and(SpatieRole::findByName(Role::Admin->value)->hasPermissionTo(Permission::UsersMoveCampus->value))->toBeTrue()
        ->and(SpatieRole::findByName(Role::Decano->value)->hasPermissionTo(Permission::UsersMoveCampus->value))->toBeFalse()
        ->and(SpatieRole::findByName(Role::SuperAdmin->value)->hasPermissionTo(Permission::UsersManage->value))->toBeTrue();
});

test('un usuario sin permiso no can change de núcleo', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $admission = revisionAdmission('11111111', 1);

    $this->actingAs(revisionActor(Role::CoordinadorAcademico, 1))
        ->post(route('admin.document-directory.move-campus', ['admission' => $admission->id]), [
            'campus_id' => $otro->id,
        ])
        ->assertForbidden();

    expect($admission->fresh()->campus_id)->toBe(1);
});

test('cambiar de núcleo mueve carpeta, documentos, admisión, usuario y perfil sin tocar historial académico', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $user = User::factory()->create(['campus_id' => 1]);
    $admission = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $admission->update(['converted_user_id' => $user->id]);

    $profile = StudentProfile::factory()->create([
        'user_id' => $user->id,
        'campus_id' => 1,
        'identity_document' => '11111111',
    ]);

    $document = $admission->documents()->firstOrFail();
    $oldPath = $document->path;

    $enrollment = Enrollment::factory()->create([
        'campus_id' => 1,
        'student_id' => $user->id,
    ]);

    Storage::disk('local')->put('admissions/1/11111111/cedula/extra.pdf', 'extra');

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.move-campus', ['admission' => $admission->id]), [
            'campus_id' => $otro->id,
        ])
        ->assertRedirect();

    $admission = $admission->fresh();
    $document = $document->fresh();

    expect($admission->campus_id)->toBe($otro->id)
        ->and($document->path)->toBe('admisiones/sede/'.$otro->id.'/11111111/cedula/documento.pdf')
        ->and(Storage::disk('local')->exists('admisiones/sede/'.$otro->id.'/11111111/cedula/documento.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('admisiones/sede/'.$otro->id.'/11111111/cedula/extra.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists($oldPath))->toBeFalse()
        ->and($user->fresh()->campus_id)->toBe($otro->id)
        ->and($profile->fresh()->campus_id)->toBe($otro->id);

    // Enrollments keep the nucleus where they were taken. | Las inscripciones conservan el núcleo donde se cursaron.
    expect($enrollment->fresh()->campus_id)->toBe(1);

    expect(DB::table('system_logs')->where('message', 'Expediente cambiado de núcleo')->exists())->toBeTrue();
});

test('cambiar de núcleo con carpeta destino existente fusiona sin sobrescribir', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $admission = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $document = $admission->documents()->firstOrFail();

    $targetBase = 'admisiones/sede/'.$otro->id.'/11111111';
    Storage::disk('local')->put($targetBase.'/extra.txt', 'no colisiona');
    // Old file with no database record that clashes with the official document path. | Archivo viejo sin registro en BD que choca con la ruta del documento oficial.
    Storage::disk('local')->put($targetBase.'/cedula/documento.pdf', 'viejo sin registro');

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.move-campus', ['admission' => $admission->id]), [
            'campus_id' => $otro->id,
        ])
        ->assertRedirect();

    expect(Storage::disk('local')->exists($targetBase.'/cedula/documento.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->get($targetBase.'/cedula/documento.pdf'))->toBe('contenido de prueba')
        ->and(Storage::disk('local')->exists($targetBase.'/extra.txt'))->toBeTrue()
        ->and($document->fresh()->path)->toBe($targetBase.'/cedula/documento.pdf');

    // The old file with no record stays in `en_revision`, not overwritten. | El archivo viejo sin registro queda en `en_revision`, sin sobrescribirse.
    expect(collect(Storage::disk('local')->allFiles($targetBase.'/en_revision'))->isNotEmpty())->toBeTrue();
});

test('la búsqueda de destinos requiere dos caracteres, acota núcleo y limita a veinte', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();

    Admission::factory()->create(['campus_id' => 1, 'first_name' => 'Ana', 'last_name' => 'Pérez', 'id_number' => '10000001']);
    Admission::factory()->create(['campus_id' => $otro->id, 'first_name' => 'Ana', 'last_name' => 'Gómez', 'id_number' => '10000002']);

    $actor = revisionActor(Role::CoordinadorAcademico, 1);

    // Fewer than two characters return no results. | Menos de dos caracteres no devuelve resultados.
    $this->actingAs($actor)
        ->getJson(route('admin.document-directory.destinations', ['search' => 'A']))
        ->assertOk()
        ->assertJsonCount(0, 'results');

    // Without permission, own nucleus only. | Sin permiso, solo núcleo propio.
    $this->actingAs($actor)
        ->getJson(route('admin.document-directory.destinations', ['search' => 'Ana']))
        ->assertOk()
        ->assertJsonCount(1, 'results')
        ->assertJsonPath('results.0.campus_id', 1);

    // Moving loose documents crosses nuclei with the matching permission. | Mover documentos sueltos cruza núcleos con permiso correspondiente.
    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->getJson(route('admin.document-directory.destinations', ['search' => 'Ana']))
        ->assertOk()
        ->assertJsonCount(2, 'results');

    // Search by ID number or code. | Búsqueda por cédula o código.
    $admission = Admission::query()->where('id_number', '10000001')->firstOrFail();

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->getJson(route('admin.document-directory.destinations', ['search' => '10000001']))
        ->assertOk()
        ->assertJsonPath('results.0.id', $admission->id);

    // Maximum twenty results. | Máximo veinte resultados.
    $career = Career::factory()->create();
    Admission::factory()->count(25)->create(['campus_id' => 1, 'first_name' => 'Ana', 'career_id' => $career->id]);

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->getJson(route('admin.document-directory.destinations', ['search' => 'Ana']))
        ->assertOk()
        ->assertJsonCount(20, 'results');
});

test('admin no can edit sus propios permisos', function () {
    $actor = revisionActor(Role::Admin, 1);
    $adminRole = SpatieRole::findByName(Role::Admin->value);

    $this->actingAs($actor)
        ->put(route('admin.roles.users.update', ['user' => $actor->id]), [
            'roles' => [$adminRole->id],
            'permissions' => [],
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('permissions');
});

test('users.move-nucleo cambia solo usuario y perfil', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $user = User::factory()->create(['campus_id' => 1]);
    $profile = StudentProfile::factory()->create(['user_id' => $user->id, 'campus_id' => 1]);

    $admission = revisionAdmission('11111111', 1);
    $admission->update(['converted_user_id' => $user->id]);
    $document = $admission->documents()->firstOrFail();

    $this->actingAs(revisionActor(Role::Admin))
        ->post(route('admin.users.move-campus', ['user' => $user->id]), [
            'campus_id' => $otro->id,
        ])
        ->assertRedirect();

    expect($user->fresh()->campus_id)->toBe($otro->id)
        ->and($profile->fresh()->campus_id)->toBe($otro->id)
        ->and($admission->fresh()->campus_id)->toBe(1)
        ->and($document->fresh()->path)->toBe($document->path)
        ->and(DB::table('system_logs')->where('message', 'Usuario cambiado de núcleo')->exists())->toBeTrue();
});

test('users.move-nucleo requiere users.manage', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $user = User::factory()->create(['campus_id' => 1]);
    $actor = revisionActor(Role::CoordinadorAcademico, 1);
    $actor->givePermissionTo(Permission::UsersMoveCampus->value);

    $this->actingAs($actor)
        ->post(route('admin.users.move-campus', ['user' => $user->id]), [
            'campus_id' => $otro->id,
        ])
        ->assertForbidden();

    expect($user->fresh()->campus_id)->toBe(1);
});

test('campus_id null no se trata como núcleo LG id=1', function () {
    $lg = Campus::query()->where('code', 'LG-01')->firstOrFail();
    $admission = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $admission->update(['campus_id' => null]);

    // `—` does not mean id=1; LG can be chosen if there is no current nucleus. | `—` no significa id=1; puede elegirse LG si no hay núcleo actual.
    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.move-campus', ['admission' => $admission->id]), [
            'campus_id' => $lg->id,
        ])
        ->assertRedirect();

    $operation = CampusMoveOperation::query()->firstOrFail();

    expect($admission->fresh()->campus_id)->toBe($lg->id)
        ->and($operation->old_campus_id)->toBeNull()
        ->and($operation->new_campus_id)->toBe($lg->id)
        ->and(Storage::disk('local')->exists('admisiones/sede/'.$lg->id.'/11111111/cedula/documento.pdf'))->toBeTrue();
});

test('cambiar de núcleo registra historial y permite rollback admin si nada cambió después', function () {
    $otro = Campus::query()->where('code', 'IPC-01')->firstOrFail();
    $user = User::factory()->create(['campus_id' => 1]);
    $admission = revisionAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $admission->update(['converted_user_id' => $user->id]);
    $profile = StudentProfile::factory()->create(['user_id' => $user->id, 'campus_id' => 1, 'identity_document' => '11111111']);

    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.move-campus', ['admission' => $admission->id]), [
            'campus_id' => $otro->id,
        ])
        ->assertRedirect();

    $operation = CampusMoveOperation::query()->firstOrFail();

    expect($operation->type)->toBe(Permission::AdmissionsMoveCampus->value)
        ->and($operation->old_campus_id)->toBe(1)
        ->and($operation->new_campus_id)->toBe($otro->id)
        ->and($operation->user_id)->toBe($user->id)
        ->and($operation->snapshot['state']['user']['campus_id'])->toBe(1)
        ->and($operation->snapshot)->not->toBeEmpty();

    $this->actingAs(revisionActor(Role::Admin, 1))
        ->post(route('admin.campus-move-operations.rollback', ['operation' => $operation->id]))
        ->assertRedirect();

    expect($admission->fresh()->campus_id)->toBe(1)
        ->and($user->fresh()->campus_id)->toBe(1)
        ->and($profile->fresh()->campus_id)->toBe(1)
        ->and(Storage::disk('local')->exists('admissions/1/11111111/cedula/documento.pdf'))->toBeTrue()
        ->and($operation->fresh()->status)->toBe('rolled_back');
});

test('el editor de roles ofrece admissions.move-nucleo como otorgable', function () {
    $this->actingAs(revisionActor(Role::SuperAdmin))
        ->get(route('admin.roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('permissions', function ($permissions): bool {
                $moveCampus = $permissions->firstWhere('name', Permission::AdmissionsMoveCampus->value);

                return $moveCampus !== null && $moveCampus['can_assign'] === true;
            }));

    $this->actingAs(revisionActor(Role::Admin))
        ->get(route('admin.roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('permissions', function ($permissions): bool {
                $moveCampus = $permissions->firstWhere('name', Permission::AdmissionsMoveCampus->value);

                return $moveCampus !== null && $moveCampus['can_assign'] === true;
            }));
});
