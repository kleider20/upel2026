<?php

use App\Enums\AdmissionDocumentType;
use App\Enums\Permission;
use App\Enums\Role;
use App\Models\Admission;
use App\Models\AdmissionDocument;
use App\Models\Nucleo;
use App\Models\StudentProfile;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    Storage::fake('local');
});

/**
 * Usuario con el permiso del directorio en el núcleo indicado.
 */
function directoryActor(Role $role, int $nucleoId = 1): User
{
    $actor = User::factory()->create(['nucleo_id' => $nucleoId]);
    $actor->assignRole($role->value);

    return $actor;
}

/**
 * Expediente con una carpeta física y un documento registrado.
 */
function directoryAdmission(string $cedula, int $nucleoId = 1, ?string $type = null): Admission
{
    $admission = Admission::factory()->create([
        'id_number' => $cedula,
        'nucleo_id' => $nucleoId,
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

test('coordinador, decano, admin y superadmin pueden gestionar el directorio', function () {
    foreach ([Role::CoordinadorAcademico, Role::Decano, Role::Admin, Role::SuperAdmin] as $role) {
        expect(SpatieRole::findByName($role->value)->hasPermissionTo(Permission::DocumentsDirectoryManage->value))->toBeTrue();
    }

    expect(SpatieRole::findByName(Role::PersonalAdministrativo->value)->hasPermissionTo(Permission::DocumentsDirectoryManage->value))->toBeFalse();
});

test('el directorio lista expedientes del núcleo del operador', function () {
    $otro = Nucleo::query()->where('codigo', 'CR')->firstOrFail();

    directoryAdmission('12345678');
    directoryAdmission('87654321', $otro->id);

    $this->actingAs(directoryActor(Role::CoordinadorAcademico))
        ->get(route('admin.document-directory.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can_view_all', false)
            ->where('admissions.total', 1));

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('can_view_all', true)
            ->has('nucleos')
            ->where('admissions.total', 2));
});

test('personal administrativo no puede entrar al directorio', function () {
    $this->actingAs(directoryActor(Role::PersonalAdministrativo))
        ->get(route('admin.document-directory.index'))
        ->assertForbidden();
});

test('corregir la cédula renombra la carpeta y reescribe todos los registros', function () {
    $admission = directoryAdmission('12345678');
    $profile = StudentProfile::factory()->create([
        'user_id' => $admission->converted_user_id ?? User::factory(),
        'identity_document' => '12345678',
    ]);

    $this->actingAs(directoryActor(Role::Decano))
        ->post(route('admin.document-directory.correct-cedula', ['admission' => $admission->id]), [
            'id_number' => 'V-87654321',
            'reason' => 'Error de dedo en la carga.',
        ])
        ->assertRedirect();

    expect($admission->fresh()->id_number)->toBe('V-87654321')
        ->and($profile->fresh()->identity_document)->toBe('V-87654321')
        ->and($admission->documents()->firstOrFail()->path)->toBe('admissions/1/87654321/cedula/documento.pdf')
        ->and(Storage::disk('local')->exists('admissions/1/87654321/cedula/documento.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('admissions/1/12345678/cedula/documento.pdf'))->toBeFalse();

    expect(DB::table('system_logs')->where('message', 'Cédula de expediente corregida')->exists())->toBeTrue();
});

test('no se puede corregir una cédula que ya pertenece a otro expediente', function () {
    directoryAdmission('12345678');
    $other = directoryAdmission('87654321');

    $admission = Admission::query()->where('id_number', '12345678')->firstOrFail();

    $this->actingAs(directoryActor(Role::Decano))
        ->post(route('admin.document-directory.correct-cedula', ['admission' => $admission->id]), [
            'id_number' => $other->id_number,
            'reason' => 'Corrección errónea.',
        ])
        ->assertSessionHasErrors();

    expect($admission->fresh()->id_number)->toBe('12345678');
});

test('mover contenido en colisión conserva ambos archivos y deja el registro intacto', function () {
    $source = directoryAdmission('11111111', 1, AdmissionDocumentType::Cedula->value);
    $target = directoryAdmission('22222222', 1, AdmissionDocumentType::NotasCertificadas->value);

    Storage::disk('local')->put('admissions/1/11111111/notas_certificadas/documento.pdf', 'otro');

    $this->actingAs(directoryActor(Role::CoordinadorAcademico))
        ->post(route('admin.document-directory.move'), [
            'source_id' => $source->id,
            'target_id' => $target->id,
            'target_cedula' => $target->id_number,
        ])
        ->assertRedirect();

    $targetDoc = $target->documents()->where('type', AdmissionDocumentType::NotasCertificadas->value)->firstOrFail();

    expect($targetDoc->path)->toBe('admissions/1/22222222/notas_certificadas/documento.pdf')
        ->and(Storage::disk('local')->exists('admissions/1/22222222/notas_certificadas/documento.pdf'))->toBeTrue()
        ->and(collect(Storage::disk('local')->allFiles('admissions/1/22222222/_revisar'))
            ->contains(fn (string $path): bool => str_contains($path, '_revisar/')))->toBeTrue();
});

test('la vista de huérfanos es solo para superadministrador', function () {
    Storage::disk('local')->put('admissions/1/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::Decano))
        ->get(route('admin.document-directory.orphans'))
        ->assertForbidden();

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.orphans'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('files.0.name', 'huerfano.pdf'));
});

test('un archivo huérfano puede adjuntarse a un expediente', function () {
    $admission = directoryAdmission('12345678');
    Storage::disk('local')->put('admissions/1/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.apply'), [
            'path' => 'admissions/1/99999999/cedula/huerfano.pdf',
            'admission_id' => $admission->id,
            'type' => AdmissionDocumentType::Foto->value,
        ])
        ->assertRedirect();

    expect($admission->documents()->where('type', AdmissionDocumentType::Foto->value)->exists())->toBeTrue()
        ->and(Storage::disk('local')->exists('admissions/1/12345678/foto/huerfano.pdf'))->toBeTrue()
        ->and(Storage::disk('local')->exists('admissions/1/99999999/cedula/huerfano.pdf'))->toBeFalse();
});

test('un coordinador no puede adjuntar archivos de otro núcleo', function () {
    $otro = Nucleo::query()->where('codigo', 'CR')->firstOrFail();
    $admission = directoryAdmission('12345678', $otro->id);
    Storage::disk('local')->put('admissions/'.$otro->id.'/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::CoordinadorAcademico))
        ->post(route('admin.document-directory.apply'), [
            'path' => 'admissions/'.$otro->id.'/99999999/cedula/huerfano.pdf',
            'admission_id' => $admission->id,
            'type' => AdmissionDocumentType::Cedula->value,
        ])
        ->assertForbidden();
});

test('descartar un archivo lo mueve a la papelera y deja auditoría', function () {
    Storage::disk('local')->put('admissions/1/99999999/cedula/huerfano.pdf', 'sin registro');

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->post(route('admin.document-directory.discard'), [
            'path' => 'admissions/1/99999999/cedula/huerfano.pdf',
        ])
        ->assertRedirect();

    expect(collect(Storage::disk('local')->allFiles('admissions/_papelera'))->count())->toBe(1)
        ->and(DB::table('system_logs')->where('message', 'Documento descartado del directorio')->exists())->toBeTrue();
});

test('la vista previa rechaza rutas que salen del directorio', function () {
    Storage::disk('local')->put('fuera/documento.pdf', 'secreto');

    $this->actingAs(directoryActor(Role::SuperAdmin))
        ->get(route('admin.document-directory.preview', ['path' => '../fuera/documento.pdf']))
        ->assertForbidden();
});
